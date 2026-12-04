-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 10:42 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 7.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `store_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `ci_sessions`
--

CREATE TABLE `ci_sessions` (
  `id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `timestamp` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `data` blob NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ci_sessions`
--

INSERT INTO `ci_sessions` (`id`, `ip_address`, `timestamp`, `data`) VALUES
('3snnhnu7aneti47v2dhh869qqcu75d45', '127.0.0.1', 1796369670, 0x5f5f63695f6c6173745f726567656e65726174657c693a313739363336393637303b696e74656e6465645f75726c7c733a303a22223b),
('dt5vs5rdkthn5l6fd2vp9fm2m9uab2nc', '127.0.0.1', 1796365170, 0x5f5f63695f6c6173745f726567656e65726174657c693a313739363336353137303b),
('efp86rjpt8mgll1tioiu3dqegmv3s5uk', '127.0.0.1', 1796369677, 0x5f5f63695f6c6173745f726567656e65726174657c693a313739363336393637373b696e74656e6465645f75726c7c733a393a2264617368626f617264223b),
('iq1oe1punqr7l621fvq7si2pp906mt05', '127.0.0.1', 1796369742, 0x5f5f63695f6c6173745f726567656e65726174657c693a313739363336393734313b696e74656e6465645f75726c7c733a393a2264617368626f617264223b),
('qebclqfcubd319q5jrcvglqtm38mnk94', '::1', 1796377060, 0x5f5f63695f6c6173745f726567656e65726174657c693a313739363337363933343b757365725f69647c693a313b);

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_code` varchar(20) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `mobile` varchar(15) NOT NULL COMMENT 'Normalised: 923XXXXXXXXX',
  `address` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `current_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `registered_at` date NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `customer_code`, `name`, `mobile`, `address`, `status`, `current_balance`, `registered_at`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'CUST-00001', 'zahid', '923110525057', 'Rawalpindi', 'active', 1500.00, '2026-12-04', 1, '2026-12-04 11:23:55', '2026-12-04 14:24:03'),
(2, 'CUST-00002', 'Shawaiz', '923318203084', 'Kamra', 'active', 420.00, '2026-12-04', 1, '2026-12-04 14:27:10', '2026-12-04 14:36:06');

-- --------------------------------------------------------

--
-- Table structure for table `customer_adjustments`
--

CREATE TABLE `customer_adjustments` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference_no` varchar(20) DEFAULT NULL,
  `request_token` char(32) NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `adjustment_date` datetime NOT NULL,
  `direction` enum('debit','credit') NOT NULL COMMENT 'debit = increases balance',
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `customer_ledger`
--

