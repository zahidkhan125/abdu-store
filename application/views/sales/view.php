<?php defined('BASEPATH') OR exit('No direct script access allowed');
$s       = $sale;
$is_void = $s['status'] === 'void';
$logo    = setting('store_logo');
?>
<div class="d-flex flex-wrap mb-3 d-print-none">
    <a href="<?= site_url('sales') ?>" class="btn btn-light btn-sm mr-auto mb-1"><i class="fas fa-arrow-left"></i> All sales</a>
    <button type="button" class="btn btn-outline-secondary btn-sm ml-2 mb-1 js-print">
        <i class="fas fa-print"></i> Print
    </button>
    <?php if ( ! $is_void && $s['customer_id'] !== NULL && whatsapp_allowed()): ?>
        <button type="button" class="btn btn-whatsapp btn-sm ml-2 mb-1 js-whatsapp" data-type="sale" data-id="<?= (int) $s['id'] ?>">
            <i class="fab fa-whatsapp"></i> WhatsApp
        </button>
    <?php endif; ?>
    <?php if ( ! $is_void && user_can('sales.void')): ?>
        <button type="button" class="btn btn-outline-danger btn-sm ml-2 mb-1 js-void-sale"
                data-id="<?= (int) $s['id'] ?>" data-ref="<?= e($s['reference_no']) ?>">
            <i class="fas fa-ban"></i> Void
        </button>
    <?php endif; ?>
    <?php if (user_can('sales.create')): ?>
        <a href="<?= site_url('sales/create') ?>" class="btn btn-success btn-sm ml-2 mb-1"><i class="fas fa-cash-register"></i> New sale</a>
    <?php endif; ?>
</div>

<?php if ($is_void): ?>
    <div class="alert alert-dark">
        <i class="fas fa-ban"></i> <strong>VOID</strong>. Voided by <?= e($s['voided_by_name']) ?>
        on <?= e(format_datetime($s['voided_at'])) ?>. Reason: <?= e($s['void_reason']) ?>
    </div>
<?php endif; ?>

<div class="card receipt mx-auto <?= $is_void ? 'receipt-void' : '' ?>" data-stamp="VOID">
    <div class="card-body">
        <div class="text-center mb-3">
            <?php if ($logo !== ''): ?>
                <img src="<?= e(base_url($logo)) ?>" alt="" class="receipt-logo mb-1">
            <?php endif; ?>
            <div class="h5 mb-0 font-weight-bold"><?= e(setting('store_name')) ?></div>
            <div class="small"><?= e(setting('store_address')) ?></div>
            <div class="small"><?= e(setting('store_mobile')) ?></div>
        </div>

        <div class="d-flex justify-content-between small border-top border-bottom py-1 mb-2">
            <span><strong><?= e($s['reference_no']) ?></strong></span>
            <span><?= e(format_datetime($s['sale_date'])) ?></span>
        </div>
        <div class="small mb-2">
            Customer:
            <?php if ($s['customer_id'] !== NULL): ?>
                <strong><?= e($s['customer_name']) ?></strong> (<?= e($s['customer_code']) ?>)
                <span class="d-print-none">· <a href="<?= site_url('customers/view/' . (int) $s['customer_id']) ?>">profile</a></span>
            <?php else: ?>
                <strong>Walk-in</strong>
            <?php endif; ?>
        </div>

        <table class="table table-sm receipt-items mb-2">
            <thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Price</th><th class="text-right">Total</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['product_name']) ?></td>
                    <td class="text-right text-nowrap"><?= e(format_qty($it['qty'])) ?> <?= e($it['unit']) ?></td>
                    <td class="text-right"><?= e(format_money($it['unit_price'], FALSE)) ?></td>
                    <td class="text-right"><?= e(format_money($it['line_total'], FALSE)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <table class="table table-sm table-borderless receipt-totals mb-2">
            <?php if (money_to_paisa($s['discount']) > 0): ?>
                <tr><td>Items total</td><td class="text-right"><?= e(format_money($s['items_subtotal'])) ?></td></tr>
                <tr><td>Discount</td><td class="text-right">- <?= e(format_money($s['discount'])) ?></td></tr>
            <?php endif; ?>
            <tr class="h6 font-weight-bold border-top"><td>Total</td><td class="text-right"><?= e(format_money($s['total_amount'])) ?></td></tr>
            <tr><td>Received</td><td class="text-right"><?= e(format_money($s['amount_received'])) ?></td></tr>
            <?php if (money_to_paisa($s['amount_due']) > 0): ?>
                <tr class="font-weight-bold"><td>Udhar (due)</td><td class="text-right"><?= e(format_money($s['amount_due'])) ?></td></tr>
            <?php endif; ?>
            <?php if ($s['balance_after'] !== NULL): ?>
                <tr class="border-top"><td>Previous balance</td><td class="text-right"><?= e(format_money($s['balance_before'])) ?></td></tr>
                <tr class="font-weight-bold"><td>Current balance</td><td class="text-right"><?= e(format_money($s['balance_after'])) ?></td></tr>
            <?php endif; ?>
        </table>

        <?php if ($s['notes'] !== NULL): ?>
            <div class="small mb-2">Note: <?= e($s['notes']) ?></div>
        <?php endif; ?>
        <div class="text-center small border-top pt-2"><?= e(setting('receipt_footer')) ?></div>
        <div class="text-center small text-muted">Served by <?= e($s['created_by_name']) ?></div>
    </div>
</div>
