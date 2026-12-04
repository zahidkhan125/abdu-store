<?php defined('BASEPATH') OR exit('No direct script access allowed');
$this->load->view('reports/_toolbar', array('action' => 'reports/outstanding'));
?>
<div class="row">
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Total udhar due</div>
        <div class="stat-value text-danger"><?= e(format_money($total, TRUE, TRUE)) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Customers who owe</div>
        <div class="stat-value"><?= count($rows) ?></div>
    </div></div></div>
    <?php if ($advance > 0): ?>
        <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
            <div class="stat-label">Paid in advance</div>
            <div class="stat-value text-success"><?= e(format_money($advance, TRUE, TRUE)) ?></div>
            <div class="stat-sub">customers with a credit balance</div>
        </div></div></div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 report-table">
            <thead>
            <tr>
                <th>Customer</th>
                <th>Mobile</th>
                <th class="text-right">Balance due</th>
                <th>Last sale</th>
                <th>Last payment</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( ! $rows): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No customer owes money.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r):
                $days = $r['last_payment_at'] ? (int) floor((strtotime(date('Y-m-d')) - strtotime(substr($r['last_payment_at'], 0, 10))) / 86400) : NULL;
            ?>
                <tr>
                    <td>
                        <a href="<?= site_url('customers/view/' . (int) $r['id']) ?>"><?= e($r['name']) ?></a>
                        <span class="small text-muted"><?= e($r['customer_code']) ?></span>
                        <?php if ($r['status'] !== 'active'): ?><?= status_badge($r['status']) ?><?php endif; ?>
                    </td>
                    <td class="text-nowrap"><?= e(format_pk_mobile($r['mobile'])) ?></td>
                    <td class="text-right font-weight-bold text-danger"><?= e(format_money($r['current_balance'], FALSE)) ?></td>
                    <td class="small text-nowrap"><?= $r['last_sale_at'] ? e(format_date($r['last_sale_at'])) : '<span class="text-muted">-</span>' ?></td>
                    <td class="small text-nowrap">
                        <?php if ($r['last_payment_at']): ?>
                            <?= e(format_date($r['last_payment_at'])) ?>
                            <span class="<?= $days > 30 ? 'text-danger' : 'text-muted' ?>">(<?= $days === 0 ? 'today' : $days . ' days ago' ?>)</span>
                        <?php else: ?>
                            <span class="text-danger">Never paid</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                <tr class="font-weight-bold">
                    <td colspan="2">Total</td>
                    <td class="text-right text-danger"><?= e(format_money($total, FALSE, TRUE)) ?></td>
                    <td colspan="2"></td>
                </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
    <div class="card-footer small text-muted">
        Balances as of now. The last payment is shown in red when it was more than 30 days ago.
    </div>
</div>
