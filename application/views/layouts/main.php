<?php defined('BASEPATH') OR exit('No direct script access allowed');
$CI         =& get_instance();
$store_name = setting('store_name', 'General Store');
$store_logo = setting('store_logo');
$menu       = $CI->config->item('sidebar_menu');

// Active menu item = the one whose URL is the longest prefix of the current
// path (so "sales/create" lights New Sale, "sales/view/5" lights Sales).
$path   = trim(uri_string(), '/');
$path   = $path === '' ? 'dashboard' : $path;
$active = NULL;
foreach ($menu as $i => $item) {
    if (($path === $item['url'] || strpos($path . '/', $item['url'] . '/') === 0)
        && ($active === NULL || strlen($item['url']) > strlen($menu[$active]['url']))) {
        $active = $i;
    }
}

// Initials for the avatar in the top bar.
$parts    = preg_split('/\s+/u', trim($current_user['name']));
$initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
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
    <link rel="stylesheet" href="<?= asset_url('vendor/poppins/poppins.css') ?>">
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
        <a class="sidebar-brand" href="<?= site_url('dashboard') ?>" title="<?= e($store_name) ?>">
            <?php if ($store_logo !== ''): ?>
                <img src="<?= e(base_url($store_logo)) ?>" alt="" class="sidebar-logo">
            <?php else: ?>
                <span class="sidebar-brand-icon"><i class="fas fa-store"></i></span>
            <?php endif; ?>
            <span class="sidebar-brand-name"><?= e($store_name) ?></span>
        </a>
        <ul class="sidebar-nav">
            <?php $section = NULL;
            foreach ($menu as $i => $item):
                if ( ! user_can($item['permission'], $current_user)) continue;
                $item_section = isset($item['section']) ? $item['section'] : '';
                if ($item_section !== $section):
                    $section = $item_section; ?>
                    <li class="sidebar-section"><?= e($section) ?></li>
                <?php endif; ?>
                <li class="<?= $i === $active ? 'active' : '' ?>">
                    <a href="<?= site_url($item['url']) ?>">
                        <i class="fas <?= e($item['icon']) ?> fa-fw"></i> <span><?= e($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="sidebar-backdrop d-print-none" id="sidebarBackdrop"></div>

    <div class="app-main">
        <!-- Top bar -->
        <header class="app-topbar d-print-none">
            <button class="btn topbar-btn mr-2" id="sidebarToggle" aria-label="Menu" title="Menu">
                <i class="fas fa-th-large"></i>
            </button>

            <?php if (user_can('customers.view', $current_user)): ?>
                <div class="topbar-search position-relative">
                    <i class="fas fa-search topbar-search-icon"></i>
                    <input type="search" class="form-control" id="globalCustomerSearch" autocomplete="off"
                           placeholder="Find a customer by name, code or mobile..."
                           data-source="customers/lookup?all=1">
                </div>
            <?php endif; ?>

            <div class="ml-auto d-flex align-items-center">
                <?php if (user_can('sales.create', $current_user)): ?>
                    <a href="<?= site_url('sales/create') ?>" class="btn btn-primary btn-sm mr-2 d-none d-md-inline-block">
                        <i class="fas fa-cash-register"></i> New Sale
                    </a>
                <?php endif; ?>
                <div class="dropdown">
                    <a class="topbar-user" href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="avatar"><?= e($initials) ?></span>
                        <span class="d-none d-sm-inline-block text-left ml-2 topbar-user-text">
                            <span class="d-block font-weight-600"><?= e($current_user['name']) ?></span>
                            <small class="text-muted"><?= e(ucfirst($current_user['role'])) ?></small>
                        </span>
                        <i class="fas fa-chevron-down small text-muted ml-2"></i>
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
            </div>
        </header>

        <main class="app-content">
            <div class="page-header d-print-none">
                <h1 class="page-title"><?= e($page_title) ?></h1>
                <?php if ($page_title && $path !== 'dashboard'): ?>
                    <ol class="page-breadcrumb">
                        <li><a href="<?= site_url('dashboard') ?>"><i class="fas fa-home"></i> Dashboard</a></li>
                        <?php if ($active !== NULL && $menu[$active]['url'] !== $path && $menu[$active]['label'] !== $page_title): ?>
                            <li><a href="<?= site_url($menu[$active]['url']) ?>"><?= e($menu[$active]['label']) ?></a></li>
                        <?php endif; ?>
                        <li class="current"><?= e($page_title) ?></li>
                    </ol>
                <?php endif; ?>
            </div>
            <?php $this->load->view($content_view); ?>
        </main>

        <footer class="app-footer d-print-none">
            <span>&copy; <?= date('Y') ?> <?= e($store_name) ?></span>
            <span class="text-muted">General Store &amp; Udhar Management</span>
        </footer>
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
