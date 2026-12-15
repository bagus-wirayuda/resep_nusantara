-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 15, 2026 at 04:45 PM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `resep_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_migrations`
--

CREATE TABLE `app_migrations` (
  `version` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_migrations`
--

INSERT INTO `app_migrations` (`version`, `applied_at`) VALUES
('20261130_content_review', '2026-11-30 16:14:25'),
('20261130_legacy_compatibility', '2026-11-30 15:35:12'),
('20261130_mvc', '2026-11-30 15:31:15'),
('20261206_legacy_products', '2026-12-06 11:30:11'),
('20261206_marketplace', '2026-12-06 10:47:06'),
('20261206_simple_accounts', '2026-12-06 10:47:11');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cash_expenses`
--

CREATE TABLE `cash_expenses` (
  `id` bigint NOT NULL,
  `expense_date` date NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(14,0) UNSIGNED NOT NULL,
  `product_id` int DEFAULT NULL,
  `stock_quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `notes` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int NOT NULL,
  `transaction_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `donor_user_id` int NOT NULL,
  `recipe_id` int DEFAULT NULL,
  `recipe_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipe_creator_user_id` int DEFAULT NULL,
  `purpose` enum('creator','site','both','orphanage') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(65,0) UNSIGNED NOT NULL,
  `creator_amount` decimal(65,0) UNSIGNED NOT NULL DEFAULT '0',
  `site_amount` decimal(65,0) UNSIGNED NOT NULL DEFAULT '0',
  `orphanage_amount` decimal(65,0) UNSIGNED NOT NULL DEFAULT '0',
  `message` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `payment_method` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Simulasi',
  `gateway_transaction_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qris_url` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Berhasil (Simulasi)',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `request_key` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `favorit`
--

CREATE TABLE `favorit` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `resep_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `komentar`
--

CREATE TABLE `komentar` (
  `id` int NOT NULL,
  `resep_id` int NOT NULL,
  `user_id` int NOT NULL,
  `parent_id` int DEFAULT NULL,
  `komentar` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `komentar_suka`
--

CREATE TABLE `komentar_suka` (
  `id` bigint NOT NULL,
  `komentar_id` int NOT NULL,
  `user_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` bigint NOT NULL,
  `identifier_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `identifier_hash`, `created_at`) VALUES
(6, '297fc2a6e29df85970f35990e4110774689be9793b5ff5654d7df93731592e9a', '2026-12-12 13:49:14'),
(7, '297fc2a6e29df85970f35990e4110774689be9793b5ff5654d7df93731592e9a', '2026-12-12 13:49:19');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `recipe_id` int DEFAULT NULL,
  `comment_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`, `recipe_id`, `comment_id`) VALUES
