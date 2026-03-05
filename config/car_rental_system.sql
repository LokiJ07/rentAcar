-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 05, 2026 at 01:18 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `car_rental_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `car_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','approved','rejected','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `pickup_location` varchar(255) DEFAULT 'Main Office',
  `dropoff_location` varchar(255) DEFAULT 'Main Office',
  `special_requests` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `car_id`, `start_date`, `end_date`, `total_price`, `status`, `created_at`, `pickup_location`, `dropoff_location`, `special_requests`) VALUES
(1, 2, 2, '2026-03-04', '2026-03-05', 45.00, 'completed', '2026-03-04 04:37:56', 'Airport', 'Downtown', 'Hello'),
(2, 2, 2, '2026-03-04', '2026-03-05', 45.00, 'completed', '2026-03-04 05:06:45', 'Airport', 'Downtown', 'faf'),
(3, 2, 3, '2026-03-04', '2026-03-05', 120.00, 'cancelled', '2026-03-04 05:24:32', 'Train Station', 'Train Station', ''),
(4, 2, 3, '2026-03-05', '2026-03-08', 360.00, 'completed', '2026-03-04 05:31:16', 'Downtown', 'Airport', ''),
(5, 2, 3, '2026-03-04', '2026-03-06', 240.00, 'pending', '2026-03-04 08:33:03', 'Main Office', 'Main Office', NULL),
(6, 2, 3, '2026-03-07', '2026-03-08', 120.00, 'pending', '2026-03-04 08:40:47', 'Main Office', 'Main Office', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cars`
--

CREATE TABLE `cars` (
  `id` int(11) NOT NULL,
  `brand` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` int(11) DEFAULT NULL,
  `license_plate` varchar(20) NOT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `transmission` enum('Manual','Automatic') DEFAULT 'Manual',
  `seats` int(11) DEFAULT 5,
  `fuel_type` enum('Petrol','Diesel','Electric','Hybrid') DEFAULT 'Petrol',
  `image_url` varchar(255) DEFAULT NULL,
  `status` enum('available','rented','maintenance') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cars`
--

INSERT INTO `cars` (`id`, `brand`, `model`, `year`, `license_plate`, `price_per_day`, `transmission`, `seats`, `fuel_type`, `image_url`, `status`, `created_at`, `is_active`) VALUES
(1, 'Toyota', 'Camry', 2022, 'ABC-1234', 50.00, 'Automatic', 5, 'Petrol', 'https://images.unsplash.com/photo-1621007947382-bb3c3994e3fb?w=500', 'available', '2026-03-04 03:29:23', 1),
(2, 'Honda', 'Civic', 2021, 'XYZ-5678', 45.00, 'Manual', 5, 'Petrol', 'https://images.unsplash.com/photo-1606016159991-dfe4f2746ad5?w=500', 'rented', '2026-03-04 03:29:23', 1),
(3, 'Tesla', 'Model 3', 2023, 'TES-001', 120.00, 'Automatic', 5, 'Electric', 'https://images.unsplash.com/photo-1560958089-b8a1929cea89?w=500', 'available', '2026-03-04 03:29:23', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `address`, `role`, `created_at`) VALUES
(2, 'jay', 'louizkylaspona@gmail.com', '$2y$10$2hBweWjiikm6sYr6rELznugFsHIKnZwEIQG5WqehwFqwoyJyyg3kO', 'Fordago', '09264686830', NULL, 'user', '2026-03-04 04:35:10'),
(4, 'admin', 'admin@carrental.com', '$2y$10$lSORDmWp7cnwDExxO9sBP.LCG8V/7tXhH6V65z3/XhQcNeN1dR6Kq', 'Administrator', NULL, NULL, 'admin', '2026-03-04 04:49:31');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_car_dates` (`car_id`,`start_date`,`end_date`,`status`);

--
-- Indexes for table `cars`
--
ALTER TABLE `cars`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `license_plate` (`license_plate`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `cars`
--
ALTER TABLE `cars`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
