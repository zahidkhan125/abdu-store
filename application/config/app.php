<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Role permissions
|--------------------------------------------------------------------------
| Every controller action calls $this->require_permission('<key>').
| 'admin' holds '*' (everything). Add keys here when new actions are built.
| Keys not listed for a role are admin-only:
|   customers.edit      edit details, activate / deactivate
|   products.create     add products
|   products.edit       edit products and categories
|   products.stock      manual stock adjustment
|   sales.void          void a sale (reverses balance and stock)
|   payments.reverse    reverse a payment entered by mistake
|   adjustments.create  manual balance adjustment with a reason (and reversing one)
|   reports.view        reports (sales, profit, outstanding, stock)
|   users.manage        add / edit users, reset passwords
|   settings.edit       store details, logo, WhatsApp templates
|   backups.manage      database backups: list, backup now, download
*/
$config['role_permissions'] = array(
    'admin' => array('*'),
    'shopkeeper' => array(
        'dashboard.view',
        'customers.view',
        'customers.create',
        'products.view',
        'sales.view',
        'sales.create',
        'payments.view',
        'payments.create',
        'ledger.view',
        'whatsapp.prepare',
    ),
);

/*
|--------------------------------------------------------------------------
| Product units
|--------------------------------------------------------------------------
*/
$config['product_units'] = array(
    'piece'  => 'Piece',
    'kg'     => 'Kg',
    'gram'   => 'Gram',
    'litre'  => 'Litre',
    'ml'     => 'ml',
    'packet' => 'Packet',
    'dozen'  => 'Dozen',
    'box'    => 'Box',
    'bottle' => 'Bottle',
    'bag'    => 'Bag',
);

/*
|--------------------------------------------------------------------------
| Login protection
|--------------------------------------------------------------------------
*/
$config['login_max_attempts']   = 5;   // failed attempts before lock
$config['login_lock_minutes']   = 15;  // lock duration
$config['password_min_length']  = 6;

/*
|--------------------------------------------------------------------------
| Sidebar menu
|--------------------------------------------------------------------------
| Items are only shown when the user has the permission.
| 'match' = first URI segment(s) that highlight the item.
| 'section' = heading shown above the first visible item of each group.
*/
$config['sidebar_menu'] = array(
    array('section' => 'Main',    'label' => 'Dashboard', 'icon' => 'fa-tachometer-alt', 'url' => 'dashboard', 'permission' => 'dashboard.view', 'match' => array('dashboard')),
    array('section' => 'Billing', 'label' => 'New Sale',  'icon' => 'fa-cash-register',  'url' => 'sales/create', 'permission' => 'sales.create', 'match' => array()),
    array('section' => 'Billing', 'label' => 'Sales',     'icon' => 'fa-receipt',        'url' => 'sales',     'permission' => 'sales.view',     'match' => array('sales')),
    array('section' => 'Billing', 'label' => 'Receive Payment', 'icon' => 'fa-hand-holding-usd', 'url' => 'payments/create', 'permission' => 'payments.create', 'match' => array()),
    array('section' => 'Billing', 'label' => 'Payments',  'icon' => 'fa-wallet',         'url' => 'payments',  'permission' => 'payments.view',  'match' => array('payments')),
    array('section' => 'Records', 'label' => 'Customers', 'icon' => 'fa-users',          'url' => 'customers', 'permission' => 'customers.view', 'match' => array('customers')),
    array('section' => 'Records', 'label' => 'Products',  'icon' => 'fa-boxes',          'url' => 'products',  'permission' => 'products.view',  'match' => array('products')),
    array('section' => 'Admin',   'label' => 'Reports',   'icon' => 'fa-chart-bar',      'url' => 'reports',   'permission' => 'reports.view',   'match' => array('reports')),
    array('section' => 'Admin',   'label' => 'Users',     'icon' => 'fa-user-shield',    'url' => 'users',     'permission' => 'users.manage',   'match' => array('users')),
    array('section' => 'Admin',   'label' => 'Settings',  'icon' => 'fa-cog',            'url' => 'settings',  'permission' => 'settings.edit',  'match' => array('settings')),
    array('section' => 'Admin',   'label' => 'Backups',   'icon' => 'fa-database',       'url' => 'backups',   'permission' => 'backups.manage', 'match' => array('backups')),
);
