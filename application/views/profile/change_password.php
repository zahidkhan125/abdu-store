<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <?php if ($forced): ?>
            <div class="alert alert-warning">
                <i class="fas fa-shield-alt"></i> For security, please set a new password before continuing.
            </div>
        <?php endif; ?>
        <div class="card">
            <div class="card-body">
                <?php if (validation_errors()): ?>
                    <div class="alert alert-danger py-2"><?= validation_errors('<div>', '</div>') ?></div>
                <?php endif; ?>
                <?= form_open('profile/change_password', array('data-once' => '1')) ?>
                    <div class="form-group">
                        <label for="current_password">Current password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password"
                               minlength="<?= (int) $this->config->item('password_min_length') ?>" maxlength="72" required>
                        <small class="form-text text-muted">At least <?= (int) $this->config->item('password_min_length') ?> characters.</small>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm new password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" class="btn btn-success btn-block"><i class="fas fa-save"></i> Save password</button>
                <?= form_close() ?>
            </div>
        </div>
    </div>
</div>
