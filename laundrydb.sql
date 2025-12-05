-- phpMyAdmin SQL Dump
-- version 6.0.0-dev+20251104.8b43d270dd
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 05, 2025 at 02:33 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `laundrydb`
--

-- --------------------------------------------------------

--
-- Table structure for table `account`
--

CREATE TABLE `account` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('admin','staff','user','customer') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'customer',
  `alamat` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `photo` varchar(255) COLLATE utf8mb4_general_ci DEFAULT 'default.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `account`
--

INSERT INTO `account` (`id`, `username`, `password`, `nama`, `role`, `alamat`, `no_hp`, `created_at`, `photo`) VALUES
(5, 'admin', '$2y$10$2qgROfX0U7gDkIxz06pb7e/Pvz60w8L7KgJcX7qZmtRc3DTvilxl.', 'ADMIN', 'admin', '', '', '2025-11-19 10:30:23', NULL),
(8, 'user', '$2y$10$Duzn0IremS6fTtWDCoxfq.giglet7q2WhNxRIKU2/CQlm4lmh3GzC', 'USER', 'user', 'J1 Kalimalang', '1122334455', '2025-11-19 10:41:13', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'admin',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `nama`, `role`, `created_at`) VALUES
(1, 'Tiyo', '$2y$10$a8arYRxX5yQr9pbb9k2kiObJRIjmjLZugNUzAoC5D9glXEkCW6c/m', 'Tiyo', 'admin', '2025-11-11 08:13:33'),
(2, 'Daffa', '$2y$10$0i2S3kOOlbME0nJGPIyiW.HavXzaH2e/uOvoNEEHITksw/e7MFz4q', 'Daffa', 'admin', '2025-11-11 08:19:35'),
(3, 'Admin', '$2y$10$2bEKvjgEwLlpzW..sYhC4eEYYbPLJb0t5dRl/8eQ0EsMc.T1HCsXG', 'Admin', 'admin', '2025-11-11 08:21:23'),
(4, 'Naufal', '$2y$10$Prfd0VZXRwBQYRpyoXDwdO1nfCNmkls4nF7J9rPnCc72LwMN7j/Ce', 'Naufal', 'admin', '2025-11-11 08:25:13'),
(9, 'Tita', '$2y$10$h2ej6ufLDWRlyJfUp3GzV.7TKwfOhdD.ssfx45GG2qhOKKrjhumNa', 'Tita', 'user', '2025-11-11 10:17:27');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alamat` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `message` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `order_code` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `va_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `account_id` int NOT NULL,
  `received_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `due_date` datetime DEFAULT NULL,
  `status` enum('pending','process','done','taken','cancelled') COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `service_type` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `weight` decimal(6,2) DEFAULT '0.00',
  `total_amount` decimal(12,2) DEFAULT '0.00',
  `payment_status` enum('unpaid','paid') COLLATE utf8mb4_general_ci DEFAULT 'unpaid',
  `payment_method` enum('cash','transfer','qris') COLLATE utf8mb4_general_ci DEFAULT 'cash',
  `note` mediumtext COLLATE utf8mb4_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `customer_name` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `customer_phone` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `customer_address` text COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `va_id`, `account_id`, `received_date`, `due_date`, `status`, `service_type`, `weight`, `total_amount`, `payment_status`, `payment_method`, `note`, `created_at`, `updated_at`, `customer_name`, `customer_phone`, `customer_address`) VALUES
(76, 'LDR-2025-0001', NULL, 5, '2025-11-29 04:35:00', '2025-12-01 04:35:00', 'pending', 'jaket', 20.00, 240000.00, 'unpaid', 'cash', '', '2025-11-29 04:35:00', '2025-11-29 04:35:00', 'tita', '089620238080', 'sdada'),
(77, 'LDR-2025-0077', NULL, 5, '2025-11-29 04:35:58', '2025-12-01 04:35:58', 'pending', 'baju', 20.00, 160000.00, 'unpaid', 'cash', '', '2025-11-29 04:35:58', '2025-11-29 04:35:58', 'abdul22', '222', 'sdad'),
(78, 'LDR-2025-0078', NULL, 5, '2025-11-29 04:38:47', '2025-12-01 04:38:47', 'pending', 'baju', 23.00, 184000.00, 'paid', 'cash', '', '2025-11-29 04:38:47', '2025-11-29 04:38:48', 'titas', '23323', 'saad'),
(79, 'LDR-2025-0079', 'va_692a7940a18f4', 5, '2025-11-29 04:40:32', '2025-12-01 04:40:32', 'pending', 'karpet', 300.00, 6000000.00, 'paid', 'cash', '', '2025-11-29 04:40:32', '2025-11-29 04:40:32', 'tiyo', '2222', 'sdaa'),
(80, 'LDR-2025-0080', 'va_692a7a2ecf910', 5, '2025-11-29 04:44:30', '2025-12-01 04:44:30', 'pending', 'celana', 30.00, 270000.00, 'paid', 'cash', '', '2025-11-29 04:44:30', '2025-11-29 04:44:30', 'ss', '22222', 'ssdad'),
(81, 'LDR-2025-0081', 'va_692a7ab4183bd', 5, '2025-11-29 04:46:44', '2025-12-01 04:46:44', 'pending', 'celana', 2.00, 18000.00, 'paid', 'cash', '', '2025-11-29 04:46:44', '2025-11-29 04:46:44', 'ss', '089620238080', 'sdad'),
(82, 'LDR-2025-0082', 'va_692a7b5cd440e', 5, '2025-11-29 04:49:32', '2025-12-01 04:49:32', 'pending', 'jaket', 29.00, 348000.00, 'paid', 'cash', '', '2025-11-29 04:49:32', '2025-11-29 04:49:32', 'tiyo', '02020202020', '22o2'),
(83, 'LDR-2025-0083', 'va_692a7c0b7e66a', 5, '2025-11-29 04:52:27', '2025-12-01 04:52:27', 'pending', 'baju', 80.00, 640000.00, 'paid', 'cash', '', '2025-11-29 04:52:27', '2025-11-29 04:52:27', 'abdul22', '089620238080', 'sakkak');

-- --------------------------------------------------------

--
-- Table structure for table `orders_offline`
--

CREATE TABLE `orders_offline` (
  `id` int NOT NULL,
  `order_code` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `account_id` int NOT NULL,
  `received_date` datetime NOT NULL,
  `due_date` datetime NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `service_type` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `weight` decimal(10,2) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `payment_status` enum('unpaid','paid') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'cash',
  `note` text COLLATE utf8mb4_general_ci,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `customer_phone` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `customer_address` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `va_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `order_detail` text COLLATE utf8mb4_general_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders_offline`
--

INSERT INTO `orders_offline` (`id`, `order_code`, `account_id`, `received_date`, `due_date`, `status`, `service_type`, `weight`, `total_amount`, `payment_status`, `payment_method`, `note`, `created_at`, `updated_at`, `customer_name`, `customer_phone`, `customer_address`, `va_id`, `order_detail`) VALUES
(46, 'OFL-2025-0001', 8, '2025-12-05 01:36:32', '2025-12-05 04:36:32', 'done', 'express_3jam', 4.00, 52000.00, 'paid', 'cash', '', '2025-12-05 08:36:32', '2025-12-05 08:36:33', 'USER', '1122334455', 'J1 Kalimalang', NULL, '[{\"item\":\"Baju\",\"qty\":1,\"price\":10000,\"subtotal\":10000},{\"item\":\"Celana\",\"qty\":3,\"price\":9000,\"subtotal\":27000}]'),
(47, 'OFL-2025-0047', 8, '2025-12-05 01:41:15', '2025-12-05 04:41:15', 'done', 'express_3jam', 6.00, 71000.00, 'paid', 'cash', '', '2025-12-05 08:41:15', '2025-12-05 08:41:16', 'Tiyo', '1122334455', 'J1 Kalimalang', NULL, '[{\"item\":\"Baju\",\"qty\":2,\"price\":10000,\"subtotal\":20000},{\"item\":\"Celana\",\"qty\":4,\"price\":9000,\"subtotal\":36000}]'),
(49, 'OFL-2025-0049', 8, '2025-12-05 01:46:14', '2025-12-05 04:46:14', 'process', 'express_3jam', 6.00, 70000.00, 'paid', 'qris', '', '2025-12-05 08:46:14', '2025-12-05 08:46:21', 'daffa', '1122334455', 'J1 Kalimalang', '693239664af3f', '[{\"item\":\"Baju\",\"qty\":1,\"price\":10000,\"subtotal\":10000},{\"item\":\"Celana\",\"qty\":5,\"price\":9000,\"subtotal\":45000}]');

-- --------------------------------------------------------

--
-- Table structure for table `orders_online`
--

CREATE TABLE `orders_online` (
  `id` int NOT NULL,
  `order_code` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `va_id` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `account_id` int NOT NULL,
  `received_date` datetime NOT NULL,
  `due_date` datetime NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `service_type` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `weight` decimal(10,2) NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `order_detail` text COLLATE utf8mb4_general_ci,
  `payment_status` enum('unpaid','paid') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_general_ci,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `customer_phone` varchar(30) COLLATE utf8mb4_general_ci NOT NULL,
  `customer_address` varchar(255) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders_online`
