<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Payments extends Auth_Controller
{
    const METHODS = array('cash' => 'Cash', 'bank' => 'Bank / mobile wallet', 'other' => 'Other');

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Payment_model');
    }

    /** Payments list page (rows are loaded by datatable()). */
    public function index()
    {
        $this->require_permission('payments.view');
        $this->render('payments/index', array(
            'methods'      => self::METHODS,
            'page_scripts' => array('js/pages/payments.js'),
        ), 'Payments');
    }

    /** GET JSON for the server-side DataTable. */
    public function datatable()
    {
        $this->require_permission('payments.view');

        $order  = $this->input->get('order');
        $search = $this->input->get('search');
        $result = $this->Payment_model->datatable(array(
            'search'    => is_array($search) && isset($search['value']) ? (string) $search['value'] : '',
            'from'      => (string) $this->input->get('from'),
            'to'        => (string) $this->input->get('to'),
            'method'    => (string) $this->input->get('method'),
            'status'    => (string) $this->input->get('status'),
            'order_col' => isset($order[0]['column']) ? (int) $order[0]['column'] : 0,
            'order_dir' => isset($order[0]['dir']) ? (string) $order[0]['dir'] : 'desc',
            'start'     => (int) $this->input->get('start'),
            'length'    => (int) $this->input->get('length'),
        ));

        $rows = array();
        foreach ($result['rows'] as $r) {
            $rows[] = array(
                'id'             => (int) $r['id'],
                'reference_no'   => $r['reference_no'],
                'payment_date'   => format_datetime($r['payment_date']),
                'customer_id'    => (int) $r['customer_id'],
                'customer_name'  => $r['customer_name'],
                'amount'         => format_money($r['amount']),
                'method'         => isset(self::METHODS[$r['method']]) ? self::METHODS[$r['method']] : $r['method'],
                'reference_text' => (string) $r['reference_text'],
                'status'         => $r['status'],
            );
        }

        $this->json(array(
            'draw'            => (int) $this->input->get('draw'),
            'recordsTotal'    => $result['total'],
            'recordsFiltered' => $result['filtered'],
            'data'            => $rows,
            'sum'             => format_money($result['sum']),
        ));
    }

    /** Record payment screen. ?customer_id= pre-selects a customer. */
    public function create()
    {
        $this->require_permission('payments.create');
        $this->load->model('Customer_model');

        $customer = NULL;
        $cid      = (string) $this->input->get('customer_id');
        if (ctype_digit($cid)) {
            $customer = $this->Customer_model->find((int) $cid);
        }

        $this->render('payments/create', array(
            'customer'      => $customer,
            'methods'       => self::METHODS,
            'request_token' => request_token(),
            'page_scripts'  => array('js/pages/payments.js'),
        ), 'Receive Payment');
    }

    /** POST JSON: save a payment. */
    public function store()
    {
        $this->require_post();
        $this->require_permission('payments.create');
        $this->load->library('Payment_service');

        try {
            $id = $this->payment_service->create($this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Payment saved.');
        $this->json_success('Payment saved.', array('redirect' => site_url('payments/view/' . $id)));
    }

    /** Payment receipt (printable). */
    public function view($id = 0)
    {
        $this->require_permission('payments.view');
        $payment = ctype_digit((string) $id) ? $this->Payment_model->find((int) $id) : NULL;
        if ( ! $payment) {
            show_404();
        }
        $this->render('payments/view', array(
            'payment'      => $payment,
            'methods'      => self::METHODS,
            'page_scripts' => array('js/pages/payments.js'),
        ), 'Payment ' . $payment['reference_no']);
    }

    /** POST JSON: reverse a payment entered by mistake. */
    public function reverse($id = 0)
    {
        $this->require_post();
        $this->require_permission('payments.reverse');
        $this->load->library('Payment_service');

        try {
            $this->payment_service->reverse((int) $id, $this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success('Payment reversed.');
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
    }
}
