<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Products, product categories and stock movements.
 * stock_qty is written only through Stock_service.
 */
class Product_model extends MY_Model
{
    /** DataTables column index => SQL column (only these can be sorted). */
    const SORTABLE = array(
        0 => 'p.name',
        1 => 'category_name',
        2 => 'p.unit',
        3 => 'p.selling_price',
        4 => 'p.stock_qty',
        5 => 'p.status',
    );

    /* ------------------------------------------------------------------
     * Products
     * ------------------------------------------------------------------ */

    public function find($id)
    {
        return $this->row(
            'SELECT p.*, c.name AS category_name
               FROM products p
               LEFT JOIN product_categories c ON c.id = p.category_id
              WHERE p.id = ?',
            array((int) $id)
        );
    }

    /**
     * Id of another product with this name (case-insensitive), or NULL.
     */
    public function id_by_name($name, $except_id = 0)
    {
        $id = $this->scalar('SELECT id FROM products WHERE name = ? AND id <> ?',
            array((string) $name, (int) $except_id));
        return $id === NULL ? NULL : (int) $id;
    }

    public function insert(array $data)
    {
        return $this->insert_row('products', $data);
    }

    public function update($id, array $data)
    {
        return $this->update_rows('products', $data, array('id' => (int) $id));
    }

    /**
     * Quick search of ACTIVE products by name (sale screen).
     * Names that start with $q are listed first.
     */
    /** Active products matching $q; an empty $q lists the first 50 by name. */
    public function lookup($q, $limit = 15)
    {
        $q = trim((string) $q);
        if ($q === '') {
            return $this->rows(
                "SELECT id, name, unit, selling_price, track_stock, stock_qty
                   FROM products WHERE status = 'active' ORDER BY name LIMIT 50"
            );
        }
        $esc = like_escape($q);
        return $this->rows(
            "SELECT id, name, unit, selling_price, track_stock, stock_qty
               FROM products
              WHERE status = 'active' AND name LIKE ? ESCAPE '!'
              ORDER BY (name LIKE ? ESCAPE '!') DESC, name
              LIMIT ?",
            array('%' . $esc . '%', $esc . '%', (int) $limit)
        );
    }

    /**
     * Lock the product row until the transaction ends.
     */
    public function lock_for_stock($id)
    {
        return $this->row(
            'SELECT id, name, unit, track_stock, stock_qty FROM products WHERE id = ? FOR UPDATE',
            array((int) $id)
        );
    }

    /**
     * Server-side DataTables query.
     *
     * @param array $p search, status, category_id, stock ('' | tracked | out),
     *                 order_col, order_dir, start, length
     */
    public function datatable(array $p)
    {
        $where = array('1 = 1');
        $binds = array();

        if (in_array($p['status'], array('active', 'inactive'), TRUE)) {
            $where[] = 'p.status = ?';
            $binds[] = $p['status'];
        }
        if ($p['category_id'] === 'none') {
            $where[] = 'p.category_id IS NULL';
        } elseif (ctype_digit((string) $p['category_id'])) {
            $where[] = 'p.category_id = ?';
            $binds[] = (int) $p['category_id'];
        }
        if ($p['stock'] === 'tracked') {
            $where[] = 'p.track_stock = 1';
        } elseif ($p['stock'] === 'out') {
            $where[] = 'p.track_stock = 1 AND p.stock_qty <= 0';
        }

        $search = trim((string) $p['search']);
        if ($search !== '') {
            $where[] = "p.name LIKE ? ESCAPE '!'";
            $binds[] = '%' . like_escape($search) . '%';
        }

        $where_sql = implode(' AND ', $where);
        $order_col = isset(self::SORTABLE[$p['order_col']]) ? self::SORTABLE[$p['order_col']] : 'p.name';
        $order_dir = $p['order_dir'] === 'desc' ? 'DESC' : 'ASC';

        $rows = $this->rows(
            "SELECT p.id, p.name, p.unit, p.purchase_price, p.selling_price, p.track_stock,
                    p.stock_qty, p.status, c.name AS category_name
               FROM products p
               LEFT JOIN product_categories c ON c.id = p.category_id
              WHERE $where_sql
              ORDER BY $order_col $order_dir, p.id ASC
              LIMIT ? OFFSET ?",
            array_merge($binds, array(max(1, min(100, (int) $p['length'])), max(0, (int) $p['start'])))
        );

        return array(
            'total'    => (int) $this->scalar('SELECT COUNT(*) FROM products', array(), 0),
            'filtered' => (int) $this->scalar("SELECT COUNT(*) FROM products p WHERE $where_sql", $binds, 0),
            'rows'     => $rows,
        );
    }

    /* ------------------------------------------------------------------
     * Stock movements
     * ------------------------------------------------------------------ */

    public function insert_movement(array $data)
    {
        return $this->insert_row('stock_movements', $data);
    }

    public function movements($product_id, $limit = 50)
    {
        return $this->rows(
            'SELECT m.movement_date, m.qty_change, m.reason, m.source_type, m.source_id, m.notes,
                    u.name AS created_by_name
               FROM stock_movements m
               JOIN users u ON u.id = m.created_by
              WHERE m.product_id = ?
              ORDER BY m.movement_date DESC, m.id DESC
              LIMIT ?',
            array((int) $product_id, (int) $limit)
        );
    }

    /* ------------------------------------------------------------------
     * Categories
     * ------------------------------------------------------------------ */

    public function categories($only_active = FALSE)
    {
        return $this->rows(
            'SELECT c.id, c.name, c.status, COUNT(p.id) AS product_count
               FROM product_categories c
               LEFT JOIN products p ON p.category_id = c.id
              ' . ($only_active ? "WHERE c.status = 'active'" : '') . '
              GROUP BY c.id, c.name, c.status
              ORDER BY c.name'
        );
    }

    public function find_category($id)
    {
        return $this->row('SELECT * FROM product_categories WHERE id = ?', array((int) $id));
    }

    public function category_id_by_name($name, $except_id = 0)
    {
        $id = $this->scalar('SELECT id FROM product_categories WHERE name = ? AND id <> ?',
            array((string) $name, (int) $except_id));
        return $id === NULL ? NULL : (int) $id;
    }

    public function insert_category(array $data)
    {
        return $this->insert_row('product_categories', $data);
    }

    public function update_category($id, array $data)
    {
        return $this->update_rows('product_categories', $data, array('id' => (int) $id));
    }
}
