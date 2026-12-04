<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
    /** Used to keep response time equal when the username does not exist. */
    const DUMMY_HASH = '$2y$10$jLgEt53ac/71rn.nVkwIJOD3xpuwP4/OOWWDnNQhLik3irpGXB5Ca';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model');
        $this->load->library('form_validation');
    }

    public function login()
    {
        if ($this->session->userdata('user_id')) {
            redirect('dashboard');
        }

        $data = array('error' => NULL, 'username' => '');

        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('username', 'Username', 'trim|required|max_length[50]');
            $this->form_validation->set_rules('password', 'Password', 'required|max_length[255]');

            $data['username'] = (string) $this->input->post('username', TRUE);

            if ($this->form_validation->run() === FALSE) {
                $data['error'] = 'Please enter your username and password.';
            } else {
                $data['error'] = $this->attempt_login(
                    trim($this->input->post('username')),
                    (string) $this->input->post('password')
                );
                if ($data['error'] === NULL) {
                    $intended = (string) $this->session->userdata('intended_url');
                    $this->session->unset_userdata('intended_url');
                    // Only follow internal, relative paths.
                    $target = preg_match('#^[a-z0-9_/\-]+$#i', $intended) ? $intended : 'dashboard';
                    redirect($target);
                }
            }
        }

        $data['store_name'] = setting('store_name', 'General Store');
        $this->load->view('auth/login', $data);
    }

    public function logout()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $this->session->sess_destroy();
        redirect('login');
    }

    /**
     * @return string|null Error message, or NULL on success.
     */
    private function attempt_login($username, $password)
    {
        $generic = 'Invalid username or password.';
        $user    = $this->User_model->find_by_username($username);

        if ( ! $user) {
            password_verify($password, self::DUMMY_HASH);
            return $generic;
        }

        if ($user['locked_until'] !== NULL && strtotime($user['locked_until']) > time()) {
            $minutes = (int) ceil((strtotime($user['locked_until']) - time()) / 60);
            return 'Too many failed attempts. Try again in ' . $minutes . ' minute(s).';
        }

        if ( ! password_verify($password, $user['password_hash'])) {
            $this->User_model->record_failed_login(
                $user['id'],
                $this->config->item('login_max_attempts'),
                $this->config->item('login_lock_minutes')
            );
            return $generic;
        }

        if ($user['status'] !== 'active') {
            return 'This account has been deactivated. Please contact the administrator.';
        }

        $new_hash = password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)
            ? password_hash($password, PASSWORD_DEFAULT)
            : NULL;
        $this->User_model->record_successful_login($user['id'], $new_hash);

        // New session id after login prevents session fixation.
        $this->session->sess_regenerate(TRUE);
        $this->session->set_userdata('user_id', (int) $user['id']);

        return NULL;
    }
}
