-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2025 at 02:48 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_finalproject`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `fullname`) VALUES
(1, 'admin', '$2y$10$edaFSDt6u76zSDlDPhi4MeYGxZABej9Nnym3xDrDt93u8ERkWDBWS', 'Admin');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(13, 'Ysl'),
(14, 'Prada'),
(15, 'Versace');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `province` varchar(255) NOT NULL,
  `barangay` varchar(255) NOT NULL,
  `street` varchar(255) NOT NULL,
  `grand_total` decimal(10,2) NOT NULL,
  `order_date` datetime NOT NULL,
  `status` enum('pending','paid','packed','shipped','delivered','cancelled') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `customer_id`, `fullname`, `province`, `barangay`, `street`, `grand_total`, `order_date`, `status`) VALUES
(37, 2, 'Valerie Irin Vibal', 'Jones', 'Payac', 'Purok 1', 80100.00, '2025-12-07 18:10:04', 'packed');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `size` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `grand_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `customer_id`, `product_name`, `quantity`, `size`, `price`, `grand_total`) VALUES
(38, 37, 2, 'Cassandra Heel', 2, '8', 8500.00, 17000.00),
(39, 37, 2, 'Kaia Flat', 1, '8', 7500.00, 7500.00),
(40, 37, 2, 'Bianca Platform', 1, '9', 6800.00, 6800.00),
(41, 37, 2, 'Rubber Slide', 2, '8', 8600.00, 17200.00),
(42, 37, 2, 'Strappy Leather', 1, '9', 7600.00, 7600.00),
(43, 37, 2, 'Palazzo Heel', 3, '8', 8000.00, 24000.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `discount` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `category_id`, `price`, `quantity`, `image`, `sale_price`, `discount`) VALUES
(19, 'Tribute Leather', 'Elegant platform sandals crafted in smooth leather with a signature interwoven front design, perfect for evening wear.', 13, 9400.00, 0, 'uploads/6934304807d75.jpg', NULL, NULL),
(20, 'Cassandra Heel', 'Featuring the iconic YSL logo heel, these open-toe sandals bring luxury and boldness to any outfit.', 13, 8500.00, 96, 'uploads/69342ff91dcec.jpg', NULL, NULL),
(21, 'Opyum Patent', 'Glossy patent leather sandals with sleek straps and a striking sculptural heel.', 13, 9800.00, 98, 'uploads/69342feb8b9b6.jpg', NULL, NULL),
(22, 'Kaia Flat', 'Comfortable flat leather sandals with minimalist straps, designed for casual sophistication.', 13, 7500.00, 97, 'uploads/69342fe00d420.jpg', NULL, NULL),
(23, 'Bianca Platform', 'Chunky retro-inspired sandals with a sky-high heel and thick platform sole.', 13, 6800.00, 98, 'uploads/69342fcfdef05.jpg', NULL, NULL),
(24, 'Tribute Slide', 'Slip-on sandals with YSL’s signature braided leather detail, versatile for day-to-night wear.', 13, 9000.00, 100, 'uploads/69342fc0998d5.jpg', NULL, NULL),
(25, 'Cleo Platform', 'Bold platform sandals with glossy finish and chunky heel, merging modern style with comfort.', 14, 8000.00, 100, 'uploads/69342fb0d91a4.jpg', NULL, NULL),
(26, 'Nylon Sport', 'Casual yet stylish sandals featuring adjustable nylon straps and lightweight sole.', 14, 8700.00, 100, 'uploads/69342f88ea2a7.jpg', NULL, NULL),
(27, 'Crystal-Embellished', 'Glamorous sandals adorned with sparkling crystals for statement evening looks.', 14, 7000.00, 97, 'uploads/69342f70280df.jpg', NULL, NULL),
(28, 'Rubber Slide', 'Trendy rubber slides embossed with the Prada logo, perfect for laid-back style.', 14, 8600.00, 98, 'uploads/69342f6144227.jpg', NULL, NULL),
(29, 'Strappy Leather', 'Minimalist leather sandals with delicate straps and elegant silhouette.', 14, 7600.00, 99, 'uploads/69342f519b3b9.jpg', NULL, NULL),
(30, 'Monolith', 'Chunky sandals with exaggerated rubber sole, combining streetwear and luxury.', 14, 8500.00, 100, 'uploads/69342f441e791.jpg', NULL, NULL),
(31, ' Medusa Aevitas', 'Iconic platform sandals with ankle straps, featuring the signature Medusa emblem', 15, 9000.00, 100, 'uploads/69342f1e6c1c2.jpg', NULL, NULL),
(32, 'Greca Gladiator', 'Leather gladiator-inspired sandals with bold Greca detailing on the straps.', 15, 6000.00, 100, 'uploads/69342efd14eb7.jpg', NULL, NULL),
(33, 'Crystal Barocco', 'Dazzling sandals embellished with crystals and Barocco print accents.', 15, 9500.00, 100, 'uploads/69341b5b305c6.jpg', NULL, NULL),
(34, 'Palazzo Heel', 'Sleek sandals with stiletto heel and signature Medusa medallion.', 15, 8000.00, 4, 'uploads/69341ac2ba9dd.jpg', 1000.00, 10);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `dob` date NOT NULL,
  `age` int(3) NOT NULL,
  `address` varchar(255) NOT NULL,
  `gender` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('ACTIVE','BANNED') DEFAULT 'ACTIVE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `username`, `email`, `dob`, `age`, `address`, `gender`, `password`, `created_at`, `status`) VALUES
(1, 'Bing Maiquez', 'bing', 'bing@gmail.com', '1972-03-31', 53, 'Purok 3', 'Female', '$2y$10$3Lfjgj9Q3T8kmRfgmkgC6OHoKR/SXEK.nKbej/FmMlVpsZNMaE022', '2025-12-05 20:26:38', 'ACTIVE'),
(2, 'Valerie Irin Vibal', 'valerie', 'vibalvalerieirin@gmail.com', '2003-09-20', 22, 'Purok 1, Payac, Jones, Isabela', 'Female', '$2y$10$S9g7bDDCGjpscUqC.MmR0.m/f676zk5iY0YOCEwtGeteUpdwhK2MS', '2025-12-05 20:42:13', 'ACTIVE');

-- --------------------------------------------------------

--
-- Table structure for table `user_cart`
--

CREATE TABLE `user_cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(50) DEFAULT NULL,
  `quantity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_cart`
--

INSERT INTO `user_cart` (`id`, `user_id`, `product_id`, `size`, `quantity`) VALUES
(101, 1, 20, '8', 1),
(102, 1, 21, '8', 1),
(103, 2, 20, '7', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_username` (`username`),
  ADD UNIQUE KEY `unique_email` (`email`);

--
-- Indexes for table `user_cart`
--
ALTER TABLE `user_cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart` (`user_id`,`product_id`,`size`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user_cart`
--
ALTER TABLE `user_cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
