<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Read-only dashboard figures. Voided sales and reversed payments are excluded.
 */
class Dashboard_model extends MY_Model
{
    public function summary()
    {
        list($from, $to) = $this->today_range();

        $sales = $this->row(
            "SELECT COALESCE(SUM(total_amount), 0)    AS total_sales,
                    COALESCE(SUM(amount_received), 0) AS cash_received,
                    COALESCE(SUM(amount_due), 0)      AS credit_given,
                    COUNT(*)                          AS sale_count
               FROM sales
              WHERE status = 'completed' AND sale_date >= ? AND sale_date < ?",
            array($from, $to)
        );

        $balances = $this->row(
            "SELECT COALESCE(SUM(current_balance), 0) AS total_outstanding,
                    COUNT(*)                          AS customers_with_balance
               FROM customers
              WHERE current_balance > 0"
        );

        return array(
            'total_customers'        => (int) $this->scalar('SELECT COUNT(*) FROM customers', array(), 0),
            'total_products'         => (int) $this->scalar("SELECT COUNT(*) FROM products WHERE status = 'active'", array(), 0),
            'today_sales'            => $sales['total_sales'],
            'today_cash'             => $sales['cash_received'],
            'today_credit'           => $sales['credit_given'],
            'today_sale_count'       => (int) $sales['sale_count'],
            'today_payments'         => $this->scalar(
                "SELECT COALESCE(SUM(amount), 0) FROM customer_payments
                  WHERE status = 'active' AND payment_date >= ? AND payment_date < ?",
                array($from, $to), '0.00'
            ),
            'total_outstanding'      => $balances['total_outstanding'],
            'customers_with_balance' => (int) $balances['customers_with_balance'],
        );
    }

    public function recent_sales($limit = 8)
    {
        return $this->rows(
            "SELECT s.id, s.reference_no, s.sale_date, s.total_amount, s.amount_due,
                    s.payment_status, s.status, c.name AS customer_name
               FROM sales s
               LEFT JOIN customers c ON c.id = s.customer_id
              ORDER BY s.id DESC
              LIMIT ?",
            array((int) $limit)
        );
    }

    public function recent_payments($limit = 8)
    {
        return $this->rows(
            "SELECT p.id, p.reference_no, p.payment_date, p.amount, p.method, p.status,
                    c.id AS customer_id, c.name AS customer_name
               FROM customer_payments p
               JOIN customers c ON c.id = p.customer_id
              ORDER BY p.id DESC
              LIMIT ?",
            array((int) $limit)
        );
    }

    public function top_outstanding($limit = 8)
    {
        return $this->rows(
            "SELECT id, customer_code, name, mobile, current_balance
               FROM customers
              WHERE current_balance > 0
              ORDER BY current_balance DESC
              LIMIT ?",
            array((int) $limit)
        );
    }

    private function today_range()
    {
        return array(date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+1 day')));
    }
}
