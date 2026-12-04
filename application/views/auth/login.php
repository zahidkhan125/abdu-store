<?php defined('BASEPATH') OR exit('No direct script access allowed');
$logo = setting('store_logo');
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Login | <?= e($store_name) ?></title>
    <link rel="stylesheet" href="<?= asset_url('vendor/poppins/poppins.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('vendor/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
</head>
<body class="login-page">
<div class="login-brand">
    <?php if ($logo !== ''): ?>
        <img src="<?= e(base_url($logo)) ?>" alt="">
    <?php else: ?>
        <span class="sidebar-brand-icon"><i class="fas fa-store"></i></span>
    <?php endif; ?>
    <span><?= e($store_name) ?></span>
</div>
<div class="login-card card">
    <div class="card-body">
        <div class="text-center mb-4">
            <h1 class="login-title">Login to your account</h1>
            <small class="text-muted">Sales, udhar and payments for <?= e($store_name) ?></small>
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
            <div class="form-group mb-4">
                <label for="password">Password</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-lock fa-fw"></i></span></div>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        <?= form_close() ?>
    </div>
</div>
</body>
</html>
