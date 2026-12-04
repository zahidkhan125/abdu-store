<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Reports (admin). Each report prints, and downloads as CSV with ?export=csv.
 */
class Reports extends Auth_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->require_permission('reports.view');
        $this->load->model('Report_model');
    }

    public function index()
    {
        $this->render('reports/index', array(), 'Reports');
    }

    /** Sales, udhar and collections per day. */
    public function daily()
    {
        list($from, $to) = $this->period();
        $days   = $this->Report_model->daily($from, $to);
        $keys   = array('sales_total', 'discount', 'received', 'udhar', 'payments');
        $totals = array_fill_keys($keys, 0) + array('sale_count' => 0, 'payment_count' => 0, 'cash_in' => 0);

        foreach ($days as $d => $r) {
            foreach ($keys as $k) {
                $totals[$k] += money_to_paisa($r[$k]);
            }
            $totals['sale_count']    += $r['sale_count'];
            $totals['payment_count'] += $r['payment_count'];
            $days[$d]['cash_in'] = money_to_paisa($r['received']) + money_to_paisa($r['payments']);
            $totals['cash_in']  += $days[$d]['cash_in'];
        }

        if ($this->wants_csv()) {
            $rows = array();
            foreach ($days as $d => $r) {
                $rows[] = array($d, $r['sale_count'], $r['sales_total'], $r['discount'], $r['received'], $r['udhar'],
                                $r['payments'], paisa_to_decimal($r['cash_in']));
            }
            $rows[] = array('Total', $totals['sale_count'], paisa_to_decimal($totals['sales_total']), paisa_to_decimal($totals['discount']),
                            paisa_to_decimal($totals['received']), paisa_to_decimal($totals['udhar']),
                            paisa_to_decimal($totals['payments']), paisa_to_decimal($totals['cash_in']));
            $this->send_csv('daily-sales-' . $from . '-to-' . $to,
                array('Date', 'Sales', 'Sales total', 'Discount', 'Cash at sale', 'Udhar given', 'Payments received', 'Cash in'), $rows);
            return;
        }

        $this->render('reports/daily', array(
            'from' => $from, 'to' => $to, 'days' => $days, 'totals' => $totals,
        ), 'Daily Sales & Collections');
    }

    /** Quantity sold, sales and profit per product. */
    public function products()
    {
        list($from, $to) = $this->period();
        $rows   = $this->Report_model->product_sales($from, $to);
        $totals = array('sales_total' => 0, 'sales_known_cost' => 0, 'cost_total' => 0, 'sales_unknown_cost' => 0);
        foreach ($rows as $i => $r) {
            foreach ($totals as $k => $v) {
                $totals[$k] += money_to_paisa($r[$k]);
            }
            $rows[$i]['profit'] = money_to_paisa($r['sales_known_cost']) - money_to_paisa($r['cost_total']);
            // FALSE when no line of this product had a purchase price at the time of sale.
            $rows[$i]['has_cost'] = money_to_paisa($r['sales_unknown_cost']) < money_to_paisa($r['sales_total'])
                || money_to_paisa($r['sales_total']) === 0;
        }
        $totals['profit']   = $totals['sales_known_cost'] - $totals['cost_total'];
        $totals['discount'] = money_to_paisa($this->Report_model->discount_total($from, $to));

        if ($this->wants_csv()) {
            $out = array();
            foreach ($rows as $r) {
                $known = $r['has_cost'];
                $out[] = array($r['product_name'], (string) $r['category_name'], format_qty($r['qty']), $r['unit'], $r['sales_total'],
                               $known ? $r['cost_total'] : '', $known ? paisa_to_decimal($r['profit']) : '', $r['sales_unknown_cost']);
            }
            $out[] = array('Total', '', '', '', paisa_to_decimal($totals['sales_total']), paisa_to_decimal($totals['cost_total']),
                           paisa_to_decimal($totals['profit']), paisa_to_decimal($totals['sales_unknown_cost']));
            $out[] = array('Less discounts', '', '', '', '', '', paisa_to_decimal(-$totals['discount']), '');
            $out[] = array('Profit after discounts', '', '', '', '', '', paisa_to_decimal($totals['profit'] - $totals['discount']), '');
            $this->send_csv('product-sales-' . $from . '-to-' . $to,
                array('Product', 'Category', 'Qty sold', 'Unit', 'Sales', 'Cost', 'Profit', 'Sales without cost'), $out);
            return;
        }

        $this->render('reports/products', array(
            'from' => $from, 'to' => $to, 'rows' => $rows, 'totals' => $totals,
        ), 'Product Sales & Profit');
    }

    /** Customers who owe money (udhar), as of now. */
    public function outstanding()
    {
        $rows  = $this->Report_model->outstanding();
        $total = 0;
        foreach ($rows as $r) {
            $total += money_to_paisa($r['current_balance']);
        }

        if ($this->wants_csv()) {
            $out = array();
            foreach ($rows as $r) {
                $out[] = array($r['customer_code'], $r['name'], format_pk_mobile($r['mobile']), $r['status'], $r['current_balance'],
                               $r['last_sale_at'] ? substr($r['last_sale_at'], 0, 10) : '',
                               $r['last_payment_at'] ? substr($r['last_payment_at'], 0, 10) : '');
            }
            $out[] = array('Total', '', '', '', paisa_to_decimal($total), '', '');
            $this->send_csv('outstanding-' . date('Y-m-d'),
                array('Code', 'Customer', 'Mobile', 'Status', 'Balance due', 'Last sale', 'Last payment'), $out);
            return;
        }

        $this->render('reports/outstanding', array(
            'rows' => $rows, 'total' => $total,
            'advance' => money_to_paisa($this->Report_model->advance_total()),
        ), 'Outstanding Udhar');
    }

    /** Stock in hand for stock-tracked products. */
    public function stock()
    {
        $filter = (string) $this->input->get('filter');
        if ( ! in_array($filter, array('', 'low', 'out'), TRUE)) {
            $filter = '';
        }
        $low   = setting('low_stock_level', '5');
        $rows  = $this->Report_model->stock($filter, $low);
        $value = 0;
        $unvalued = 0;
        foreach ($rows as $r) {
            if ($r['stock_value'] !== NULL) {
                $value += money_to_paisa($r['stock_value']);
            } elseif ((float) $r['stock_qty'] > 0) {
                $unvalued++;
            }
        }

        if ($this->wants_csv()) {
            $out = array();
            foreach ($rows as $r) {
                $out[] = array($r['name'], (string) $r['category_name'], format_qty($r['stock_qty']), $r['unit'],
                               (string) $r['purchase_price'], (string) $r['selling_price'], (string) $r['stock_value']);
            }
            $out[] = array('Total', '', '', '', '', '', paisa_to_decimal($value));
            $this->send_csv('stock-' . date('Y-m-d') . ($filter ? '-' . $filter : ''),
                array('Product', 'Category', 'In stock', 'Unit', 'Purchase price', 'Selling price', 'Stock value'), $out);
            return;
        }

        $this->render('reports/stock', array(
            'rows' => $rows, 'filter' => $filter, 'low' => $low, 'value' => $value, 'unvalued' => $unvalued,
        ), 'Stock Report');
    }

    /**
     * ?from=&to= (Y-m-d). Defaults to this month so far. Swapped if reversed.
     *
     * @return array [from, to]
     */
    private function period()
    {
        $from = (string) $this->input->get('from');
        $to   = (string) $this->input->get('to');
        if ( ! is_valid_date($from)) {
            $from = date('Y-m-01');
        }
        if ( ! is_valid_date($to)) {
            $to = date('Y-m-d');
        }
        if ($from > $to) {
            list($from, $to) = array($to, $from);
        }
        return array($from, $to);
    }

    private function wants_csv()
    {
        return $this->input->get('export') === 'csv';
    }

    /**
     * Download as CSV (UTF-8 with BOM so Excel shows Urdu names correctly).
     */
    private function send_csv($name, array $header, array $rows)
    {
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, $header);
        foreach ($rows as $row) {
            // A leading = + - @ would make Excel run the cell as a formula.
            foreach ($row as $i => $cell) {
                $cell = (string) $cell;
                if ($cell !== '' && strpos('=+-@', $cell[0]) !== FALSE && ! is_numeric($cell)) {
                    $row[$i] = "'" . $cell;
                }
            }
            fputcsv($fh, $row);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        $this->output
            ->set_content_type('text/csv', 'utf-8')
            ->set_header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9._-]/i', '', $name) . '.csv"')
            ->set_header('Cache-Control: no-store')
            ->set_output($csv);
    }
}