CREATE TABLE `customer_ledger` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `entry_date` datetime NOT NULL,
  `entry_type` enum('OPENING','SALE','SALE_RECEIPT','PAYMENT','SALE_VOID','SALE_RECEIPT_VOID','PAYMENT_REVERSAL','ADJUSTMENT') NOT NULL,
  `source_type` enum('customer','sale','payment','adjustment') NOT NULL,
  `source_id` int(10) UNSIGNED NOT NULL,
  `reference_no` varchar(20) NOT NULL,
  `description` varchar(255) NOT NULL,
  `debit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `customer_ledger`
--

INSERT INTO `customer_ledger` (`id`, `customer_id`, `entry_date`, `entry_type`, `source_type`, `source_id`, `reference_no`, `description`, `debit`, `credit`, `created_by`, `created_at`) VALUES
(1, 1, '2026-12-04 11:45:32', 'SALE', 'sale', 1, 'S-000001', 'Sale S-000001', 350.00, 0.00, 1, '2026-12-04 11:45:32'),
(2, 1, '2026-12-04 11:48:12', 'SALE', 'sale', 3, 'S-000003', 'Sale S-000003', 200.00, 0.00, 1, '2026-12-04 11:48:12'),
(3, 1, '2026-12-04 11:54:30', 'PAYMENT', 'payment', 1, 'P-000001', 'Payment received (Cash)', 0.00, 300.00, 1, '2026-12-04 11:54:30'),
(4, 1, '2026-12-04 12:24:46', 'SALE', 'sale', 4, 'S-000004', 'Sale S-000004', 200.00, 0.00, 1, '2026-12-04 12:24:46'),
(5, 1, '2026-12-04 14:24:03', 'SALE', 'sale', 5, 'S-000005', 'Sale S-000005', 1050.00, 0.00, 1, '2026-12-04 14:24:03'),
(6, 2, '2026-12-04 14:36:06', 'SALE', 'sale', 6, 'S-000006', 'Sale S-000006', 420.00, 0.00, 1, '2026-12-04 14:36:06');

-- --------------------------------------------------------

--
-- Table structure for table `customer_payments`
--

CREATE TABLE `customer_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference_no` varchar(20) DEFAULT NULL,
  `request_token` char(32) NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `payment_date` datetime NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `method` enum('cash','bank','other') NOT NULL DEFAULT 'cash',
  `reference_text` varchar(100) DEFAULT NULL COMMENT 'Bank txn id / cheque no.',
  `notes` varchar(255) DEFAULT NULL,
  `balance_before` decimal(12,2) NOT NULL,
  `balance_after` decimal(12,2) NOT NULL,
  `status` enum('active','reversed') NOT NULL DEFAULT 'active',
  `reversal_reason` varchar(255) DEFAULT NULL,
  `reversed_by` int(10) UNSIGNED DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `customer_payments`
--

INSERT INTO `customer_payments` (`id`, `reference_no`, `request_token`, `customer_id`, `payment_date`, `amount`, `method`, `reference_text`, `notes`, `balance_before`, `balance_after`, `status`, `reversal_reason`, `reversed_by`, `reversed_at`, `recorded_by`, `created_at`, `updated_at`) VALUES
(1, 'P-000001', 'bf563f890e5c7995bd52f582820e8605', 1, '2026-12-04 11:54:30', 300.00, 'cash', NULL, NULL, 550.00, 250.00, 'active', NULL, NULL, NULL, 1, '2026-12-04 11:54:30', '2026-12-04 11:54:30');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `unit` varchar(20) NOT NULL DEFAULT 'piece',
  `purchase_price` decimal(12,2) DEFAULT NULL,
  `selling_price` decimal(12,2) DEFAULT NULL COMMENT 'Suggested price; the sale screen can change it',
  `track_stock` tinyint(1) NOT NULL DEFAULT 0,
  `stock_qty` decimal(12,3) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `unit`, `purchase_price`, `selling_price`, `track_stock`, `stock_qty`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'Rice', 'kg', NULL, NULL, 0, NULL, 'active', 1, '2026-12-04 11:35:52', '2026-12-04 11:36:20'),
(2, 1, 'Sugar', 'kg', NULL, NULL, 0, NULL, 'active', 1, '2026-12-04 11:37:02', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_categories`
--

CREATE TABLE `product_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_categories`
--

