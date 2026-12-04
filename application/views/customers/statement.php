<?php defined('BASEPATH') OR exit('No direct script access allowed');
$c    = $customer;
$logo = setting('store_logo');
$amt  = function ($paisa) { return $paisa ? format_money($paisa, FALSE, TRUE) : ''; };
?>
<div class="d-flex flex-wrap align-items-end mb-3 d-print-none">
    <a href="<?= site_url('customers/view/' . (int) $c['id']) ?>" class="btn btn-light btn-sm mr-auto mb-1">
        <i class="fas fa-arrow-left"></i> <?= e($c['name']) ?>
    </a>
    <form method="get" action="<?= site_url('customers/statement/' . (int) $c['id']) ?>" class="form-inline mb-1">
        <div class="input-group input-group-sm mr-2 mb-1">
            <div class="input-group-prepend"><span class="input-group-text">From</span></div>
            <input type="date" class="form-control" name="from" value="<?= e($from) ?>" max="<?= date('Y-m-d') ?>">
        </div>
        <div class="input-group input-group-sm mr-2 mb-1">
            <div class="input-group-prepend"><span class="input-group-text">To</span></div>
            <input type="date" class="form-control" name="to" value="<?= e($to) ?>" max="<?= date('Y-m-d') ?>">
        </div>
        <button type="submit" class="btn btn-primary btn-sm mr-2 mb-1"><i class="fas fa-filter"></i> Show</button>
        <a href="<?= site_url('customers/statement/' . (int) $c['id'] . '?from=' . date('Y-m-01') . '&to=' . date('Y-m-d')) ?>"
           class="btn btn-light btn-sm mr-2 mb-1">This month</a>
        <button type="button" class="btn btn-outline-secondary btn-sm mb-1 js-print"><i class="fas fa-print"></i> Print</button>
    </form>
</div>

<div class="card statement">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between mb-3">
            <div class="mb-2">
                <?php if ($logo !== ''): ?><img src="<?= e(base_url($logo)) ?>" alt="" class="receipt-logo mb-1 d-block"><?php endif; ?>
                <div class="h5 mb-0 font-weight-bold"><?= e(setting('store_name')) ?></div>
                <div class="small"><?= e(setting('store_address')) ?></div>
                <div class="small"><?= e(setting('store_mobile')) ?></div>
            </div>
            <div class="text-sm-right mb-2">
                <div class="h5 mb-1">Customer statement</div>
                <div><strong><?= e($c['name']) ?></strong> (<?= e($c['customer_code']) ?>)</div>
                <div class="small"><?= e(format_pk_mobile($c['mobile'])) ?></div>
                <div class="small">Period: <?= e(format_date($from)) ?> to <?= e(format_date($to)) ?></div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead class="thead-light">
                <tr>
                    <th>Date</th><th>Ref #</th><th>Description</th>
                    <th class="text-right">Debit</th><th class="text-right">Credit</th><th class="text-right">Balance</th>
                </tr>
                </thead>
                <tbody>
                <tr class="font-weight-bold bg-light">
                    <td><?= e(format_date($from)) ?></td><td></td><td>Opening balance</td>
                    <td></td><td></td><td class="text-right"><?= e(format_money($opening, FALSE, TRUE)) ?></td>
                </tr>
                <?php if (empty($entries)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No entries in this period.</td></tr>
                <?php endif; ?>
                <?php foreach ($entries as $en): ?>
                    <tr>
                        <td class="text-nowrap"><?= e(format_datetime($en['entry_date'])) ?></td>
                        <td class="text-nowrap"><?= e($en['reference_no']) ?></td>
                        <td><?= e($en['description']) ?></td>
                        <td class="text-right"><?= e($amt(money_to_paisa($en['debit']))) ?></td>
                        <td class="text-right"><?= e($amt(money_to_paisa($en['credit']))) ?></td>
                        <td class="text-right"><?= e(format_money($en['running_balance'], FALSE)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr class="font-weight-bold">
                    <td colspan="3" class="text-right">Totals for the period</td>
                    <td class="text-right"><?= e(format_money($total_debit, FALSE, TRUE)) ?></td>
                    <td class="text-right"><?= e(format_money($total_credit, FALSE, TRUE)) ?></td>
                    <td></td>
                </tr>
                <tr class="font-weight-bold h6">
                    <td colspan="5" class="text-right">Closing balance on <?= e(format_date($to)) ?></td>
                    <td class="text-right <?= $closing > 0 ? 'text-danger' : ($closing < 0 ? 'text-success' : '') ?>">
                        <?= e(format_money($closing, TRUE, TRUE)) ?>
                    </td>
                </tr>
                </tfoot>
            </table>
        </div>
        <p class="small text-muted mt-2 mb-0">
            Debit = amount added to the customer's balance (purchases, opening balance).
            Credit = amount paid or deducted.
            <?php if ($closing < 0): ?>A negative balance is an advance held for the customer.<?php endif; ?>
        </p>
        <p class="small text-muted mb-0">Printed <?= e(format_datetime(now_datetime())) ?></p>
    </div>
</div>
