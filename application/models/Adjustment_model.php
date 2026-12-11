<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Manual balance adjustments. Written only through Adjustment_service.
 * Rows are never deleted: a wrong adjustment is reversed (status 'reversed'
 * plus an opposite ADJUSTMENT_REVERSAL ledger entry).
 */
class Adjustment_model extends MY_Model
{
    public function id_by_token($token)
    {
        $id = $this->scalar('SELECT id FROM customer_adjustments WHERE request_token = ?', array((string) $token));
        return $id === NULL ? NULL : (int) $id;
    }

    public function lock($id)
    {
        return $this->row('SELECT * FROM customer_adjustments WHERE id = ? FOR UPDATE', array((int) $id));
    }

    public function update($id, array $data)
    {
        return $this->update_rows('customer_adjustments', $data, array('id' => (int) $id));
    }

    public function insert(array $data)
    {
        return $this->insert_row('customer_adjustments', $data);
    }

    public function set_reference($id, $reference_no)
    {
        return $this->update_rows('customer_adjustments',
            array('reference_no' => $reference_no), array('id' => (int) $id));
    }
}
