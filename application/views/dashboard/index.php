<?php defined('BASEPATH') OR exit('No direct script access allowed');
$s = $summary;
// label, value, note, icon, colour, link (or NULL)
$cards = array(
    array('Today\'s Sales',     format_money($s['today_sales']),    $s['today_sale_count'] . ' sale(s) today', 'fa-shopping-bag',     'primary', user_can('sales.view') ? 'sales' : NULL),
    array('Cash at Counter',    format_money($s['today_cash']),     'Received with sales today',               'fa-money-bill-wave',  'success', NULL),
    array('Udhar Given Today',  format_money($s['today_credit']),   'New credit today',                        'fa-hand-holding-usd', 'warning', NULL),
    array('Payments Received',  format_money($s['today_payments']), 'Udhar recovered today',                   'fa-wallet',           'info',    user_can('payments.view') ? 'payments' : NULL),
);
$totals = array(
    array('Customers', number_format($s['total_customers']), 'Registered', 'fa-users', 'secondary', user_can('customers.view') ? 'customers' : NULL),
    array('Products',  number_format($s['total_products']),  'Active',     'fa-boxes', 'dark',      user_can('products.view') ? 'products' : NULL),
);
$stat = function ($c, $filled = FALSE) {
    $tag = $c[5] !== NULL ? 'a href="' . site_url($c[5]) . '"' : 'div';
    ob_start(); ?>
    <<?= $tag ?> class="card stat-card h-100 text-decoration-none <?= $filled ? 'stat-filled' : '' ?>">
        <div class="card-body d-flex justify-content-between align-items-start">
            <div class="mr-2">
                <div class="stat-label"><?= e($c[0]) ?></div>
                <div class="stat-value <?= $filled ? '' : 'text-' . $c[4] ?>"><?= e($c[1]) ?></div>
                <div class="stat-sub"><?= e($c[2]) ?></div>
            </div>
            <span class="stat-icon bg-<?= $c[4] ?>"><i class="fas <?= $c[3] ?>"></i></span>
        </div>
    </<?= $c[5] !== NULL ? 'a' : 'div' ?>>
    <?php return ob_get_clean();
};
?>
<?php if ( ! empty($backup_problem)): ?>
    <div class="alert alert-warning d-flex flex-wrap align-items-center">
        <span class="mr-auto"><i class="fas fa-database"></i> <?= e($backup_problem) ?></span>
        <a href="<?= site_url('backups') ?>" class="btn btn-sm btn-outline-dark ml-2">Open backups</a>
    </div>
<?php endif; ?>
<div class="row">
    <?php foreach ($cards as $c): ?>
        <div class="col-6 col-xl-3 mb-3"><?= $stat($c) ?></div>
    <?php endforeach; ?>
</div>
<div class="row">
    <div class="col-md-6 col-xl-6 mb-3">
        <?= $stat(array('Total Udhar Outstanding', format_money($s['total_outstanding']),
            $s['customers_with_balance'] . ' customer(s) owe money', 'fa-file-invoice-dollar', 'danger',
            user_can('reports.view') ? 'reports/outstanding' : NULL), TRUE) ?>
    </div>
    <?php foreach ($totals as $c): ?>
        <div class="col-6 col-md-3 col-xl-3 mb-3"><?= $stat($c) ?></div>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="card h-100">
            <div class="card-header"><i class="fas fa-receipt"></i> Recent Sales</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Ref #</th><th>Date</th><th>Customer</th><th class="text-right">Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($recent_sales)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No sales yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recent_sales as $r): ?>
                        <tr class="<?= $r['status'] === 'void' ? 'text-muted row-void' : '' ?>">
                            <td><a href="<?= site_url('sales/view/' . (int) $r['id']) ?>"><?= e($r['reference_no']) ?></a></td>
                            <td><?= e(format_datetime($r['sale_date'])) ?></td>
                            <td><?= $r['customer_name'] !== NULL ? e($r['customer_name']) : '<span class="text-muted">Walk-in</span>' ?></td>
                            <td class="text-right"><?= e(format_money($r['total_amount'])) ?></td>
                            <td><?= $r['status'] === 'void' ? status_badge('void') : status_badge($r['payment_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-3">
        <div class="card h-100">
            <div class="card-header"><i class="fas fa-wallet"></i> Recent Payments</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Ref #</th><th>Date</th><th>Customer</th><th class="text-right">Amount</th><th>Method</th></tr></thead>
                    <tbody>
                    <?php if (empty($recent_payments)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No payments yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recent_payments as $p): ?>
                        <tr class="<?= $p['status'] === 'reversed' ? 'text-muted row-void' : '' ?>">
                            <td><a href="<?= site_url('payments/view/' . (int) $p['id']) ?>"><?= e($p['reference_no']) ?></a></td>
                            <td><?= e(format_datetime($p['payment_date'])) ?></td>
                            <td><?= e($p['customer_name']) ?></td>
                            <td class="text-right"><?= e(format_money($p['amount'])) ?></td>
                            <td><?= e(ucfirst($p['method'])) ?><?= $p['status'] === 'reversed' ? ' ' . status_badge('reversed') : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 mb-3">
        <div class="card">
            <div class="card-header"><i class="fas fa-exclamation-triangle text-danger"></i> Top Outstanding Balances</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Code</th><th>Customer</th><th>Mobile</th><th class="text-right">Outstanding</th></tr></thead>
                    <tbody>
                    <?php if (empty($top_outstanding)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No outstanding balances. </td></tr>
                    <?php endif; ?>
                    <?php foreach ($top_outstanding as $c): ?>
                        <tr>
                            <td><?= e($c['customer_code']) ?></td>
                            <td><a href="<?= site_url('customers/view/' . (int) $c['id']) ?>"><?= e($c['name']) ?></a></td>
                            <td><?= e(format_pk_mobile($c['mobile'])) ?></td>
                            <td class="text-right font-weight-bold text-danger"><?= e(format_money($c['current_balance'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
