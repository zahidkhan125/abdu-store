<?php defined('BASEPATH') OR exit('No direct script access allowed');
$p        = $payment;
$reversed = $p['status'] === 'reversed';
$logo     = setting('store_logo');
?>
<div class="d-flex flex-wrap mb-3 d-print-none">
    <a href="<?= site_url('payments') ?>" class="btn btn-light btn-sm mr-auto mb-1"><i class="fas fa-arrow-left"></i> All payments</a>
    <a href="<?= site_url('customers/view/' . (int) $p['customer_id']) ?>" class="btn btn-light btn-sm ml-2 mb-1">
        <i class="fas fa-user"></i> Customer
    </a>
    <button type="button" class="btn btn-outline-secondary btn-sm ml-2 mb-1 js-print"><i class="fas fa-print"></i> Print</button>
    <?php if ( ! $reversed && whatsapp_allowed()): ?>
        <button type="button" class="btn btn-whatsapp btn-sm ml-2 mb-1 js-whatsapp" data-type="payment" data-id="<?= (int) $p['id'] ?>">
            <i class="fab fa-whatsapp"></i> WhatsApp
        </button>
    <?php endif; ?>
    <?php if ( ! $reversed && user_can('payments.reverse')): ?>
        <button type="button" class="btn btn-outline-danger btn-sm ml-2 mb-1 js-reverse-payment"
                data-id="<?= (int) $p['id'] ?>" data-ref="<?= e($p['reference_no']) ?>"
                data-amount="<?= e(format_money($p['amount'])) ?>">
            <i class="fas fa-undo"></i> Reverse
        </button>
    <?php endif; ?>
    <?php if (user_can('payments.create')): ?>
        <a href="<?= site_url('payments/create') ?>" class="btn btn-success btn-sm ml-2 mb-1"><i class="fas fa-hand-holding-usd"></i> New payment</a>
    <?php endif; ?>
</div>

<?php if ($reversed): ?>
    <div class="alert alert-dark">
        <i class="fas fa-undo"></i> <strong>REVERSED</strong> by <?= e($p['reversed_by_name']) ?>
        on <?= e(format_datetime($p['reversed_at'])) ?>. Reason: <?= e($p['reversal_reason']) ?>
    </div>
<?php endif; ?>

<div class="card receipt mx-auto <?= $reversed ? 'receipt-void' : '' ?>" data-stamp="REVERSED">
    <div class="card-body">
        <div class="text-center mb-3">
            <?php if ($logo !== ''): ?>
                <img src="<?= e(base_url($logo)) ?>" alt="" class="receipt-logo mb-1">
            <?php endif; ?>
            <div class="h5 mb-0 font-weight-bold"><?= e(setting('store_name')) ?></div>
            <div class="small"><?= e(setting('store_address')) ?></div>
            <div class="small"><?= e(setting('store_mobile')) ?></div>
            <div class="font-weight-bold mt-2">PAYMENT RECEIPT</div>
        </div>

        <div class="d-flex justify-content-between small border-top border-bottom py-1 mb-2">
            <span><strong><?= e($p['reference_no']) ?></strong></span>
            <span><?= e(format_datetime($p['payment_date'])) ?></span>
        </div>
        <div class="small mb-2">
            Received from: <strong><?= e($p['customer_name']) ?></strong> (<?= e($p['customer_code']) ?>)
        </div>

        <table class="table table-sm table-borderless receipt-totals mb-2">
            <tr><td>Previous balance</td><td class="text-right"><?= e(format_money($p['balance_before'])) ?></td></tr>
            <tr class="h6 font-weight-bold border-top">
                <td>Amount received</td><td class="text-right"><?= e(format_money($p['amount'])) ?></td>
            </tr>
            <tr><td>Method</td><td class="text-right"><?= e(isset($methods[$p['method']]) ? $methods[$p['method']] : $p['method']) ?></td></tr>
            <?php if ($p['reference_text'] !== NULL): ?>
                <tr><td>Reference</td><td class="text-right"><?= e($p['reference_text']) ?></td></tr>
            <?php endif; ?>
            <tr class="font-weight-bold border-top">
                <td>Remaining balance</td><td class="text-right"><?= e(format_money($p['balance_after'])) ?></td>
            </tr>
        </table>

        <?php if ($p['notes'] !== NULL): ?>
            <div class="small mb-2">Note: <?= e($p['notes']) ?></div>
        <?php endif; ?>
        <div class="text-center small border-top pt-2"><?= e(setting('receipt_footer')) ?></div>
        <div class="text-center small text-muted">Received by <?= e($p['recorded_by_name']) ?></div>
    </div>
</div>
