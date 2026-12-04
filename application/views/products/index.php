<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center">
        <span class="mr-auto"><i class="fas fa-boxes"></i> All Products</span>
        <?php if (user_can('products.edit')): ?>
            <a href="<?= site_url('products/categories') ?>" class="btn btn-outline-secondary btn-sm mr-2">
                <i class="fas fa-tags"></i> Categories
            </a>
        <?php endif; ?>
        <?php if (user_can('products.create')): ?>
            <a href="<?= site_url('products/create') ?>" class="btn btn-success btn-sm">
                <i class="fas fa-plus"></i> Add product
            </a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="form-row mb-2">
            <div class="col-auto mb-1">
                <select id="filterCategory" class="custom-select custom-select-sm">
                    <option value="">All categories</option>
                    <option value="none">No category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto mb-1">
                <select id="filterStatus" class="custom-select custom-select-sm">
                    <option value="">All statuses</option>
                    <option value="active" selected>Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-auto mb-1">
                <select id="filterStock" class="custom-select custom-select-sm">
                    <option value="">Any stock</option>
                    <option value="tracked">Stock tracked</option>
                    <option value="out">Out of stock</option>
                </select>
            </div>
        </div>
        <table id="productsTable" class="table table-sm table-hover w-100"
               data-source="<?= site_url('products/datatable') ?>"
               data-can-edit="<?= user_can('products.edit') ? '1' : '0' ?>"
               data-can-stock="<?= user_can('products.stock') ? '1' : '0' ?>">
            <thead>
            <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Unit</th>
                <th class="text-right">Price</th>
                <th class="text-right">Stock</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
            </tr>
            </thead>
        </table>
    </div>
</div>

<?php if (user_can('products.stock')): ?>
<div class="modal fade" id="stockModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="stockForm" novalidate autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-dolly"></i> Adjust stock</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2"><strong id="stockProductName"></strong><br>
                    <span class="text-muted small">Current stock: <span id="stockCurrent"></span></span></p>
                <div class="form-group">
                    <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                        <label class="btn btn-outline-success active">
                            <input type="radio" name="direction" value="in" checked> <i class="fas fa-plus"></i> Add
                        </label>
                        <label class="btn btn-outline-danger">
                            <input type="radio" name="direction" value="out"> <i class="fas fa-minus"></i> Remove
                        </label>
                    </div>
                    <div class="invalid-feedback d-block"></div>
                </div>
                <div class="form-group">
                    <label for="stockQty">Quantity</label>
                    <input type="text" class="form-control" id="stockQty" name="qty" inputmode="decimal" required>
                    <div class="invalid-feedback"></div>
                </div>
                <div class="form-group mb-0">
                    <label for="stockNotes">Reason</label>
                    <input type="text" class="form-control" id="stockNotes" name="notes" maxlength="255" required
                           placeholder="e.g. New delivery, damaged, stock count">
                    <div class="invalid-feedback"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
