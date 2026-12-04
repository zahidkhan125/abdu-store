<?php defined('BASEPATH') OR exit('No direct script access allowed');
$this->load->view('reports/_toolbar', array('action' => 'reports/daily', 'query' => array('from' => $from, 'to' => $to)));
$m = function ($paisa) { return e(format_money($paisa, FALSE, TRUE)); };
?>
<div class="row">
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Sales (<?= (int) $totals['sale_count'] ?>)</div>
        <div class="stat-value"><?= e(format_money($totals['sales_total'], TRUE, TRUE)) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Udhar given</div>
        <div class="stat-value text-danger"><?= e(format_money($totals['udhar'], TRUE, TRUE)) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Payments received (<?= (int) $totals['payment_count'] ?>)</div>
        <div class="stat-value text-success"><?= e(format_money($totals['payments'], TRUE, TRUE)) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Cash in (sales + payments)</div>
        <div class="stat-value"><?= e(format_money($totals['cash_in'], TRUE, TRUE)) ?></div>
    </div></div></div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 report-table">
            <thead>
            <tr>
                <th>Date</th>
                <th class="text-right">Sales</th>
                <th class="text-right">Sales total</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Cash at sale</th>
                <th class="text-right">Udhar given</th>
                <th class="text-right">Payments received</th>
                <th class="text-right">Cash in</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( ! $days): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No sales or payments in this period.</td></tr>
            <?php endif; ?>
            <?php foreach ($days as $d => $r): ?>
                <tr>
                    <td class="text-nowrap">
                        <a href="<?= site_url('sales') . '?' . http_build_query(array('from' => $d, 'to' => $d)) ?>"><?= e(format_date($d, 'D d M Y')) ?></a>
                    </td>
                    <td class="text-right"><?= (int) $r['sale_count'] ?></td>
                    <td class="text-right"><?= e(format_money($r['sales_total'], FALSE)) ?></td>
                    <td class="text-right"><?= e(format_money($r['discount'], FALSE)) ?></td>
                    <td class="text-right"><?= e(format_money($r['received'], FALSE)) ?></td>
                    <td class="text-right text-danger"><?= e(format_money($r['udhar'], FALSE)) ?></td>
                    <td class="text-right text-success"><?= e(format_money($r['payments'], FALSE)) ?></td>
                    <td class="text-right font-weight-bold"><?= $m($r['cash_in']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($days): ?>
                <tfoot>
                <tr class="font-weight-bold">
                    <td>Total</td>
                    <td class="text-right"><?= (int) $totals['sale_count'] ?></td>
                    <td class="text-right"><?= $m($totals['sales_total']) ?></td>
                    <td class="text-right"><?= $m($totals['discount']) ?></td>
                    <td class="text-right"><?= $m($totals['received']) ?></td>
                    <td class="text-right text-danger"><?= $m($totals['udhar']) ?></td>
                    <td class="text-right text-success"><?= $m($totals['payments']) ?></td>
                    <td class="text-right"><?= $m($totals['cash_in']) ?></td>
                </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
    <div class="card-footer small text-muted">
        Void sales and reversed payments are not counted. "Cash in" is money actually received:
        cash paid at the time of sale plus udhar payments received.
    </div>
</div>
