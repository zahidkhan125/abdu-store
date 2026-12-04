<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WhatsApp message log. Click-to-chat messages are only ever 'prepared':
 * the app cannot know whether the shopkeeper pressed Send in WhatsApp.
 */
class Whatsapp_model extends MY_Model
{
    public function insert(array $data)
    {
        return $this->insert_row('whatsapp_logs', $data);
    }

    /**
     * Latest messages prepared for a customer.
     */
    public function recent_for_customer($customer_id, $limit = 5)
    {
        return $this->rows(
            'SELECT w.template_key, w.source_type, w.source_id, w.created_at, u.name AS created_by_name
               FROM whatsapp_logs w
               LEFT JOIN users u ON u.id = w.created_by
              WHERE w.customer_id = ?
              ORDER BY w.id DESC
              LIMIT ?',
            array((int) $customer_id, (int) $limit)
        );
    }
}
