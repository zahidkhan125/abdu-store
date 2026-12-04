<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="card">
    <div class="card-header d-flex align-items-center">
        <span class="mr-auto"><i class="fas fa-user-shield"></i> Users</span>
        <a href="<?= site_url('users/create') ?>" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Add user</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Status</th>
                <th>Last login</th>
                <th class="text-right">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u):
                $is_me  = (int) $u['id'] === (int) $current_user['id'];
                $locked = $u['locked_until'] !== NULL && strtotime($u['locked_until']) > time();
            ?>
                <tr class="<?= $u['status'] === 'inactive' ? 'text-muted' : '' ?>">
                    <td>
                        <?= e($u['name']) ?>
                        <?php if ($is_me): ?><span class="badge badge-light border">You</span><?php endif; ?>
                    </td>
                    <td><code><?= e($u['username']) ?></code></td>
                    <td><?= $u['role'] === 'admin'
                            ? '<span class="badge badge-primary">Admin</span>'
                            : '<span class="badge badge-info">Shopkeeper</span>' ?></td>
                    <td>
                        <?= status_badge($u['status']) ?>
                        <?php if ($locked): ?>
                            <span class="badge badge-danger" title="Too many wrong passwords. Reset the password to unlock now.">Locked</span>
                        <?php endif; ?>
                        <?php if ((int) $u['must_change_password'] === 1): ?>
                            <span class="badge badge-warning" title="Must choose a new password at next login">New password</span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= $u['last_login_at'] ? e(format_datetime($u['last_login_at'])) : '<span class="text-muted">Never</span>' ?></td>
                    <td class="text-right text-nowrap">
                        <a href="<?= site_url('users/edit/' . (int) $u['id']) ?>" class="btn btn-sm btn-light" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button type="button" class="btn btn-sm btn-light js-reset-password" title="Reset password"
                                data-id="<?= (int) $u['id'] ?>" data-name="<?= e($u['name']) ?>">
                            <i class="fas fa-key"></i>
                        </button>
                        <?php if ( ! $is_me): ?>
                            <button type="button" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?> js-toggle-user"
                                    data-id="<?= (int) $u['id'] ?>" data-name="<?= e($u['name']) ?>" data-status="<?= e($u['status']) ?>"
                                    title="<?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                <i class="fas <?= $u['status'] === 'active' ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-muted">
        Users are never deleted, so their name stays on the sales and payments they recorded. Deactivate a user to stop their login.
        Admins can do everything; shopkeepers can make sales, receive payments, add customers and send WhatsApp messages.
    </div>
</div>
