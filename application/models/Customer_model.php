<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Customer_model extends MY_Model
{
    /** DataTables column index => SQL column (only these can be sorted). */
    const SORTABLE = array(
        0 => 'c.customer_code',
        1 => 'c.name',
        2 => 'c.mobile',
        3 => 'c.current_balance',
        4 => 'c.status',
        5 => 'c.registered_at',
    );

    public function find($id)
    {
        return $this->row(
            'SELECT c.*, u.name AS created_by_name
               FROM customers c
               LEFT JOIN users u ON u.id = c.created_by
              WHERE c.id = ?',
            array((int) $id)
        );
    }

    /**
     * Id of the customer using $mobile, ignoring $except_id. NULL when free.
     */
    public function id_by_mobile($mobile, $except_id = 0)
    {
        $id = $this->scalar(
            'SELECT id FROM customers WHERE mobile = ? AND id <> ?',
            array((string) $mobile, (int) $except_id)
        );
        return $id === NULL ? NULL : (int) $id;
    }

    public function insert(array $data)
    {
        return $this->insert_row('customers', $data);
    }

    public function update($id, array $data)
    {
        return $this->update_rows('customers', $data, array('id' => (int) $id));
    }

    /**
     * Quick search of customers by name, code or mobile. Active only, unless
     * $include_inactive (payments: inactive customers may still pay).
     */
    /** Customers matching $q; an empty $q lists the first 50 by name. */
    public function lookup($q, $include_inactive = FALSE, $limit = 10)
    {
        $q = trim((string) $q);
        if ($q === '') {
            return $this->rows(
                "SELECT id, customer_code, name, mobile, current_balance, status
                   FROM customers WHERE " . ($include_inactive ? "1 = 1" : "status = 'active'") . "
                  ORDER BY name LIMIT 50"
            );
        }
        $like  = '%' . like_escape($q) . '%';
        $parts = array("name LIKE ? ESCAPE '!'", "customer_code LIKE ? ESCAPE '!'");
        $binds = array($like, $like);
        $digits = preg_replace('/\D+/', '', $q);
        if (strlen($digits) >= 3) {
            $parts[] = "mobile LIKE ? ESCAPE '!'";
            $binds[] = '%' . like_escape(preg_replace('/^(0092|92|0)/', '', $digits)) . '%';
        }
        $binds[] = (int) $limit;

        return $this->rows(
            "SELECT id, customer_code, name, mobile, current_balance, status
               FROM customers
              WHERE " . ($include_inactive ? "1 = 1" : "status = 'active'") . " AND (" . implode(' OR ', $parts) . ")
              ORDER BY name
              LIMIT ?",
            $binds
        );
    }

    /**
     * Server-side DataTables query.
     *
     * @param array $p search, status ('', active, inactive), with_balance (bool),
     *                 order_col (int), order_dir (asc|desc), start, length
     * @return array total, filtered, rows
     */
    public function datatable(array $p)
    {
        $where = array('1 = 1');
        $binds = array();

        if (in_array($p['status'], array('active', 'inactive'), TRUE)) {
            $where[] = 'c.status = ?';
            $binds[] = $p['status'];
        }
        if ( ! empty($p['with_balance'])) {
            $where[] = 'c.current_balance > 0';
        }

        $search = trim((string) $p['search']);
        if ($search !== '') {
            $like  = '%' . like_escape($search) . '%';
            $parts = array("c.name LIKE ? ESCAPE '!'", "c.customer_code LIKE ? ESCAPE '!'");
            array_push($binds, $like, $like);

            // "0300-12" should match the stored "9230012...".
            $digits = preg_replace('/\D+/', '', $search);
            if (strlen($digits) >= 3) {
                $digits  = preg_replace('/^(0092|92|0)/', '', $digits);
                $parts[] = "c.mobile LIKE ? ESCAPE '!'";
                $binds[] = '%' . like_escape($digits) . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }

        $where_sql = implode(' AND ', $where);
        $order_col = isset(self::SORTABLE[$p['order_col']]) ? self::SORTABLE[$p['order_col']] : 'c.name';
        $order_dir = $p['order_dir'] === 'desc' ? 'DESC' : 'ASC';
        $length    = max(1, min(100, (int) $p['length']));
        $start     = max(0, (int) $p['start']);

        $rows = $this->rows(
            "SELECT c.id, c.customer_code, c.name, c.mobile, c.address, c.current_balance,
                    c.status, c.registered_at
               FROM customers c
              WHERE $where_sql
              ORDER BY $order_col $order_dir, c.id ASC
              LIMIT ? OFFSET ?",
            array_merge($binds, array($length, $start))
        );

        return array(
            'total'    => (int) $this->scalar('SELECT COUNT(*) FROM customers', array(), 0),
            'filtered' => (int) $this->scalar("SELECT COUNT(*) FROM customers c WHERE $where_sql", $binds, 0),
            'rows'     => $rows,
        );
    }
}
