<?php defined('BASEPATH') OR exit('No direct script access allowed');
$options = array('' => 'All tracked products', 'low' => 'Low stock (' . format_qty($low) . ' or less)', 'out' => 'Out of stock');
$extra = '<select name="filter" class="custom-select custom-select-sm mr-2" aria-label="Show">';
foreach ($options as $k => $label) {
    $extra .= '<option value="' . e($k) . '"' . ($filter === $k ? ' selected' : '') . '>' . e($label) . '</option>';
}
$extra .= '</select>';
$this->load->view('reports/_toolbar', array('action' => 'reports/stock', 'extra' => $extra, 'query' => array('filter' => $filter)));
$low_milli = qty_to_milli($low);
?>
<div class="row">
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Products</div>
        <div class="stat-value"><?= count($rows) ?></div>
        <div class="stat-sub"><?= e($options[$filter]) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3 mb-3"><div class="card stat-card"><div class="card-body">
        <div class="stat-label">Stock value</div>
        <div class="stat-value"><?= e(format_money($value, TRUE, TRUE)) ?></div>
        <div class="stat-sub">at purchase price<?= $unvalued ? ', ' . (int) $unvalued . ' without a price' : '' ?></div>
    </div></div></div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 report-table">
            <thead>
            <tr>
                <th>Product</th>
                <th class="text-right">In stock</th>
                <th class="text-right">Purchase price</th>
                <th class="text-right">Selling price</th>
                <th class="text-right">Stock value</th>
            </tr>
            </thead>
            <tbody>
            <?php if ( ! $rows): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No products to show.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r):
                $out = (float) $r['stock_qty'] <= 0;
                $is_low = ! $out && $low_milli !== NULL && qty_to_milli($r['stock_qty']) <= $low_milli;
            ?>
                <tr>
                    <td>
                        <?= e($r['name']) ?>
                        <?php if ($r['category_name'] !== NULL): ?><span class="small text-muted">&middot; <?= e($r['category_name']) ?></span><?php endif; ?>
                    </td>
                    <td class="text-right font-weight-bold text-nowrap <?= $out ? 'text-danger' : ($is_low ? 'text-warning' : '') ?>">
                        <?= e(format_qty($r['stock_qty']) . ' ' . $r['unit']) ?>
                        <?php if ($out): ?><span class="badge badge-danger">Out</span>
                        <?php elseif ($is_low): ?><span class="badge badge-warning">Low</span><?php endif; ?>
                    </td>
                    <td class="text-right"><?= $r['purchase_price'] !== NULL ? e(format_money($r['purchase_price'], FALSE)) : '<span class="text-muted">-</span>' ?></td>
                    <td class="text-right"><?= $r['selling_price'] !== NULL ? e(format_money($r['selling_price'], FALSE)) : '<span class="text-muted">-</span>' ?></td>
                    <td class="text-right"><?= $r['stock_value'] !== NULL ? e(format_money($r['stock_value'], FALSE)) : '<span class="text-muted">-</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                <tr class="font-weight-bold">
                    <td colspan="4">Total</td>
                    <td class="text-right"><?= e(format_money($value, FALSE, TRUE)) ?></td>
                </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
    <div class="card-footer small text-muted">
        Only active products with "track stock" on are listed. The low stock level is set in
        <a href="<?= site_url('settings') ?>">Settings</a>.
    </div>
</div>
