<?php defined('BASEPATH') OR exit('No direct script access allowed');
$symbol = e(setting('currency_symbol', 'Rs.'));
$c      = $customer;
?>
<div class="row justify-content-center">
    <div class="col-lg-7 col-xl-6">
        <div class="card">
            <div class="card-header"><i class="fas fa-hand-holding-usd"></i> Receive payment (udhar recovery)</div>
            <div class="card-body">
                <?= form_open('payments/store', array('id' => 'paymentForm', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
                    <input type="hidden" name="request_token" value="<?= e($request_token) ?>">
                    <input type="hidden" name="customer_id" id="customerId" value="<?= $c ? (int) $c['id'] : '' ?>">

                    <div class="form-group">
                        <label>Customer <span class="text-danger">*</span></label>
                        <div id="customerPicker" class="position-relative <?= $c ? 'd-none' : '' ?>">
                            <input type="text" class="form-control" id="customerSearch" <?= $c ? '' : 'autofocus' ?>
                                   placeholder="Type name, code or mobile..."
                                   data-source="<?= site_url('customers/lookup') ?>">
                        </div>
                        <div id="customerChosen" class="border rounded p-2 <?= $c ? '' : 'd-none' ?>">
                            <div class="d-flex align-items-start">
                                <div class="mr-auto">
                                    <div class="font-weight-bold" id="customerName"><?= $c ? e($c['name']) : '' ?></div>
                                    <div class="small text-muted" id="customerMeta">
                                        <?= $c ? e($c['customer_code'] . ' · ' . format_pk_mobile($c['mobile'])) : '' ?>
                                        <?= $c && $c['status'] === 'inactive' ? ' · inactive' : '' ?>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-light" id="customerClear" title="Change customer">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="mt-1">Current balance:
                                <strong id="customerBalance" data-balance="<?= $c ? e($c['current_balance']) : '0' ?>">
                                    <?= $c ? e(format_money($c['current_balance'])) : '' ?>
                                </strong>
                            </div>
                        </div>
                        <div class="invalid-feedback d-block" id="customerError"></div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="amount">Amount received <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text"><?= $symbol ?></span></div>
                                <input type="text" class="form-control form-control-lg font-weight-bold" id="amount" name="amount"
                                       inputmode="decimal" required <?= $c ? 'autofocus' : '' ?>>
                            </div>
                            <button type="button" class="btn btn-link btn-sm p-0 <?= $c && money_to_paisa($c['current_balance'], TRUE) > 0 ? '' : 'd-none' ?>"
                                    id="btnFullBalance">Pay full balance</button>
                            <div class="invalid-feedback d-block"></div>
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="method">Method <span class="text-danger">*</span></label>
                            <select class="custom-select custom-select-lg" id="method" name="method">
                                <?php foreach ($methods as $key => $label): ?>
                                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>

                    <div class="alert alert-light border py-2 small" id="balancePreview" style="display:none">
                        Balance after this payment: <strong id="balanceAfter"></strong>
                        <span class="text-success d-none" id="advanceNote">(advance: the store will owe the customer)</span>
                    </div>

                    <div class="form-group">
                        <label for="reference_text">Reference</label>
                        <input type="text" class="form-control" id="reference_text" name="reference_text" maxlength="100"
                               placeholder="Bank / JazzCash / Easypaisa transaction id, cheque no. (optional)">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <input type="text" class="form-control" id="notes" name="notes" maxlength="255">
                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="d-flex">
                        <a href="<?= $c ? site_url('customers/view/' . (int) $c['id']) : site_url('payments') ?>" class="btn btn-light mr-auto">Cancel</a>
                        <button type="submit" class="btn btn-success btn-lg" id="savePayment"><i class="fas fa-check"></i> Save payment</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
