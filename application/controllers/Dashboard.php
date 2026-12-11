<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Auth_Controller
{
    public function index()
    {
        $this->require_permission('dashboard.view');
        $this->load->model('Dashboard_model');

        $backup_problem = NULL;
        if (user_can('backups.manage', $this->user)) {
            $this->load->library('Backup_service');
            $backup_problem = $this->backup_service->problem();
        }

        $this->render('dashboard/index', array(
            'backup_problem'  => $backup_problem,
            'summary'         => $this->Dashboard_model->summary(),
            'recent_sales'    => $this->Dashboard_model->recent_sales(),
            'recent_payments' => $this->Dashboard_model->recent_payments(),
            'top_outstanding' => $this->Dashboard_model->top_outstanding(),
        ), 'Dashboard');
    }
}
