-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 04, 2026 at 12:24 PM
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
-- Database: `here2thererentals`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `name`, `email`, `password`) VALUES
(1, 'Admin', 'admin@gmail.com', 'Admin@123456\r\n'),
(2, 'Tasfia Arnaz', 'tasfia@gmail.com', 'tasfiaarnaz123456'),
(3, 'Sandeep', 's@gmail.com', '$2y$10$f4uJA3ET/DiAfkaDasEDuObgDKG8hWl8sujUmDv4gcxsAXw1n397y'),
(4, 'Farnaz', 'Farnaz@gmail.com', '$2y$10$uH6iGPUo0okKDq9/n0jmoOw8YsdYYYH.1vFo/F8hfxBUnFsTrFSn2');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `pickup_location` varchar(100) DEFAULT NULL,
  `drop_location` varchar(100) DEFAULT NULL,
  `arrival_date` date DEFAULT NULL,
  `departure_date` date DEFAULT NULL,
  `rental_option` enum('Self Drive','With Driver') DEFAULT NULL,
  `aadhaar_file` varchar(255) DEFAULT NULL,
  `driving_license_file` varchar(255) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `customer_email` varchar(150) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `razorpay_order_id` varchar(100) DEFAULT NULL,
  `razorpay_payment_id` varchar(100) DEFAULT NULL,
  `pickup_time` time DEFAULT NULL,
  `booking_purpose` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `vehicle_id`, `pickup_location`, `drop_location`, `arrival_date`, `departure_date`, `rental_option`, `aadhaar_file`, `driving_license_file`, `total_amount`, `customer_name`, `customer_email`, `customer_phone`, `status`, `razorpay_order_id`, `razorpay_payment_id`, `pickup_time`, `booking_purpose`) VALUES
(22, 4, 2, 'Sibsagar', 'Goa', '2026-06-23', '2026-06-24', 'Self Drive', 'uploads/aadhaar/1000347507.png', 'uploads/license/Screenshot_22-6-2026_0116_www.bing.com.jpeg', 1500.00, 'Tasfia Arnaz', 's@gmail.com', '9985674561', 'pending', NULL, NULL, '08:10:00', 'Airport Transfer'),
(23, 4, 1, 'Sibsagar', 'Goa', '2026-06-23', '2026-06-24', 'With Driver', 'uploads/aadhaar/aadh_6a39f84207022.png', '', 2500.00, 'Tasfia Arnaz', 's@gmail.com', '9985674561', 'paid', 'order_T4v0AMBWiMYiho', 'pay_T4v0acjmhYE3aH', '09:35:00', 'Corporate / Office'),
(24, 4, 1, 'Sibsagar', 'Goa', '2026-06-23', '2026-06-24', 'With Driver', 'uploads/aadhaar/aadh_6a39f8e518f1a.jpeg', '', 2500.00, 'Tasfia Arnaz', 's@gmail.com', '9985674561', 'pending', 'order_T4v2vuLZRdSLCW', NULL, '09:35:00', 'Corporate / Office'),
(25, 4, 1, 'Sibsagar', 'Goa', '2026-06-23', '2026-06-24', 'With Driver', 'uploads/aadhaar/aadh_6a39f903a73a1.png', '', 2500.00, 'Tasfia Arnaz', 's@gmail.com', '9985674561', 'cash_pending', NULL, NULL, '09:35:00', 'Corporate / Office');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_name` varchar(100) NOT NULL,
  `rating` int(11) NOT NULL,
  `feedback` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_name`, `rating`, `feedback`, `created_at`) VALUES
(1, 'TasfiaArnaz', 5, 'Best car rental service in sivasagar', '2026-06-05 10:43:51'),
(2, 'Tasfia Arnaz', 5, 'Best Experience and the behaviour of the driver was too good', '2026-06-06 17:55:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `created_at`) VALUES
(2, 'Tasfia Arnaz', 'Tasfia@gmail.com', '7894561230', '$2y$10$XxzeYr/tBMYOZnVSGFdHmOWBTkGLUMyZ8SzIDe5DPo9.UR.iIht0q', '2026-05-24 10:40:38'),
(4, 'Tasfia Arnaz', 's@gmail.com', '9985674561', '$2y$10$Hd2rtgV3EWJDjp5J7XgSFukWCrXjLMjnYpu0Ef5cVDRRcggDpeWmK', '2026-05-25 16:08:11');

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `id` int(11) NOT NULL,
  `vehicle_name` varchar(100) DEFAULT NULL,
  `vehicle_type` enum('Car','Bike','Scooty') DEFAULT NULL,
  `rental_type` enum('Self Drive','With Driver','Both') NOT NULL,
  `price_per_day` decimal(10,2) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `availability_status` enum('Available','Booked') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`id`, `vehicle_name`, `vehicle_type`, `rental_type`, `price_per_day`, `image`, `availability_status`) VALUES
(1, 'Swift', 'Car', 'Self Drive', 2500.00, 'uploads\\Swift.jpeg', 'Booked'),
(2, 'Royal Enfield Classic 350', 'Bike', 'Self Drive', 1500.00, 'uploads/Classic.jpeg', 'Available'),
(9, 'TVS Jupiter', 'Scooty', 'Self Drive', 800.00, 'uploads1782185616Jupiter.jpeg', 'Available');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `bookings_ibfk_1` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payments_ibfk_1` (`booking_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