(51, 13, 'Resep Anda terbit', 'Rendang Daging Sapi telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 16, NULL),
(52, 14, 'Resep Anda terbit', 'Nasi Goreng Kampung telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 17, NULL),
(53, 15, 'Resep Anda terbit', 'Soto Ayam Bening telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 18, NULL),
(54, 16, 'Resep Anda terbit', 'Sate Ayam Bumbu Kacang telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 19, NULL),
(55, 17, 'Resep Anda terbit', 'Klepon Pandan telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 20, NULL),
(56, 18, 'Resep Anda terbit', 'Gado-gado Sayur telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 21, NULL),
(57, 21, 'Resep Anda terbit', 'Wedang Jahe Serai telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 22, NULL),
(58, 14, 'Resep Anda terbit', 'Nasi Kuning Tumpeng telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 23, NULL),
(59, 18, 'Resep Anda terbit', 'Kari Ayam telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 24, NULL),
(60, 17, 'Resep Anda terbit', 'Kue Putu Ayu telah disetujui.', 'info', 1, '2026-12-01 05:55:42', 25, NULL),
(61, 13, 'Pesanan baru', 'RN-261212-B38730BA siap diproses.', 'info', 0, '2026-12-12 13:43:22', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint NOT NULL,
  `order_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int NOT NULL,
  `idempotency_key` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shipping_address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtotal` decimal(14,0) UNSIGNED NOT NULL,
  `shipping_fee` decimal(14,0) UNSIGNED NOT NULL,
  `points_used` int UNSIGNED NOT NULL DEFAULT '0',
  `discount_amount` decimal(14,0) UNSIGNED NOT NULL DEFAULT '0',
  `total` decimal(14,0) UNSIGNED NOT NULL,
  `payment_method` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_status` enum('Pending','Paid','Failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `order_status` enum('Pending','Paid','Processing','Shipped','Completed','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `address` text COLLATE utf8mb4_unicode_ci,
  `request_key` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `user_id`, `idempotency_key`, `recipient_name`, `phone`, `shipping_address`, `subtotal`, `shipping_fee`, `points_used`, `discount_amount`, `total`, `payment_method`, `payment_status`, `order_status`, `created_at`, `paid_at`, `updated_at`, `address`, `request_key`) VALUES
(3, 'RN-261201-81FC57BF', 13, '3539e707c922d7f7d4cb95f5dd9e030d41821f79522c251f61ff0ae2e3235032', 'dapur.sari', '081356327655', 'gfhgfhgfhgf', '18000', '0', 0, '0', '18000', 'Simulasi', 'Pending', 'Pending', '2026-12-01 13:20:00', NULL, '2026-12-01 13:20:00', NULL, '3539e707c922d7f7d4cb95f5dd9e030d41821f79522c251f61ff0ae2e3235032'),
(4, 'RN-261212-B38730BA', 19, '7af2ab385dcd90a4aaa7e0ad93083f8b4003913ff74933334adf892fdc86049c', 'customer', '08176652212', 'asdasdasdasdsad', '18000', '0', 0, '0', '18000', 'Simulasi', 'Paid', 'Paid', '2026-12-12 13:42:46', '2026-12-12 21:43:22', '2026-12-12 13:43:22', NULL, '7af2ab385dcd90a4aaa7e0ad93083f8b4003913ff74933334adf892fdc86049c');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint NOT NULL,
  `order_id` bigint NOT NULL,
  `product_id` int NOT NULL,
  `seller_user_id` int DEFAULT NULL,
  `product_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit_price` decimal(12,0) UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `line_total` decimal(14,0) UNSIGNED NOT NULL,
  `subtotal` bigint UNSIGNED NOT NULL DEFAULT '0',
  `fulfillment_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `seller_user_id`, `product_name`, `unit_price`, `quantity`, `line_total`, `subtotal`, `fulfillment_status`) VALUES
(3, 3, 126, 13, 'Bumbu Rendang Padang 100 g', '18000', 1, '18000', 0, 'Pending'),
(4, 4, 126, 13, 'Bumbu Rendang Padang 100 g', '18000', 1, '18000', 0, 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `order_payments`
--

CREATE TABLE `order_payments` (
  `id` bigint NOT NULL,
  `order_id` bigint NOT NULL,
  `payment_reference` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(14,0) UNSIGNED NOT NULL,
  `status` enum('Pending','Paid','Failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `points_transactions`
--

CREATE TABLE `points_transactions` (
  `id` bigint NOT NULL,
  `user_id` int NOT NULL,
  `points_delta` int NOT NULL,
  `source_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_id` bigint NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reference_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'recipe',
  `reference_id` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `points_transactions`
--

INSERT INTO `points_transactions` (`id`, `user_id`, `points_delta`, `source_type`, `source_id`, `description`, `created_at`, `reference_type`, `reference_id`) VALUES
(7, 13, 20, 'recipe_approval', 16, 'Resep terbit: Rendang Daging Sapi', '2026-12-01 05:55:42', 'recipe', 16),
(8, 14, 20, 'recipe_approval', 17, 'Resep terbit: Nasi Goreng Kampung', '2026-12-01 05:55:42', 'recipe', 17),
(9, 15, 20, 'recipe_approval', 18, 'Resep terbit: Soto Ayam Bening', '2026-12-01 05:55:42', 'recipe', 18),
(10, 16, 20, 'recipe_approval', 19, 'Resep terbit: Sate Ayam Bumbu Kacang', '2026-12-01 05:55:42', 'recipe', 19),
(11, 17, 20, 'recipe_approval', 20, 'Resep terbit: Klepon Pandan', '2026-12-01 05:55:42', 'recipe', 20),
(12, 18, 20, 'recipe_approval', 21, 'Resep terbit: Gado-gado Sayur', '2026-12-01 05:55:42', 'recipe', 21),
(13, 21, 20, 'recipe_approval', 22, 'Resep terbit: Wedang Jahe Serai', '2026-12-01 05:55:42', 'recipe', 22),
(14, 14, 20, 'recipe_approval', 23, 'Resep terbit: Nasi Kuning Tumpeng', '2026-12-01 05:55:42', 'recipe', 23),
(15, 18, 20, 'recipe_approval', 24, 'Resep terbit: Kari Ayam', '2026-12-01 05:55:42', 'recipe', 24),
(16, 17, 20, 'recipe_approval', 25, 'Resep terbit: Kue Putu Ayu', '2026-12-01 05:55:42', 'recipe', 25);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `owner_user_id` int DEFAULT NULL,
  `name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,0) UNSIGNED NOT NULL,
  `stock` int UNSIGNED NOT NULL DEFAULT '0',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `seller_user_id` int DEFAULT NULL,
  `approval_status` enum('Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Approved',
  `rejection_reason` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `moderation_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Approved'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `owner_user_id`, `name`, `description`, `category`, `price`, `stock`, `image`, `is_active`, `created_at`, `updated_at`, `seller_user_id`, `approval_status`, `rejection_reason`, `moderation_status`) VALUES
(7, 21, 'Gula Aren Serbuk 250 g', 'Gula aren berbentuk serbuk untuk minuman jahe dan adonan kue. Kemasan 250 g.', 'Pelengkap dapur', '31500', 24, 'catalog-gula-aren-serbuk-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 21, 'Approved', '', 'Approved'),
(8, 21, 'Gula Aren Serbuk 100 g', 'Gula aren berbentuk serbuk untuk minuman jahe dan adonan kue. Kemasan 100 g.', 'Pelengkap dapur', '14000', 41, 'catalog-gula-aren-serbuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 21, 'Approved', '', 'Approved'),
(9, 17, 'Tepung Beras 250 g', 'Tepung beras untuk campuran adonan kue tradisional dan pelapis gorengan. Kemasan 250 g.', 'Pelengkap dapur', '20500', 58, 'catalog-tepung-beras-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 17, 'Approved', '', 'Approved'),
(10, 17, 'Tepung Beras 100 g', 'Tepung beras untuk campuran adonan kue tradisional dan pelapis gorengan. Kemasan 100 g.', 'Pelengkap dapur', '9000', 75, 'catalog-tepung-beras-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 17, 'Approved', '', 'Approved'),
(11, 13, 'Kelapa Sangrai 250 g', 'Kelapa parut sangrai untuk tambahan bumbu rendang dan lauk berbumbu kering. Kemasan 250 g.', 'Pelengkap dapur', '27000', 92, 'catalog-kelapa-sangrai-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(12, 13, 'Kelapa Sangrai 100 g', 'Kelapa parut sangrai untuk tambahan bumbu rendang dan lauk berbumbu kering. Kemasan 100 g.', 'Pelengkap dapur', '12000', 109, 'catalog-kelapa-sangrai-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(13, 15, 'Bawang Merah Goreng 250 g', 'Irisan bawang merah goreng untuk taburan soto, nasi, dan sayuran. Kemasan 250 g.', 'Pelengkap dapur', '34000', 126, 'catalog-bawang-merah-goreng-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(14, 15, 'Bawang Merah Goreng 100 g', 'Irisan bawang merah goreng untuk taburan soto, nasi, dan sayuran. Kemasan 100 g.', 'Pelengkap dapur', '15000', 143, 'catalog-bawang-merah-goreng-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(15, 18, 'Pala Bubuk 100 g', 'Pala giling untuk sup, semur, dan masakan berkuah. Kemasan 100 g.', 'Rempah', '27000', 160, 'catalog-pala-bubuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(16, 18, 'Pala Bubuk 50 g', 'Pala giling untuk sup, semur, dan masakan berkuah. Kemasan 50 g.', 'Rempah', '15000', 40, 'catalog-pala-bubuk-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(17, 18, 'Cengkeh Utuh 100 g', 'Cengkeh utuh untuk kuah kari dan racikan rempah aromatik. Kemasan 100 g.', 'Rempah', '29000', 57, 'catalog-cengkeh-utuh-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(18, 18, 'Cengkeh Utuh 50 g', 'Cengkeh utuh untuk kuah kari dan racikan rempah aromatik. Kemasan 50 g.', 'Rempah', '16000', 74, 'catalog-cengkeh-utuh-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(19, 21, 'Kayu Manis Batang 100 g', 'Potongan kayu manis untuk minuman rempah, kuah, dan masakan manis. Kemasan 100 g.', 'Rempah', '20000', 91, 'catalog-kayu-manis-batang-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 21, 'Approved', '', 'Approved'),
(20, 21, 'Kayu Manis Batang 50 g', 'Potongan kayu manis untuk minuman rempah, kuah, dan masakan manis. Kemasan 50 g.', 'Rempah', '11000', 108, 'catalog-kayu-manis-batang-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 21, 'Approved', '', 'Approved'),
(21, 13, 'Lengkuas Bubuk 100 g', 'Lengkuas giling untuk rendang, gulai, dan bumbu ungkep. Kemasan 100 g.', 'Rempah', '14500', 125, 'catalog-lengkuas-bubuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(22, 13, 'Lengkuas Bubuk 50 g', 'Lengkuas giling untuk rendang, gulai, dan bumbu ungkep. Kemasan 50 g.', 'Rempah', '8000', 142, 'catalog-lengkuas-bubuk-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(23, 21, 'Jahe Bubuk 100 g', 'Jahe giling untuk minuman hangat serta bumbu lauk. Kemasan 100 g.', 'Rempah', '16000', 159, 'catalog-jahe-bubuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 21, 'Approved', '', 'Approved'),
(24, 21, 'Jahe Bubuk 50 g', 'Jahe giling untuk minuman hangat serta bumbu lauk. Kemasan 50 g.', 'Rempah', '9000', 39, 'catalog-jahe-bubuk-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 21, 'Approved', '', 'Approved'),
(25, 15, 'Kunyit Bubuk 100 g', 'Kunyit giling untuk bumbu kuning, nasi kuning, dan kari. Kemasan 100 g.', 'Rempah', '12500', 56, 'catalog-kunyit-bubuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(26, 15, 'Kunyit Bubuk 50 g', 'Kunyit giling untuk bumbu kuning, nasi kuning, dan kari. Kemasan 50 g.', 'Rempah', '7000', 73, 'catalog-kunyit-bubuk-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(27, 15, 'Lada Putih Bubuk 100 g', 'Lada putih giling untuk kuah, sup, dan bumbu masakan rumahan. Kemasan 100 g.', 'Rempah', '21500', 90, 'catalog-lada-putih-bubuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(28, 15, 'Lada Putih Bubuk 50 g', 'Lada putih giling untuk kuah, sup, dan bumbu masakan rumahan. Kemasan 50 g.', 'Rempah', '12000', 107, 'catalog-lada-putih-bubuk-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(29, 14, 'Lada Hitam Bubuk 100 g', 'Lada hitam giling untuk tumisan, nasi goreng, dan marinasi. Kemasan 100 g.', 'Rempah', '21500', 124, 'catalog-lada-hitam-bubuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(30, 14, 'Lada Hitam Bubuk 50 g', 'Lada hitam giling untuk tumisan, nasi goreng, dan marinasi. Kemasan 50 g.', 'Rempah', '12000', 141, 'catalog-lada-hitam-bubuk-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(31, 18, 'Jintan Bubuk 100 g', 'Jintan giling dengan aroma kuat untuk kari dan masakan berbumbu rempah. Kemasan 100 g.', 'Rempah', '18000', 158, 'catalog-jintan-bubuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(32, 18, 'Jintan Bubuk 50 g', 'Jintan giling dengan aroma kuat untuk kari dan masakan berbumbu rempah. Kemasan 50 g.', 'Rempah', '10000', 38, 'catalog-jintan-bubuk-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(33, 13, 'Ketumbar Bubuk 100 g', 'Ketumbar giling untuk bumbu ungkep, kari, dan marinasi lauk. Kemasan 100 g.', 'Rempah', '12500', 55, 'catalog-ketumbar-bubuk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(34, 13, 'Ketumbar Bubuk 50 g', 'Ketumbar giling untuk bumbu ungkep, kari, dan marinasi lauk. Kemasan 50 g.', 'Rempah', '7000', 72, 'catalog-ketumbar-bubuk-50.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(35, 14, 'Bumbu Tumis Bawang 300 g', 'Bawang merah dan bawang putih yang ditumis untuk dasar masakan sehari-hari. Kemasan 300 g.', 'Bumbu dasar', '27000', 89, 'catalog-bumbu-tumis-bawang-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(36, 14, 'Bumbu Tumis Bawang 150 g', 'Bawang merah dan bawang putih yang ditumis untuk dasar masakan sehari-hari. Kemasan 150 g.', 'Bumbu dasar', '15000', 106, 'catalog-bumbu-tumis-bawang-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(37, 18, 'Bumbu Inti Gulai 300 g', 'Campuran bawang, kunyit, dan rempah untuk masakan berkuah santan. Kemasan 300 g.', 'Bumbu dasar', '32500', 123, 'catalog-bumbu-inti-gulai-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(38, 18, 'Bumbu Inti Gulai 150 g', 'Campuran bawang, kunyit, dan rempah untuk masakan berkuah santan. Kemasan 150 g.', 'Bumbu dasar', '18000', 140, 'catalog-bumbu-inti-gulai-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(39, 13, 'Bumbu Dasar Hijau 300 g', 'Cabai hijau dan bawang sebagai bumbu dasar tumisan serta lauk pedas. Kemasan 300 g.', 'Bumbu dasar', '30500', 157, 'catalog-bumbu-dasar-hijau-300.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(40, 13, 'Bumbu Dasar Hijau 150 g', 'Cabai hijau dan bawang sebagai bumbu dasar tumisan serta lauk pedas. Kemasan 150 g.', 'Bumbu dasar', '17000', 37, 'catalog-bumbu-dasar-hijau-150.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(41, 15, 'Bumbu Dasar Kuning 300 g', 'Bumbu bawang, kemiri, dan kunyit untuk masakan berkuah kuning. Kemasan 300 g.', 'Bumbu dasar', '29000', 54, 'catalog-bumbu-dasar-kuning-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(42, 15, 'Bumbu Dasar Kuning 150 g', 'Bumbu bawang, kemiri, dan kunyit untuk masakan berkuah kuning. Kemasan 150 g.', 'Bumbu dasar', '16000', 71, 'catalog-bumbu-dasar-kuning-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(43, 16, 'Bumbu Dasar Putih 300 g', 'Bawang merah, bawang putih, dan kemiri sebagai dasar tumisan atau kuah. Kemasan 300 g.', 'Bumbu dasar', '27000', 88, 'catalog-bumbu-dasar-putih-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 16, 'Approved', '', 'Approved'),
(44, 16, 'Bumbu Dasar Putih 150 g', 'Bawang merah, bawang putih, dan kemiri sebagai dasar tumisan atau kuah. Kemasan 150 g.', 'Bumbu dasar', '15000', 105, 'catalog-bumbu-dasar-putih-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 16, 'Approved', '', 'Approved'),
(45, 13, 'Bumbu Dasar Merah 300 g', 'Bumbu tumis cabai merah dan bawang untuk berbagai lauk berbumbu merah. Kemasan 300 g.', 'Bumbu dasar', '29000', 122, 'catalog-bumbu-dasar-merah-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(46, 13, 'Bumbu Dasar Merah 150 g', 'Bumbu tumis cabai merah dan bawang untuk berbagai lauk berbumbu merah. Kemasan 150 g.', 'Bumbu dasar', '16000', 139, 'catalog-bumbu-dasar-merah-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(47, 18, 'Sambal Kacang 300 g', 'Saus kacang bercabai untuk sayuran, lontong, dan sate ayam. Kemasan 300 g.', 'Sambal', '32500', 156, 'catalog-sambal-kacang-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(48, 18, 'Sambal Kacang 150 g', 'Saus kacang bercabai untuk sayuran, lontong, dan sate ayam. Kemasan 150 g.', 'Sambal', '18000', 36, 'catalog-sambal-kacang-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(49, 16, 'Sambal Kemangi 300 g', 'Sambal cabai tumis dengan kemangi untuk pelengkap lauk bakar. Kemasan 300 g.', 'Sambal', '38000', 53, 'catalog-sambal-kemangi-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 16, 'Approved', '', 'Approved'),
(50, 16, 'Sambal Kemangi 150 g', 'Sambal cabai tumis dengan kemangi untuk pelengkap lauk bakar. Kemasan 150 g.', 'Sambal', '21000', 70, 'catalog-sambal-kemangi-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 16, 'Approved', '', 'Approved'),
(51, 13, 'Sambal Andaliman 300 g', 'Racikan cabai dan andaliman dengan aroma rempah khas Sumatera Utara. Kemasan 300 g.', 'Sambal', '43000', 87, 'catalog-sambal-andaliman-300.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(52, 13, 'Sambal Andaliman 150 g', 'Racikan cabai dan andaliman dengan aroma rempah khas Sumatera Utara. Kemasan 150 g.', 'Sambal', '24000', 104, 'catalog-sambal-andaliman-150.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(53, 14, 'Sambal Teri 300 g', 'Sambal cabai dengan ikan teri untuk pendamping nasi kuning. Kemasan 300 g.', 'Sambal', '41500', 121, 'catalog-sambal-teri-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(54, 14, 'Sambal Teri 150 g', 'Sambal cabai dengan ikan teri untuk pendamping nasi kuning. Kemasan 150 g.', 'Sambal', '23000', 138, 'catalog-sambal-teri-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(55, 13, 'Sambal Cakalang 300 g', 'Suwiran ikan cakalang dan cabai tumis sebagai pelengkap masakan. Kemasan 300 g.', 'Sambal', '45000', 155, 'catalog-sambal-cakalang-300.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(56, 13, 'Sambal Cakalang 150 g', 'Suwiran ikan cakalang dan cabai tumis sebagai pelengkap masakan. Kemasan 150 g.', 'Sambal', '25000', 35, 'catalog-sambal-cakalang-150.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(57, 13, 'Sambal Roa 300 g', 'Olahan cabai dan ikan roa asap untuk lauk pendamping nasi. Kemasan 300 g.', 'Sambal', '47000', 52, 'catalog-sambal-roa-300.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(58, 13, 'Sambal Roa 150 g', 'Olahan cabai dan ikan roa asap untuk lauk pendamping nasi. Kemasan 150 g.', 'Sambal', '26000', 69, 'catalog-sambal-roa-150.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(59, 13, 'Sambal Bajak 300 g', 'Sambal tumis cabai, bawang, dan gula merah dengan rasa pedas manis. Kemasan 300 g.', 'Sambal', '36000', 86, 'catalog-sambal-bajak-300.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(60, 13, 'Sambal Bajak 150 g', 'Sambal tumis cabai, bawang, dan gula merah dengan rasa pedas manis. Kemasan 150 g.', 'Sambal', '20000', 103, 'catalog-sambal-bajak-150.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(61, 13, 'Sambal Ijo 300 g', 'Cabai hijau dan bawang untuk pelengkap rendang serta masakan Minang. Kemasan 300 g.', 'Sambal', '34000', 120, 'catalog-sambal-ijo-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(62, 13, 'Sambal Ijo 150 g', 'Cabai hijau dan bawang untuk pelengkap rendang serta masakan Minang. Kemasan 150 g.', 'Sambal', '19000', 137, 'catalog-sambal-ijo-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(63, 14, 'Sambal Terasi 300 g', 'Sambal cabai, tomat, dan terasi untuk pendamping lauk rumahan. Kemasan 300 g.', 'Sambal', '36000', 154, 'catalog-sambal-terasi-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(64, 14, 'Sambal Terasi 150 g', 'Sambal cabai, tomat, dan terasi untuk pendamping lauk rumahan. Kemasan 150 g.', 'Sambal', '20000', 34, 'catalog-sambal-terasi-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(65, 14, 'Sambal Bawang 300 g', 'Cabai dan bawang yang ditumis untuk pelengkap nasi serta lauk goreng. Kemasan 300 g.', 'Sambal', '34000', 51, 'catalog-sambal-bawang-300.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(66, 14, 'Sambal Bawang 150 g', 'Cabai dan bawang yang ditumis untuk pelengkap nasi serta lauk goreng. Kemasan 150 g.', 'Sambal', '19000', 68, 'catalog-sambal-bawang-150.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(67, 16, 'Bumbu Sate Kacang 250 g', 'Saus kacang dengan bawang dan cabai untuk sate atau sayuran rebus. Kemasan 250 g.', 'Bumbu instan', '36000', 85, 'catalog-bumbu-sate-kacang-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 16, 'Approved', '', 'Approved'),
(68, 16, 'Bumbu Sate Kacang 100 g', 'Saus kacang dengan bawang dan cabai untuk sate atau sayuran rebus. Kemasan 100 g.', 'Bumbu instan', '16000', 102, 'catalog-bumbu-sate-kacang-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 16, 'Approved', '', 'Approved'),
(69, 13, 'Bumbu Sayur Asem 250 g', 'Bumbu bawang dan cabai untuk sayur asem dengan tambahan asam jawa. Kemasan 250 g.', 'Bumbu instan', '27000', 119, 'catalog-bumbu-sayur-asem-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(70, 13, 'Bumbu Sayur Asem 100 g', 'Bumbu bawang dan cabai untuk sayur asem dengan tambahan asam jawa. Kemasan 100 g.', 'Bumbu instan', '12000', 136, 'catalog-bumbu-sayur-asem-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(71, 13, 'Bumbu Sayur Lodeh 250 g', 'Campuran bawang, kemiri, dan ketumbar untuk sayur berkuah santan. Kemasan 250 g.', 'Bumbu instan', '27000', 153, 'catalog-bumbu-sayur-lodeh-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(72, 13, 'Bumbu Sayur Lodeh 100 g', 'Campuran bawang, kemiri, dan ketumbar untuk sayur berkuah santan. Kemasan 100 g.', 'Bumbu instan', '12000', 33, 'catalog-bumbu-sayur-lodeh-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(73, 13, 'Bumbu Nasi Uduk 250 g', 'Racikan bawang dan rempah untuk nasi uduk dengan santan dan daun salam. Kemasan 250 g.', 'Bumbu instan', '27000', 50, 'catalog-bumbu-nasi-uduk-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(74, 13, 'Bumbu Nasi Uduk 100 g', 'Racikan bawang dan rempah untuk nasi uduk dengan santan dan daun salam. Kemasan 100 g.', 'Bumbu instan', '12000', 67, 'catalog-bumbu-nasi-uduk-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(75, 14, 'Bumbu Nasi Kuning 250 g', 'Bumbu kunyit, bawang, dan rempah untuk nasi kuning bersantan. Kemasan 250 g.', 'Bumbu instan', '29500', 84, 'catalog-bumbu-nasi-kuning-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(76, 14, 'Bumbu Nasi Kuning 100 g', 'Bumbu kunyit, bawang, dan rempah untuk nasi kuning bersantan. Kemasan 100 g.', 'Bumbu instan', '13000', 101, 'catalog-bumbu-nasi-kuning-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(77, 14, 'Bumbu Nasi Goreng Hijau 250 g', 'Racikan cabai hijau dan bawang untuk variasi nasi goreng pedas. Kemasan 250 g.', 'Bumbu instan', '29500', 118, 'catalog-bumbu-nasi-goreng-hijau-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(78, 14, 'Bumbu Nasi Goreng Hijau 100 g', 'Racikan cabai hijau dan bawang untuk variasi nasi goreng pedas. Kemasan 100 g.', 'Bumbu instan', '13000', 135, 'catalog-bumbu-nasi-goreng-hijau-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(79, 14, 'Bumbu Nasi Goreng Kampung 250 g', 'Bumbu bawang dan cabai untuk nasi goreng kampung dengan kecap manis. Kemasan 250 g.', 'Bumbu instan', '27000', 152, 'catalog-bumbu-nasi-goreng-kampung-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(80, 14, 'Bumbu Nasi Goreng Kampung 100 g', 'Bumbu bawang dan cabai untuk nasi goreng kampung dengan kecap manis. Kemasan 100 g.', 'Bumbu instan', '12000', 32, 'catalog-bumbu-nasi-goreng-kampung-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 14, 'Approved', '', 'Approved'),
(81, 13, 'Bumbu Pindang Patin 250 g', 'Bumbu cabai, kunyit, dan jahe untuk kuah pindang dengan tambahan bahan asam. Kemasan 250 g.', 'Bumbu instan', '36000', 49, 'catalog-bumbu-pindang-patin-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(82, 13, 'Bumbu Pindang Patin 100 g', 'Bumbu cabai, kunyit, dan jahe untuk kuah pindang dengan tambahan bahan asam. Kemasan 100 g.', 'Bumbu instan', '16000', 66, 'catalog-bumbu-pindang-patin-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(83, 13, 'Bumbu Pepes Ikan 250 g', 'Racikan cabai, kunyit, dan kemiri untuk pepes dengan tambahan daun kemangi. Kemasan 250 g.', 'Bumbu instan', '34000', 83, 'catalog-bumbu-pepes-ikan-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(84, 13, 'Bumbu Pepes Ikan 100 g', 'Racikan cabai, kunyit, dan kemiri untuk pepes dengan tambahan daun kemangi. Kemasan 100 g.', 'Bumbu instan', '15000', 100, 'catalog-bumbu-pepes-ikan-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(85, 13, 'Bumbu Ikan Bakar Kuning 250 g', 'Bumbu kunyit, kemiri, dan bawang untuk melumuri ikan sebelum dibakar. Kemasan 250 g.', 'Bumbu instan', '34000', 117, 'catalog-bumbu-ikan-bakar-kuning-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(86, 13, 'Bumbu Ikan Bakar Kuning 100 g', 'Bumbu kunyit, kemiri, dan bawang untuk melumuri ikan sebelum dibakar. Kemasan 100 g.', 'Bumbu instan', '15000', 134, 'catalog-bumbu-ikan-bakar-kuning-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(87, 13, 'Bumbu Ayam Bakar Kecap 250 g', 'Campuran bawang dan ketumbar untuk ayam bakar dengan tambahan kecap. Kemasan 250 g.', 'Bumbu instan', '31500', 151, 'catalog-bumbu-ayam-bakar-kecap-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(88, 13, 'Bumbu Ayam Bakar Kecap 100 g', 'Campuran bawang dan ketumbar untuk ayam bakar dengan tambahan kecap. Kemasan 100 g.', 'Bumbu instan', '14000', 31, 'catalog-bumbu-ayam-bakar-kecap-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(89, 13, 'Bumbu Ayam Ungkep 250 g', 'Bumbu kunyit, ketumbar, dan bawang untuk mengungkep ayam sebelum digoreng. Kemasan 250 g.', 'Bumbu instan', '31500', 48, 'catalog-bumbu-ayam-ungkep-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(90, 13, 'Bumbu Ayam Ungkep 100 g', 'Bumbu kunyit, ketumbar, dan bawang untuk mengungkep ayam sebelum digoreng. Kemasan 100 g.', 'Bumbu instan', '14000', 65, 'catalog-bumbu-ayam-ungkep-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(91, 13, 'Bumbu Ayam Taliwang 250 g', 'Racikan cabai, bawang, dan terasi untuk olesan ayam bakar Taliwang. Kemasan 250 g.', 'Bumbu instan', '38500', 82, 'catalog-bumbu-ayam-taliwang-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(92, 13, 'Bumbu Ayam Taliwang 100 g', 'Racikan cabai, bawang, dan terasi untuk olesan ayam bakar Taliwang. Kemasan 100 g.', 'Bumbu instan', '17000', 99, 'catalog-bumbu-ayam-taliwang-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(93, 13, 'Bumbu Ayam Betutu 250 g', 'Campuran bawang, kencur, kunyit, dan cabai untuk ayam berbumbu betutu. Kemasan 250 g.', 'Bumbu instan', '43000', 116, 'catalog-bumbu-ayam-betutu-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(94, 13, 'Bumbu Ayam Betutu 100 g', 'Campuran bawang, kencur, kunyit, dan cabai untuk ayam berbumbu betutu. Kemasan 100 g.', 'Bumbu instan', '19000', 133, 'catalog-bumbu-ayam-betutu-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(95, 13, 'Bumbu Ayam Woku 250 g', 'Bumbu kunyit, cabai, dan jahe untuk ayam woku dengan tambahan kemangi. Kemasan 250 g.', 'Bumbu instan', '36000', 150, 'catalog-bumbu-ayam-woku-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(96, 13, 'Bumbu Ayam Woku 100 g', 'Bumbu kunyit, cabai, dan jahe untuk ayam woku dengan tambahan kemangi. Kemasan 100 g.', 'Bumbu instan', '16000', 30, 'catalog-bumbu-ayam-woku-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(97, 13, 'Bumbu Ayam Rica-rica 250 g', 'Racikan cabai, jahe, dan bawang untuk ayam rica-rica yang pedas. Kemasan 250 g.', 'Bumbu instan', '34000', 47, 'catalog-bumbu-ayam-rica-rica-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(98, 13, 'Bumbu Ayam Rica-rica 100 g', 'Racikan cabai, jahe, dan bawang untuk ayam rica-rica yang pedas. Kemasan 100 g.', 'Bumbu instan', '15000', 64, 'catalog-bumbu-ayam-rica-rica-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(99, 13, 'Bumbu Dendeng Balado 250 g', 'Campuran cabai dan rempah untuk melapisi irisan dendeng goreng. Kemasan 250 g.', 'Bumbu instan', '36000', 81, 'catalog-bumbu-dendeng-balado-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(100, 13, 'Bumbu Dendeng Balado 100 g', 'Campuran cabai dan rempah untuk melapisi irisan dendeng goreng. Kemasan 100 g.', 'Bumbu instan', '16000', 98, 'catalog-bumbu-dendeng-balado-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(101, 13, 'Bumbu Balado Merah 250 g', 'Bumbu cabai merah dan bawang untuk telur, terong, atau daging balado. Kemasan 250 g.', 'Bumbu instan', '31500', 115, 'catalog-bumbu-balado-merah-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(102, 13, 'Bumbu Balado Merah 100 g', 'Bumbu cabai merah dan bawang untuk telur, terong, atau daging balado. Kemasan 100 g.', 'Bumbu instan', '14000', 132, 'catalog-bumbu-balado-merah-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(103, 13, 'Bumbu Semur Daging 250 g', 'Racikan bawang, kemiri, dan pala untuk semur dengan tambahan kecap manis. Kemasan 250 g.', 'Bumbu instan', '34000', 149, 'catalog-bumbu-semur-daging-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(104, 13, 'Bumbu Semur Daging 100 g', 'Racikan bawang, kemiri, dan pala untuk semur dengan tambahan kecap manis. Kemasan 100 g.', 'Bumbu instan', '15000', 29, 'catalog-bumbu-semur-daging-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(105, 13, 'Bumbu Kuah Bakso 250 g', 'Bumbu bawang putih dan lada untuk kuah bakso rumahan. Kemasan 250 g.', 'Bumbu instan', '27000', 46, 'catalog-bumbu-kuah-bakso-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(106, 13, 'Bumbu Kuah Bakso 100 g', 'Bumbu bawang putih dan lada untuk kuah bakso rumahan. Kemasan 100 g.', 'Bumbu instan', '12000', 63, 'catalog-bumbu-kuah-bakso-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(107, 13, 'Bumbu Sop Buntut 250 g', 'Campuran pala, lada, dan bawang untuk sop buntut atau sop daging. Kemasan 250 g.', 'Bumbu instan', '34000', 80, 'catalog-bumbu-sop-buntut-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(108, 13, 'Bumbu Sop Buntut 100 g', 'Campuran pala, lada, dan bawang untuk sop buntut atau sop daging. Kemasan 100 g.', 'Bumbu instan', '15000', 97, 'catalog-bumbu-sop-buntut-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(109, 13, 'Bumbu Rawon Surabaya 250 g', 'Racikan kluwek, bawang, dan rempah untuk kuah rawon daging. Kemasan 250 g.', 'Bumbu instan', '40500', 114, 'catalog-bumbu-rawon-surabaya-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(110, 13, 'Bumbu Rawon Surabaya 100 g', 'Racikan kluwek, bawang, dan rempah untuk kuah rawon daging. Kemasan 100 g.', 'Bumbu instan', '18000', 131, 'catalog-bumbu-rawon-surabaya-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(111, 13, 'Bumbu Soto Betawi 250 g', 'Campuran bawang dan rempah untuk soto daging berkuah santan atau susu. Kemasan 250 g.', 'Bumbu instan', '36000', 148, 'catalog-bumbu-soto-betawi-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(112, 13, 'Bumbu Soto Betawi 100 g', 'Campuran bawang dan rempah untuk soto daging berkuah santan atau susu. Kemasan 100 g.', 'Bumbu instan', '16000', 28, 'catalog-bumbu-soto-betawi-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(113, 15, 'Bumbu Soto Bening 250 g', 'Bumbu kunyit, jahe, dan bawang untuk soto ayam berkuah bening. Kemasan 250 g.', 'Bumbu instan', '29500', 45, 'catalog-bumbu-soto-bening-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(114, 15, 'Bumbu Soto Bening 100 g', 'Bumbu kunyit, jahe, dan bawang untuk soto ayam berkuah bening. Kemasan 100 g.', 'Bumbu instan', '13000', 62, 'catalog-bumbu-soto-bening-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(115, 15, 'Bumbu Soto Lamongan 250 g', 'Racikan bumbu kuning dan bawang untuk soto ayam dengan pelengkap koya. Kemasan 250 g.', 'Bumbu instan', '31500', 79, 'catalog-bumbu-soto-lamongan-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(116, 15, 'Bumbu Soto Lamongan 100 g', 'Racikan bumbu kuning dan bawang untuk soto ayam dengan pelengkap koya. Kemasan 100 g.', 'Bumbu instan', '14000', 96, 'catalog-bumbu-soto-lamongan-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 15, 'Approved', '', 'Approved'),
(117, 13, 'Bumbu Opor Ayam 250 g', 'Bumbu kemiri, bawang, dan ketumbar untuk opor berkuah santan. Kemasan 250 g.', 'Bumbu instan', '34000', 113, 'catalog-bumbu-opor-ayam-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(118, 13, 'Bumbu Opor Ayam 100 g', 'Bumbu kemiri, bawang, dan ketumbar untuk opor berkuah santan. Kemasan 100 g.', 'Bumbu instan', '15000', 130, 'catalog-bumbu-opor-ayam-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(119, 18, 'Bumbu Kari Ayam 250 g', 'Racikan kunyit, ketumbar, dan jintan untuk kuah kari ayam. Kemasan 250 g.', 'Bumbu instan', '36000', 147, 'catalog-bumbu-kari-ayam-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(120, 18, 'Bumbu Kari Ayam 100 g', 'Racikan kunyit, ketumbar, dan jintan untuk kuah kari ayam. Kemasan 100 g.', 'Bumbu instan', '16000', 27, 'catalog-bumbu-kari-ayam-100.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 18, 'Approved', '', 'Approved'),
(121, 13, 'Bumbu Gulai Minang 250 g', 'Campuran kunyit, ketumbar, dan lengkuas untuk gulai daging atau sayuran. Kemasan 250 g.', 'Bumbu instan', '36000', 44, 'catalog-bumbu-gulai-minang-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(122, 13, 'Bumbu Gulai Minang 100 g', 'Campuran kunyit, ketumbar, dan lengkuas untuk gulai daging atau sayuran. Kemasan 100 g.', 'Bumbu instan', '16000', 61, 'catalog-bumbu-gulai-minang-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(123, 13, 'Bumbu Kalio Daging 250 g', 'Bumbu cabai dan rempah untuk kalio dengan kuah santan yang kental. Kemasan 250 g.', 'Bumbu instan', '38500', 78, 'catalog-bumbu-kalio-daging-250.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(124, 13, 'Bumbu Kalio Daging 100 g', 'Bumbu cabai dan rempah untuk kalio dengan kuah santan yang kental. Kemasan 100 g.', 'Bumbu instan', '17000', 95, 'catalog-bumbu-kalio-daging-100.svg', 1, '2026-12-01 05:55:42', '2026-12-06 10:47:11', 1, 'Approved', '', 'Approved'),
(125, 13, 'Bumbu Rendang Padang 250 g', 'Racikan cabai, bawang, jahe, dan lengkuas untuk daging rendang bersantan. Kemasan 250 g.', 'Bumbu instan', '40500', 112, 'catalog-bumbu-rendang-padang-250.svg', 1, '2026-12-01 05:55:42', '2026-12-01 05:55:42', 13, 'Approved', '', 'Approved'),
(126, 13, 'Bumbu Rendang Padang 100 g', 'Racikan cabai, bawang, jahe, dan lengkuas untuk daging rendang bersantan. Kemasan 100 g.', 'Bumbu instan', '18000', 127, 'catalog-bumbu-rendang-padang-100.svg', 1, '2026-12-01 05:55:42', '2026-12-12 13:42:46', 13, 'Approved', '', 'Approved');

-- --------------------------------------------------------

--
-- Table structure for table `product_submissions`
--

CREATE TABLE `product_submissions` (
  `id` int NOT NULL,
  `recipe_id` int NOT NULL,
  `submitted_by` int NOT NULL,
  `name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,0) UNSIGNED NOT NULL,
  `stock` int UNSIGNED NOT NULL DEFAULT '0',
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` enum('Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `rejection_reason` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `approved_product_id` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_submissions`
--

INSERT INTO `product_submissions` (`id`, `recipe_id`, `submitted_by`, `name`, `description`, `category`, `price`, `stock`, `image`, `status`, `rejection_reason`, `approved_product_id`, `created_at`, `reviewed_at`) VALUES
(2, 22, 21, 'Gula Aren Serbuk 250 g', 'Gula aren berbentuk serbuk untuk minuman jahe dan adonan kue. Kemasan 250 g.', 'Pelengkap dapur', '31500', 24, 'catalog-gula-aren-serbuk-250.svg', 'Approved', '', 7, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(3, 22, 21, 'Gula Aren Serbuk 100 g', 'Gula aren berbentuk serbuk untuk minuman jahe dan adonan kue. Kemasan 100 g.', 'Pelengkap dapur', '14000', 41, 'catalog-gula-aren-serbuk-100.svg', 'Approved', '', 8, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(4, 20, 17, 'Tepung Beras 250 g', 'Tepung beras untuk campuran adonan kue tradisional dan pelapis gorengan. Kemasan 250 g.', 'Pelengkap dapur', '20500', 58, 'catalog-tepung-beras-250.svg', 'Approved', '', 9, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(5, 20, 17, 'Tepung Beras 100 g', 'Tepung beras untuk campuran adonan kue tradisional dan pelapis gorengan. Kemasan 100 g.', 'Pelengkap dapur', '9000', 75, 'catalog-tepung-beras-100.svg', 'Approved', '', 10, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(6, 16, 13, 'Kelapa Sangrai 250 g', 'Kelapa parut sangrai untuk tambahan bumbu rendang dan lauk berbumbu kering. Kemasan 250 g.', 'Pelengkap dapur', '27000', 92, 'catalog-kelapa-sangrai-250.svg', 'Approved', '', 11, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(7, 16, 13, 'Kelapa Sangrai 100 g', 'Kelapa parut sangrai untuk tambahan bumbu rendang dan lauk berbumbu kering. Kemasan 100 g.', 'Pelengkap dapur', '12000', 109, 'catalog-kelapa-sangrai-100.svg', 'Approved', '', 12, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(8, 18, 15, 'Bawang Merah Goreng 250 g', 'Irisan bawang merah goreng untuk taburan soto, nasi, dan sayuran. Kemasan 250 g.', 'Pelengkap dapur', '34000', 126, 'catalog-bawang-merah-goreng-250.svg', 'Approved', '', 13, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(9, 18, 15, 'Bawang Merah Goreng 100 g', 'Irisan bawang merah goreng untuk taburan soto, nasi, dan sayuran. Kemasan 100 g.', 'Pelengkap dapur', '15000', 143, 'catalog-bawang-merah-goreng-100.svg', 'Approved', '', 14, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(10, 24, 18, 'Pala Bubuk 100 g', 'Pala giling untuk sup, semur, dan masakan berkuah. Kemasan 100 g.', 'Rempah', '27000', 160, 'catalog-pala-bubuk-100.svg', 'Approved', '', 15, '2026-12-01 05:55:42', '2026-12-01 13:55:42'),
(11, 24, 18, 'Pala Bubuk 50 g', 'Pala giling untuk sup, semur, dan masakan berkuah. Kemasan 50 g.', 'Rempah', '15000', 40, 'catalog-pala-bubuk-50.svg', 'Approved', '', 16, '2026-12-01 05:55:42', '2026-12-01 13:55:42');

-- --------------------------------------------------------

--
-- Table structure for table `recipe_categories`
--

CREATE TABLE `recipe_categories` (
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `recipe_categories`
--

INSERT INTO `recipe_categories` (`name`, `created_at`) VALUES
('Camilan', '2026-12-01 05:55:42'),
('Kue Tradisional', '2026-12-01 05:55:42'),
('Lauk & Sayur', '2026-12-01 05:55:42'),
('Makanan Utama', '2026-12-01 05:55:42'),
('Minuman Tradisional', '2026-12-01 05:55:42');

-- --------------------------------------------------------

--
-- Table structure for table `recipe_products`
--

CREATE TABLE `recipe_products` (
  `recipe_id` int NOT NULL,
  `product_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `recipe_products`
--

INSERT INTO `recipe_products` (`recipe_id`, `product_id`) VALUES
(20, 7),
(22, 7),
(20, 8),
(22, 8),
(20, 9),
(20, 10),
(16, 11),
(16, 12),
(18, 13),
(21, 13),
(23, 13),
(18, 14),
(21, 14),
(23, 14),
(24, 15),
(24, 16),
(24, 17),
(24, 18),
(22, 19),
(22, 20),
(16, 21),
(16, 22),
(16, 23),
(22, 23),
(16, 24),
(22, 24),
(18, 25),
(23, 25),
(24, 25),
(18, 26),
(23, 26),
(24, 26),
(18, 27),
(18, 28),
(17, 29),
(17, 30),
(24, 31),
(24, 32),
(16, 33),
(19, 33),
(24, 33),
(16, 34),
(19, 34),
(24, 34),
(17, 35),
(17, 36),
(24, 37),
(24, 38),
(18, 41),
(24, 41),
(18, 42),
(24, 42),
(19, 43),
(21, 43),
(19, 44),
(21, 44),
(16, 45),
(16, 46),
(19, 47),
(21, 47),
(19, 48),
(21, 48),
(19, 49),
(19, 50),
(23, 53),
(23, 54),
(16, 61),
(16, 62),
(17, 63),
(23, 63),
(17, 64),
(23, 64),
(17, 65),
(19, 65),
(17, 66),
(19, 66),
(19, 67),
(21, 67),
(19, 68),
(21, 68),
(23, 75),
(23, 76),
(17, 77),
(17, 78),
(17, 79),
(17, 80),
(18, 113),
(18, 114),
(18, 115),
(18, 116),
(24, 119),
(24, 120),
(16, 125),
(16, 126);

-- --------------------------------------------------------

--
-- Table structure for table `recipe_ratings`
--

CREATE TABLE `recipe_ratings` (
  `user_id` int NOT NULL,
  `recipe_id` int NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `resep`
--

CREATE TABLE `resep` (
  `id` int NOT NULL,
  `creator_user_id` int DEFAULT NULL,
  `nama_resep` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bahan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `langkah` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `waktu_memasak` int NOT NULL DEFAULT '30',
  `tingkat_kesulitan` enum('Mudah','Sedang','Sulit') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Mudah',
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `video_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `video_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `is_premium` tinyint(1) DEFAULT '0',
  `moderation_status` enum('Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Approved',
  `rejection_reason` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `asal_daerah` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Nusantara',
  `porsi` int NOT NULL DEFAULT '2',
  `reviewed_at` datetime DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `legacy_waktu_memasak` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resep`
--

INSERT INTO `resep` (`id`, `creator_user_id`, `nama_resep`, `bahan`, `langkah`, `kategori`, `deskripsi`, `waktu_memasak`, `tingkat_kesulitan`, `foto`, `video_file`, `video_url`, `is_premium`, `moderation_status`, `rejection_reason`, `created_at`, `asal_daerah`, `porsi`, `reviewed_at`, `updated_at`, `legacy_waktu_memasak`) VALUES
(16, 13, 'Rendang Daging Sapi', '500 g daging sapi\n750 ml santan\n8 bawang merah\n4 siung bawang putih\n8 cabai merah\n3 cm lengkuas\n2 cm jahe\n2 batang serai\n3 daun jeruk\n1 daun kunyit\n1 sdt garam', 'Haluskan bawang, cabai, jahe, dan lengkuas.\nMasak santan, bumbu halus, serai, daun jeruk, dan daun kunyit sambil diaduk hingga mendidih.\nMasukkan daging, lalu kecilkan api.\nMasak perlahan hingga daging empuk dan santan menyusut, sambil sesekali diaduk.\nTambahkan garam dan lanjutkan memasak sampai bumbu mengental. Sajikan dengan nasi.', 'Makanan Utama', 'Daging sapi dimasak perlahan bersama santan dan rempah hingga kuah menyusut.', 180, 'Sedang', 'rendang.jpg', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Sumatera Barat', 4, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(17, 14, 'Nasi Goreng Kampung', '2 piring nasi dingin\n2 telur\n4 bawang merah\n2 siung bawang putih\n3 cabai rawit\n2 sdm kecap manis\n1/2 sdt garam\n2 sdm minyak\nMentimun dan kerupuk', 'Iris bawang merah dan cabai, lalu cincang bawang putih.\nPanaskan minyak dan tumis bumbu sampai harum.\nMasukkan nasi, garam, dan kecap. Aduk hingga merata.\nGoreng telur hingga putih dan kuningnya matang.\nSajikan nasi goreng dengan telur, mentimun, dan kerupuk.', 'Makanan Utama', 'Nasi goreng dengan bawang, cabai, dan kecap manis, dilengkapi telur serta mentimun.', 20, 'Mudah', 'atlas-1', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Jawa', 2, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(18, 15, 'Soto Ayam Bening', '500 g ayam\n1,5 liter air\n5 bawang merah\n3 siung bawang putih\n2 cm kunyit\n2 cm jahe\n2 kemiri sangrai\n2 batang serai\n3 daun jeruk\n1 sdt garam\n100 g soun\n2 telur rebus\nSeledri, bawang goreng, dan jeruk nipis', 'Rebus ayam hingga matang, angkat dan suwir; sisihkan kaldunya.\nHaluskan bawang, kunyit, jahe, dan kemiri.\nTumis bumbu bersama serai dan daun jeruk sampai harum.\nMasukkan tumisan ke kaldu, tambahkan garam, dan masak 15 menit.\nSeduh soun, lalu tata bersama ayam dan telur. Siram kuah dan tambahkan pelengkap.', 'Makanan Utama', 'Soto ayam berkuah kuning bening dengan soun, telur, dan jeruk nipis.', 50, 'Sedang', 'atlas-2', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Jawa Tengah', 4, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(19, 16, 'Sate Ayam Bumbu Kacang', '500 g ayam tanpa tulang\n150 g kacang tanah goreng\n3 siung bawang putih\n3 cabai merah\n200 ml air\n1 sdm gula merah\n4 sdm kecap manis\n1 sdm minyak\n1/2 sdt garam\nTusuk sate yang direndam air\nBawang merah dan jeruk limau', 'Haluskan kacang, bawang putih, dan cabai.\nMasak bersama air, gula merah, serta garam hingga mengental.\nPotong ayam dan campur dengan 2 sdm kecap, minyak, serta 2 sdm saus kacang. Diamkan 15 menit.\nTusuk ayam, lalu bakar sambil dibalik sampai bagian tengahnya matang merata.\nSajikan dengan saus kacang, sisa kecap, bawang merah, dan jeruk limau.', 'Lauk & Sayur', 'Potongan ayam bakar disajikan dengan saus kacang, kecap, dan irisan bawang merah.', 45, 'Sedang', 'atlas-3', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Madura', 4, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(20, 17, 'Klepon Pandan', '200 g tepung ketan\n30 g tepung beras\n180 ml air pandan hangat\n100 g gula merah sisir\n150 g kelapa parut\n1/4 sdt garam\n1 daun pandan', 'Kukus kelapa bersama garam dan daun pandan selama 10 menit.\nCampur tepung ketan dan tepung beras. Tuang air pandan sedikit demi sedikit sampai adonan dapat dipulung.\nIsi sedikit adonan dengan gula merah, lalu bulatkan rapat.\nRebus sampai mengapung, kemudian masak lagi sekitar 2 menit.\nTiriskan dan gulingkan dalam kelapa parut. Biarkan agak hangat sebelum dimakan.', 'Kue Tradisional', 'Kue ketan berisi gula merah yang dilapisi kelapa parut kukus.', 35, 'Mudah', 'atlas-4', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Jawa', 4, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(21, 18, 'Gado-gado Sayur', '100 g kacang panjang\n100 g kol\n100 g taoge\n2 kentang rebus\n2 telur rebus\n2 tahu goreng\n2 lontong\n150 g kacang goreng\n2 siung bawang putih\n2 cabai merah\n1 sdm gula merah\n1 sdm air asam jawa\n200 ml air hangat\n1/2 sdt garam', 'Rebus kacang panjang dan kol, lalu seduh taoge. Tiriskan.\nHaluskan kacang, bawang putih, cabai, gula merah, dan garam.\nCampur bumbu kacang dengan air asam dan air hangat hingga menjadi saus.\nPotong kentang, telur, tahu, serta lontong.\nTata semua bahan di piring dan siram saus kacang sesaat sebelum disajikan.', 'Lauk & Sayur', 'Sayuran rebus, tahu, telur, dan lontong dengan saus kacang serta air asam jawa.', 30, 'Mudah', 'atlas-5', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Jakarta', 3, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(22, 21, 'Wedang Jahe Serai', '600 ml air\n60 g jahe\n2 batang serai\n1 daun pandan\n50 g gula aren\nSejumput garam', 'Cuci jahe, lalu bakar sebentar dan memarkan.\nRebus air bersama jahe, serai yang dimemarkan, dan daun pandan.\nKecilkan api dan rebus selama 10 menit.\nTambahkan gula aren dan garam, aduk hingga larut.\nSaring ke dalam gelas dan sajikan hangat.', 'Minuman Tradisional', 'Minuman jahe dengan serai, pandan, dan gula aren, disajikan hangat.', 15, 'Mudah', 'atlas-6', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Yogyakarta', 2, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(23, 14, 'Nasi Kuning Tumpeng', '500 g beras\n650 ml santan\n3 cm kunyit halus\n2 batang serai\n2 daun salam\n1 daun pandan\n1 sdt garam\nAyam goreng, tempe, urap, dan sambal', 'Cuci beras dan tiriskan.\nCampur santan dengan kunyit, lalu saring.\nMasak beras bersama santan, serai, salam, pandan, dan garam sampai cairan terserap.\nKukus selama 30 menit atau hingga nasi matang.\nAduk perlahan dan cetak selagi hangat. Sajikan dengan lauk pelengkap.', 'Makanan Utama', 'Nasi kuning bersantan dengan wangi serai dan pandan, disajikan bersama lauk pilihan.', 60, 'Sedang', 'tumpeng.png', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Jawa', 6, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(24, 18, 'Kari Ayam', '600 g ayam potong\n500 ml santan\n300 ml air\n6 bawang merah\n3 siung bawang putih\n3 cabai merah\n2 cm kunyit\n1 cm jahe\n1 sdt ketumbar\n1/2 sdt jintan\n2 batang serai\n2 daun jeruk\n1 sdt garam\n2 sdm minyak', 'Haluskan bawang, cabai, kunyit, jahe, ketumbar, dan jintan.\nTumis bumbu bersama serai dan daun jeruk hingga harum.\nMasukkan ayam dan aduk hingga permukaannya berubah warna.\nTambahkan air, lalu masak sampai ayam empuk.\nTuang santan dan tambahkan garam. Masak dengan api kecil sambil diaduk hingga ayam matang merata dan kuah mengental.', 'Makanan Utama', 'Ayam berkuah santan dengan kunyit, ketumbar, jintan, dan rempah kari.', 45, 'Sedang', 'WhatsApp_Image_2026-10-28_at_17_47_57_1794989238.jpeg', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Aceh', 4, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(25, 17, 'Kue Putu Ayu', '150 g tepung terigu\n125 g gula pasir\n2 telur\n100 ml santan\n1 sdt pasta pandan\n1/2 sdt emulsifier kue\n150 g kelapa parut\n1/4 sdt garam\nMinyak untuk cetakan', 'Kukus kelapa parut dengan garam selama 10 menit.\nOlesi cetakan dengan minyak. Masukkan kelapa ke dasar cetakan dan padatkan.\nKocok telur, gula, dan emulsifier hingga mengembang serta kental.\nMasukkan tepung bergantian dengan santan dan pasta pandan, lalu aduk balik hingga rata.\nTuang ke cetakan dan kukus sekitar 15 menit dalam kukusan yang sudah panas. Dinginkan sebelum dikeluarkan.', 'Kue Tradisional', 'Kue kukus pandan dengan lapisan kelapa parut pada bagian atasnya.', 35, 'Mudah', 'images_1795089469.jpg', '', '', 0, 'Approved', '', '2026-12-01 05:55:42', 'Jawa Tengah', 6, '2026-12-01 13:55:42', '2026-12-01 05:55:42', NULL),
(26, 1, 'sldjnfsdf', 'sdfsdfsdfsdf', 'sdfsdfsdfsdfsdf', 'Makanan Utama', 'sdfsdfsdfsdfsdf', 30, 'Mudah', '357b23b32627ef6f149da930589eedc3.webp', '', '', 0, 'Approved', '', '2026-12-01 11:30:23', 'sdfsdfsdf', 2, NULL, '2026-12-01 11:30:23', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint NOT NULL,
  `product_id` int NOT NULL,
  `movement_type` enum('initial','purchase','sale','adjustment','cancel_return') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `notes` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `reference_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint DEFAULT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `product_id`, `movement_type`, `quantity`, `notes`, `reference_type`, `reference_id`, `created_by`, `created_at`) VALUES
(8, 7, 'initial', 24, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(9, 8, 'initial', 41, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(10, 9, 'initial', 58, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(11, 10, 'initial', 75, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(12, 11, 'initial', 92, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(13, 12, 'initial', 109, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(14, 13, 'initial', 126, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(15, 14, 'initial', 143, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(16, 15, 'initial', 160, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(17, 16, 'initial', 40, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(18, 17, 'initial', 57, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(19, 18, 'initial', 74, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(20, 19, 'initial', 91, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(21, 20, 'initial', 108, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(22, 21, 'initial', 125, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(23, 22, 'initial', 142, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(24, 23, 'initial', 159, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(25, 24, 'initial', 39, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(26, 25, 'initial', 56, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(27, 26, 'initial', 73, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(28, 27, 'initial', 90, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(29, 28, 'initial', 107, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(30, 29, 'initial', 124, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(31, 30, 'initial', 141, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(32, 31, 'initial', 158, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(33, 32, 'initial', 38, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(34, 33, 'initial', 55, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(35, 34, 'initial', 72, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(36, 35, 'initial', 89, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(37, 36, 'initial', 106, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(38, 37, 'initial', 123, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(39, 38, 'initial', 140, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(40, 39, 'initial', 157, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(41, 40, 'initial', 37, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(42, 41, 'initial', 54, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(43, 42, 'initial', 71, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(44, 43, 'initial', 88, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(45, 44, 'initial', 105, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(46, 45, 'initial', 122, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(47, 46, 'initial', 139, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(48, 47, 'initial', 156, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(49, 48, 'initial', 36, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(50, 49, 'initial', 53, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(51, 50, 'initial', 70, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(52, 51, 'initial', 87, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(53, 52, 'initial', 104, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(54, 53, 'initial', 121, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(55, 54, 'initial', 138, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(56, 55, 'initial', 155, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(57, 56, 'initial', 35, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(58, 57, 'initial', 52, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(59, 58, 'initial', 69, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(60, 59, 'initial', 86, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(61, 60, 'initial', 103, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(62, 61, 'initial', 120, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(63, 62, 'initial', 137, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(64, 63, 'initial', 154, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(65, 64, 'initial', 34, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(66, 65, 'initial', 51, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(67, 66, 'initial', 68, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(68, 67, 'initial', 85, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(69, 68, 'initial', 102, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(70, 69, 'initial', 119, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(71, 70, 'initial', 136, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(72, 71, 'initial', 153, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(73, 72, 'initial', 33, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(74, 73, 'initial', 50, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(75, 74, 'initial', 67, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(76, 75, 'initial', 84, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(77, 76, 'initial', 101, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(78, 77, 'initial', 118, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(79, 78, 'initial', 135, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(80, 79, 'initial', 152, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(81, 80, 'initial', 32, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(82, 81, 'initial', 49, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(83, 82, 'initial', 66, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(84, 83, 'initial', 83, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(85, 84, 'initial', 100, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(86, 85, 'initial', 117, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(87, 86, 'initial', 134, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(88, 87, 'initial', 151, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(89, 88, 'initial', 31, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(90, 89, 'initial', 48, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(91, 90, 'initial', 65, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(92, 91, 'initial', 82, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(93, 92, 'initial', 99, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(94, 93, 'initial', 116, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(95, 94, 'initial', 133, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(96, 95, 'initial', 150, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(97, 96, 'initial', 30, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(98, 97, 'initial', 47, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(99, 98, 'initial', 64, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(100, 99, 'initial', 81, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(101, 100, 'initial', 98, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(102, 101, 'initial', 115, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(103, 102, 'initial', 132, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(104, 103, 'initial', 149, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(105, 104, 'initial', 29, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(106, 105, 'initial', 46, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(107, 106, 'initial', 63, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(108, 107, 'initial', 80, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(109, 108, 'initial', 97, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(110, 109, 'initial', 114, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(111, 110, 'initial', 131, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(112, 111, 'initial', 148, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(113, 112, 'initial', 28, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(114, 113, 'initial', 45, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(115, 114, 'initial', 62, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(116, 115, 'initial', 79, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(117, 116, 'initial', 96, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(118, 117, 'initial', 113, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(119, 118, 'initial', 130, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(120, 119, 'initial', 147, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(121, 120, 'initial', 27, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(122, 121, 'initial', 44, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(123, 122, 'initial', 61, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(124, 123, 'initial', 78, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(125, 124, 'initial', 95, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(126, 125, 'initial', 112, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(127, 126, 'initial', 129, 'Stok awal katalog', NULL, NULL, 1, '2026-12-01 05:55:42'),
(128, 126, 'sale', 1, 'Reservasi RN-261201-81FC57BF', 'order', 3, 13, '2026-12-01 13:20:00'),
(129, 126, 'sale', 1, 'Reservasi RN-261212-B38730BA', 'order', 4, 19, '2026-12-12 13:42:46');

-- --------------------------------------------------------

--
-- Table structure for table `stores`
--

CREATE TABLE `stores` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `banner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_open` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stores`
--

INSERT INTO `stores` (`id`, `user_id`, `name`, `slug`, `description`, `city`, `phone`, `logo`, `banner`, `is_open`, `created_at`, `updated_at`) VALUES
(1, 13, 'Dapur Pusaka', 'toko-13', 'Racikan bumbu pilihan dan resep rumahan dari dapur kami.', 'Indonesia', '', '', '', 1, '2026-12-06 10:47:11', '2026-12-06 10:47:11'),
(2, 14, 'Rempah Ranah Minang', 'toko-14', 'Racikan bumbu pilihan dan resep rumahan dari dapur kami.', 'Indonesia', '', '', '', 1, '2026-12-06 10:47:11', '2026-12-06 10:47:11'),
(3, 15, 'Pawon Pertiwi', 'toko-15', 'Racikan bumbu pilihan dan resep rumahan dari dapur kami.', 'Indonesia', '', '', '', 1, '2026-12-06 10:47:11', '2026-12-06 10:47:11'),
(4, 16, 'Warisan Sulawesi', 'toko-16', 'Racikan bumbu pilihan dan resep rumahan dari dapur kami.', 'Indonesia', '', '', '', 1, '2026-12-06 10:47:11', '2026-12-06 10:47:11'),
(5, 17, 'Dapur Bali Asli', 'toko-17', 'Racikan bumbu pilihan dan resep rumahan dari dapur kami.', 'Indonesia', '', '', '', 1, '2026-12-06 10:47:11', '2026-12-06 10:47:11'),
(6, 18, 'Racik Jawa', 'toko-18', 'Racikan bumbu pilihan dan resep rumahan dari dapur kami.', 'Indonesia', '', '', '', 1, '2026-12-06 10:47:11', '2026-12-06 10:47:11'),
(7, 21, 'Rasa Borneo', 'toko-21', 'Racikan bumbu pilihan dan resep rumahan dari dapur kami.', 'Indonesia', '', '', '', 1, '2026-12-06 10:47:11', '2026-12-06 10:47:11');

-- --------------------------------------------------------

--
-- Table structure for table `store_settings`
--

CREATE TABLE `store_settings` (
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `store_settings`
--

INSERT INTO `store_settings` (`setting_key`, `setting_value`) VALUES
('recipe_approval_points', '20');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `is_premium` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `bio` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `auth_version` int NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `is_premium`, `created_at`, `bio`, `auth_version`, `is_active`) VALUES
(1, 'admin', 'ferdy@gmail.com', '$2y$10$alKX4ou7Hh3KS4vE/uMHIuzhoTJOYpAGbAJBIGwI/j5A6.MyuXRwC', 'admin', 1, '2026-10-28 08:46:19', '', 4, 1),
(13, 'seller', 'sari@contoh.example.test', '$2y$10$LAfNFhlCVENdb.W9M8LiZOaX/s0u9yeRU.uZ9wrPCHxfLOYBNjwje', 'seller', 0, '2026-12-01 05:55:42', 'Masakan Minang dan lauk berbumbu santan.', 1567122510, 1),
(14, 'seller2', 'ratna@contoh.example.test', '$2y$12$xrb5gilFsHe7QDm2nmUgeOg/gMbIdOl5c0TknuUrtxK9CWRI9ipum', 'seller', 0, '2026-12-01 05:55:42', 'Menu nasi dan sarapan rumahan.', 1123225438, 1),
(15, 'seller3', 'maya@contoh.example.test', '$2y$12$CDMWZrkEOLwlN7kMN.5vFuHBk4SKGZwW3j67i/BtwLIcgjE7s4N2S', 'seller', 0, '2026-12-01 05:55:42', 'Aneka soto dan masakan berkuah.', 1121822675, 1),
(16, 'seller4', 'putri@contoh.example.test', '$2y$12$AC72BZUus74unniKaQvAh.YDCU8F1v6JOXKDwmjj6IAWfDYBAQDy.', 'seller', 0, '2026-12-01 05:55:42', 'Lauk bakar dan bumbu kacang.', 116410921, 1),
(17, 'seller5', 'rina@contoh.example.test', '$2y$12$3SKDq7Kt0wk.nk4Ow1pN0.A1UU1toFUx2AqDO70v1AvlEA/W4f8o6', 'seller', 0, '2026-12-01 05:55:42', 'Kue tradisional untuk keluarga.', 1712333639, 1),
(18, 'seller6', 'dewi@contoh.example.test', '$2y$12$3J1MJw9YvXZgdZ/uY8FpvuZSSNEF3.CHVKFb2EOlRRY5jeO9.YVie', 'seller', 0, '2026-12-01 05:55:42', 'Sayur, kari, dan masakan sehari-hari.', 1393946865, 1),
(19, 'customer', 'bima@contoh.example.test', '$2y$10$JD3W3ZfB0i.xIn4FyqwzN.4YtVLPQmrNgUGKNIbDdSPO7d2.jmtmq', 'customer', 0, '2026-12-01 05:55:42', 'Menyukai masakan pedas dan rempah.', 1929038733, 1),
(20, 'customer2', 'adi@contoh.example.test', '$2y$12$tbGQuxzOJ1f0NcF3RiCIiOBWt.uZIVPjCuCdKyl8KnBf/jDdzBSPa', 'customer', 0, '2026-12-01 05:55:42', 'Belajar memasak menu rumahan.', 358210776, 1),
(21, 'seller7', 'dian@contoh.example.test', '$2y$12$vuymSU4vDKdpg6pR5QM8/.qJbsty0ImvA034hgX/qnRoTHUpIUAnG', 'seller', 0, '2026-12-01 05:55:42', 'Mengoleksi resep camilan dan minuman.', 1930798868, 1),
(22, 'customer3', 'yuni@contoh.example.test', '$2y$12$AcXZg7cXZs4M5M.3SEzeNOyfpWEVvOgpIs/Wfa/m5KDQ.pFaSmFOi', 'customer', 0, '2026-12-01 05:55:42', 'Memasak untuk keluarga di akhir pekan.', 1628451445, 1),
(23, 'pimpinan', 'pimpinan@nusantara.test', '$2y$10$UjH1G/TjKB5/ChoH44JBnOc1SpLaqL2wq9AMeTh9qTNDiPWZKG7cG', 'pimpinan', 0, '2026-12-06 10:47:10', '', 1, 1),
(24, 'customer4', 'customer4@nusantara.test', '$2y$12$nO04y6d8N6bu6/.ouDPb9uiIOmi9V4jHI5M/WLtsho1ws/Dj7O7WO', 'customer', 0, '2026-12-06 10:47:10', '', 1, 1),
(25, 'customer5', 'customer5@nusantara.test', '$2y$12$n/DpXUUT/lOxDmjAeKhLj.6ApDdgvkIQJkpvwyoHH6jHMEYfZxfUu', 'customer', 0, '2026-12-06 10:47:11', '', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `user_feedback`
--

CREATE TABLE `user_feedback` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `feedback_type` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Saran',
  `message` text COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_migrations`
--
ALTER TABLE `app_migrations`
  ADD PRIMARY KEY (`version`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart_user_product` (`user_id`,`product_id`),
  ADD KEY `fk_cart_items_product` (`product_id`);

--
-- Indexes for table `cash_expenses`
--
ALTER TABLE `cash_expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cash_expenses_date_category` (`expense_date`,`category`),
  ADD KEY `fk_cash_expenses_user` (`created_by`),
  ADD KEY `fk_cash_expenses_product` (`product_id`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_code` (`transaction_code`),
  ADD UNIQUE KEY `mvc_request_key` (`request_key`),
  ADD KEY `idx_donations_donor_created` (`donor_user_id`,`created_at`),
  ADD KEY `idx_donations_creator_created` (`recipe_creator_user_id`,`created_at`),
  ADD KEY `idx_donations_purpose_created` (`purpose`,`created_at`),
  ADD KEY `fk_donations_recipe` (`recipe_id`);

--
-- Indexes for table `favorit`
--
ALTER TABLE `favorit`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_favorit` (`user_id`,`resep_id`),
  ADD KEY `resep_id` (`resep_id`);

--
-- Indexes for table `komentar`
--
ALTER TABLE `komentar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resep_id` (`resep_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_komentar_parent_id` (`parent_id`),
  ADD KEY `idx_parent_id` (`parent_id`);

--
-- Indexes for table `komentar_suka`
--
ALTER TABLE `komentar_suka`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_komentar_suka` (`komentar_id`,`user_id`),
  ADD KEY `idx_komentar_suka_user` (`user_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_attempts` (`identifier_hash`,`created_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD UNIQUE KEY `unique_order_user_token` (`user_id`,`idempotency_key`),
  ADD UNIQUE KEY `mvc_request_key` (`request_key`),
  ADD KEY `idx_orders_status_created` (`order_status`,`created_at`),
  ADD KEY `idx_orders_paid_at` (`payment_status`,`paid_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `idx_order_items_product` (`product_id`),
  ADD KEY `idx_order_items_seller_user_id` (`seller_user_id`);

--
-- Indexes for table `order_payments`
--
ALTER TABLE `order_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD UNIQUE KEY `payment_reference` (`payment_reference`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `points_transactions`
--
ALTER TABLE `points_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_points_source` (`user_id`,`source_type`,`source_id`),
  ADD KEY `idx_points_user_created` (`user_id`,`created_at`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_category_active` (`category`,`is_active`),
  ADD KEY `idx_products_active_name` (`is_active`,`name`),
  ADD KEY `idx_products_approval_status` (`approval_status`,`created_at`),
  ADD KEY `fk_products_seller_user` (`seller_user_id`),
  ADD KEY `idx_products_owner_user_id` (`owner_user_id`);

--
-- Indexes for table `product_submissions`
--
ALTER TABLE `product_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_submissions_status` (`status`,`created_at`),
  ADD KEY `idx_product_submissions_user` (`submitted_by`),
  ADD KEY `idx_product_submissions_recipe` (`recipe_id`),
  ADD KEY `fk_product_submissions_product` (`approved_product_id`);

--
-- Indexes for table `recipe_categories`
--
ALTER TABLE `recipe_categories`
  ADD PRIMARY KEY (`name`);

--
-- Indexes for table `recipe_products`
--
ALTER TABLE `recipe_products`
  ADD PRIMARY KEY (`recipe_id`,`product_id`),
  ADD KEY `idx_recipe_products_product` (`product_id`);

--
-- Indexes for table `recipe_ratings`
--
ALTER TABLE `recipe_ratings`
  ADD PRIMARY KEY (`user_id`,`recipe_id`),
  ADD KEY `recipe_id` (`recipe_id`);

--
-- Indexes for table `resep`
--
ALTER TABLE `resep`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resep_creator_user_id` (`creator_user_id`),
  ADD KEY `idx_resep_moderation_status` (`moderation_status`,`created_at`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stock_movements_product_created` (`product_id`,`created_at`),
  ADD KEY `idx_stock_movements_reference` (`reference_type`,`reference_id`),
  ADD KEY `fk_stock_movements_user` (`created_by`);

--
-- Indexes for table `stores`
--
ALTER TABLE `stores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `slug` (`slug`);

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
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_feedback`
--
ALTER TABLE `user_feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_feedback_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cash_expenses`
--
ALTER TABLE `cash_expenses`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `favorit`
--
ALTER TABLE `favorit`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `komentar`
--
ALTER TABLE `komentar`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `komentar_suka`
--
ALTER TABLE `komentar_suka`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `order_payments`
--
ALTER TABLE `order_payments`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `points_transactions`
--
ALTER TABLE `points_transactions`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- AUTO_INCREMENT for table `product_submissions`
--
ALTER TABLE `product_submissions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `resep`
--
ALTER TABLE `resep`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130;

--
-- AUTO_INCREMENT for table `stores`
--
ALTER TABLE `stores`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `user_feedback`
--
ALTER TABLE `user_feedback`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_cart_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cash_expenses`
--
ALTER TABLE `cash_expenses`
  ADD CONSTRAINT `fk_cash_expenses_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_cash_expenses_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `fk_donations_donor` FOREIGN KEY (`donor_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_donations_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `resep` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_donations_recipe_creator` FOREIGN KEY (`recipe_creator_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `favorit`
--
ALTER TABLE `favorit`
  ADD CONSTRAINT `favorit_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorit_ibfk_2` FOREIGN KEY (`resep_id`) REFERENCES `resep` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `komentar`
--
ALTER TABLE `komentar`
  ADD CONSTRAINT `fk_komentar_resep` FOREIGN KEY (`resep_id`) REFERENCES `resep` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_komentar_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `komentar_suka`
--
ALTER TABLE `komentar_suka`
  ADD CONSTRAINT `fk_komentar_suka_komentar` FOREIGN KEY (`komentar_id`) REFERENCES `komentar` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_komentar_suka_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `order_payments`
--
ALTER TABLE `order_payments`
  ADD CONSTRAINT `fk_order_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `points_transactions`
--
ALTER TABLE `points_transactions`
  ADD CONSTRAINT `fk_points_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_seller_user` FOREIGN KEY (`seller_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_submissions`
--
ALTER TABLE `product_submissions`
  ADD CONSTRAINT `fk_product_submissions_product` FOREIGN KEY (`approved_product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_product_submissions_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `resep` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_product_submissions_user` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `recipe_products`
--
ALTER TABLE `recipe_products`
  ADD CONSTRAINT `fk_recipe_products_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_recipe_products_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `resep` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `recipe_ratings`
--
ALTER TABLE `recipe_ratings`
  ADD CONSTRAINT `recipe_ratings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `recipe_ratings_ibfk_2` FOREIGN KEY (`recipe_id`) REFERENCES `resep` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `resep`
--
ALTER TABLE `resep`
  ADD CONSTRAINT `fk_resep_creator_user` FOREIGN KEY (`creator_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_stock_movements_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_stock_movements_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `stores`
--
ALTER TABLE `stores`
  ADD CONSTRAINT `stores_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
