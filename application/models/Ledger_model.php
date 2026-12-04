<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Low-level access to customer_ledger and the cached customers.current_balance.
 * Write only through Ledger_service, which keeps both in step.
 */
class Ledger_model extends MY_Model
{
    /**
     * Lock the customer row until the transaction ends and return its cached
     * balance (DECIMAL string), or NULL when the customer does not exist.
     */
    public function lock_customer_balance($customer_id)
    {
        $row = $this->row(
            'SELECT current_balance FROM customers WHERE id = ? FOR UPDATE',
            array((int) $customer_id)
        );
        return $row ? $row['current_balance'] : NULL;
    }

    public function set_customer_balance($customer_id, $balance_decimal)
    {
        $this->update_rows('customers',
            array('current_balance' => $balance_decimal),
            array('id' => (int) $customer_id)
        );
    }

    public function insert_entry(array $data)
    {
        return $this->insert_row('customer_ledger', $data);
    }

    /**
     * Balance recomputed from the ledger itself (DECIMAL string).
     */
    public function ledger_balance($customer_id)
    {
        return $this->scalar(
            'SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM customer_ledger WHERE customer_id = ?',
            array((int) $customer_id), '0.00'
        );
    }

    /**
     * Balance from all entries dated before $datetime (DECIMAL string).
     */
    public function balance_before($customer_id, $datetime)
    {
        return $this->scalar(
            'SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM customer_ledger
              WHERE customer_id = ? AND entry_date < ?',
            array((int) $customer_id, $datetime), '0.00'
        );
    }

    /**
     * Entries with $from <= entry_date < $to_exclusive, in posting order, with
     * a running balance that starts from $opening_paisa.
     */
    public function entries_between($customer_id, $from, $to_exclusive, $opening_paisa)
    {
        $rows = $this->rows(
            'SELECT l.id, l.entry_date, l.entry_type, l.source_type, l.source_id, l.reference_no,
                    l.description, l.debit, l.credit
               FROM customer_ledger l
              WHERE l.customer_id = ? AND l.entry_date >= ? AND l.entry_date < ?
              ORDER BY l.entry_date ASC, l.id ASC',
            array((int) $customer_id, $from, $to_exclusive)
        );
        $running = (int) $opening_paisa;
        foreach ($rows as &$r) {
            $running += money_to_paisa($r['debit']) - money_to_paisa($r['credit']);
            $r['running_balance'] = paisa_to_decimal($running);
        }
        unset($r);
        return $rows;
    }

    /**
     * All entries of one customer in posting order, with a running balance
     * (computed in integer paisa) added as 'running_balance'.
     */
    public function entries_with_running_balance($customer_id)
    {
        $rows = $this->rows(
            'SELECT l.id, l.entry_date, l.entry_type, l.source_type, l.source_id, l.reference_no,
                    l.description, l.debit, l.credit, l.created_at, u.name AS created_by_name
               FROM customer_ledger l
               JOIN users u ON u.id = l.created_by
              WHERE l.customer_id = ?
              ORDER BY l.entry_date ASC, l.id ASC',
            array((int) $customer_id)
        );

        $running = 0;
        foreach ($rows as &$r) {
            $running += money_to_paisa($r['debit']) - money_to_paisa($r['credit']);
            $r['running_balance'] = paisa_to_decimal($running);
        }
        unset($r);
        return $rows;
    }
}
