<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sales and sale items. Written only through Sale_service.
 */
class Sale_model extends MY_Model
{
    /** DataTables column index => SQL column (only these can be sorted). */
    const SORTABLE = array(
        0 => 's.id',
        1 => 's.sale_date',
        2 => 'customer_name',
        3 => 's.total_amount',
        4 => 's.amount_received',
        5 => 's.amount_due',
    );

    public function find($id)
    {
        return $this->row(
            'SELECT s.*, c.name AS customer_name, c.customer_code, c.mobile AS customer_mobile,
                    u.name AS created_by_name, v.name AS voided_by_name
               FROM sales s
               LEFT JOIN customers c ON c.id = s.customer_id
               JOIN users u ON u.id = s.created_by
               LEFT JOIN users v ON v.id = s.voided_by
              WHERE s.id = ?',
            array((int) $id)
        );
    }

    public function id_by_token($token)
    {
        $id = $this->scalar('SELECT id FROM sales WHERE request_token = ?', array((string) $token));
        return $id === NULL ? NULL : (int) $id;
    }

    /**
     * Lock the sale row until the transaction ends.
     */
    public function lock($id)
    {
        return $this->row('SELECT * FROM sales WHERE id = ? FOR UPDATE', array((int) $id));
    }

    public function items($sale_id)
    {
        return $this->rows(
            'SELECT id, product_id, product_name, unit, qty, list_price, unit_price, line_total, price_overridden
               FROM sale_items WHERE sale_id = ? ORDER BY id',
            array((int) $sale_id)
        );
    }

    public function insert(array $data)
    {
        return $this->insert_row('sales', $data);
    }

    public function insert_item(array $data)
    {
        return $this->insert_row('sale_items', $data);
    }

    public function update($id, array $data)
    {
        return $this->update_rows('sales', $data, array('id' => (int) $id));
    }

    /**
     * Active products by id, keyed by id (for validating sale lines).
     */
    public function products_by_ids(array $ids)
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ( ! $ids) {
            return array();
        }
        $rows = $this->rows(
            'SELECT id, name, unit, selling_price, purchase_price, status FROM products
              WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            $ids
        );
        $out = array();
        foreach ($rows as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

    /**
     * Server-side DataTables query.
     *
     * @param array $p search, from, to (Y-m-d), status, payment_status,
     *                 customer_id, order_col, order_dir, start, length
     */
    public function datatable(array $p)
    {
        $where = array('1 = 1');
        $binds = array();

        if (is_valid_date($p['from'])) {
            $where[] = 's.sale_date >= ?';
            $binds[] = $p['from'] . ' 00:00:00';
        }
        if (is_valid_date($p['to'])) {
            $where[] = 's.sale_date < ?';
            $binds[] = date('Y-m-d', strtotime($p['to'] . ' +1 day')) . ' 00:00:00';
        }
        if (in_array($p['status'], array('completed', 'void'), TRUE)) {
            $where[] = 's.status = ?';
            $binds[] = $p['status'];
        }
        if (in_array($p['payment_status'], array('paid', 'partial', 'credit'), TRUE)) {
            $where[] = 's.payment_status = ?';
            $binds[] = $p['payment_status'];
        }
        $search = trim((string) $p['search']);
        if ($search !== '') {
            $like    = '%' . like_escape($search) . '%';
            $where[] = "(s.reference_no LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!' OR c.customer_code LIKE ? ESCAPE '!')";
            array_push($binds, $like, $like, $like);
        }

        $where_sql = implode(' AND ', $where);
        $order_col = isset(self::SORTABLE[$p['order_col']]) ? self::SORTABLE[$p['order_col']] : 's.id';
        $order_dir = $p['order_dir'] === 'asc' ? 'ASC' : 'DESC';
        $from_sql  = 'FROM sales s LEFT JOIN customers c ON c.id = s.customer_id';

        $rows = $this->rows(
            "SELECT s.id, s.reference_no, s.sale_date, s.customer_id, s.total_amount, s.amount_received,
                    s.amount_due, s.payment_status, s.status, c.name AS customer_name
               $from_sql
              WHERE $where_sql
              ORDER BY $order_col $order_dir, s.id DESC
              LIMIT ? OFFSET ?",
            array_merge($binds, array(max(1, min(100, (int) $p['length'])), max(0, (int) $p['start'])))
        );

        $totals = $this->row(
            "SELECT COUNT(*) AS n,
                    COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.total_amount END), 0)    AS total,
                    COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.amount_received END), 0) AS received,
                    COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.amount_due END), 0)      AS due
               $from_sql WHERE $where_sql",
            $binds
        );

        return array(
            'total'    => (int) $this->scalar('SELECT COUNT(*) FROM sales', array(), 0),
            'filtered' => (int) $totals['n'],
            'sums'     => $totals,
            'rows'     => $rows,
        );
    }
}
