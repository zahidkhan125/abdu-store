<?php defined('BASEPATH') OR exit('No direct script access allowed');
$this->load->view('reports/_toolbar', array('action' => 'reports/products', 'query' => array('from' => $from, 'to' => $to)));
$m   = function ($paisa) { return e(format_money($paisa, FALSE, TRUE)); };
$net = $totals['profit'] - $totals['discount'];
?>
<div class="row">
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Items sold</div>
        <div class="stat-value"><?= e(format_money($totals['sales_total'], TRUE, TRUE)) ?></div>
        <div class="stat-sub">before discounts</div>
    </div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Gross profit</div>
        <div class="stat-value <?= $totals['profit'] < 0 ? 'text-danger' : 'text-success' ?>"><?= e(format_money($totals['profit'], TRUE, TRUE)) ?></div>
        <div class="stat-sub">on items with a purchase price</div>
    </div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Discounts given</div>
        <div class="stat-value"><?= e(format_money($totals['discount'], TRUE, TRUE)) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Profit after discounts</div>
        <div class="stat-value <?= $net < 0 ? 'text-danger' : 'text-success' ?>"><?= e(format_money($net, TRUE, TRUE)) ?></div>
    </div></div></div>
</div>

<?php if ($totals['sales_unknown_cost'] > 0): ?>
    <div class="alert alert-warning small d-print-none">
        <i class="fas fa-info-circle"></i>
        <?= e(format_money($totals['sales_unknown_cost'], TRUE, TRUE)) ?> of sales were of products with no purchase price or custom items,
        so their profit is not known and not included. Add a purchase price to the product to count it in future sales.
    </div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 report-table">
            <thead>
            <tr>
                <th>Product</th>
                <th class="text-right">Qty sold</th>
                <th class="text-right">Sales</th>
                <th class="text-right">Cost</th>
                <th class="text-right">Profit</th>
                <th class="text-right">Margin</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( ! $rows): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No sales in this period.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r):
                $known_sales = money_to_paisa($r['sales_known_cost']);
                $partial     = $r['has_cost'] && money_to_paisa($r['sales_unknown_cost']) > 0;
            ?>
                <tr>
                    <td>
                        <?= e($r['product_name']) ?>
                        <?php if ((int) $r['is_custom'] === 1): ?><span class="badge badge-light border">custom item</span><?php endif; ?>
                        <?php if ($r['category_name'] !== NULL): ?><span class="small text-muted">&middot; <?= e($r['category_name']) ?></span><?php endif; ?>
                    </td>
                    <td class="text-right text-nowrap"><?= e(format_qty($r['qty']) . ' ' . $r['unit']) ?></td>
                    <td class="text-right"><?= e(format_money($r['sales_total'], FALSE)) ?></td>
                    <?php if ($r['has_cost']): ?>
                        <td class="text-right">
                            <?= e(format_money($r['cost_total'], FALSE)) ?>
                            <?php if ($partial): ?><span class="text-warning" title="Some sales had no purchase price and are not counted">*</span><?php endif; ?>
                        </td>
                        <td class="text-right <?= $r['profit'] < 0 ? 'text-danger' : 'text-success' ?>"><?= $m($r['profit']) ?></td>
                        <td class="text-right small"><?= $known_sales > 0 ? e(number_format($r['profit'] * 100 / $known_sales, 1)) . '%' : '' ?></td>
                    <?php else: ?>
                        <td class="text-right text-muted small" colspan="3"><?= (int) $r['is_custom'] === 1 ? 'no cost (not in product list)' : 'no purchase price' ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                <tr class="font-weight-bold">
                    <td>Total</td>
                    <td></td>
                    <td class="text-right"><?= $m($totals['sales_total']) ?></td>
                    <td class="text-right"><?= $m($totals['cost_total']) ?></td>
                    <td class="text-right"><?= $m($totals['profit']) ?></td>
                    <td class="text-right small"><?= $totals['sales_known_cost'] > 0 ? e(number_format($totals['profit'] * 100 / $totals['sales_known_cost'], 1)) . '%' : '' ?></td>
                </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
    <div class="card-footer small text-muted">
        Void sales are not counted. Cost uses the product's purchase price at the time of each sale.
        Profit per product is before the bill discount; discounts are taken off in "Profit after discounts".
    </div>
</div>
