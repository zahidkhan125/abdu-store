<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center">
        <span class="mr-auto"><i class="fas fa-wallet"></i> Payments received</span>
        <?php if (user_can('payments.create')): ?>
            <a href="<?= site_url('payments/create') ?>" class="btn btn-success btn-sm">
                <i class="fas fa-hand-holding-usd"></i> Receive payment
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="form-row mb-2">
            <div class="col-auto mb-1">
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend"><span class="input-group-text">From</span></div>
                    <input type="date" class="form-control" id="filterFrom" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="col-auto mb-1">
                <div class="input-group input-group-sm">
                    <div class="input-group-prepend"><span class="input-group-text">To</span></div>
                    <input type="date" class="form-control" id="filterTo" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="col-auto mb-1">
                <select id="filterMethod" class="custom-select custom-select-sm">
                    <option value="">Any method</option>
                    <?php foreach ($methods as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto mb-1">
                <select id="filterStatus" class="custom-select custom-select-sm">
                    <option value="">All</option>
                    <option value="active">Active</option>
                    <option value="reversed">Reversed</option>
                </select>
            </div>
            <div class="col-auto mb-1">
                <button type="button" class="btn btn-sm btn-light" id="filterAllDates">All dates</button>
            </div>
        </div>
        <table id="paymentsTable" class="table table-sm table-hover w-100" data-source="<?= site_url('payments/datatable') ?>">
            <thead>
            <tr>
                <th>Ref #</th>
                <th>Date</th>
                <th>Customer</th>
                <th class="text-right">Amount</th>
                <th>Method</th>
                <th>Status</th>
            </tr>
            </thead>
            <tfoot>
            <tr class="font-weight-bold">
                <td colspan="3" class="text-right">Total received (excluding reversed):</td>
                <td class="text-right text-success" id="sumAmount"></td>
                <td colspan="2"></td>
            </tr>
            </tfoot>
        </table>
    </div>
</div>
