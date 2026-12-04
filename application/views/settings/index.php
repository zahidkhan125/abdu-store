<?php defined('BASEPATH') OR exit('No direct script access allowed');
$logo = setting('store_logo');
?>
<?= form_open_multipart('settings/save', array('id' => 'settingsForm', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
<div class="row">
    <div class="col-lg-6 mb-3">
        <!-- Store -->
        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-store"></i> Store details</div>
            <div class="card-body">
                <p class="small text-muted">Shown on receipts, statements and in WhatsApp messages.</p>
                <div class="form-group">
                    <label for="store_name">Store name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="store_name" name="store_name" maxlength="100" required
                           value="<?= e(setting('store_name')) ?>">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="form-group">
                    <label for="store_address">Address</label>
                    <input type="text" class="form-control" id="store_address" name="store_address" maxlength="255"
                           value="<?= e(setting('store_address')) ?>">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="form-group">
                    <label for="store_mobile">Phone number(s)</label>
                    <input type="text" class="form-control" id="store_mobile" name="store_mobile" maxlength="30"
                           value="<?= e(setting('store_mobile')) ?>">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="form-group">
                    <label for="receipt_footer">Receipt footer</label>
                    <input type="text" class="form-control" id="receipt_footer" name="receipt_footer" maxlength="255"
                           value="<?= e(setting('receipt_footer')) ?>">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="form-group mb-0">
                    <label for="logo">Logo</label>
                    <div class="d-flex align-items-center">
                        <?php if ($logo !== ''): ?>
                            <img src="<?= e(base_url($logo)) ?>" alt="Current logo" class="settings-logo mr-3" id="currentLogo">
                        <?php endif; ?>
                        <div class="flex-grow-1">
                            <input type="file" class="form-control-file" id="logo" name="logo"
                                   accept="image/png,image/jpeg,image/gif,image/webp">
                            <small class="form-text text-muted">PNG, JPG, GIF or WebP, up to 1 MB. Printed at the top of receipts.</small>
                            <div class="invalid-feedback d-block"></div>
                            <?php if ($logo !== ''): ?>
                                <div class="custom-control custom-checkbox mt-1">
                                    <input type="checkbox" class="custom-control-input" id="remove_logo" name="remove_logo" value="1">
                                    <label class="custom-control-label small" for="remove_logo">Remove the logo</label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sales & stock -->
        <div class="card">
            <div class="card-header"><i class="fas fa-boxes"></i> Money &amp; stock</div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-sm-6">
                        <label for="currency_symbol">Currency symbol <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="currency_symbol" name="currency_symbol" maxlength="10" required
                               value="<?= e(setting('currency_symbol', 'Rs.')) ?>">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-group col-sm-6">
                        <label for="low_stock_level">Low stock level</label>
                        <input type="text" class="form-control" id="low_stock_level" name="low_stock_level" inputmode="decimal"
                               value="<?= e(setting('low_stock_level', '5')) ?>">
                        <small class="form-text text-muted">Stock report marks products at or below this quantity.</small>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="allow_negative_stock" name="allow_negative_stock" value="1"
                        <?= setting('allow_negative_stock', '1') === '1' ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="allow_negative_stock">Allow selling more than the stock in hand</label>
                </div>
                <small class="form-text text-muted">
                    When off, a sale is refused if a stock-tracked product would go below 0.
                </small>
            </div>
        </div>
    </div>

    <!-- WhatsApp -->
    <div class="col-lg-6 mb-3">
        <div class="card">
            <div class="card-header"><i class="fab fa-whatsapp"></i> WhatsApp messages</div>
            <div class="card-body">
                <div class="custom-control custom-switch mb-3">
                    <input type="checkbox" class="custom-control-input" id="whatsapp_enabled" name="whatsapp_enabled" value="1"
                        <?= setting('whatsapp_enabled', '1') === '1' ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="whatsapp_enabled">Show WhatsApp buttons</label>
                </div>
                <div class="form-group">
                    <label for="whatsapp_open_with">Open WhatsApp with</label>
                    <select class="custom-select" id="whatsapp_open_with" name="whatsapp_open_with">
                        <?php foreach ($open_with as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= setting('whatsapp_open_with', 'auto') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"></div>
                </div>
                <?php foreach ($templates as $key => $t): ?>
                    <div class="form-group">
                        <label for="<?= e($key) ?>"><?= e($t['label']) ?> <span class="text-danger">*</span></label>
                        <textarea class="form-control wa-message" id="<?= e($key) ?>" name="<?= e($key) ?>" rows="7"
                                  maxlength="2000" required><?= e(setting($key)) ?></textarea>
                        <div class="invalid-feedback"></div>
                        <small class="form-text text-muted">
                            Insert:
                            <?php foreach ($t['placeholders'] as $p): ?>
                                <button type="button" class="btn btn-link btn-sm p-0 mr-1 js-placeholder"
                                        data-target="<?= e($key) ?>"><?= e('{{' . $p . '}}') ?></button>
                            <?php endforeach; ?>
                        </small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="settings-actions text-right mb-3">
    <button type="submit" class="btn btn-success btn-lg"><i class="fas fa-save"></i> Save settings</button>
</div>
<?= form_close() ?>
