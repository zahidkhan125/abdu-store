<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Database backups (admin). */
class Backups extends Auth_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->require_permission('backups.manage');
        $this->load->library('Backup_service');
    }

    /** List of backups and status. */
    public function index()
    {
        $this->config->load('backup', TRUE);
        $this->render('backups/index', array(
            'backups'      => $this->backup_service->list_backups(),
            'status'       => $this->backup_service->status(),
            'problem'      => $this->backup_service->problem(),
            'backup_dir'   => $this->config->item('backup_dir', 'backup'),
            'copy_dir'     => $this->config->item('backup_copy_dir', 'backup'),
            'keep_days'    => (int) $this->config->item('backup_keep_days', 'backup'),
            'page_scripts' => array('js/pages/backups.js'),
        ), 'Backups');
    }

    /** POST JSON: make a backup now. */
    public function create()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        try {
            $result = $this->backup_service->create('manual');
        } catch (Exception $e) {
            $this->json_exception($e);
            return;
        }
        $this->session->set_flashdata('success', 'Backup created: ' . $result['name'] . '.');
        $this->json_success('Backup created.');
    }

    /** GET: download one backup file. */
    public function download($name = '')
    {
        $path = $this->backup_service->path_for($name);
        if ($path === NULL) {
            show_404();
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
