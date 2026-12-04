<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Key/value store settings, loaded once per request.
 */
class Setting_model extends MY_Model
{
    /** @var array|null */
    private $cache = NULL;

    public function all()
    {
        if ($this->cache === NULL) {
            $this->cache = array();
            $query = $this->db->select('setting_key, setting_value')->get('store_settings');
            if ($query !== FALSE) {
                foreach ($query->result_array() as $row) {
                    $this->cache[$row['setting_key']] = $row['setting_value'];
                }
            }
        }
        return $this->cache;
    }

    public function get($key, $default = '')
    {
        $all = $this->all();
        return (isset($all[$key]) && $all[$key] !== NULL) ? $all[$key] : $default;
    }

    /**
     * Save several settings at once (insert or update).
     */
    public function set_many(array $values)
    {
        foreach ($values as $key => $value) {
            $this->execute(
                'INSERT INTO store_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                array($key, $value)
            );
        }
        $this->cache = NULL;
    }
}
