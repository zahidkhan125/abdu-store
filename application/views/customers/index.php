<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center">
        <span class="mr-auto"><i class="fas fa-users"></i> All Customers</span>
        <?php if (user_can('customers.create')): ?>
            <a href="<?= site_url('customers/create') ?>" class="btn btn-success btn-sm">
                <i class="fas fa-user-plus"></i> Add customer
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="form-row mb-2">
            <div class="col-auto">
                <select id="filterStatus" class="custom-select custom-select-sm">
                    <option value="">All statuses</option>
                    <option value="active" selected>Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-auto">
                <div class="custom-control custom-checkbox mt-1">
                    <input type="checkbox" class="custom-control-input" id="filterBalance">
                    <label class="custom-control-label" for="filterBalance">Only with outstanding balance</label>
                </div>
            </div>
        </div>
        <table id="customersTable" class="table table-sm table-hover w-100"
               data-source="<?= site_url('customers/datatable') ?>"
               data-can-edit="<?= user_can('customers.edit') ? '1' : '0' ?>">
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Mobile</th>
                <th class="text-right">Balance</th>
                <th>Status</th>
                <th>Registered</th>
                <th class="text-right no-sort">Actions</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
