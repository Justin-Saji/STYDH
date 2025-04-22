-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 18, 2025 at 06:22 PM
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
-- Database: `straight_to_your_dream_home`
--
CREATE DATABASE IF NOT EXISTS `straight_to_your_dream_home` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `straight_to_your_dream_home`;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `username`, `password`, `name`, `email`, `created_at`) VALUES
(1, 'admin', '$2y$10$u4LBdLn4FZYkiGYlpS./a.MUX2emTqsROetQnxn9z3HnVdrELSTqm', 'Admin User', 'admin@stydh.com', '2025-04-03 14:45:15');

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `favourites`
--

CREATE TABLE `favourites` (
  `favourite_id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `lessor_property_id` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `favourites`
--

INSERT INTO `favourites` (`favourite_id`, `tenant_id`, `lessor_property_id`, `added_at`) VALUES
(12, 2, 4, '2025-04-13 10:24:26'),
(13, 2, 5, '2025-04-13 17:28:59'),
(14, 2, 6, '2025-04-13 17:29:09'),
(15, 1, 5, '2025-04-16 04:58:32');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('Lessor','Tenant') NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`feedback_id`, `user_id`, `user_type`, `comment`, `created_at`) VALUES
(1, 2, 'Tenant', 'This website is super good and cool.', '2025-04-12 16:34:33');

-- --------------------------------------------------------

--
-- Table structure for table `lessor`
--

CREATE TABLE `lessor` (
  `lessor_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone_no` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `country` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `district` varchar(100) NOT NULL,
  `profile_picture` varchar(255) NOT NULL,
  `Address` varchar(255) NOT NULL,
  `google_signin` tinyint(1) DEFAULT 0,
  `google_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lessor`
--

INSERT INTO `lessor` (`lessor_id`, `full_name`, `email`, `phone_no`, `password`, `created_at`, `country`, `state`, `district`, `profile_picture`, `Address`, `google_signin`, `google_id`) VALUES
(1, 'Justin Saji', 'justinsaji2412@gmail.com', '7306978298', '$2y$10$5SfohBjjpOxVVEgQeyWD4uWDnjhFZn3TT9f/.EDg2XHnzl7IOEixi', '2025-03-31 09:15:49', '', '', '', '', '', 0, NULL),
(10, 'Paulin Paul', 'paulinpaul10@gmail.com', '7589416301', '$2y$10$Rhy46IoiE3ZiVs0aP2qNi.NWGQCTNqTmXhQj4h0zJUaAJikYIiN.C', '2025-04-03 11:07:46', '', '', '', '', '', 0, NULL),
(11, 'JUSTIN SAJI INT MCA 2022-2027', 'justinsaji2027@mca.ajce.in', '', '', '2025-04-10 10:56:12', '', '', '', '', '', 0, NULL),
(12, 'ALWIN VARGHESE', 'alwinvarghese2027@mca.ajce.in', '', '', '2025-04-10 14:04:48', '', '', '', '', '', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `recipient_id` int(11) DEFAULT NULL,
  `recipient_type` varchar(20) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `recipient_id`, `recipient_type`, `message`, `is_read`, `created_at`) VALUES
(1, 0, 'system', 'Email notification sent to Justin Saji', 0, '2025-04-13 03:28:43'),
(2, 2, 'tenant', 'Email notification sent to Elizabeth Saji', 0, '2025-04-13 17:12:45');

-- --------------------------------------------------------

--
-- Table structure for table `payment_history`
--

CREATE TABLE `payment_history` (
  `id` int(11) NOT NULL,
  `payment_queue_id` int(11) DEFAULT NULL,
  `amount_paid` decimal(10,2) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `payment_type` varchar(50) DEFAULT NULL,
  `installment_number` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_history`
--

INSERT INTO `payment_history` (`id`, `payment_queue_id`, `amount_paid`, `payment_date`, `payment_type`, `installment_number`) VALUES
(2, 7, 48000.00, '2025-04-13 15:01:47', 'full', 1),
(3, 8, 60000.00, '2025-04-13 15:59:23', 'full', 1),
(4, 9, 12000.00, '2025-04-13 22:10:36', 'installment', 1),
(5, 10, 80000.00, '2025-04-13 23:07:20', 'full', 1),
(6, 11, 16000.00, '2025-04-14 09:02:16', 'installment', 1);

-- --------------------------------------------------------

--
-- Table structure for table `payment_queue`
--

CREATE TABLE `payment_queue` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_type` enum('full','installment') NOT NULL,
  `installment_count` int(11) DEFAULT 1,
  `remaining_installments` int(11) DEFAULT 0,
  `remaining_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','in_progress','completed','expired') DEFAULT 'pending',
  `created_at` datetime NOT NULL,
  `last_payment_date` datetime DEFAULT NULL,
  `next_due_date` datetime DEFAULT NULL,
  `razorpay_payment_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_queue`
--

INSERT INTO `payment_queue` (`id`, `tenant_id`, `property_id`, `total_amount`, `payment_type`, `installment_count`, `remaining_installments`, `remaining_amount`, `status`, `created_at`, `last_payment_date`, `next_due_date`, `razorpay_payment_id`) VALUES
(2, 2, 2, 0.00, 'full', 1, 0, 0.00, 'pending', '0000-00-00 00:00:00', NULL, NULL, NULL),
(3, 2, 3, 0.00, 'full', 1, 0, 0.00, 'pending', '0000-00-00 00:00:00', NULL, NULL, NULL),
(4, 2, 1, 2500000.00, 'installment', 2, 2, 2000000.00, '', '2025-04-12 10:59:12', '2025-04-13 22:08:33', '2025-10-13 00:00:00', NULL),
(5, 2, 1, 2500000.00, 'installment', 2, 2, 2500000.00, '', '2025-04-12 11:02:51', '2025-04-13 22:09:01', '2025-05-12 00:00:00', NULL),
(6, 2, 1, 2500000.00, 'installment', 2, 2, 2500000.00, '', '2025-04-12 11:09:07', '2025-04-13 22:09:40', '2025-05-12 00:00:00', NULL),
(7, 2, 4, 60000.00, 'full', 1, 0, 0.00, 'completed', '2025-04-12 13:06:21', '2025-04-13 15:01:47', NULL, 'pay_QIUe1f2cP3Uy8F'),
(8, 2, 4, 60000.00, 'full', 1, 0, 0.00, 'completed', '2025-04-13 15:58:45', '2025-04-13 15:59:23', NULL, 'pay_QIVcrwDqW4Jl5r'),
(9, 2, 4, 12000.00, 'installment', 2, 1, 0.00, 'completed', '2025-04-13 22:09:51', '2025-04-13 22:10:36', '2025-10-13 00:00:00', 'pay_QIbwzZaPbVPmGu'),
(10, 2, 6, 80000.00, 'full', 1, 0, 0.00, 'completed', '2025-04-13 23:06:41', '2025-04-13 23:07:20', NULL, 'pay_QIcuutSTq47uPE'),
(11, 2, 6, 16000.00, 'installment', 2, 1, 0.00, 'completed', '2025-04-14 09:01:52', '2025-04-14 09:02:16', '2025-10-14 00:00:00', 'pay_QIn3MlMdBSuIVD'),
(12, 1, 6, 0.00, 'full', 1, 0, 0.00, 'pending', '0000-00-00 00:00:00', NULL, NULL, NULL),
(13, 1, 5, 0.00, 'full', 1, 0, 0.00, 'pending', '0000-00-00 00:00:00', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `property`
--

CREATE TABLE `property` (
  `property_id` int(11) NOT NULL,
  `lessor_id` int(11) NOT NULL,
  `property_name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `images` varchar(255) DEFAULT NULL,
  `status` enum('Available','Sold','Pending') DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `detailed_location` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `Wifi_connectivity` varchar(10) NOT NULL,
  `Number_of_Bedrooms` varchar(10) NOT NULL,
  `property_type` varchar(10) NOT NULL,
  `amenities` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `viewed_at` datetime DEFAULT NULL,
  `location` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property`
--

INSERT INTO `property` (`property_id`, `lessor_id`, `property_name`, `price`, `images`, `status`, `created_at`, `detailed_location`, `latitude`, `longitude`, `Wifi_connectivity`, `Number_of_Bedrooms`, `property_type`, `amenities`, `updated_at`, `viewed_at`, `location`) VALUES
(1, 1, 'Heaven', 5000000.00, '[\"uploads\\/properties\\/1744139720_Cover Photo of Luxury Apartment.jpg\"]', '', '2025-04-08 19:15:20', 'Palarivattom, Ernakulam, Kanayannur, Ernakulam, Kerala, 682025, India', 10.00252740, 76.30620600, 'Yes', '3', 'Apartment', '[\"swimming_pools\",\"parks\"]', NULL, NULL, 'Palarivattom'),
(2, 1, 'Eden Garden', 9000000.00, '[\"uploads\\/properties\\/1744270781_Cover photo of Beachfront Villa.jfif\"]', '', '2025-04-10 07:39:41', 'Palarivattom, Ernakulam, Kanayannur, Ernakulam, Kerala, 682025, India', 10.00252740, 76.30620600, 'Yes', '3', 'Apartment', '[\"swimming_pools\",\"parks\"]', NULL, NULL, 'Palarivattom'),
(3, 1, 'Dream Home', 1000000.00, '[\"uploads\\/properties\\/1744299522_Modern Villa Apartment.jpg\"]', '', '2025-04-10 15:38:42', 'Sahrudaya Nagar, Edapally, Ernakulam, Kanayannur, Ernakulam, Kerala, 682024, India', 10.02515510, 76.31135520, 'No', '3', 'Apartment', '[\"swimming_pools\",\"gymnasiums\"]', NULL, NULL, 'Edappally'),
(4, 12, 'Home', 60000.00, '[\"uploads\\/properties\\/1744440798_pexels-pixabay-210538.jpg\"]', 'Sold', '2025-04-12 06:53:18', 'Vyttila, Ernakulam, Kanayannur, Ernakulam, Kerala, 682019, India', 9.96737719, 76.31785870, 'Yes', '1', 'House', '[\"childrens_park\"]', NULL, NULL, 'Vyttila'),
(5, 11, 'Santhosham', 50000.00, '[\"uploads\\/properties\\/1744565073_pexels-pixabay-259588.jpg\"]', '', '2025-04-13 17:24:33', 'Palarivattom, Ernakulam, Kanayannur, Ernakulam, Kerala, 682025, India', 10.00252740, 76.30620600, 'Yes', '1', 'House', '[\"swimming_pools\",\"parks\"]', NULL, NULL, 'Palarivattom'),
(6, 11, 'Happiness', 80000.00, '[\"uploads\\/properties\\/1744565288_pexels-pixabay-164558.jpg\"]', 'Sold', '2025-04-13 17:28:08', 'Banerji Road, Kaloor, Ernakulam, Kanayannur, Ernakulam, Kerala, 682017, India', 9.99512170, 76.29203930, 'Yes', '2', 'House', '[]', NULL, NULL, 'Kaloor');

-- --------------------------------------------------------

--
-- Table structure for table `tenant`
--

CREATE TABLE `tenant` (
  `tenant_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone_no` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `country` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `district` varchar(100) NOT NULL,
  `profile_picture` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `google_signin` tinyint(1) DEFAULT 0,
  `google_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tenant`
--

INSERT INTO `tenant` (`tenant_id`, `full_name`, `email`, `phone_no`, `password`, `created_at`, `country`, `state`, `district`, `profile_picture`, `address`, `google_signin`, `google_id`) VALUES
(1, 'JUSTIN SAJI INT MCA 2022-2027', 'justinsaji2027@mca.ajce.in', '7306978298', '$2y$10$IoHGh/2cJhi/.0qh8k8Jj.3NpVlNoAbjhfIM40O77dltJbHlLZi9S', '2025-04-10 14:04:23', 'India', 'Kerala', 'Pathanamthitta', 'uploads/profiles/tenant_1_1744560830.jpg', 'Mukalathu', 0, NULL),
(2, 'JUSTIN SAJI', 'justinsaji2412@gmail.com', '8281827841', '$2y$10$l.YF3Ij3oTnaKyFs/iPSU.HQ9TBA9n7CRJ7ZgRq5ycThGmGO7in7i', '2025-04-10 14:10:36', 'India', 'Kerala', 'Idukki', 'uploads/profiles/tenant_2_1744561190.jpg', 'Mukalathu', 0, NULL),
(3, 'ALWIN VARGHESE', 'alwinvarghese2027@mca.ajce.in', '8086587630', '$2y$10$r0m70asPQQDMKJA5PFnQvOljtXonnCsJCDa/cJwF3Obj.s5lGEqVy', '2025-04-11 00:51:59', 'India', 'Kerala', 'Kottayam', 'uploads/profiles/tenant_3_1744561091.jpg', 'Mukalathu', 0, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tenant_id` (`tenant_id`);

--
-- Indexes for table `favourites`
--
ALTER TABLE `favourites`
  ADD PRIMARY KEY (`favourite_id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `lessor_property_id` (`lessor_property_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`);

--
-- Indexes for table `lessor`
--
ALTER TABLE `lessor`
  ADD PRIMARY KEY (`lessor_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_history`
--
ALTER TABLE `payment_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payment_queue_id` (`payment_queue_id`);

--
-- Indexes for table `payment_queue`
--
ALTER TABLE `payment_queue`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tenant_id` (`tenant_id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `property`
--
ALTER TABLE `property`
  ADD PRIMARY KEY (`property_id`),
  ADD KEY `lessor_id` (`lessor_id`);

--
-- Indexes for table `tenant`
--
ALTER TABLE `tenant`
  ADD PRIMARY KEY (`tenant_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `favourites`
--
ALTER TABLE `favourites`
  MODIFY `favourite_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lessor`
--
ALTER TABLE `lessor`
  MODIFY `lessor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payment_history`
--
ALTER TABLE `payment_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `payment_queue`
--
ALTER TABLE `payment_queue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `property`
--
ALTER TABLE `property`
  MODIFY `property_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tenant`
--
ALTER TABLE `tenant`
  MODIFY `tenant_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenant` (`tenant_id`) ON DELETE CASCADE;

--
-- Constraints for table `favourites`
--
ALTER TABLE `favourites`
  ADD CONSTRAINT `favourites_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenant` (`tenant_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favourites_ibfk_2` FOREIGN KEY (`lessor_property_id`) REFERENCES `property` (`property_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_history`
--
ALTER TABLE `payment_history`
  ADD CONSTRAINT `payment_history_ibfk_1` FOREIGN KEY (`payment_queue_id`) REFERENCES `payment_queue` (`id`);

--
-- Constraints for table `payment_queue`
--
ALTER TABLE `payment_queue`
  ADD CONSTRAINT `payment_queue_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenant` (`tenant_id`),
  ADD CONSTRAINT `payment_queue_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `property` (`property_id`);

--
-- Constraints for table `property`
--
ALTER TABLE `property`
  ADD CONSTRAINT `property_ibfk_1` FOREIGN KEY (`lessor_id`) REFERENCES `lessor` (`lessor_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
