<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Products extends Auth_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Product_model');
    }

    /** Product list page (rows are loaded by datatable()). */
    public function index()
    {
        $this->require_permission('products.view');
        $this->render('products/index', array(
            'categories'   => $this->Product_model->categories(),
            'page_scripts' => array('js/pages/products.js'),
        ), 'Products');
    }

    /** GET JSON for the server-side DataTable. */
    public function datatable()
    {
        $this->require_permission('products.view');

        $order  = $this->input->get('order');
        $search = $this->input->get('search');
        $result = $this->Product_model->datatable(array(
            'search'      => is_array($search) && isset($search['value']) ? (string) $search['value'] : '',
            'status'      => (string) $this->input->get('status'),
            'category_id' => (string) $this->input->get('category_id'),
            'stock'       => (string) $this->input->get('stock'),
            'order_col'   => isset($order[0]['column']) ? (int) $order[0]['column'] : 0,
            'order_dir'   => isset($order[0]['dir']) ? (string) $order[0]['dir'] : 'asc',
            'start'       => (int) $this->input->get('start'),
            'length'      => (int) $this->input->get('length'),
        ));

        $units = $this->config->item('product_units');
        $rows  = array();
        foreach ($result['rows'] as $r) {
            $tracked = (int) $r['track_stock'] === 1;
            $rows[]  = array(
                'id'             => (int) $r['id'],
                'name'           => $r['name'],
                'category_name'  => (string) $r['category_name'],
                'unit'           => isset($units[$r['unit']]) ? $units[$r['unit']] : $r['unit'],
                'selling_price'  => $r['selling_price'] === NULL ? '' : format_money($r['selling_price']),
                'purchase_price' => $r['purchase_price'] === NULL ? '' : format_money($r['purchase_price']),
                'track_stock'    => $tracked,
                'stock_qty'      => $tracked ? format_qty($r['stock_qty']) : '',
                'out_of_stock'   => $tracked && (float) $r['stock_qty'] <= 0, // sign check only
                'status'         => $r['status'],
            );
        }

        $this->json(array(
            'draw'            => (int) $this->input->get('draw'),
            'recordsTotal'    => $result['total'],
            'recordsFiltered' => $result['filtered'],
            'data'            => $rows,
        ));
    }

    /** GET JSON: active products matching ?q= (sale screen search). */
    public function lookup()
    {
        $this->require_permission('products.view');
        $units = $this->config->item('product_units');
        $out   = array();
        foreach ($this->Product_model->lookup($this->input->get('q')) as $r) {
            $tracked = (int) $r['track_stock'] === 1;
            $out[]   = array(
                'id'            => (int) $r['id'],
                'name'          => $r['name'],
                'unit'          => isset($units[$r['unit']]) ? $units[$r['unit']] : $r['unit'],
                'selling_price' => $r['selling_price'] === NULL ? '' : format_money($r['selling_price'], FALSE),
                'stock'         => $tracked ? format_qty($r['stock_qty']) : NULL,
            );
        }
        $this->json_success('', $out);
    }

    public function create()
    {
        $this->require_permission('products.create');
        $this->render_form(NULL, 'Add Product');
    }

    /** POST JSON: save a new product. */
    public function store()
    {
        $this->require_post();
        $this->require_permission('products.create');
        $this->load->library('Product_service');

        try {
            $this->product_service->create($this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Product saved.');
        $this->json_success('Product saved.', array('redirect' => site_url('products')));
    }

    public function edit($id = 0)
    {
        $this->require_permission('products.edit');
        $this->render_form($this->find_or_404($id), 'Edit Product');
    }

    /** POST JSON: save changes. Stock is never changed here. */
    public function update($id = 0)
    {
        $this->require_post();
        $this->require_permission('products.edit');
        $this->load->library('Product_service');

        try {
            $this->product_service->update((int) $id, $this->input->post());
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Product updated.');
        $this->json_success('Product updated.', array('redirect' => site_url('products')));
    }

    /** POST JSON: activate / deactivate. */
    public function toggle_status($id = 0)
    {
        $this->require_post();
        $this->require_permission('products.edit');
        $this->load->library('Product_service');

        try {
            $status = $this->product_service->toggle_status((int) $id);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success($status === 'active' ? 'Product activated.' : 'Product deactivated.',
            array('status' => $status));
    }

    /** POST JSON: add or remove stock with a reason. */
    public function adjust_stock($id = 0)
    {
        $this->require_post();
        $this->require_permission('products.stock');
        $this->load->library('Product_service');

        try {
            $qty = $this->product_service->adjust_stock((int) $id, $this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success('Stock updated. New stock: ' . format_qty($qty) . '.', array('stock_qty' => format_qty($qty)));
    }

    /* ------------------------------------------------------------------
     * Categories
     * ------------------------------------------------------------------ */

    public function categories()
    {
        $this->require_permission('products.edit');
        $this->render('products/categories', array(
            'categories'   => $this->Product_model->categories(),
            'page_scripts' => array('js/pages/products.js'),
        ), 'Product Categories');
    }

    /** POST JSON: create (id 0) or rename a category. */
    public function save_category($id = 0)
    {
        $this->require_post();
        $this->require_permission('products.edit');
        $this->load->library('Product_service');

        try {
            $this->product_service->save_category((int) $id, $this->input->post());
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success((int) $id === 0 ? 'Category added.' : 'Category renamed.');
    }

    /** POST JSON: activate / deactivate a category. */
    public function toggle_category($id = 0)
    {
        $this->require_post();
        $this->require_permission('products.edit');
        $this->load->library('Product_service');

        try {
            $status = $this->product_service->toggle_category((int) $id);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success($status === 'active' ? 'Category activated.' : 'Category deactivated.');
    }

    /* ------------------------------------------------------------------ */

    private function render_form($product, $title)
    {
        $categories = array();
        foreach ($this->Product_model->categories() as $c) {
            // Inactive categories are hidden, except the one the product already uses.
            if ($c['status'] === 'active' || ($product && (int) $product['category_id'] === (int) $c['id'])) {
                $categories[] = $c;
            }
        }
        $this->render('products/form', array(
            'product'      => $product,
            'categories'   => $categories,
            'units'        => $this->config->item('product_units'),
            'movements'    => $product ? $this->Product_model->movements($product['id']) : array(),
            'page_scripts' => array('js/pages/products.js'),
        ), $title);
    }

    private function find_or_404($id)
    {
        $product = ctype_digit((string) $id) ? $this->Product_model->find((int) $id) : NULL;
        if ( ! $product) {
            show_404();
        }
        return $product;
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
    }
}
