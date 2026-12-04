<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sales extends Auth_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Sale_model');
    }

    /** Sales list page (rows are loaded by datatable()). */
    public function index()
    {
        $this->require_permission('sales.view');
        $this->render('sales/index', array(
            'page_scripts' => array('js/pages/sales.js'),
        ), 'Sales');
    }

    /** GET JSON for the server-side DataTable. */
    public function datatable()
    {
        $this->require_permission('sales.view');

        $order  = $this->input->get('order');
        $search = $this->input->get('search');
        $result = $this->Sale_model->datatable(array(
            'search'         => is_array($search) && isset($search['value']) ? (string) $search['value'] : '',
            'from'           => (string) $this->input->get('from'),
            'to'             => (string) $this->input->get('to'),
            'status'         => (string) $this->input->get('status'),
            'payment_status' => (string) $this->input->get('payment_status'),
            'order_col'      => isset($order[0]['column']) ? (int) $order[0]['column'] : 0,
            'order_dir'      => isset($order[0]['dir']) ? (string) $order[0]['dir'] : 'desc',
            'start'          => (int) $this->input->get('start'),
            'length'         => (int) $this->input->get('length'),
        ));

        $rows = array();
        foreach ($result['rows'] as $r) {
            $rows[] = array(
                'id'             => (int) $r['id'],
                'reference_no'   => $r['reference_no'],
                'sale_date'      => format_datetime($r['sale_date']),
                'customer_id'    => $r['customer_id'] === NULL ? NULL : (int) $r['customer_id'],
                'customer_name'  => $r['customer_name'],
                'total'          => format_money($r['total_amount']),
                'received'       => format_money($r['amount_received']),
                'due'            => format_money($r['amount_due']),
                'has_due'        => money_to_paisa($r['amount_due']) > 0,
                'payment_status' => $r['payment_status'],
                'status'         => $r['status'],
            );
        }

        $this->json(array(
            'draw'            => (int) $this->input->get('draw'),
            'recordsTotal'    => $result['total'],
            'recordsFiltered' => $result['filtered'],
            'data'            => $rows,
            'sums'            => array(
                'total'    => format_money($result['sums']['total']),
                'received' => format_money($result['sums']['received']),
                'due'      => format_money($result['sums']['due']),
            ),
        ));
    }

    /** New sale screen. */
    public function create()
    {
        $this->require_permission('sales.create');
        $this->render('sales/create', array(
            'request_token' => request_token(),
            'page_scripts'  => array('js/pages/sales.js'),
        ), 'New Sale');
    }

    /** POST JSON: save a sale. */
    public function store()
    {
        $this->require_post();
        $this->require_permission('sales.create');
        $this->load->library('Sale_service');

        try {
            $id = $this->sale_service->create($this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $data = array('redirect' => site_url('sales/view/' . $id));

        // "Save & WhatsApp": the sale is already committed; a WhatsApp problem
        // is reported but never undoes the sale.
        if ($this->input->post('send_whatsapp') === '1') {
            $data['whatsapp'] = $this->prepare_whatsapp($id);
        }

        $this->session->set_flashdata('success', 'Sale saved.');
        $this->json_success('Sale saved.', $data);
    }

    /**
     * @return array urls (web/app/wame) or error (message for the shopkeeper)
     */
    private function prepare_whatsapp($sale_id)
    {
        if ( ! whatsapp_allowed()) {
            return array('error' => 'WhatsApp messages are turned off or not allowed for your account.');
        }
        $this->load->library('Whatsapp_service');
        try {
            $msg    = $this->whatsapp_service->compose('sale', $sale_id);
            $result = $this->whatsapp_service->log('sale', $sale_id, $msg['message'], $this->user['id']);
        } catch (App_exception $e) {
            return array('error' => $e->getMessage());
        } catch (Exception $e) {
            log_message('error', 'WhatsApp after sale ' . $sale_id . ': ' . $e->getMessage());
            return array('error' => 'The sale was saved, but the WhatsApp message could not be prepared.');
        }
        return array('urls' => $result['urls']);
    }

    /** Receipt / sale details (printable). */
    public function view($id = 0)
    {
        $this->require_permission('sales.view');
        $sale = ctype_digit((string) $id) ? $this->Sale_model->find((int) $id) : NULL;
        if ( ! $sale) {
            show_404();
        }
        $this->render('sales/view', array(
            'sale'         => $sale,
            'items'        => $this->Sale_model->items($sale['id']),
            'page_scripts' => array('js/pages/sales.js'),
        ), 'Sale ' . $sale['reference_no']);
    }

    /** POST JSON: void a sale (reverses ledger and stock). */
    public function void($id = 0)
    {
        $this->require_post();
        $this->require_permission('sales.void');
        $this->load->library('Sale_service');

        try {
            $this->sale_service->void((int) $id, $this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success('Sale voided.');
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
    }
}
