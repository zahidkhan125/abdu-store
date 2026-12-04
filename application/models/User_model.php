<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends MY_Model
{
    public function find($id)
    {
        return $this->row('SELECT * FROM users WHERE id = ?', array((int) $id));
    }

    public function find_by_username($username)
    {
        return $this->row('SELECT * FROM users WHERE username = ?', array((string) $username));
    }

    public function record_failed_login($id, $max_attempts, $lock_minutes)
    {
        // Increment and lock atomically once the limit is reached. If an earlier
        // lock has already expired, counting starts again from 1.
        // (MySQL evaluates SET assignments left to right.)
        $this->execute(
            'UPDATE users
                SET failed_logins = IF(locked_until IS NOT NULL AND locked_until <= NOW(), 1, failed_logins + 1),
                    locked_until  = IF(failed_logins >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE),
                                       IF(locked_until <= NOW(), NULL, locked_until))
              WHERE id = ?',
            array((int) $max_attempts, (int) $lock_minutes, (int) $id)
        );
    }

    public function record_successful_login($id, $new_hash = NULL)
    {
        $data = array(
            'failed_logins' => 0,
            'locked_until'  => NULL,
            'last_login_at' => now_datetime(),
        );
        if ($new_hash !== NULL) {
            $data['password_hash'] = $new_hash; // transparent re-hash when PHP's default algorithm changes
        }
        $this->update_rows('users', $data, array('id' => (int) $id));
    }

    /** All users for the Users page (no password hashes). */
    public function all()
    {
        return $this->rows(
            'SELECT id, name, username, role, status, must_change_password, failed_logins,
                    locked_until, last_login_at, created_at
               FROM users
              ORDER BY status ASC, role ASC, name ASC'
        );
    }

    public function insert(array $data)
    {
        return $this->insert_row('users', $data);
    }

    public function update($id, array $data)
    {
        $this->update_rows('users', $data, array('id' => (int) $id));
    }

    /**
     * Ids of active admins, locked FOR UPDATE so two admins changing each
     * other at the same moment cannot leave the store without an admin.
     * Call inside a transaction.
     */
    public function lock_active_admin_ids()
    {
        $ids = array();
        foreach ($this->rows("SELECT id FROM users WHERE role = 'admin' AND status = 'active' FOR UPDATE") as $r) {
            $ids[] = (int) $r['id'];
        }
        return $ids;
    }

    public function update_password($id, $plain_password)
    {
        $this->update_rows('users', array(
            'password_hash'        => password_hash($plain_password, PASSWORD_DEFAULT),
            'must_change_password' => 0,
        ), array('id' => (int) $id));
    }
}
