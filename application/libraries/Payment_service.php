<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Records and reverses customer payments (udhar recoveries).
 * One payment = one transaction: payment row + PAYMENT ledger credit.
 */
class Payment_service
{
    const INVALID    = 'Please correct the highlighted fields.';
    const REF_PREFIX = 'P-';
    const METHODS    = array('cash', 'bank', 'other');
    const MAX_AMOUNT_PAISA = 99999999999; // Rs. 999,999,999.99

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model(array('Payment_model', 'Customer_model'));
        $this->CI->load->library('Ledger_service');
    }

    /**
     * @return int payment id (the existing id when the same form is submitted twice)
     */
    public function create(array $input, $user_id)
    {
        $token = $this->str($input, 'request_token');
        if ( ! is_valid_request_token($token)) {
            throw new App_exception('This form has expired. Please reload the page and try again.');
        }
        $existing = $this->CI->Payment_model->id_by_token($token);
        if ($existing !== NULL) {
            return $existing;
        }

        $p = $this->validate($input);

        try {
            return db_transaction(function () use ($p, $token, $user_id) {
                $now    = now_datetime();
                $before = money_to_paisa($this->CI->Ledger_model->lock_customer_balance($p['customer']['id']), TRUE);

                $id = $this->CI->Payment_model->insert(array(
                    'request_token'  => $token,
                    'customer_id'    => (int) $p['customer']['id'],
                    'payment_date'   => $now,
                    'amount'         => paisa_to_decimal($p['amount']),
                    'method'         => $p['method'],
                    'reference_text' => $p['reference_text'] === '' ? NULL : $p['reference_text'],
                    'notes'          => $p['notes'] === '' ? NULL : $p['notes'],
                    'balance_before' => paisa_to_decimal($before),
                    'balance_after'  => paisa_to_decimal($before - $p['amount']),
                    'recorded_by'    => (int) $user_id,
                ));
                $ref = self::REF_PREFIX . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
                $this->CI->Payment_model->update($id, array('reference_no' => $ref));

                $this->CI->ledger_service->post(array(
                    'customer_id'  => $p['customer']['id'],
                    'entry_date'   => $now,
                    'entry_type'   => 'PAYMENT',
                    'source_type'  => 'payment',
                    'source_id'    => $id,
                    'reference_no' => $ref,
                    'description'  => 'Payment received (' . ucfirst($p['method']) . ')'
                        . ($p['reference_text'] !== '' ? ' ' . $p['reference_text'] : ''),
                    'credit_paisa' => $p['amount'],
                    'created_by'   => $user_id,
                ));
                return $id;
            });
        } catch (Db_exception $e) {
            $existing = $e->getCode() === 1062 ? $this->CI->Payment_model->id_by_token($token) : NULL;
            if ($existing !== NULL) {
                return $existing;
            }
            throw $e;
        }
    }

    /**
     * Reverse a payment entered by mistake: posts PAYMENT_REVERSAL (debit),
     * so the customer owes the amount again. Nothing is deleted.
     */
    public function reverse($id, array $input, $user_id)
    {
        $reason = preg_replace('/\s+/u', ' ', $this->str($input, 'reason'));
        if ($reason === '') {
            throw new App_exception('Please give a reason for reversing.', array('reason' => 'Reason is required.'));
        }
        if (mb_strlen($reason) > 255) {
            throw new App_exception(self::INVALID, array('reason' => 'Reason must be 255 characters or fewer.'));
        }

        db_transaction(function () use ($id, $reason, $user_id) {
            $payment = $this->CI->Payment_model->lock($id);
            if ( ! $payment) {
                throw new App_exception('Payment not found.');
            }
            if ($payment['status'] === 'reversed') {
                throw new App_exception('This payment is already reversed.');
            }

            $this->CI->ledger_service->post(array(
                'customer_id'  => $payment['customer_id'],
                'entry_type'   => 'PAYMENT_REVERSAL',
                'source_type'  => 'payment',
                'source_id'    => $payment['id'],
                'reference_no' => $payment['reference_no'],
                'description'  => 'Payment ' . $payment['reference_no'] . ' reversed: ' . $reason,
                'debit_paisa'  => money_to_paisa($payment['amount']),
                'created_by'   => $user_id,
            ));

            $this->CI->Payment_model->update($payment['id'], array(
                'status'          => 'reversed',
                'reversal_reason' => $reason,
                'reversed_by'     => (int) $user_id,
                'reversed_at'     => now_datetime(),
            ));
        });
    }

    /* ------------------------------------------------------------------ */

    private function validate(array $input)
    {
        $errors = array();

        // Inactive customers may still pay off what they owe.
        $customer = NULL;
        $raw      = $this->str($input, 'customer_id');
        if ($raw === '') {
            $errors['customer_id'] = 'Choose a customer.';
        } else {
            $customer = ctype_digit($raw) ? $this->CI->Customer_model->find((int) $raw) : NULL;
            if ( ! $customer) {
                $errors['customer_id'] = 'Customer not found.';
            }
        }

        $amount = money_to_paisa($this->str($input, 'amount'));
        if ($this->str($input, 'amount') === '') {
            $errors['amount'] = 'Amount is required.';
        } elseif ($amount === NULL || $amount === 0 || $amount > self::MAX_AMOUNT_PAISA) {
            $errors['amount'] = 'Enter an amount greater than 0, with at most 2 decimals.';
        }

        $method = $this->str($input, 'method');
        if ( ! in_array($method, self::METHODS, TRUE)) {
            $errors['method'] = 'Choose how the money was paid.';
        }

        $reference_text = $this->str($input, 'reference_text');
        if (mb_strlen($reference_text) > 100) {
            $errors['reference_text'] = 'Must be 100 characters or fewer.';
        }
        $notes = preg_replace('/\s+/u', ' ', $this->str($input, 'notes'));
        if (mb_strlen($notes) > 255) {
            $errors['notes'] = 'Notes must be 255 characters or fewer.';
        }

        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }

        return array(
            'customer'       => $customer,
            'amount'         => $amount,
            'method'         => $method,
            'reference_text' => $reference_text,
            'notes'          => $notes,
        );
    }

    private function str(array $input, $key)
    {
        return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
    }
}
