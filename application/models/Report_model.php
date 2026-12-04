<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Read-only report queries. Voided sales and reversed payments are excluded.
 * Dates are Y-m-d (inclusive); amounts come back as DECIMAL strings.
 */
class Report_model extends MY_Model
{
    /**
     * One row per day that had a sale or a payment.
     *
     * @return array date => sale_count, sales_total, discount, received, udhar, payments
     */
    public function daily($from, $to)
    {
        list($start, $end) = $this->range($from, $to);
        $days = array();
        $blank = array('sale_count' => 0, 'sales_total' => '0.00', 'discount' => '0.00',
                       'received' => '0.00', 'udhar' => '0.00', 'payments' => '0.00', 'payment_count' => 0);

        $sales = $this->rows(
            "SELECT DATE(sale_date) AS d, COUNT(*) AS sale_count, SUM(total_amount) AS sales_total,
                    SUM(discount) AS discount, SUM(amount_received) AS received, SUM(amount_due) AS udhar
               FROM sales
              WHERE status = 'completed' AND sale_date >= ? AND sale_date < ?
              GROUP BY DATE(sale_date)",
            array($start, $end)
        );
        foreach ($sales as $r) {
            $days[$r['d']] = array_merge($blank, array(
                'sale_count'  => (int) $r['sale_count'],
                'sales_total' => $r['sales_total'],
                'discount'    => $r['discount'],
                'received'    => $r['received'],
                'udhar'       => $r['udhar'],
            ));
        }

        $payments = $this->rows(
            "SELECT DATE(payment_date) AS d, COUNT(*) AS payment_count, SUM(amount) AS payments
               FROM customer_payments
              WHERE status = 'active' AND payment_date >= ? AND payment_date < ?
              GROUP BY DATE(payment_date)",
            array($start, $end)
        );
        foreach ($payments as $r) {
            if ( ! isset($days[$r['d']])) {
                $days[$r['d']] = $blank;
            }
            $days[$r['d']]['payments']      = $r['payments'];
            $days[$r['d']]['payment_count'] = (int) $r['payment_count'];
        }

        krsort($days);
        return $days;
    }

    /**
     * Quantity, sales and profit per product.
     * Profit is counted only on lines whose cost (purchase price) was known
     * at the time of sale; sales_unknown_cost is the rest.
     */
    public function product_sales($from, $to)
    {
        list($start, $end) = $this->range($from, $to);
        return $this->rows(
            "SELECT si.product_id, MAX(si.product_id IS NULL) AS is_custom,
                    COALESCE(p.name, MAX(si.product_name)) AS product_name,
                    COALESCE(p.unit, MAX(si.unit))         AS unit,
                    c.name                                AS category_name,
                    SUM(si.qty)                           AS qty,
                    SUM(si.line_total)                    AS sales_total,
                    SUM(CASE WHEN si.cost_price IS NOT NULL THEN si.line_total ELSE 0 END)         AS sales_known_cost,
                    ROUND(SUM(CASE WHEN si.cost_price IS NOT NULL THEN si.qty * si.cost_price ELSE 0 END), 2) AS cost_total,
                    SUM(CASE WHEN si.cost_price IS NULL THEN si.line_total ELSE 0 END)             AS sales_unknown_cost,
                    COUNT(DISTINCT si.sale_id)            AS sale_count
               FROM sale_items si
               JOIN sales s              ON s.id = si.sale_id
               LEFT JOIN products p      ON p.id = si.product_id
               LEFT JOIN product_categories c ON c.id = p.category_id
              WHERE s.status = 'completed' AND s.sale_date >= ? AND s.sale_date < ?
              GROUP BY si.product_id, CASE WHEN si.product_id IS NULL THEN si.product_name END
              ORDER BY sales_total DESC, product_name ASC",
            array($start, $end)
        );
    }

    /** Total discount given on completed sales in the period. */
    public function discount_total($from, $to)
    {
        list($start, $end) = $this->range($from, $to);
        return $this->scalar(
            "SELECT COALESCE(SUM(discount), 0) FROM sales
              WHERE status = 'completed' AND sale_date >= ? AND sale_date < ?",
            array($start, $end), '0.00'
        );
    }

    /**
     * Customers who owe money (balance > 0), with their last sale and payment.
     */
    public function outstanding()
    {
        return $this->rows(
            "SELECT c.id, c.customer_code, c.name, c.mobile, c.status, c.current_balance,
                    (SELECT MAX(s.sale_date) FROM sales s
                      WHERE s.customer_id = c.id AND s.status = 'completed')      AS last_sale_at,
                    (SELECT MAX(p.payment_date) FROM customer_payments p
                      WHERE p.customer_id = c.id AND p.status = 'active')         AS last_payment_at
               FROM customers c
              WHERE c.current_balance > 0
              ORDER BY c.current_balance DESC, c.name ASC"
        );
    }

    /** Customers who paid in advance (balance < 0): money the store holds. */
    public function advance_total()
    {
        return $this->scalar('SELECT COALESCE(SUM(-current_balance), 0) FROM customers WHERE current_balance < 0', array(), '0.00');
    }

    /**
     * Stock-tracked active products.
     *
     * @param string $filter '' (all) | low | out
     */
    public function stock($filter, $low_level)
    {
        $where = "p.track_stock = 1 AND p.status = 'active'";
        $binds = array();
        if ($filter === 'out') {
            $where .= ' AND p.stock_qty <= 0';
        } elseif ($filter === 'low') {
            $where .= ' AND p.stock_qty <= ?';
            $binds[] = $low_level;
        }
        return $this->rows(
            "SELECT p.id, p.name, p.unit, p.stock_qty, p.purchase_price, p.selling_price, c.name AS category_name,
                    CASE WHEN p.stock_qty > 0 AND p.purchase_price IS NOT NULL
                         THEN ROUND(p.stock_qty * p.purchase_price, 2) END AS stock_value
               FROM products p
               LEFT JOIN product_categories c ON c.id = p.category_id
              WHERE $where
              ORDER BY p.stock_qty ASC, p.name ASC",
            $binds
        );
    }

    /** [start datetime, end datetime) for inclusive Y-m-d dates. */
    private function range($from, $to)
    {
        return array($from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00');
    }
}
