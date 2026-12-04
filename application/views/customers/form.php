<?php defined('BASEPATH') OR exit('No direct script access allowed');
$is_edit = $customer !== NULL;
$val = function ($key, $default = '') use ($customer) {
    return $customer !== NULL && isset($customer[$key]) ? $customer[$key] : $default;
};
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-xl-6">
        <div class="card">
            <div class="card-header">
                <i class="fas <?= $is_edit ? 'fa-user-edit' : 'fa-user-plus' ?>"></i>
                <?= $is_edit ? e($customer['customer_code'] . ' - ' . $customer['name']) : 'New customer' ?>
            </div>
            <div class="card-body">
                <?= form_open($is_edit ? 'customers/update/' . (int) $customer['id'] : 'customers/store',
                    array('id' => 'customerForm', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
                    <div class="form-group">
                        <label for="name">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="100" required autofocus
                               value="<?= e($val('name')) ?>">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="mobile">Mobile <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="mobile" name="mobile" maxlength="20" required
                                   placeholder="0300-1234567" inputmode="tel"
                                   value="<?= e($is_edit ? format_pk_mobile($customer['mobile']) : '') ?>">
                            <small class="form-text text-muted">Used for WhatsApp messages.</small>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="registered_at">Registered on <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="registered_at" name="registered_at" required
                                   max="<?= date('Y-m-d') ?>" value="<?= e($val('registered_at', date('Y-m-d'))) ?>">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2" maxlength="255"><?= e($val('address')) ?></textarea>
                        <div class="invalid-feedback"></div>
                    </div>

                    <?php if ( ! $is_edit): ?>
                        <div class="form-group">
                            <label for="opening_balance">Opening balance (old udhar)</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><?= e(setting('currency_symbol', 'Rs.')) ?></span>
                                </div>
                                <input type="text" class="form-control" id="opening_balance" name="opening_balance"
                                       inputmode="decimal" placeholder="0">
                            </div>
                            <small class="form-text text-muted">
                                Amount the customer already owes. It is posted to the ledger and cannot be edited later.
                            </small>
                            <div class="invalid-feedback d-block"></div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-light border small mb-3">
                            <i class="fas fa-info-circle"></i>
                            Current balance <strong><?= e(format_money($customer['current_balance'])) ?></strong>
                            can only change through sales, payments or adjustments.
                        </div>
                    <?php endif; ?>

                    <div class="d-flex">
                        <a href="<?= $is_edit ? site_url('customers/view/' . (int) $customer['id']) : site_url('customers') ?>"
                           class="btn btn-light mr-auto">Cancel</a>
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
