<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Business rules for customers. Controllers pass raw input; this class
 * validates it and throws App_exception (field => message) when it is wrong.
 */
class Customer_service
{
    const CODE_PREFIX = 'CUST-';

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Customer_model');
        $this->CI->load->library('Ledger_service');
    }

    /**
     * Create a customer and, if given, post the opening balance to the ledger.
     *
     * @return int new customer id
     */
    public function create(array $input, $user_id)
    {
        $opening = $this->parse_opening_balance(isset($input['opening_balance']) ? $input['opening_balance'] : '');
        $data    = $this->validate($input, 0, $opening === NULL
            ? array('opening_balance' => 'Enter an amount of 0 or more, with at most 2 decimals.')
            : array());

        try {
            return db_transaction(function () use ($data, $opening, $user_id) {
                $data['created_by']      = (int) $user_id;
                $data['current_balance'] = '0.00';
                $id = $this->CI->Customer_model->insert($data);

                $code = self::CODE_PREFIX . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
                $this->CI->Customer_model->update($id, array('customer_code' => $code));

                if ($opening > 0) {
                    $this->CI->ledger_service->post(array(
                        'customer_id'  => $id,
                        'entry_date'   => $data['registered_at'] . ' 00:00:00',
                        'entry_type'   => 'OPENING',
                        'source_type'  => 'customer',
                        'source_id'    => $id,
                        'reference_no' => $code,
                        'description'  => 'Opening balance',
                        'debit_paisa'  => $opening,
                        'created_by'   => $user_id,
                    ));
                }
                return $id;
            });
        } catch (Db_exception $e) {
            $this->rethrow_duplicate_mobile($e);
        }
    }

    /**
     * Update contact details. The balance is never edited here.
     */
    public function update($id, array $input)
    {
        $customer = $this->find_or_fail($id);
        $data     = $this->validate($input, $customer['id']);
        try {
            $this->CI->Customer_model->update($customer['id'], $data);
        } catch (Db_exception $e) {
            $this->rethrow_duplicate_mobile($e);
        }
    }

    /**
     * @return string the new status
     */
    public function toggle_status($id)
    {
        $customer = $this->find_or_fail($id);
        $status   = $customer['status'] === 'active' ? 'inactive' : 'active';
        $this->CI->Customer_model->update($customer['id'], array('status' => $status));
        return $status;
    }

    private function find_or_fail($id)
    {
        $customer = $this->CI->Customer_model->find($id);
        if ( ! $customer) {
            throw new App_exception('Customer not found.');
        }
        return $customer;
    }

    /**
     * Another counter may save the same mobile between our check and our
     * write; the UNIQUE index catches it (MySQL error 1062).
     */
    private function rethrow_duplicate_mobile(Db_exception $e)
    {
        if ($e->getCode() === 1062) {
            throw new App_exception('Please correct the highlighted fields.', array(
                'mobile' => 'This number is already registered to another customer.',
            ));
        }
        throw $e;
    }

    /**
     * @param  array $errors errors already found by the caller
     * @return array clean column => value, ready for the customers table
     */
    private function validate(array $input, $except_id, array $errors = array())
    {
        $get = function ($key) use ($input) {
            return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
        };

        $name = preg_replace('/\s+/u', ' ', $get('name'));
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Name must be 100 characters or fewer.';
        }

        $mobile = normalize_pk_mobile($get('mobile'));
        if ($get('mobile') === '') {
            $errors['mobile'] = 'Mobile number is required.';
        } elseif ($mobile === NULL) {
            $errors['mobile'] = 'Enter a valid Pakistani mobile number, e.g. 0300-1234567.';
        } else {
            $taken = $this->CI->Customer_model->id_by_mobile($mobile, $except_id);
            if ($taken !== NULL) {
                $other = $this->CI->Customer_model->find($taken);
                $errors['mobile'] = 'This number is already registered to ' . $other['name']
                    . ' (' . $other['customer_code'] . ').';
            }
        }

        $address = $get('address');
        if (mb_strlen($address) > 255) {
            $errors['address'] = 'Address must be 255 characters or fewer.';
        }

        $registered = $get('registered_at');
        if ( ! is_valid_date($registered)) {
            $errors['registered_at'] = 'Enter a valid date.';
        } elseif ($registered > date('Y-m-d')) {
            $errors['registered_at'] = 'Date cannot be in the future.';
        }

        if ($errors) {
            throw new App_exception('Please correct the highlighted fields.', $errors);
        }

        return array(
            'name'          => $name,
            'mobile'        => $mobile,
            'address'       => $address === '' ? NULL : $address,
            'registered_at' => $registered,
        );
    }

    /**
     * @return int|null paisa (0 when empty, NULL when invalid)
     */
    private function parse_opening_balance($value)
    {
        $value = is_string($value) ? trim($value) : '';
        return $value === '' ? 0 : money_to_paisa($value);
    }
}
