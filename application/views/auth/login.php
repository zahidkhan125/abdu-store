<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Login | <?= e($store_name) ?></title>
    <link rel="stylesheet" href="<?= asset_url('vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('vendor/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
</head>
<body class="login-page">
<div class="login-card card shadow-sm">
    <div class="card-body p-4">
        <div class="text-center mb-4">
            <div class="login-icon"><i class="fas fa-store"></i></div>
            <h1 class="h4 mb-0"><?= e($store_name) ?></h1>
            <small class="text-muted">Sign in to continue</small>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><i class="fas fa-exclamation-circle"></i> <?= e($error) ?></div>
        <?php endif; ?>

        <?= form_open('login', array('autocomplete' => 'off')) ?>
            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-user fa-fw"></i></span></div>
                    <input type="text" class="form-control" id="username" name="username"
                           value="<?= e($username) ?>" maxlength="50" required autofocus>
                </div>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-lock fa-fw"></i></span></div>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-success btn-block btn-lg">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        <?= form_close() ?>
    </div>
</div>
</body>
</html>
