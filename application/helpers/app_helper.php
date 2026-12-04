<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * General application helpers (escaping, permissions, settings, dates).
 */

if ( ! function_exists('e')) {
    /**
     * HTML-escape for output. Use on EVERY user-supplied value in views.
     */
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if ( ! function_exists('user_can')) {
    /**
     * Does $user (defaults to the logged-in user) have $permission?
     */
    function user_can($permission, $user = NULL)
    {
        $CI = get_instance();
        if ($user === NULL) {
            $user = isset($CI->user) ? $CI->user : NULL;
        }
        if (empty($user['role'])) {
            return FALSE;
        }
        $map   = $CI->config->item('role_permissions');
        $perms = isset($map[$user['role']]) ? $map[$user['role']] : array();
        return in_array('*', $perms, TRUE) || in_array($permission, $perms, TRUE);
    }
}

if ( ! function_exists('whatsapp_allowed')) {
    /**
     * Show WhatsApp buttons? (feature turned on + user has permission)
     */
    function whatsapp_allowed()
    {
        return setting('whatsapp_enabled', '1') === '1' && user_can('whatsapp.prepare');
    }
}

if ( ! function_exists('setting')) {
    /**
     * Read a store setting (cached per request).
     */
    function setting($key, $default = '')
    {
        return get_instance()->Setting_model->get($key, $default);
    }
}

if ( ! function_exists('request_token')) {
    /**
     * Random one-time token placed in financial forms. The server stores it
     * with a UNIQUE index, so a double-submitted form is saved only once.
     */
    function request_token()
    {
        return bin2hex(random_bytes(16));
    }
}

if ( ! function_exists('is_valid_request_token')) {
    function is_valid_request_token($token)
    {
        return is_string($token) && preg_match('/^[a-f0-9]{32}$/', $token) === 1;
    }
}

if ( ! function_exists('db_transaction')) {
    /**
     * Run $fn inside one database transaction and return its result.
     * Any exception (or failed query) rolls everything back and is re-thrown.
     * Nesting is safe: only the outermost call commits or rolls back.
     */
    function db_transaction(callable $fn)
    {
        $db = get_instance()->db;
        if ( ! $db->trans_begin()) {
            throw new Db_exception('Could not start a database transaction.');
        }
        try {
            $result = $fn();
        } catch (Throwable $e) {
            $db->trans_rollback();
            throw $e;
        }
        if ($db->trans_status() === FALSE) {
            $db->trans_rollback();
            throw new Db_exception('A query inside the transaction failed.');
        }
        if ( ! $db->trans_commit()) {
            throw new Db_exception('Could not commit the database transaction.');
        }
        return $result;
    }
}

if ( ! function_exists('like_escape')) {
    /**
     * Escape a user value for "LIKE ? ESCAPE '!'" (CodeIgniter's escape char).
     */
    function like_escape($value)
    {
        return get_instance()->db->escape_like_str((string) $value);
    }
}

if ( ! function_exists('now_datetime')) {
    function now_datetime()
    {
        return date('Y-m-d H:i:s');
    }
}

if ( ! function_exists('format_date')) {
    function format_date($value, $format = 'd M Y')
    {
        if (empty($value) || strpos((string) $value, '0000-00-00') === 0) {
            return '';
        }
        $ts = strtotime($value);
        return $ts ? date($format, $ts) : '';
    }
}

if ( ! function_exists('format_datetime')) {
    function format_datetime($value)
    {
        return format_date($value, 'd M Y, h:i A');
    }
}

if ( ! function_exists('is_valid_date')) {
    /**
     * Strict Y-m-d validation.
     */
    function is_valid_date($value)
    {
        $d = DateTime::createFromFormat('!Y-m-d', (string) $value);
        return $d && $d->format('Y-m-d') === $value;
    }
}

if ( ! function_exists('asset_url')) {
    /**
     * URL to a file in /assets with a cache-busting version suffix.
     */
    function asset_url($path)
    {
        $path = ltrim($path, '/');
        $file = FCPATH . 'assets/' . $path;
        $ver  = is_file($file) ? filemtime($file) : '1';
        return base_url('assets/' . $path) . '?v=' . $ver;
    }
}

if ( ! function_exists('status_badge')) {
    /**
     * Bootstrap badge for common status values.
     */
    function status_badge($status)
    {
        $map = array(
            'active'    => 'success',
            'inactive'  => 'secondary',
            'paid'      => 'success',
            'partial'   => 'warning',
            'credit'    => 'danger',
            'completed' => 'success',
            'void'      => 'dark',
            'reversed'  => 'dark',
            'prepared'  => 'info',
        );
        $class = isset($map[$status]) ? $map[$status] : 'light';
        return '<span class="badge badge-' . $class . '">' . e(ucfirst($status)) . '</span>';
    }
}
