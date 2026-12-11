<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/App_exceptions.php';

/**
 * Base controller for every page (public and protected).
 */
class MY_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        if ( ! $this->db->conn_id) {
            show_error('Cannot connect to the database. Check application/config/database.php.', 500, 'Database unavailable');
        }
        // Keep MySQL NOW()/CURRENT_TIMESTAMP in Pakistan time (UTC+5, no DST).
        $this->db->query("SET time_zone = '+05:00'");
    }

    /* ------------------------------------------------------------------
     * JSON responses for AJAX endpoints
     * ------------------------------------------------------------------ */

    protected function json(array $payload, $status = 200)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    protected function json_success($message, array $data = array())
    {
        $this->json(array('success' => TRUE, 'message' => $message, 'data' => $data));
    }

    protected function json_error($message, array $errors = array(), $status = 422)
    {
        $this->json(array('success' => FALSE, 'message' => $message, 'errors' => $errors), $status);
    }

    /**
     * Convert an exception thrown by a service into a JSON error response.
     */
    protected function json_exception(Exception $e)
    {
        if ($e instanceof App_exception) {
            $this->json_error($e->getMessage(), $e->get_errors(), 422);
            return;
        }
        log_message('error', get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        $this->json_error('Something went wrong while saving. Nothing was changed. Please try again.', array(), 500);
    }

    /**
     * Returns form_validation errors as field => message.
     */
    protected function validation_errors_array()
    {
        return $this->form_validation->error_array();
    }
}

/**
 * Base controller for every page that requires a logged-in user.
 */
class Auth_Controller extends MY_Controller
{
    /** @var array Logged-in user row (without password hash). Public so user_can() can read it. */
    public $user;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model');

        $user_id = (int) $this->session->userdata('user_id');
        $user    = $user_id ? $this->User_model->find($user_id) : NULL;

        if ( ! $user || $user['status'] !== 'active') {
            if ($user_id) {
                // Account was deleted or deactivated while logged in.
                $this->session->sess_destroy();
            }
            $this->deny_unauthenticated();
            return;
        }

        unset($user['password_hash']);
        $this->user = $user;

        // Force password change (e.g. default admin password) before anything else.
        if ((int) $user['must_change_password'] === 1 && ! $this->is_password_change_route()) {
            if ($this->input->is_ajax_request()) {
                $this->json_error('Please change your password first.', array(), 403);
                $this->output->_display();
                exit;
            }
            redirect('profile/change_password');
        }

        // Daily database backup: the first page opened each day makes it.
        // Only on normal page loads, so saving a sale is never delayed.
        if ($this->input->method() === 'get' && ! $this->input->is_ajax_request()) {
            $this->load->library('Backup_service');
            $this->backup_service->ensure_daily();
        }
    }

    /**
     * Stop the request unless the user has $permission.
     */
    protected function require_permission($permission)
    {
        if (user_can($permission, $this->user)) {
            return;
        }
        if ($this->input->is_ajax_request()) {
            $this->json_error('You do not have permission to perform this action.', array(), 403);
            $this->output->_display();
            exit;
        }
        $this->output->set_status_header(403);
        $this->render('errors/forbidden', array(), 'Access denied');
        $this->output->_display();
        exit;
    }

    /**
     * Render a page inside the main layout.
     */
    protected function render($view, array $data = array(), $title = '')
    {
        $data['page_title']   = $title;
        $data['current_user'] = $this->user;
        $data['content_view'] = $view;
        $this->load->view('layouts/main', $data);
    }

    private function deny_unauthenticated()
    {
        if ($this->input->is_ajax_request()) {
            $this->json_error('Your session has expired. Please log in again.', array(), 401);
            $this->output->_display();
            exit;
        }
        // Remember where the user wanted to go (internal paths only).
        if ($this->input->method() === 'get') {
            $this->session->set_userdata('intended_url', uri_string());
        }
        redirect('login');
    }

    private function is_password_change_route()
    {
        $class  = strtolower($this->router->fetch_class());
        $method = strtolower($this->router->fetch_method());
        return $class === 'profile' && in_array($method, array('change_password'), TRUE);
    }
}
