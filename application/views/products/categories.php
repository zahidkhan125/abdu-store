<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="mb-3">
    <a href="<?= site_url('products') ?>" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> Products</a>
</div>
<div class="row">
    <div class="col-lg-8 col-xl-6">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <span class="mr-auto"><i class="fas fa-tags"></i> Categories</span>
                <button type="button" class="btn btn-success btn-sm js-category-save" data-id="0" data-name="">
                    <i class="fas fa-plus"></i> Add category
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Name</th><th class="text-right">Products</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($categories)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No categories yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><?= e($c['name']) ?></td>
                            <td class="text-right"><?= (int) $c['product_count'] ?></td>
                            <td><?= status_badge($c['status']) ?></td>
                            <td class="text-right text-nowrap">
                                <button type="button" class="btn btn-sm btn-light js-category-save" title="Rename"
                                        data-id="<?= (int) $c['id'] ?>" data-name="<?= e($c['name']) ?>"><i class="fas fa-edit"></i></button>
                                <button type="button" class="btn btn-sm btn-light js-category-toggle"
                                        title="<?= $c['status'] === 'active' ? 'Deactivate' : 'Activate' ?>"
                                        data-id="<?= (int) $c['id'] ?>" data-name="<?= e($c['name']) ?>" data-status="<?= e($c['status']) ?>">
                                    <i class="fas <?= $c['status'] === 'active' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white small text-muted">
                Inactive categories are hidden when adding products. Their products are not changed.
            </div>
        </div>
    </div>
</div>
