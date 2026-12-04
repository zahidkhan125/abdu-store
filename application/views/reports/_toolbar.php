<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Filter bar shared by the reports.
 * Expects: $action (report URI), optional $from/$to (period), optional $extra (HTML of more filters),
 *          $query (array of current GET values used for the CSV link).
 */
$query = isset($query) ? $query : array();
$csv   = site_url($action) . '?' . http_build_query(array_merge($query, array('export' => 'csv')));
?>
<div class="d-flex flex-wrap align-items-end mb-3 d-print-none">
    <a href="<?= site_url('reports') ?>" class="btn btn-light btn-sm mr-3 mb-2"><i class="fas fa-arrow-left"></i> Reports</a>
    <form method="get" action="<?= site_url($action) ?>" class="form-inline mr-auto mb-2">
        <?php if (isset($from)): ?>
            <label class="small mr-1" for="from">From</label>
            <input type="date" class="form-control form-control-sm mr-2" id="from" name="from" value="<?= e($from) ?>" max="<?= date('Y-m-d') ?>">
            <label class="small mr-1" for="to">To</label>
            <input type="date" class="form-control form-control-sm mr-2" id="to" name="to" value="<?= e($to) ?>" max="<?= date('Y-m-d') ?>">
            <div class="btn-group btn-group-sm mr-2" role="group" aria-label="Quick periods">
                <?php
                $quick = array(
                    'Today'      => array(date('Y-m-d'), date('Y-m-d')),
                    'Yesterday'  => array(date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))),
                    'This month' => array(date('Y-m-01'), date('Y-m-d')),
                    'Last month' => array(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))),
                );
                foreach ($quick as $label => $p): ?>
                    <a class="btn <?= $from === $p[0] && $to === $p[1] ? 'btn-secondary' : 'btn-outline-secondary' ?>"
                       href="<?= site_url($action) . '?' . http_build_query(array('from' => $p[0], 'to' => $p[1])) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?= isset($extra) ? $extra : '' ?>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Show</button>
    </form>
    <div class="mb-2">
        <a href="<?= e($csv) ?>" class="btn btn-outline-success btn-sm"><i class="fas fa-file-csv"></i> Excel (CSV)</a>
        <button type="button" class="btn btn-outline-secondary btn-sm js-print"><i class="fas fa-print"></i> Print</button>
    </div>
</div>
<div class="d-none d-print-block mb-2">
    <div class="h5 mb-0"><?= e(setting('store_name')) ?> &mdash; <?= e($page_title) ?></div>
    <div class="small">
        <?= isset($from) ? e(format_date($from) . ' to ' . format_date($to)) : 'As of ' . e(format_datetime(now_datetime())) ?>
    </div>
</div>
