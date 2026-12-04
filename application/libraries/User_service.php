<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Adding and changing login accounts (admin only).
 *
 * Rules that keep the store usable:
 *  - an admin cannot deactivate or demote themself (no accidental lock-out)
 *  - there is always at least one active admin
 * Users are never deleted: their name stays on the sales and payments
 * they recorded. Deactivate them instead.
 */
class User_service
{
    const ROLES   = array('admin' => 'Admin (everything)', 'shopkeeper' => 'Shopkeeper (sales, payments, customers)');
    const INVALID = 'Please correct the highlighted fields.';

    /** @var CI_Controller */
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('User_model');
    }

    /** @return int new user id */
    public function create(array $input)
    {
        $errors = array();
        $data   = $this->validate_details($input, $errors);

        $username = strtolower($this->str($input, 'username'));
        if ( ! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $errors['username'] = 'Use 3 to 50 letters, numbers, dot, dash or underscore (no spaces).';
        } elseif ($this->CI->User_model->find_by_username($username)) {
            $errors['username'] = 'This username is already taken.';
        }
        $password = $this->check_password($input, 'password', $errors);

        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }

        $data['username']             = $username;
        $data['password_hash']        = password_hash($password, PASSWORD_DEFAULT);
        $data['must_change_password'] = $this->str($input, 'must_change_password') === '1' ? 1 : 0;
        $data['status']               = 'active';
        try {
            return $this->CI->User_model->insert($data);
        } catch (Db_exception $e) {
            if ($e->getCode() === 1062) { // saved by someone else a moment ago
                throw new App_exception(self::INVALID, array('username' => 'This username is already taken.'));
            }
            throw $e;
        }
    }

    /** Name and role. The username never changes (it is the login). */
    public function update($id, array $input, $acting_user_id)
    {
        $user   = $this->find_or_fail($id);
        $errors = array();
        $data   = $this->validate_details($input, $errors);
        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }
        if ((int) $user['id'] === (int) $acting_user_id && $data['role'] !== $user['role']) {
            throw new App_exception(self::INVALID, array('role' => 'You cannot change your own role.'));
        }

        db_transaction(function () use ($user, $data) {
            if ($user['role'] === 'admin' && $data['role'] !== 'admin') {
                $this->ensure_another_admin($user['id']);
            }
            $this->CI->User_model->update($user['id'], $data);
        });
    }

    /**
     * Set a new password chosen by the admin. The user must change it at the
     * next login, and any login lock is cleared.
     */
    public function reset_password($id, array $input)
    {
        $user   = $this->find_or_fail($id);
        $errors = array();
        $password = $this->check_password($input, 'password', $errors);
        if ($errors) {
            throw new App_exception(self::INVALID, $errors);
        }
        $this->CI->User_model->update($user['id'], array(
            'password_hash'        => password_hash($password, PASSWORD_DEFAULT),
            'must_change_password' => 1,
            'failed_logins'        => 0,
            'locked_until'         => NULL,
        ));
    }

    /** @return string the new status */
    public function toggle_status($id, $acting_user_id)
    {
        $user = $this->find_or_fail($id);
        if ((int) $user['id'] === (int) $acting_user_id) {
            throw new App_exception('You cannot deactivate your own account.');
        }
        $status = $user['status'] === 'active' ? 'inactive' : 'active';

        db_transaction(function () use ($user, $status) {
            if ($status === 'inactive' && $user['role'] === 'admin') {
                $this->ensure_another_admin($user['id']);
            }
            $data = array('status' => $status);
            if ($status === 'active') {
                $data['failed_logins'] = 0;
                $data['locked_until']  = NULL;
            }
            $this->CI->User_model->update($user['id'], $data);
        });
        return $status;
    }

    private function ensure_another_admin($user_id)
    {
        $others = array_diff($this->CI->User_model->lock_active_admin_ids(), array((int) $user_id));
        if ( ! $others) {
            throw new App_exception('There must be at least one active admin. Make another user admin first.');
        }
    }

    private function find_or_fail($id)
    {
        $user = $this->CI->User_model->find((int) $id);
        if ( ! $user) {
            throw new App_exception('User not found.');
        }
        return $user;
    }

    /** @return array name, role */
    private function validate_details(array $input, array &$errors)
    {
        $name = $this->str($input, 'name');
        if ($name === '') {
            $errors['name'] = 'Enter the name.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Name can be at most 100 characters.';
        }
        $role = $this->str($input, 'role');
        if ( ! array_key_exists($role, self::ROLES)) {
            $errors['role'] = 'Choose a role.';
        }
        return array('name' => $name, 'role' => $role);
    }

    private function check_password(array $input, $key, array &$errors)
    {
        $min      = (int) $this->CI->config->item('password_min_length');
        $password = isset($input[$key]) && is_string($input[$key]) ? $input[$key] : '';
        if (strlen($password) < $min) {
            $errors[$key] = 'Use at least ' . $min . ' characters.';
        } elseif (strlen($password) > 72) {
            $errors[$key] = 'Use at most 72 characters.';
        } elseif (isset($input[$key . '_confirm']) && $input[$key . '_confirm'] !== $password) {
            $errors[$key . '_confirm'] = 'The two passwords do not match.';
        }
        return $password;
    }

    private function str(array $input, $key)
    {
        return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
    }
}
