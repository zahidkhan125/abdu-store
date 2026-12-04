<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Users extends Auth_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->require_permission('users.manage');
        $this->load->library('User_service');
    }

    public function index()
    {
        $this->render('users/index', array(
            'users'        => $this->User_model->all(),
            'page_scripts' => array('js/pages/users.js'),
        ), 'Users');
    }

    public function create()
    {
        $this->render('users/form', array(
            'account'      => NULL,
            'roles'        => User_service::ROLES,
            'page_scripts' => array('js/pages/users.js'),
        ), 'Add User');
    }

    /** POST JSON */
    public function store()
    {
        $this->require_post();
        try {
            $this->user_service->create($this->input->post());
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'User added.');
        $this->json_success('User added.', array('redirect' => site_url('users')));
    }

    public function edit($id = 0)
    {
        $account = ctype_digit((string) $id) ? $this->User_model->find((int) $id) : NULL;
        if ( ! $account) {
            show_404();
        }
        unset($account['password_hash']);
        $this->render('users/form', array(
            'account'      => $account,
            'roles'        => User_service::ROLES,
            'page_scripts' => array('js/pages/users.js'),
        ), 'Edit User');
    }

    /** POST JSON */
    public function update($id = 0)
    {
        $this->require_post();
        try {
            $this->user_service->update((int) $id, $this->input->post(), $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'User updated.');
        $this->json_success('User updated.', array('redirect' => site_url('users')));
    }

    /** POST JSON: admin sets a new password; the user must change it at next login. */
    public function reset_password($id = 0)
    {
        $this->require_post();
        try {
            $this->user_service->reset_password((int) $id, $this->input->post());
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success('Password reset. The user must choose a new one at the next login.');
    }

    /** POST JSON: activate / deactivate. */
    public function toggle_status($id = 0)
    {
        $this->require_post();
        try {
            $status = $this->user_service->toggle_status((int) $id, $this->user['id']);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success($status === 'active' ? 'User activated.' : 'User deactivated.', array('status' => $status));
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
    }
}
