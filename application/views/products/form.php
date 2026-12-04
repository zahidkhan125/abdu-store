<?php defined('BASEPATH') OR exit('No direct script access allowed');
$is_edit = $product !== NULL;
$val = function ($key, $default = '') use ($product) {
    return $product !== NULL && isset($product[$key]) ? $product[$key] : $default;
};
$money_val = function ($key) use ($val) {
    $v = $val($key, NULL);
    return $v === NULL ? '' : format_money($v, FALSE);
};
$symbol  = e(setting('currency_symbol', 'Rs.'));
$tracked = (int) $val('track_stock', 0) === 1;
$reasons = array('opening' => 'Opening', 'sale' => 'Sale', 'sale_void' => 'Sale void', 'adjustment' => 'Adjustment');
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-xl-6 mb-3">
        <div class="card">
            <div class="card-header">
                <i class="fas <?= $is_edit ? 'fa-edit' : 'fa-plus' ?>"></i>
                <?= $is_edit ? e($product['name']) : 'New product' ?>
                <?= $is_edit ? status_badge($product['status']) : '' ?>
            </div>
            <div class="card-body">
                <?= form_open($is_edit ? 'products/update/' . (int) $product['id'] : 'products/store',
                    array('id' => 'productForm', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
                    <div class="form-group">
                        <label for="name">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="150" required autofocus
                               value="<?= e($val('name')) ?>">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-7">
                            <label for="category_id">Category</label>
                            <select class="custom-select" id="category_id" name="category_id">
                                <option value="">- None -</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= (int) $val('category_id') === (int) $c['id'] ? 'selected' : '' ?>>
                                        <?= e($c['name']) ?><?= $c['status'] === 'inactive' ? ' (inactive)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="form-group col-sm-5">
                            <label for="unit">Unit <span class="text-danger">*</span></label>
                            <select class="custom-select" id="unit" name="unit" required>
                                <?php foreach ($units as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $val('unit', 'piece') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="selling_price">Selling price</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><?= $symbol ?></span></div>
                                <input type="text" class="form-control" id="selling_price" name="selling_price"
                                       inputmode="decimal" value="<?= e($money_val('selling_price')) ?>">
                            </div>
                            <small class="form-text text-muted">Optional. Suggested price per unit; you can type any price when selling.</small>
                            <div class="invalid-feedback d-block"></div>
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="purchase_price">Purchase price</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><?= $symbol ?></span></div>
                                <input type="text" class="form-control" id="purchase_price" name="purchase_price"
                                       inputmode="decimal" value="<?= e($money_val('purchase_price')) ?>">
                            </div>
                            <small class="form-text text-muted">Optional, for your own reference.</small>
                            <div class="invalid-feedback d-block"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="track_stock" name="track_stock" value="1"
                                <?= $tracked ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="track_stock">Track stock for this product</label>
                        </div>
                        <small class="form-text text-muted">
                            Leave off for loose items you don't count. Sales will reduce tracked stock automatically.
                        </small>
                    </div>

                    <?php if ( ! $is_edit): ?>
                        <div class="form-group" id="openingStockGroup" <?= $tracked ? '' : 'style="display:none"' ?>>
                            <label for="opening_stock">Opening stock</label>
                            <input type="text" class="form-control" id="opening_stock" name="opening_stock"
                                   inputmode="decimal" placeholder="0">
                            <div class="invalid-feedback"></div>
                        </div>
                    <?php elseif ($tracked): ?>
                        <div class="alert alert-light border small">
                            <i class="fas fa-info-circle"></i>
                            Current stock <strong><?= e(format_qty($product['stock_qty'])) ?></strong>.
                            Use <em>Adjust stock</em> on the product list to change it.
                        </div>
                    <?php endif; ?>

                    <div class="d-flex">
                        <a href="<?= site_url('products') ?>" class="btn btn-light mr-auto">Cancel</a>
                        <?php if ($is_edit): ?>
                            <button type="button" class="btn btn-outline-<?= $product['status'] === 'active' ? 'secondary' : 'success' ?> mr-2 js-toggle-product"
                                    data-id="<?= (int) $product['id'] ?>" data-name="<?= e($product['name']) ?>" data-status="<?= e($product['status']) ?>">
                                <?= $product['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                            </button>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>

    <?php if ($is_edit && ($tracked || ! empty($movements))): ?>
        <div class="col-lg-5 col-xl-6 mb-3">
            <div class="card">
                <div class="card-header"><i class="fas fa-history"></i> Stock history <small class="text-muted">(last 50)</small></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Date</th><th>Type</th><th class="text-right">Qty</th><th>Reason</th><th>By</th></tr></thead>
                        <tbody>
                        <?php if (empty($movements)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">No stock movements yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($movements as $m): $out = strpos($m['qty_change'], '-') === 0; ?>
                            <tr>
                                <td class="text-nowrap"><?= e(format_datetime($m['movement_date'])) ?></td>
                                <td><?= e(isset($reasons[$m['reason']]) ? $reasons[$m['reason']] : $m['reason']) ?></td>
                                <td class="text-right font-weight-bold <?= $out ? 'text-danger' : 'text-success' ?>">
                                    <?= $out ? '' : '+' ?><?= e(format_qty($m['qty_change'])) ?>
                                </td>
                                <td><?= e($m['notes']) ?></td>
                                <td><?= e($m['created_by_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