--

INSERT INTO `orders_online` (`id`, `order_code`, `va_id`, `account_id`, `received_date`, `due_date`, `status`, `service_type`, `weight`, `total_amount`, `order_detail`, `payment_status`, `payment_method`, `note`, `created_at`, `updated_at`, `customer_name`, `customer_phone`, `customer_address`) VALUES
(37, 'ONL-2025-0001', '69322eba839f8', 8, '2025-12-05 01:00:42', '2025-12-05 04:00:42', 'pending', 'express_3jam', 3.00, 46000.00, '[{\"item\":\"Baju\",\"qty\":1,\"price\":10000,\"subtotal\":10000},{\"item\":\"Lainnya\",\"qty\":1,\"price\":12000,\"subtotal\":12000},{\"item\":\"Celana\",\"qty\":1,\"price\":9000,\"subtotal\":9000}]', 'paid', 'qris', '', '2025-12-05 08:00:42', '2025-12-05 08:00:51', 'USER', '1122334455', 'J1 Kalimalang'),
(38, 'ONL-2025-0038', '69322eeaef18e', 8, '2025-12-05 01:01:30', '2025-12-05 04:01:30', 'pending', 'express_3jam', 4.00, 52000.00, '[{\"item\":\"Baju\",\"qty\":1,\"price\":10000,\"subtotal\":10000},{\"item\":\"Celana\",\"qty\":3,\"price\":9000,\"subtotal\":27000}]', 'paid', 'transfer', '', '2025-12-05 08:01:30', '2025-12-05 08:02:40', 'USER', '1122334455', 'J1 Kalimalang'),
(39, 'ONL-2025-0039', '6932431727e12', 8, '2025-12-05 02:27:35', '2025-12-05 05:27:35', 'pending', 'express_3jam', 11.00, 182000.00, '[{\"item\":\"Baju\",\"qty\":1,\"price\":10000,\"subtotal\":10000},{\"item\":\"Celana\",\"qty\":5,\"price\":9000,\"subtotal\":45000},{\"item\":\"Handuk\",\"qty\":1,\"price\":12000,\"subtotal\":12000},{\"item\":\"Jaket\",\"qty\":1,\"price\":15000,\"subtotal\":15000},{\"item\":\"Selimut\",\"qty\":1,\"price\":20000,\"subtotal\":20000},{\"item\":\"Karpet\",\"qty\":1,\"price\":25000,\"subtotal\":25000},{\"item\":\"Boneka\",\"qty\":1,\"price\":40000,\"subtotal\":40000}]', 'paid', 'qris', '', '2025-12-05 09:27:35', '2025-12-05 09:28:31', 'USER', '1122334455', 'J1 Kalimalang');

-- --------------------------------------------------------

--
-- Table structure for table `ss`
--

CREATE TABLE `ss` (
  `id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account`
--
ALTER TABLE `account`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `account_id` (`account_id`);

--
-- Indexes for table `orders_offline`
--
ALTER TABLE `orders_offline`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders_online`
--
ALTER TABLE `orders_online`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `account`
--
ALTER TABLE `account`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `orders_offline`
--
ALTER TABLE `orders_offline`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `orders_online`
--
ALTER TABLE `orders_online`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `account` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
