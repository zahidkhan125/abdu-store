<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Command-line jobs (Windows Task Scheduler / cron). Not reachable from a browser.
 *
 *   C:\xampp\php\php.exe index.php cron backup
 */
class Cron extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        if ( ! is_cli()) {
            show_404();
        }
    }

    /** Make a backup now (exit code 0 = OK, 1 = failed). */
    public function backup()
    {
        $this->load->library('Backup_service');
        try {
            $result = $this->backup_service->create('scheduled');
        } catch (Exception $e) {
            fwrite(STDERR, $e->getMessage() . PHP_EOL);
            exit(1);
        }
        echo 'Backup created: ' . $result['name'] . ' (' . number_format($result['size'] / 1024, 1) . ' KB)' . PHP_EOL;
        exit(0);
    }
}
