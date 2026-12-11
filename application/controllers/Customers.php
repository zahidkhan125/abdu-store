<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Customers extends Auth_Controller
{
    /** Ledger rows shown on the profile (the statement shows all). */
    const PROFILE_LEDGER_ROWS = 50;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Customer_model');
    }

    /** Customer list page (rows are loaded by datatable()). */
    public function index()
    {
        $this->require_permission('customers.view');
        $this->render('customers/index', array(
            'page_scripts' => array('js/pages/customers.js'),
        ), 'Customers');
    }

    /** GET JSON for the server-side DataTable. */
    public function datatable()
    {
        $this->require_permission('customers.view');

        $order  = $this->input->get('order');
        $search = $this->input->get('search');
        $result = $this->Customer_model->datatable(array(
            'search'       => is_array($search) && isset($search['value']) ? (string) $search['value'] : '',
            'status'       => (string) $this->input->get('status'),
            'with_balance' => $this->input->get('with_balance') === '1',
            'order_col'    => isset($order[0]['column']) ? (int) $order[0]['column'] : 1,
            'order_dir'    => isset($order[0]['dir']) ? (string) $order[0]['dir'] : 'asc',
            'start'        => (int) $this->input->get('start'),
            'length'       => (int) $this->input->get('length'),
        ));

        $rows = array();
        foreach ($result['rows'] as $r) {
            $rows[] = array(
                'id'                => (int) $r['id'],
                'customer_code'     => $r['customer_code'],
                'name'              => $r['name'],
                'mobile'            => format_pk_mobile($r['mobile']),
                'address'           => (string) $r['address'],
                'current_balance'   => $r['current_balance'],
                'balance_formatted' => format_money($r['current_balance']),
                'status'            => $r['status'],
                'registered_at'     => format_date($r['registered_at']),
            );
        }

        $this->json(array(
            'draw'            => (int) $this->input->get('draw'),
            'recordsTotal'    => $result['total'],
            'recordsFiltered' => $result['filtered'],
            'data'            => $rows,
        ));
    }

    /** GET JSON: customers matching ?q= (active only; ?all=1 adds inactive). */
    public function lookup()
    {
        $this->require_permission('customers.view');
        $out = array();
        foreach ($this->Customer_model->lookup($this->input->get('q'), $this->input->get('all') === '1') as $r) {
            $out[] = array(
                'id'                => (int) $r['id'],
                'customer_code'     => $r['customer_code'],
                'name'              => $r['name'],
                'mobile'            => format_pk_mobile($r['mobile']),
                'current_balance'   => $r['current_balance'],
                'balance_formatted' => format_money($r['current_balance']),
                'status'            => $r['status'],
            );
        }
        $this->json_success('', $out);
    }

    public function create()
    {
        $this->require_permission('customers.create');
        $this->render('customers/form', array(
            'customer'     => NULL,
            'page_scripts' => array('js/pages/customers.js'),
        ), 'Add Customer');
    }

    /** POST JSON: save a new customer. */
    public function store()
    {
        $this->require_post();
        $this->require_permission('customers.create');
        $this->load->library('Customer_service');

        try {
            $id = $this->customer_service->create($this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Customer saved.');
        $this->json_success('Customer saved.', array('redirect' => site_url('customers/view/' . $id)));
    }

    public function edit($id = 0)
    {
        $this->require_permission('customers.edit');
        $customer = $this->find_or_404($id);
        $this->render('customers/form', array(
            'customer'     => $customer,
            'page_scripts' => array('js/pages/customers.js'),
        ), 'Edit Customer');
    }

    /** POST JSON: save changes to contact details. */
    public function update($id = 0)
    {
        $this->require_post();
        $this->require_permission('customers.edit');
        $this->load->library('Customer_service');

        try {
            $this->customer_service->update((int) $id, $this->input->post());
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Customer updated.');
        $this->json_success('Customer updated.', array('redirect' => site_url('customers/view/' . (int) $id)));
    }

    /** POST JSON: activate / deactivate. */
    public function toggle_status($id = 0)
    {
        $this->require_post();
        $this->require_permission('customers.edit');
        $this->load->library('Customer_service');

        try {
            $status = $this->customer_service->toggle_status((int) $id);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success($status === 'active' ? 'Customer activated.' : 'Customer deactivated.',
            array('status' => $status));
    }

    /** Customer profile with ledger. */
    public function view($id = 0)
    {
        $this->require_permission('customers.view');
        $customer = $this->find_or_404($id);

        $data = array(
            'customer'      => $customer,
            'entries'       => array(),
            'hidden_count'  => 0,
            'balance_check' => NULL,
            'request_token'   => request_token(),
            'whatsapp_recent' => array(),
            'page_scripts'    => array('js/pages/customers.js'),
        );
        if (whatsapp_allowed()) {
            $this->load->model('Whatsapp_model');
            $data['whatsapp_recent'] = $this->Whatsapp_model->recent_for_customer($customer['id'], 3);
        }
        if (user_can('ledger.view', $this->user)) {
            $this->load->model('Ledger_model');
            $this->load->library('Ledger_service');
            // The profile shows the latest entries; the statement shows everything.
            $entries               = $this->Ledger_model->entries_with_running_balance($customer['id']);
            $data['hidden_count']  = max(0, count($entries) - self::PROFILE_LEDGER_ROWS);
            $data['entries']       = array_slice($entries, $data['hidden_count']);
            $data['balance_check'] = $this->ledger_service->check_balance($customer['id'], $customer['current_balance']);
        }
        $this->render('customers/view', $data, $customer['name']);
    }

    /**
     * Printable ledger statement. GET ?from=Y-m-d&to=Y-m-d
     * (default: registration date to today).
     */
    public function statement($id = 0)
    {
        $this->require_permission('ledger.view');
        $customer = $this->find_or_404($id);
        $this->load->model('Ledger_model');

        $from = (string) $this->input->get('from');
        $to   = (string) $this->input->get('to');
        if ( ! is_valid_date($from)) {
            $from = $customer['registered_at'];
        }
        if ( ! is_valid_date($to)) {
            $to = date('Y-m-d');
        }
        if ($from > $to) {
            list($from, $to) = array($to, $from);
        }

        $from_dt  = $from . ' 00:00:00';
        $to_dt    = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
        $opening  = money_to_paisa($this->Ledger_model->balance_before($customer['id'], $from_dt), TRUE);
        $entries  = $this->Ledger_model->entries_between($customer['id'], $from_dt, $to_dt, $opening);

        $debit = $credit = 0;
        foreach ($entries as $en) {
            $debit  += money_to_paisa($en['debit']);
            $credit += money_to_paisa($en['credit']);
        }

        $this->render('customers/statement', array(
            'customer'     => $customer,
            'from'         => $from,
            'to'           => $to,
            'opening'      => $opening,
            'entries'      => $entries,
            'total_debit'  => $debit,
            'total_credit' => $credit,
            'closing'      => $opening + $debit - $credit,
        ), 'Statement: ' . $customer['name']);
    }

    /** POST JSON: manual balance adjustment (admin). */
    public function adjust($id = 0)
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $this->require_permission('adjustments.create');
        $this->load->library('Adjustment_service');

        try {
            $result = $this->adjustment_service->create((int) $id, $this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Adjustment saved. New balance: ' . format_money($result['balance_after']) . '.');
        $this->json_success('Adjustment saved.');
    }

    /** POST JSON: reverse a balance adjustment entered by mistake (admin). */
    public function reverse_adjustment($id = 0, $adjustment_id = 0)
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $this->require_permission('adjustments.create');
        $this->load->library('Adjustment_service');

        try {
            $result = $this->adjustment_service->reverse((int) $id, (int) $adjustment_id, $this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Adjustment reversed. New balance: ' . format_money($result['balance_after']) . '.');
        $this->json_success('Adjustment reversed.');
    }

    private function find_or_404($id)
    {
        $customer = ctype_digit((string) $id) ? $this->Customer_model->find((int) $id) : NULL;
        if ( ! $customer) {
            show_404();
        }
        return $customer;
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
    }
}
