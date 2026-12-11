<?php defined('BASEPATH') OR exit('No direct script access allowed');
$c       = $customer;
$balance = money_to_paisa($c['current_balance'], TRUE);
$source_links = array('sale' => 'sales/view/', 'payment' => 'payments/view/');
// Adjustments already reversed. A reversal is always posted after its
// adjustment, so if the adjustment row is shown its reversal is too.
$reversed_adjustments = array();
foreach ($entries as $en) {
    if ($en['entry_type'] === 'ADJUSTMENT_REVERSAL') {
        $reversed_adjustments[(int) $en['source_id']] = TRUE;
    }
}
$can_reverse_adjustment = user_can('adjustments.create');
$wa_labels    = array(
    'whatsapp_sale_template'    => 'Purchase details',
    'whatsapp_payment_template' => 'Payment received',
    'whatsapp_balance_template' => 'Balance reminder',
);
?>
<div class="mb-3">
    <a href="<?= site_url('customers') ?>" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> All customers</a>
</div>

<?php if ($balance_check !== NULL && ! $balance_check['ok']): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i>
        The stored balance (<?= e(format_money($balance_check['cached'])) ?>) does not match the ledger total
        (<?= e(format_money($balance_check['ledger'])) ?>). The ledger is correct. Please tell the administrator.
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-4 mb-3">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center">
                <span class="mr-auto"><i class="fas fa-user"></i> <?= e($c['customer_code']) ?></span>
                <?= status_badge($c['status']) ?>
            </div>
            <div class="card-body">
                <h2 class="h5 mb-3"><?= e($c['name']) ?></h2>
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Mobile</dt>
                    <dd class="col-7"><?= e(format_pk_mobile($c['mobile'])) ?></dd>
                    <dt class="col-5 text-muted">Address</dt>
                    <dd class="col-7"><?= $c['address'] !== NULL ? nl2br(e($c['address'])) : '<span class="text-muted">-</span>' ?></dd>
                    <dt class="col-5 text-muted">Registered</dt>
                    <dd class="col-7"><?= e(format_date($c['registered_at'])) ?></dd>
                    <dt class="col-5 text-muted">Added by</dt>
                    <dd class="col-7"><?= e($c['created_by_name'] !== NULL ? $c['created_by_name'] : '-') ?></dd>
                </dl>
            </div>
            <div class="card-footer bg-white">
                <div class="stat-label text-muted small text-uppercase font-weight-bold">Outstanding balance</div>
                <div class="h3 mb-0 font-weight-bold <?= $balance > 0 ? 'text-danger' : ($balance < 0 ? 'text-success' : '') ?>">
                    <?= e(format_money($c['current_balance'])) ?>
                </div>
                <?php if ($balance < 0): ?><small class="text-success">Advance (store owes customer)</small><?php endif; ?>
                <?php if (user_can('payments.create')): ?>
                    <a href="<?= site_url('payments/create?customer_id=' . (int) $c['id']) ?>" class="btn btn-success btn-sm btn-block mt-2">
                        <i class="fas fa-hand-holding-usd"></i> Receive payment
                    </a>
                <?php endif; ?>
                <?php if (whatsapp_allowed()): ?>
                    <button type="button" class="btn btn-whatsapp btn-sm btn-block mt-2 js-whatsapp" data-type="balance" data-id="<?= (int) $c['id'] ?>">
                        <i class="fab fa-whatsapp"></i> Send balance reminder
                    </button>
                    <?php if ( ! empty($whatsapp_recent)): ?>
                        <div class="small text-muted mt-2">
                            <div class="font-weight-bold">Recent WhatsApp messages</div>
                            <?php foreach ($whatsapp_recent as $w): ?>
                                <div><?= e(format_datetime($w['created_at'])) ?> · <?= e($wa_labels[$w['template_key']] ?? $w['template_key']) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php if (user_can('customers.edit')): ?>
                <div class="card-footer bg-white d-flex">
                    <a href="<?= site_url('customers/edit/' . (int) $c['id']) ?>" class="btn btn-outline-primary btn-sm mr-2">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <button type="button" class="btn btn-outline-<?= $c['status'] === 'active' ? 'secondary' : 'success' ?> btn-sm js-toggle-status"
                            data-id="<?= (int) $c['id'] ?>" data-name="<?= e($c['name']) ?>" data-status="<?= e($c['status']) ?>">
                        <i class="fas <?= $c['status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                        <?= $c['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8 mb-3">
        <div class="card h-100">
            <div class="card-header d-flex flex-wrap align-items-center">
                <span class="mr-auto"><i class="fas fa-book"></i> Ledger</span>
                <?php if (user_can('adjustments.create')): ?>
                    <button type="button" class="btn btn-outline-warning btn-sm ml-2" data-toggle="modal" data-target="#adjustModal">
                        <i class="fas fa-balance-scale"></i> Adjust balance
                    </button>
                <?php endif; ?>
                <?php if (user_can('ledger.view')): ?>
                    <a href="<?= site_url('customers/statement/' . (int) $c['id']) ?>" class="btn btn-outline-primary btn-sm ml-2">
                        <i class="fas fa-file-alt"></i> Statement
                    </a>
                <?php endif; ?>
            </div>
            <?php if ( ! user_can('ledger.view')): ?>
                <div class="card-body text-muted">You do not have permission to view the ledger.</div>
            <?php else: ?>
                <?php if ($hidden_count > 0): ?>
                    <div class="px-3 py-2 small text-muted border-bottom">
                        Showing the latest <?= count($entries) ?> entries. <?= (int) $hidden_count ?> older entries are in the
                        <a href="<?= site_url('customers/statement/' . (int) $c['id']) ?>">full statement</a>.
                    </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                        <tr>
                            <th>Date</th><th>Ref #</th><th>Description</th>
                            <th class="text-right">Debit</th><th class="text-right">Credit</th><th class="text-right">Balance</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($entries)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">No ledger entries yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($entries as $en): ?>
                            <tr>
                                <td class="text-nowrap"><?= e(format_datetime($en['entry_date'])) ?></td>
                                <td class="text-nowrap">
                                    <?php if (isset($source_links[$en['source_type']])): ?>
                                        <a href="<?= site_url($source_links[$en['source_type']] . (int) $en['source_id']) ?>"><?= e($en['reference_no']) ?></a>
                                    <?php else: ?>
                                        <?= e($en['reference_no']) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= e($en['description']) ?>
                                    <?php if ($en['entry_type'] === 'ADJUSTMENT'): ?>
                                        <?php if (isset($reversed_adjustments[(int) $en['source_id']])): ?>
                                            <?= status_badge('reversed') ?>
                                        <?php elseif ($can_reverse_adjustment): ?>
                                            <button type="button" class="btn btn-link btn-sm text-danger p-0 ml-1 js-reverse-adjustment"
                                                    title="Reverse this adjustment"
                                                    data-customer="<?= (int) $c['id'] ?>" data-id="<?= (int) $en['source_id'] ?>" data-ref="<?= e($en['reference_no']) ?>"
                                                    data-increase="<?= money_to_paisa($en['debit']) ? 1 : 0 ?>"
                                                    data-amount="<?= e(format_money(money_to_paisa($en['debit']) ? $en['debit'] : $en['credit'])) ?>">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right"><?= money_to_paisa($en['debit']) ? e(format_money($en['debit'], FALSE)) : '' ?></td>
                                <td class="text-right"><?= money_to_paisa($en['credit']) ? e(format_money($en['credit'], FALSE)) : '' ?></td>
                                <td class="text-right font-weight-bold"><?= e(format_money($en['running_balance'], FALSE)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (user_can('adjustments.create')): ?>
<div class="modal fade" id="adjustModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <?= form_open('customers/adjust/' . (int) $c['id'], array('class' => 'modal-content', 'id' => 'adjustForm', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
            <input type="hidden" name="request_token" value="<?= e($request_token) ?>">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-balance-scale"></i> Adjust balance</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Current balance: <strong><?= e(format_money($c['current_balance'])) ?></strong>.
                    Use this for corrections, returns or write-offs. Sales and payments have their own screens.
                    An adjustment cannot be edited; to undo one, use the <i class="fas fa-undo"></i> button on its ledger row.
                </p>
                <div class="form-group">
                    <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                        <label class="btn btn-outline-danger active">
                            <input type="radio" name="direction" value="debit" checked> <i class="fas fa-arrow-up"></i> Increase (owes more)
                        </label>
                        <label class="btn btn-outline-success">
                            <input type="radio" name="direction" value="credit"> <i class="fas fa-arrow-down"></i> Decrease (owes less)
                        </label>
                    </div>
                    <div class="invalid-feedback d-block"></div>
                </div>
                <div class="form-group">
                    <label for="adjAmount">Amount</label>
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text"><?= e(setting('currency_symbol', 'Rs.')) ?></span></div>
                        <input type="text" class="form-control" id="adjAmount" name="amount" inputmode="decimal" required>
                    </div>
                    <div class="invalid-feedback d-block"></div>
                </div>
                <div class="form-group mb-0">
                    <label for="adjReason">Reason</label>
                    <input type="text" class="form-control" id="adjReason" name="reason" maxlength="200" required
                           placeholder="e.g. Returned 1 bag of rice, written off, wrong opening balance">
                    <div class="invalid-feedback"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Save adjustment</button>
            </div>
        <?= form_close() ?>
    </div>
</div>
<?php endif; ?>
