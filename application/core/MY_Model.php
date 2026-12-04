<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/App_exceptions.php';

/**
 * Base model.
 *
 * db_debug is FALSE (see config/database.php), so a failed query returns
 * FALSE instead of halting the script. These helpers turn every failure into
 * a Db_exception, which lets services roll back their transaction and show a
 * clean error, instead of silently continuing with half-written data.
 */
class MY_Model extends CI_Model
{
    /**
     * Insert one row and return its new id.
     */
    protected function insert_row($table, array $data)
    {
        if ( ! $this->db->insert($table, $data)) {
            $this->throw_db_error('insert into ' . $table);
        }
        return (int) $this->db->insert_id();
    }

    /**
     * Update rows matching $where. Returns affected row count.
     */
    protected function update_rows($table, array $data, array $where)
    {
        if (empty($where)) {
            throw new Db_exception('Refusing to update ' . $table . ' without a WHERE clause.');
        }
        if ( ! $this->db->update($table, $data, $where)) {
            $this->throw_db_error('update ' . $table);
        }
        return (int) $this->db->affected_rows();
    }

    /**
     * Run a bound query and return all rows as arrays.
     */
    protected function rows($sql, array $binds = array())
    {
        $query = $this->db->query($sql, $binds);
        if ($query === FALSE) {
            $this->throw_db_error('select');
        }
        return $query->result_array();
    }

    /**
     * Run a bound query and return the first row (or NULL).
     */
    protected function row($sql, array $binds = array())
    {
        $query = $this->db->query($sql, $binds);
        if ($query === FALSE) {
            $this->throw_db_error('select');
        }
        $row = $query->row_array();
        return $row ? $row : NULL;
    }

    /**
     * Run a bound query and return the first column of the first row.
     */
    protected function scalar($sql, array $binds = array(), $default = NULL)
    {
        $row = $this->row($sql, $binds);
        if ($row === NULL) {
            return $default;
        }
        $value = reset($row);
        return $value === NULL ? $default : $value;
    }

    /**
     * Execute a bound write query (UPDATE / INSERT ... with expressions).
     * Returns affected row count.
     */
    protected function execute($sql, array $binds = array())
    {
        if ($this->db->query($sql, $binds) === FALSE) {
            $this->throw_db_error('execute');
        }
        return (int) $this->db->affected_rows();
    }

    /**
     * True when the last DB error was a duplicate-key violation.
     */
    protected function last_error_is_duplicate()
    {
        $error = $this->db->error();
        return (int) $error['code'] === 1062;
    }

    protected function throw_db_error($context)
    {
        $error = $this->db->error();
        log_message('error', sprintf('DB error during %s: [%s] %s | %s',
            $context, $error['code'], $error['message'], $this->db->last_query()));
        throw new Db_exception('Database error during ' . $context . ' (code ' . $error['code'] . ').', (int) $error['code']);
    }
}
