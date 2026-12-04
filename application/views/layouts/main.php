<?php defined('BASEPATH') OR exit('No direct script access allowed');
$CI         =& get_instance();
$store_name = setting('store_name', 'General Store');
$segment    = $CI->uri->segment(1, 'dashboard');
$menu       = $CI->config->item('sidebar_menu');
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-name" content="<?= e($CI->security->get_csrf_token_name()) ?>">
    <meta name="csrf-hash" content="<?= e($CI->security->get_csrf_hash()) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <meta name="currency-symbol" content="<?= e(setting('currency_symbol', 'Rs.')) ?>">
    <meta name="whatsapp-open-with" content="<?= e(setting('whatsapp_open_with', 'auto')) ?>">
    <title><?= e($page_title ? $page_title . ' | ' . $store_name : $store_name) ?></title>
    <link rel="stylesheet" href="<?= asset_url('vendor/bootstrap/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('vendor/fontawesome/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('vendor/datatables/dataTables.bootstrap4.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('vendor/datatables/responsive.bootstrap4.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>">
</head>
<body>
<div class="app-wrapper" id="appWrapper">

    <!-- Sidebar -->
    <nav class="app-sidebar d-print-none" id="appSidebar">
        <a class="sidebar-brand" href="<?= site_url('dashboard') ?>">
            <i class="fas fa-store"></i> <span><?= e($store_name) ?></span>
        </a>
        <ul class="sidebar-nav">
            <?php foreach ($menu as $item): ?>
                <?php if ( ! user_can($item['permission'], $current_user)) continue; ?>
                <li class="<?= in_array($segment, $item['match'], TRUE) ? 'active' : '' ?>">
                    <a href="<?= site_url($item['url']) ?>">
                        <i class="fas <?= e($item['icon']) ?> fa-fw"></i> <?= e($item['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="sidebar-backdrop d-print-none" id="sidebarBackdrop"></div>

    <div class="app-main">
        <!-- Top bar -->
        <header class="app-topbar d-print-none">
            <button class="btn btn-link text-dark d-lg-none" id="sidebarToggle" aria-label="Menu">
                <i class="fas fa-bars fa-lg"></i>
            </button>
            <h1 class="topbar-title"><?= e($page_title) ?></h1>
            <div class="dropdown ml-auto">
                <a class="btn btn-light dropdown-toggle" href="#" data-toggle="dropdown">
                    <i class="fas fa-user-circle"></i>
                    <span class="d-none d-sm-inline"><?= e($current_user['name']) ?></span>
                    <span class="badge badge-secondary"><?= e(ucfirst($current_user['role'])) ?></span>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" href="<?= site_url('profile/change_password') ?>">
                        <i class="fas fa-key fa-fw"></i> Change password
                    </a>
                    <div class="dropdown-divider"></div>
                    <?= form_open('logout', array('class' => 'm-0')) ?>
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="fas fa-sign-out-alt fa-fw"></i> Logout
                        </button>
                    <?= form_close() ?>
                </div>
            </div>
        </header>

        <main class="app-content">
            <?php $this->load->view($content_view); ?>
        </main>
    </div>
</div>

<script src="<?= asset_url('vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= asset_url('vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset_url('vendor/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= asset_url('vendor/datatables/dataTables.bootstrap4.min.js') ?>"></script>
<script src="<?= asset_url('vendor/datatables/dataTables.responsive.min.js') ?>"></script>
<script src="<?= asset_url('vendor/datatables/responsive.bootstrap4.min.js') ?>"></script>
<script src="<?= asset_url('vendor/sweetalert2/sweetalert2.all.min.js') ?>"></script>
<script src="<?= asset_url('js/app.js') ?>"></script>
<script>
    App.flash(<?= json_encode(array(
        'success' => $CI->session->flashdata('success'),
        'error'   => $CI->session->flashdata('error'),
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
</script>
<?php if ( ! empty($page_scripts)): foreach ($page_scripts as $script): ?>
<script src="<?= asset_url($script) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
