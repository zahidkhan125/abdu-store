<?php defined('BASEPATH') OR exit('No direct script access allowed');
$symbol = e(setting('currency_symbol', 'Rs.'));
?>
<?= form_open('sales/store', array('id' => 'saleForm', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
<input type="hidden" name="request_token" value="<?= e($request_token) ?>">
<input type="hidden" name="customer_id" id="customerId" value="">

<div class="row">
    <!-- Items -->
    <div class="col-lg-8 mb-3">
        <div class="card h-100">
            <div class="card-header"><i class="fas fa-shopping-basket"></i> Items</div>
            <div class="card-body pb-0 flex-grow-0">
                <div class="form-group position-relative">
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
                        <input type="text" class="form-control form-control-lg" id="productSearch"
                               placeholder="Type a product name to add it..." autofocus
                               data-source="<?= site_url('products/lookup') ?>">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-primary" id="addCustomItem"
                                    title="Sell an item that is not in the product list: type its name and price on the bill">
                                <i class="fas fa-plus"></i> <span class="d-none d-sm-inline">Custom item</span>
                            </button>
                        </div>
                    </div>
                    <div class="invalid-feedback d-block" id="itemsError"></div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 sale-items" id="itemsTable">
                    <thead>
                    <tr>
                        <th>Product</th>
                        <th style="width: 130px">Qty</th>
                        <th style="width: 150px">Price (<?= $symbol ?>)</th>
                        <th class="text-right" style="width: 120px">Total</th>
                        <th style="width: 40px"></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr class="empty-row"><td colspan="5" class="text-center text-muted py-4">No items yet. Search above to add products.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Customer & totals -->
    <div class="col-lg-4 mb-3">
        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-user"></i> Customer</div>
            <div class="card-body">
                <div id="customerPicker" class="form-group position-relative mb-0">
                    <input type="text" class="form-control" id="customerSearch"
                           placeholder="Walk-in. Type to choose a customer..."
                           data-source="<?= site_url('customers/lookup') ?>">
                    <small class="form-text text-muted">Leave empty for a walk-in (cash) sale.</small>
                    <div class="invalid-feedback d-block" id="customerError"></div>
                </div>
                <div id="customerChosen" class="d-none">
                    <div class="d-flex align-items-start">
                        <div class="mr-auto">
                            <div class="font-weight-bold" id="customerName"></div>
                            <div class="small text-muted" id="customerMeta"></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-light" id="customerClear" title="Remove customer">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="small mt-2">Previous balance: <strong id="customerBalance"></strong></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body sale-totals">
                <div class="d-flex justify-content-between mb-2">
                    <span>Items total</span><strong id="subtotalText"><?= $symbol ?> 0</strong>
                </div>
                <div class="form-group form-row align-items-center mb-2">
                    <label for="discount" class="col-5 col-form-label py-0">Discount</label>
                    <div class="col-7">
                        <input type="text" class="form-control form-control-sm text-right" id="discount" name="discount"
                               inputmode="decimal" placeholder="0">
                    </div>
                    <div class="col-12"><div class="invalid-feedback d-block text-right"></div></div>
                </div>
                <div class="d-flex justify-content-between border-top pt-2 mb-2 h5">
                    <span>Total</span><strong id="totalText"><?= $symbol ?> 0</strong>
                </div>
                <div class="form-group form-row align-items-center mb-1">
                    <label for="amountReceived" class="col-5 col-form-label py-0">Received</label>
                    <div class="col-7">
                        <input type="text" class="form-control text-right font-weight-bold" id="amountReceived"
                               name="amount_received" inputmode="decimal" placeholder="0">
                    </div>
                    <div class="col-12"><div class="invalid-feedback d-block text-right"></div></div>
                </div>
                <div class="text-right mb-2" id="receivedButtons">
                    <button type="button" class="btn btn-link btn-sm p-0 mr-2" id="btnFull">Full amount</button>
                    <button type="button" class="btn btn-link btn-sm p-0 text-danger" id="btnCredit">All udhar (0)</button>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Udhar (due)</span><strong id="dueText" class="text-danger"><?= $symbol ?> 0</strong>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-3 d-none" id="newBalanceRow">
                    <span>Customer's new balance</span><strong id="newBalanceText"></strong>
                </div>
                <div class="form-group">
                    <input type="text" class="form-control form-control-sm" name="notes" maxlength="255" placeholder="Notes (optional)">
                    <div class="invalid-feedback"></div>
                </div>
                <?php if (whatsapp_allowed()): ?>
                    <button type="button" class="btn btn-whatsapp btn-lg btn-block mb-2 d-none" id="saveSaleWhatsapp"
                            title="Save the sale and open WhatsApp with the purchase details">
                        <i class="fab fa-whatsapp"></i> Save &amp; WhatsApp
                    </button>
                <?php endif; ?>
                <button type="submit" class="btn btn-success btn-lg btn-block" id="saveSale">
                    <i class="fas fa-check"></i> Save sale
                </button>
            </div>
        </div>
    </div>
</div>
<?= form_close() ?>
