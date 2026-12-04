<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Profile extends Auth_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('form_validation');
    }

    public function change_password()
    {
        if ($this->input->method() === 'post') {
            $min = (int) $this->config->item('password_min_length');
            $this->form_validation->set_rules('current_password', 'Current password', 'required');
            $this->form_validation->set_rules('new_password', 'New password', 'required|min_length[' . $min . ']|max_length[72]');
            $this->form_validation->set_rules('confirm_password', 'Confirm password', 'required|matches[new_password]');

            if ($this->form_validation->run()) {
                $full = $this->User_model->find($this->user['id']);
                $new  = (string) $this->input->post('new_password');

                if ( ! password_verify((string) $this->input->post('current_password'), $full['password_hash'])) {
                    $this->session->set_flashdata('error', 'Current password is incorrect.');
                } elseif (password_verify($new, $full['password_hash'])) {
                    $this->session->set_flashdata('error', 'New password must be different from the current one.');
                } else {
                    $this->User_model->update_password($this->user['id'], $new);
                    $this->session->sess_regenerate(TRUE);
                    $this->session->set_flashdata('success', 'Password changed successfully.');
                    redirect('dashboard');
                }
                redirect('profile/change_password');
            }
        }

        $this->render('profile/change_password', array(
            'forced' => (int) $this->user['must_change_password'] === 1,
        ), 'Change Password');
    }
}
