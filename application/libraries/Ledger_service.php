<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * The ONLY code that writes to customer_ledger or customers.current_balance.
 *
 * Every posting:
 *   1. locks the customer row (SELECT ... FOR UPDATE), so two counters cannot
 *      change the same balance at once;
 *   2. appends one ledger row (never updates or deletes);
 *   3. stores the new balance in the customers.current_balance cache.
 * All three happen in the caller's transaction, so they succeed or fail together.
 */
class Ledger_service
{
    const ENTRY_TYPES  = array('OPENING', 'SALE', 'SALE_RECEIPT', 'PAYMENT', 'SALE_VOID',
                               'SALE_RECEIPT_VOID', 'PAYMENT_REVERSAL', 'ADJUSTMENT',
                               'ADJUSTMENT_REVERSAL');
    const SOURCE_TYPES = array('customer', 'sale', 'payment', 'adjustment');

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('Ledger_model');
    }

    /**
     * Post one entry. Must be called inside db_transaction().
     *
     * @param array $entry customer_id, entry_type, source_type, source_id,
     *                     reference_no, description, debit_paisa | credit_paisa,
     *                     created_by, entry_date (optional, default now)
     * @return array ledger_id, balance_before, balance_after (integer paisa)
     */
    public function post(array $entry)
    {
        if ( ! $this->CI->db->trans_active()) {
            throw new LogicException('Ledger_service::post() must run inside a transaction.');
        }

        $debit  = isset($entry['debit_paisa'])  ? (int) $entry['debit_paisa']  : 0;
        $credit = isset($entry['credit_paisa']) ? (int) $entry['credit_paisa'] : 0;

        if ($debit < 0 || $credit < 0 || ($debit > 0) === ($credit > 0)) {
            throw new LogicException('A ledger entry needs exactly one positive debit or credit.');
        }
        if ( ! in_array($entry['entry_type'], self::ENTRY_TYPES, TRUE)
            || ! in_array($entry['source_type'], self::SOURCE_TYPES, TRUE)) {
            throw new LogicException('Unknown ledger entry or source type.');
        }

        $cached = $this->CI->Ledger_model->lock_customer_balance($entry['customer_id']);
        if ($cached === NULL) {
            throw new App_exception('Customer not found.');
        }

        $before = money_to_paisa($cached, TRUE);
        $after  = $before + $debit - $credit;

        $ledger_id = $this->CI->Ledger_model->insert_entry(array(
            'customer_id'  => (int) $entry['customer_id'],
            'entry_date'   => isset($entry['entry_date']) ? $entry['entry_date'] : now_datetime(),
            'entry_type'   => $entry['entry_type'],
            'source_type'  => $entry['source_type'],
            'source_id'    => (int) $entry['source_id'],
            'reference_no' => (string) $entry['reference_no'],
            'description'  => mb_substr((string) $entry['description'], 0, 255),
            'debit'        => paisa_to_decimal($debit),
            'credit'       => paisa_to_decimal($credit),
            'created_by'   => (int) $entry['created_by'],
        ));

        $this->CI->Ledger_model->set_customer_balance($entry['customer_id'], paisa_to_decimal($after));

        return array(
            'ledger_id'      => $ledger_id,
            'balance_before' => $before,
            'balance_after'  => $after,
        );
    }

    /**
     * Compare the cached balance with the ledger total.
     *
     * @return array cached, ledger (DECIMAL strings), ok (bool)
     */
    public function check_balance($customer_id, $cached_decimal)
    {
        $ledger = $this->CI->Ledger_model->ledger_balance($customer_id);
        return array(
            'cached' => $cached_decimal,
            'ledger' => $ledger,
            'ok'     => money_to_paisa($ledger, TRUE) === money_to_paisa($cached_decimal, TRUE),
        );
    }
}
