<?php defined('BASEPATH') OR exit('No direct script access allowed');
$is_edit = $account !== NULL;
$is_me   = $is_edit && (int) $account['id'] === (int) $current_user['id'];
$min     = (int) $this->config->item('password_min_length');
?>
<div class="row justify-content-center">
    <div class="col-lg-6 col-xl-5">
        <div class="card">
            <div class="card-header">
                <i class="fas <?= $is_edit ? 'fa-user-edit' : 'fa-user-plus' ?>"></i>
                <?= $is_edit ? e($account['name']) : 'New user' ?>
            </div>
            <div class="card-body">
                <?= form_open($is_edit ? 'users/update/' . (int) $account['id'] : 'users/store',
                    array('id' => 'userForm', 'novalidate' => 'novalidate', 'autocomplete' => 'off')) ?>
                    <div class="form-group">
                        <label for="name">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="100" required autofocus
                               value="<?= e($is_edit ? $account['name'] : '') ?>">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="form-group">
                        <label for="username">Username <?= $is_edit ? '' : '<span class="text-danger">*</span>' ?></label>
                        <?php if ($is_edit): ?>
                            <input type="text" class="form-control" id="username" value="<?= e($account['username']) ?>" readonly>
                            <small class="form-text text-muted">The username cannot be changed.</small>
                        <?php else: ?>
                            <input type="text" class="form-control" id="username" name="username" maxlength="50" required
                                   autocapitalize="none" spellcheck="false" placeholder="e.g. ali">
                            <small class="form-text text-muted">Used to log in. Letters, numbers, dot, dash or underscore.</small>
                            <div class="invalid-feedback"></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="role">Role <span class="text-danger">*</span></label>
                        <select class="custom-select" id="role" name="role" <?= $is_me ? 'disabled' : '' ?>>
                            <?php foreach ($roles as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= ($is_edit ? $account['role'] : 'shopkeeper') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($is_me): ?>
                            <input type="hidden" name="role" value="<?= e($account['role']) ?>">
                            <small class="form-text text-muted">You cannot change your own role.</small>
                        <?php endif; ?>
                        <div class="invalid-feedback"></div>
                    </div>

                    <?php if ( ! $is_edit): ?>
                        <div class="form-row">
                            <div class="form-group col-sm-6">
                                <label for="password">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" maxlength="72"
                                       required autocomplete="new-password">
                                <small class="form-text text-muted">At least <?= $min ?> characters.</small>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="password_confirm">Repeat password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm" maxlength="72"
                                       required autocomplete="new-password">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="must_change_password" name="must_change_password" value="1" checked>
                                <label class="custom-control-label" for="must_change_password">Ask for a new password at first login</label>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex">
                        <a href="<?= site_url('users') ?>" class="btn btn-light mr-auto">Cancel</a>
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save</button>
                    </div>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
