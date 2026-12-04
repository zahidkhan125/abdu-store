<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Click-to-chat WhatsApp messages.
 *   GET  whatsapp/compose?type=sale|payment|balance&id=N  -> message preview
 *   POST whatsapp/log  (type, id, message)                -> logs it, returns wa.me URL
 */
class Whatsapp extends Auth_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('Whatsapp_service');
    }

    public function compose()
    {
        $this->require_permission('whatsapp.prepare');
        try {
            $c = $this->whatsapp_service->compose((string) $this->input->get('type'), (int) $this->input->get('id'));
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success('', array(
            'customer_name' => $c['customer_name'],
            'phone'         => $c['phone'],
            'phone_display' => $c['phone_display'],
            'message'       => $c['message'],
        ));
    }

    public function log()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $this->require_permission('whatsapp.prepare');
        try {
            $result = $this->whatsapp_service->log(
                (string) $this->input->post('type'),
                (int) $this->input->post('id'),
                (string) $this->input->post('message'),
                $this->user['id']
            );
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->json_success('Message prepared.', $result);
    }
}
