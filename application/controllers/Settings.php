<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings extends Auth_Controller
{
    /** Settings page. */
    public function index()
    {
        $this->require_permission('settings.edit');
        $this->load->library('Settings_service');
        $this->render('settings/index', array(
            'templates'    => Settings_service::TEMPLATES,
            'open_with'    => Settings_service::OPEN_WITH,
            'page_scripts' => array('js/pages/settings.js'),
        ), 'Settings');
    }

    /** POST (multipart) JSON: save all settings. */
    public function save()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $this->require_permission('settings.edit');
        $this->load->library('Settings_service');

        try {
            $this->settings_service->save($this->input->post(), isset($_FILES['logo']) ? $_FILES['logo'] : NULL);
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Settings saved.');
        $this->json_success('Settings saved.', array('redirect' => site_url('settings')));
    }
}
