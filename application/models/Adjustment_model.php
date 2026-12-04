<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Manual balance adjustments. Written only through Adjustment_service.
 * Rows are never changed: a wrong adjustment is fixed by an opposite one.
 */
class Adjustment_model extends MY_Model
{
    public function id_by_token($token)
    {
        $id = $this->scalar('SELECT id FROM customer_adjustments WHERE request_token = ?', array((string) $token));
        return $id === NULL ? NULL : (int) $id;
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
