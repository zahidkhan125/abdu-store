<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center">
        <span class="mr-auto"><i class="fas fa-receipt"></i> Sales</span>
        <?php if (user_can('sales.create')): ?>
            <a href="<?= site_url('sales/create') ?>" class="btn btn-success btn-sm">
                <i class="fas fa-cash-register"></i> New sale
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="form-row mb-2">
            <div class="col-auto mb-1">
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend"><span class="input-group-text">From</span></div>
                    <input type="date" class="form-control" id="filterFrom" value="<?= e(is_valid_date((string) $this->input->get('from')) ? $this->input->get('from') : date('Y-m-d')) ?>">
                </div>
            </div>
            <div class="col-auto mb-1">
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend"><span class="input-group-text">To</span></div>
                    <input type="date" class="form-control" id="filterTo" value="<?= e(is_valid_date((string) $this->input->get('to')) ? $this->input->get('to') : date('Y-m-d')) ?>">
                </div>
            </div>
            <div class="col-auto mb-1">
                <select id="filterPayment" class="custom-select custom-select-sm">
                    <option value="">Any payment</option>
                    <option value="paid">Paid</option>
                    <option value="partial">Partial</option>
                    <option value="credit">Credit (udhar)</option>
                </select>
            </div>
            <div class="col-auto mb-1">
                <select id="filterStatus" class="custom-select custom-select-sm">
                    <option value="">All</option>
                    <option value="completed">Completed</option>
                    <option value="void">Void</option>
                </select>
            </div>
            <div class="col-auto mb-1">
                <button type="button" class="btn btn-sm btn-light" id="filterAllDates">All dates</button>
            </div>
        </div>
        <table id="salesTable" class="table table-sm table-hover w-100" data-source="<?= site_url('sales/datatable') ?>">
            <thead>
            <tr>
                <th>Ref #</th>
                <th>Date</th>
                <th>Customer</th>
                <th class="text-right">Total</th>
                <th class="text-right">Received</th>
                <th class="text-right">Due</th>
                <th>Status</th>
            </tr>
            </thead>
            <tfoot>
            <tr class="font-weight-bold">
                <td colspan="3" class="text-right">Totals (excluding void):</td>
                <td class="text-right" id="sumTotal"></td>
                <td class="text-right" id="sumReceived"></td>
                <td class="text-right text-danger" id="sumDue"></td>
                <td></td>
            </tr>
            </tfoot>
        </table>
    </div>
</div>
