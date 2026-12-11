<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Manual balance adjustments (admin): opening-balance corrections, returns,
 * write-offs, discounts given later, etc. A reason is always required.
 *
 *   debit  = customer owes MORE
 *   credit = customer owes LESS
 */
class Adjustment_service
{
    const INVALID    = 'Please correct the highlighted fields.';
    const REF_PREFIX = 'A-';
    const MAX_AMOUNT_PAISA = 99999999999;

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model(array('Adjustment_model', 'Customer_model'));
        $this->CI->load->library('Ledger_service');
    }

    /**
     * @return array id, balance_after (DECIMAL string)
     */
    public function create($customer_id, array $input, $user_id)
    {
        $token = $this->str($input, 'request_token');
        if ( ! is_valid_request_token($token)) {
            throw new App_exception('This form has expired. Please reload the page and try again.');
        }
        if ($this->CI->Adjustment_model->id_by_token($token) !== NULL) {
            throw new App_exception('This adjustment was already saved. Reload the page to see it.');
        }

        $customer = $this->CI->Customer_model->find($customer_id);
        if ( ! $customer) {
            throw new App_exception('Customer not found.');
        }

        $errors    = array();
        $direction = $this->str($input, 'direction');
        if ( ! in_array($direction, array('debit', 'credit'), TRUE)) {
            $errors['direction'] = 'Choose increase or decrease.';
        }
        $amount = money_to_paisa($this->str($input, 'amount'));
        if ($amount === NULL || $amount === 0 || $amount > self::MAX_AMOUNT_PAISA) {
            $errors['amount'] = 'Enter an amount greater than 0, with at most 2 decimals.';
        }
        $reason = preg_replace('/\s+/u', ' ', $this->str($input, 'reason'));
        if ($reason === '') {
            $errors['reason'] = 'Reason is required.';
        } elseif (mb_strlen($reason) > 200) {
            $errors['reason'] = 'Reason must be 200 characters or fewer.';
        }
        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }

        try {
            return db_transaction(function () use ($customer, $direction, $amount, $reason, $token, $user_id) {
                $now = now_datetime();
                $id  = $this->CI->Adjustment_model->insert(array(
                    'request_token'   => $token,
                    'customer_id'     => (int) $customer['id'],
                    'adjustment_date' => $now,
                    'direction'       => $direction,
                    'amount'          => paisa_to_decimal($amount),
                    'reason'          => $reason,
                    'created_by'      => (int) $user_id,
                ));
                $ref = self::REF_PREFIX . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
                $this->CI->Adjustment_model->set_reference($id, $ref);

                $result = $this->CI->ledger_service->post(array(
                    'customer_id'  => $customer['id'],
                    'entry_date'   => $now,
                    'entry_type'   => 'ADJUSTMENT',
                    'source_type'  => 'adjustment',
                    'source_id'    => $id,
                    'reference_no' => $ref,
                    'description'  => 'Adjustment: ' . $reason,
                    'debit_paisa'  => $direction === 'debit' ? $amount : 0,
                    'credit_paisa' => $direction === 'credit' ? $amount : 0,
                    'created_by'   => $user_id,
                ));
                return array('id' => $id, 'balance_after' => paisa_to_decimal($result['balance_after']));
            });
        } catch (Db_exception $e) {
            if ($e->getCode() === 1062) {
                throw new App_exception('This adjustment was already saved. Reload the page to see it.');
            }
            throw $e;
        }
    }

    /**
     * Reverse an adjustment entered by mistake: posts the opposite amount as
     * ADJUSTMENT_REVERSAL and marks the adjustment 'reversed'. Nothing is deleted.
     *
     * @param int $customer_id the adjustment must belong to this customer
     * @return array balance_after (DECIMAL string)
     */
    public function reverse($customer_id, $id, array $input, $user_id)
    {
        $reason = preg_replace('/\s+/u', ' ', $this->str($input, 'reason'));
        if ($reason === '') {
            throw new App_exception('Please give a reason for reversing.', array('reason' => 'Reason is required.'));
        }
        if (mb_strlen($reason) > 200) {
            throw new App_exception(self::INVALID, array('reason' => 'Reason must be 200 characters or fewer.'));
        }

        try {
            return db_transaction(function () use ($customer_id, $id, $reason, $user_id) {
                $adj = $this->CI->Adjustment_model->lock($id);
                if ( ! $adj || (int) $adj['customer_id'] !== (int) $customer_id) {
                    throw new App_exception('Adjustment not found.');
                }
                if ($adj['status'] === 'reversed') {
                    throw new App_exception('This adjustment is already reversed.');
                }

                $amount = money_to_paisa($adj['amount']);
                $result = $this->CI->ledger_service->post(array(
                    'customer_id'  => $adj['customer_id'],
                    'entry_type'   => 'ADJUSTMENT_REVERSAL',
                    'source_type'  => 'adjustment',
                    'source_id'    => $adj['id'],
                    'reference_no' => $adj['reference_no'],
                    'description'  => 'Adjustment ' . $adj['reference_no'] . ' reversed: ' . $reason,
                    // Opposite of the original direction.
                    'debit_paisa'  => $adj['direction'] === 'credit' ? $amount : 0,
                    'credit_paisa' => $adj['direction'] === 'debit' ? $amount : 0,
                    'created_by'   => $user_id,
                ));

                $this->CI->Adjustment_model->update($adj['id'], array(
                    'status'          => 'reversed',
                    'reversal_reason' => $reason,
                    'reversed_by'     => (int) $user_id,
                    'reversed_at'     => now_datetime(),
                ));
                return array('balance_after' => paisa_to_decimal($result['balance_after']));
            });
        } catch (Db_exception $e) {
            // uq_ledger_source: a reversal for this adjustment already exists.
            if ($e->getCode() === 1062) {
                throw new App_exception('This adjustment is already reversed.');
            }
            throw $e;
        }
    }

    private function str(array $input, $key)
    {
        return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
    }
}
