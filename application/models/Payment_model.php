<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Customer payments (udhar recoveries). Written only through Payment_service.
 */
class Payment_model extends MY_Model
{
    /** DataTables column index => SQL column (only these can be sorted). */
    const SORTABLE = array(
        0 => 'p.id',
        1 => 'p.payment_date',
        2 => 'c.name',
        3 => 'p.amount',
        4 => 'p.method',
    );

    public function find($id)
    {
        return $this->row(
            'SELECT p.*, c.name AS customer_name, c.customer_code, c.mobile AS customer_mobile,
                    c.current_balance AS customer_current_balance,
                    u.name AS recorded_by_name, r.name AS reversed_by_name
               FROM customer_payments p
               JOIN customers c ON c.id = p.customer_id
               JOIN users u ON u.id = p.recorded_by
               LEFT JOIN users r ON r.id = p.reversed_by
              WHERE p.id = ?',
            array((int) $id)
        );
    }

    public function id_by_token($token)
    {
        $id = $this->scalar('SELECT id FROM customer_payments WHERE request_token = ?', array((string) $token));
        return $id === NULL ? NULL : (int) $id;
    }

    /**
     * Lock the payment row until the transaction ends.
     */
    public function lock($id)
    {
        return $this->row('SELECT * FROM customer_payments WHERE id = ? FOR UPDATE', array((int) $id));
    }

    public function insert(array $data)
    {
        return $this->insert_row('customer_payments', $data);
    }

    public function update($id, array $data)
    {
        return $this->update_rows('customer_payments', $data, array('id' => (int) $id));
    }

    /**
     * Server-side DataTables query.
     *
     * @param array $p search, from, to (Y-m-d), method, status,
     *                 order_col, order_dir, start, length
     */
    public function datatable(array $p)
    {
        $where = array('1 = 1');
        $binds = array();

        if (is_valid_date($p['from'])) {
            $where[] = 'p.payment_date >= ?';
            $binds[] = $p['from'] . ' 00:00:00';
        }
        if (is_valid_date($p['to'])) {
            $where[] = 'p.payment_date < ?';
            $binds[] = date('Y-m-d', strtotime($p['to'] . ' +1 day')) . ' 00:00:00';
        }
        if (in_array($p['method'], array('cash', 'bank', 'other'), TRUE)) {
            $where[] = 'p.method = ?';
            $binds[] = $p['method'];
        }
        if (in_array($p['status'], array('active', 'reversed'), TRUE)) {
            $where[] = 'p.status = ?';
            $binds[] = $p['status'];
        }
        $search = trim((string) $p['search']);
        if ($search !== '') {
            $like    = '%' . like_escape($search) . '%';
            $where[] = "(p.reference_no LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!'
                         OR c.customer_code LIKE ? ESCAPE '!' OR p.reference_text LIKE ? ESCAPE '!')";
            array_push($binds, $like, $like, $like, $like);
        }

        $where_sql = implode(' AND ', $where);
        $order_col = isset(self::SORTABLE[$p['order_col']]) ? self::SORTABLE[$p['order_col']] : 'p.id';
        $order_dir = $p['order_dir'] === 'asc' ? 'ASC' : 'DESC';
        $from_sql  = 'FROM customer_payments p JOIN customers c ON c.id = p.customer_id';

        $rows = $this->rows(
            "SELECT p.id, p.reference_no, p.payment_date, p.customer_id, p.amount, p.method,
                    p.reference_text, p.status, c.name AS customer_name
               $from_sql
              WHERE $where_sql
              ORDER BY $order_col $order_dir, p.id DESC
              LIMIT ? OFFSET ?",
            array_merge($binds, array(max(1, min(100, (int) $p['length'])), max(0, (int) $p['start'])))
        );

        $sums = $this->row(
            "SELECT COUNT(*) AS n,
                    COALESCE(SUM(CASE WHEN p.status = 'active' THEN p.amount END), 0) AS total
               $from_sql WHERE $where_sql",
            $binds
        );

        return array(
            'total'    => (int) $this->scalar('SELECT COUNT(*) FROM customer_payments', array(), 0),
            'filtered' => (int) $sums['n'],
            'sum'      => $sums['total'],
            'rows'     => $rows,
        );
    }
}