INSERT INTO `product_categories` (`id`, `name`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Grocery', 'active', '2026-12-04 11:35:26', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(10) UNSIGNED NOT NULL,
  `reference_no` varchar(20) DEFAULT NULL,
  `request_token` char(32) NOT NULL,
  `customer_id` int(10) UNSIGNED DEFAULT NULL,
  `sale_date` datetime NOT NULL,
  `items_subtotal` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `amount_received` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount_due` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('paid','partial','credit') NOT NULL,
  `balance_before` decimal(12,2) DEFAULT NULL,
  `balance_after` decimal(12,2) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `status` enum('completed','void') NOT NULL DEFAULT 'completed',
  `void_reason` varchar(255) DEFAULT NULL,
  `voided_by` int(10) UNSIGNED DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `reference_no`, `request_token`, `customer_id`, `sale_date`, `items_subtotal`, `discount`, `total_amount`, `amount_received`, `amount_due`, `payment_status`, `balance_before`, `balance_after`, `notes`, `status`, `void_reason`, `voided_by`, `voided_at`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'S-000001', 'eefe6c41aaa9c58624ee254cbc13f627', 1, '2026-12-04 11:45:32', 350.00, 0.00, 350.00, 0.00, 350.00, 'credit', 0.00, 350.00, 'udhar', 'completed', NULL, NULL, NULL, 1, '2026-12-04 11:45:32', '2026-12-04 11:45:32'),
(2, 'S-000002', '9f34c21f6a5e1780746fdbdf9f76a2e4', 1, '2026-12-04 11:46:17', 200.00, 200.00, 0.00, 0.00, 0.00, 'paid', 350.00, 350.00, NULL, 'void', 'wrong', 1, '2026-12-04 11:47:25', 1, '2026-12-04 11:46:17', '2026-12-04 11:47:25'),
(3, 'S-000003', '824239068e88d46a10ba7f7417795e1e', 1, '2026-12-04 11:48:12', 200.00, 0.00, 200.00, 0.00, 200.00, 'credit', 350.00, 550.00, NULL, 'completed', NULL, NULL, NULL, 1, '2026-12-04 11:48:12', '2026-12-04 11:48:12'),
(4, 'S-000004', 'ceffc74882e2d5031f401296b53c0eeb', 1, '2026-12-04 12:24:46', 200.00, 0.00, 200.00, 0.00, 200.00, 'credit', 250.00, 450.00, NULL, 'completed', NULL, NULL, NULL, 1, '2026-12-04 12:24:46', '2026-12-04 12:24:46'),
(5, 'S-000005', '19cec63bcce95820e6e5ce72cbcc265c', 1, '2026-12-04 14:24:03', 1050.00, 0.00, 1050.00, 0.00, 1050.00, 'credit', 450.00, 1500.00, NULL, 'completed', NULL, NULL, NULL, 1, '2026-12-04 14:24:03', '2026-12-04 14:24:03'),
(6, 'S-000006', '00c383074411e79ed1b784d566542cf3', 2, '2026-12-04 14:36:06', 420.00, 0.00, 420.00, 0.00, 420.00, 'credit', 0.00, 420.00, NULL, 'completed', NULL, NULL, NULL, 1, '2026-12-04 14:36:06', '2026-12-04 14:36:06');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `sale_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'NULL = custom item typed on the bill',
  `product_name` varchar(150) NOT NULL COMMENT 'Snapshot at time of sale',
  `unit` varchar(20) NOT NULL COMMENT 'Snapshot at time of sale',
  `qty` decimal(10,3) NOT NULL,
  `list_price` decimal(12,2) NOT NULL COMMENT 'Product price at time of sale',
  `cost_price` decimal(12,2) DEFAULT NULL COMMENT 'Product purchase price at time of sale (NULL = unknown), for profit reports',
  `unit_price` decimal(12,2) NOT NULL COMMENT 'Price actually charged',
  `line_total` decimal(12,2) NOT NULL,
  `price_overridden` tinyint(1) NOT NULL DEFAULT 0
) ;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `product_name`, `unit`, `qty`, `list_price`, `cost_price`, `unit_price`, `line_total`, `price_overridden`) VALUES
(1, 1, 1, 'Rice', 'kg', 1.000, 0.00, NULL, 350.00, 350.00, 0),
(2, 2, 2, 'Sugar', 'kg', 1.000, 0.00, NULL, 200.00, 200.00, 0),
(3, 3, 2, 'Sugar', 'kg', 1.000, 0.00, NULL, 200.00, 200.00, 0),
(4, 4, 1, 'Rice', 'kg', 1.000, 0.00, NULL, 200.00, 200.00, 0),
(5, 5, 2, 'Sugar', 'kg', 1.000, 0.00, NULL, 450.00, 450.00, 0),
(6, 5, 1, 'Rice', 'kg', 1.000, 0.00, NULL, 600.00, 600.00, 0),
(7, 6, NULL, 'Oil', '', 1.000, 0.00, NULL, 420.00, 420.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `movement_date` datetime NOT NULL,
  `qty_change` decimal(12,3) NOT NULL COMMENT 'negative = out',
  `reason` enum('opening','sale','sale_void','adjustment') NOT NULL,
  `source_type` varchar(20) DEFAULT NULL,
  `source_id` int(10) UNSIGNED DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `store_settings`
--

CREATE TABLE `store_settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `store_settings`
--

INSERT INTO `store_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('allow_negative_stock', '1', '2026-12-04 11:42:04'),
('currency', 'PKR', NULL),
('currency_symbol', 'Rs.', NULL),
('low_stock_level', '5', NULL),
('receipt_footer', 'Thank you for shopping with us!', NULL),
('store_address', 'Main Bazaar, Buner', '2026-12-04 12:38:35'),
('store_logo', '', NULL),
('store_mobile', '03001234567', NULL),
('store_name', 'My General Store', NULL),
('store_whatsapp', '923001234567', NULL),
('whatsapp_balance_template', 'Assalam-o-Alaikum {{customer_name}},\n\nThis is a reminder from {{store_name}}.\nYour current outstanding balance is Rs. {{current_balance}}.\n\nThank you!', NULL),
('whatsapp_enabled', '1', NULL),
('whatsapp_open_with', 'auto', NULL),
('whatsapp_payment_template', 'Assalam-o-Alaikum {{customer_name}},\n\nWe have received your payment of Rs. {{payment_amount}} ({{reference_no}}).\n\nPrevious Balance: Rs. {{previous_balance}}\nPayment Received: Rs. {{payment_amount}}\nRemaining Balance: Rs. {{current_balance}}\n\nThank you!\n{{store_name}}', NULL),
('whatsapp_sale_template', 'Assalam-o-Alaikum {{customer_name}},\n\nThank you for shopping at {{store_name}}.\n\nYour purchase details ({{reference_no}}):\n\n{{item_list}}\n\nPurchase Total: Rs. {{sale_amount}}\nAmount Received: Rs. {{received_amount}}\nPrevious Outstanding: Rs. {{previous_balance}}\n\nYour Current Outstanding Balance: Rs. {{current_balance}}\n\nThank you!', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','shopkeeper') NOT NULL DEFAULT 'shopkeeper',
  `can_override_price` tinyint(1) NOT NULL DEFAULT 0,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `failed_logins` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password_hash`, `role`, `can_override_price`, `must_change_password`, `status`, `failed_logins`, `locked_until`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', 'admin', '$2y$10$0WlZbVnxidBpiDZAIJI4DO.1x/24EBb7vlBlo166T8mDzMHkXWFCi', 'admin', 1, 0, 'active', 0, NULL, '2026-12-04 11:10:52', '2026-12-04 11:03:43', '2026-12-04 11:11:33');

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_logs`
--

CREATE TABLE `whatsapp_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED DEFAULT NULL,
  `template_key` varchar(50) NOT NULL,
  `source_type` varchar(20) DEFAULT NULL,
  `source_id` int(10) UNSIGNED DEFAULT NULL,
  `phone` varchar(15) NOT NULL,
  `message` text NOT NULL,
  `channel` enum('click_to_chat','cloud_api') NOT NULL DEFAULT 'click_to_chat',
  `status` enum('prepared','sent','delivered','read','failed') NOT NULL DEFAULT 'prepared',
  `provider_message_id` varchar(100) DEFAULT NULL,
  `api_response` text DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whatsapp_logs`
--

INSERT INTO `whatsapp_logs` (`id`, `customer_id`, `template_key`, `source_type`, `source_id`, `phone`, `message`, `channel`, `status`, `provider_message_id`, `api_response`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'whatsapp_sale_template', 'sale', 1, '923110525057', 'Assalam-o-Alaikum zahid,\n\nThank you for shopping at My General Store.\n\nYour purchase details (S-000001):\n\n- Rice: 1 kg x 350 = 350\n\nPurchase Total: Rs. 350\nAmount Received: Rs. 0\nPrevious Outstanding: Rs. 0\n\nYour Current Outstanding Balance: Rs. 350\n\nThank you!', 'click_to_chat', 'prepared', NULL, NULL, 1, '2026-12-04 12:08:06', NULL),
(2, 1, 'whatsapp_sale_template', 'sale', 1, '923110525057', 'Assalam-o-Alaikum zahid,\n\nThank you for shopping at My General Store.\n\nYour purchase details (S-000001):\n\n- Rice: 1 kg x 350 = 350\n\nPurchase Total: Rs. 350\nAmount Received: Rs. 0\nPrevious Outstanding: Rs. 0\n\nYour Current Outstanding Balance: Rs. 350\n\nThank you!', 'click_to_chat', 'prepared', NULL, NULL, 1, '2026-12-04 12:12:10', NULL),
(3, 1, 'whatsapp_sale_template', 'sale', 4, '923110525057', 'Assalam-o-Alaikum zahid,\n\nThank you for shopping at My General Store.\n\nYour purchase details (S-000004):\n\n- Rice: 1 kg x 200 = 200\n\nPurchase Total: Rs. 200\nAmount Received: Rs. 0\nPrevious Outstanding: Rs. 250\n\nYour Current Outstanding Balance: Rs. 450\n\nThank you!', 'click_to_chat', 'prepared', NULL, NULL, 1, '2026-12-04 12:24:46', NULL),
(4, 1, 'whatsapp_sale_template', 'sale', 5, '923110525057', 'Assalam-o-Alaikum zahid,\n\nThank you for shopping at My General Store.\n\nYour purchase details (S-000005):\n\n- Sugar: 1 kg x 450 = 450\n- Rice: 1 kg x 600 = 600\n\nPurchase Total: Rs. 1,050\nAmount Received: Rs. 0\nPrevious Outstanding: Rs. 450\n\nYour Current Outstanding Balance: Rs. 1,500\n\nThank you!', 'click_to_chat', 'prepared', NULL, NULL, 1, '2026-12-04 14:24:03', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ci_sessions`
--
ALTER TABLE `ci_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ci_sessions_timestamp` (`timestamp`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_customers_mobile` (`mobile`),
  ADD UNIQUE KEY `uq_customers_code` (`customer_code`),
  ADD KEY `idx_customers_name` (`name`),
  ADD KEY `idx_customers_status` (`status`),
  ADD KEY `idx_customers_balance` (`current_balance`),
  ADD KEY `fk_customers_created_by` (`created_by`);

--
-- Indexes for table `customer_adjustments`
--
ALTER TABLE `customer_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_adjustments_token` (`request_token`),
  ADD UNIQUE KEY `uq_adjustments_reference` (`reference_no`),
  ADD KEY `idx_adjustments_customer` (`customer_id`),
  ADD KEY `fk_adjustments_created_by` (`created_by`);

--
-- Indexes for table `customer_ledger`
--
ALTER TABLE `customer_ledger`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ledger_source` (`source_type`,`source_id`,`entry_type`),
  ADD KEY `idx_ledger_customer_date` (`customer_id`,`entry_date`,`id`),
  ADD KEY `idx_ledger_reference` (`reference_no`),
  ADD KEY `fk_ledger_created_by` (`created_by`);

--
-- Indexes for table `customer_payments`
--
ALTER TABLE `customer_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_payments_token` (`request_token`),
  ADD UNIQUE KEY `uq_payments_reference` (`reference_no`),
  ADD KEY `idx_payments_date_status` (`payment_date`,`status`),
  ADD KEY `idx_payments_customer_date` (`customer_id`,`payment_date`),
  ADD KEY `fk_payments_recorded_by` (`recorded_by`),
  ADD KEY `fk_payments_reversed_by` (`reversed_by`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_name` (`name`),
  ADD KEY `idx_products_status` (`status`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `fk_products_created_by` (`created_by`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categories_name` (`name`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_sales_token` (`request_token`),
  ADD UNIQUE KEY `uq_sales_reference` (`reference_no`),
  ADD KEY `idx_sales_date_status` (`sale_date`,`status`),
  ADD KEY `idx_sales_customer_date` (`customer_id`,`sale_date`),
  ADD KEY `fk_sales_created_by` (`created_by`),
  ADD KEY `fk_sales_voided_by` (`voided_by`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sale_items_sale` (`sale_id`),
  ADD KEY `idx_sale_items_product` (`product_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_product_date` (`product_id`,`movement_date`),
  ADD KEY `fk_stock_created_by` (`created_by`);

--
-- Indexes for table `store_settings`
--
ALTER TABLE `store_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`);

--
-- Indexes for table `whatsapp_logs`
--
ALTER TABLE `whatsapp_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_wa_customer` (`customer_id`),
  ADD KEY `idx_wa_source` (`source_type`,`source_id`),
  ADD KEY `idx_wa_provider_id` (`provider_message_id`),
  ADD KEY `fk_wa_created_by` (`created_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `customer_adjustments`
--
ALTER TABLE `customer_adjustments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_ledger`
--
ALTER TABLE `customer_ledger`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_payments`
--
ALTER TABLE `customer_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `whatsapp_logs`
--
ALTER TABLE `whatsapp_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customers_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `customer_adjustments`
--
ALTER TABLE `customer_adjustments`
  ADD CONSTRAINT `fk_adjustments_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_adjustments_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);

--
-- Constraints for table `customer_ledger`
--
ALTER TABLE `customer_ledger`
  ADD CONSTRAINT `fk_ledger_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_ledger_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);

--
-- Constraints for table `customer_payments`
--
ALTER TABLE `customer_payments`
  ADD CONSTRAINT `fk_payments_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `fk_payments_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_payments_reversed_by` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`),
  ADD CONSTRAINT `fk_products_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `fk_sales_voided_by` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_stock_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_stock_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `whatsapp_logs`
--
ALTER TABLE `whatsapp_logs`
  ADD CONSTRAINT `fk_wa_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_wa_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
