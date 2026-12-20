-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 20, 2026 at 03:55 AM
-- Server version: 8.0.45
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sola_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int NOT NULL,
  `customer_code` varchar(30) COLLATE utf8mb3_unicode_ci NOT NULL,
  `full_name` varchar(150) COLLATE utf8mb3_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `phone` varchar(30) COLLATE utf8mb3_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb3_unicode_ci,
  `customer_type` enum('Individual','Business') COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'Individual',
  `status` enum('Active','Inactive') COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `customer_code`, `full_name`, `email`, `phone`, `address`, `customer_type`, `status`, `created_at`) VALUES
(1, '0001', 'Abdul', 'abdul123@gmail.com', '0718022125', 'Anuradhapura', 'Individual', 'Active', '2026-10-17 16:33:26'),
(2, '0002', 'vanuja', 'vanuja20@gmail.com', '0766448212', 'Gampaha', 'Business', 'Active', '2026-10-17 16:34:30');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance`
--

CREATE TABLE `maintenance` (
  `id` int NOT NULL,
  `job_code` varchar(30) COLLATE utf8mb3_unicode_ci NOT NULL,
  `customer_id` int NOT NULL,
  `system_name` varchar(150) COLLATE utf8mb3_unicode_ci NOT NULL,
  `issue_description` text COLLATE utf8mb3_unicode_ci NOT NULL,
  `technician_name` varchar(150) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `service_date` date DEFAULT NULL,
  `maintenance_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('Pending','Scheduled','In Progress','Completed','Cancelled') COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'Pending',
  `notes` text COLLATE utf8mb3_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `order_code` varchar(30) COLLATE utf8mb3_unicode_ci NOT NULL,
  `customer_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `order_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('Pending','Processing','Completed','Cancelled') COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'Pending',
  `notes` text COLLATE utf8mb3_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `customer_id`, `product_id`, `quantity`, `unit_price`, `total_amount`, `order_date`, `status`, `notes`) VALUES
(1, 'ORD-20261017-1469F5', 2, 4, 5, 50000.00, 250000.00, '2026-10-17 16:35:41', 'Completed', 'Cash');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `product_name` varchar(150) COLLATE utf8mb3_unicode_ci NOT NULL,
  `sku` varchar(50) COLLATE utf8mb3_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `quantity` int NOT NULL DEFAULT '0',
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `low_stock_threshold` int NOT NULL DEFAULT '5',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_name`, `sku`, `category`, `quantity`, `unit_price`, `low_stock_threshold`, `created_at`) VALUES
(1, 'Solar Panel 550W', 'SOL-PAN-001', 'Solar Panels', 20, 45000.00, 5, '2026-10-14 02:47:51'),
(3, 'Solar Battery 5kWh', 'SOL-BAT-001', 'Batteries', 20, 180000.00, 4, '2026-10-14 02:47:51'),
(4, 'Solar Panel 600W', 'SOL-PAN-002', 'Solar Panels', 50, 50000.00, 5, '2026-10-14 02:55:20');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb3_unicode_ci NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('accent_color', '#405A77', '2026-10-18 02:57:51'),
('company_address', '', '2026-10-18 00:53:30'),
('company_email', '', '2026-10-18 00:53:30'),
('company_name', 'Sola Solar Energy', '2026-10-18 00:53:30'),
('company_phone', '', '2026-10-18 00:53:30'),
('company_website', '', '2026-10-18 00:53:30'),
('currency', 'LKR', '2026-10-18 00:53:30'),
('date_format', 'Y-m-d', '2026-10-18 00:53:30'),
('low_stock_threshold', '5', '2026-10-18 00:53:30'),
('notifications_enabled', '1', '2026-10-18 00:53:30'),
('theme', 'dark', '2026-10-18 02:57:51'),
('timezone', 'Asia/Colombo', '2026-10-18 00:53:30');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customer_code` (`customer_code`);

--
-- Indexes for table `maintenance`
--
ALTER TABLE `maintenance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `job_code` (`job_code`),
  ADD KEY `fk_maintenance_customer` (`customer_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `fk_orders_customer` (`customer_id`),
  ADD KEY `fk_orders_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `maintenance`
--
ALTER TABLE `maintenance`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `maintenance`
--
ALTER TABLE `maintenance`
  ADD CONSTRAINT `fk_maintenance_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `fk_orders_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
