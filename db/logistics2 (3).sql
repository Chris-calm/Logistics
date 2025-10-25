-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 17, 2025 at 06:23 AM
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
-- Database: `logistics2`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `date_posted` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`announcement_id`, `title`, `content`, `date_posted`) VALUES
(1, 'Safety Reminder', 'Always perform a vehicle inspection before every trip.', '2025-10-12 22:39:57'),
(2, 'New Policy Update', 'Drivers must submit trip reports daily.', '2025-10-12 22:39:57');

-- --------------------------------------------------------

--
-- Table structure for table `drivers`
--

CREATE TABLE `drivers` (
  `driver_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `rating` decimal(2,1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `drivers`
--

INSERT INTO `drivers` (`driver_id`, `name`, `email`, `phone`, `vehicle_id`, `rating`) VALUES
(1, 'Juan Dela Cruz', 'juan@example.com', '09171234567', 1, 4.7);

-- --------------------------------------------------------

--
-- Table structure for table `edrivers`
--

CREATE TABLE `edrivers` (
  `driver_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `license_no` varchar(50) DEFAULT NULL,
  `contact_no` varchar(20) DEFAULT NULL,
  `status` enum('available','on-trip','inactive') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `edrivers`
--

INSERT INTO `edrivers` (`driver_id`, `name`, `license_no`, `contact_no`, `status`) VALUES
(1, 'Juan Dela Cruz', 'DL12345', '09171234567', 'available'),
(2, 'Maria Santos', 'DL67890', '09987654321', 'on-trip');

-- --------------------------------------------------------

--
-- Table structure for table `expense_table`
--

CREATE TABLE `expense_table` (
  `id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expense_table`
--

INSERT INTO `expense_table` (`id`, `amount`, `created_at`) VALUES
(1, 3000.00, '2025-10-07 14:35:35'),
(2, 2500.00, '2025-10-07 14:35:35');

-- --------------------------------------------------------

--
-- Table structure for table `fuel_logs`
--

CREATE TABLE `fuel_logs` (
  `fuel_id` int(11) NOT NULL,
  `trip_id` int(11) DEFAULT NULL,
  `log_date` date NOT NULL,
  `liters` decimal(8,2) NOT NULL,
  `cost` decimal(10,2) NOT NULL,
  `efficiency` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fuel_logs`
--

INSERT INTO `fuel_logs` (`fuel_id`, `trip_id`, `log_date`, `liters`, `cost`, `efficiency`) VALUES
(3, 3, '2025-10-14', 50.00, 3500.00, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `income_table`
--

CREATE TABLE `income_table` (
  `id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `income_table`
--

INSERT INTO `income_table` (`id`, `amount`, `created_at`) VALUES
(1, 5000.00, '2025-10-07 14:35:35'),
(2, 12000.00, '2025-10-07 14:35:35');

-- --------------------------------------------------------

--
-- Table structure for table `performance_summary`
--

CREATE TABLE `performance_summary` (
  `summary_id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `month` int(11) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `total_trips` int(11) DEFAULT NULL,
  `on_time_rate` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports_table`
--

CREATE TABLE `reports_table` (
  `id` int(11) NOT NULL,
  `report_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports_table`
--

INSERT INTO `reports_table` (`id`, `report_text`, `created_at`) VALUES
(1, 'Late delivery', '2025-10-07 14:35:35'),
(2, 'Vehicle breakdown', '2025-10-07 14:35:35');

-- --------------------------------------------------------

--
-- Table structure for table `traffic_table`
--

CREATE TABLE `traffic_table` (
  `id` int(11) NOT NULL,
  `visits` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `traffic_table`
--

INSERT INTO `traffic_table` (`id`, `visits`, `created_at`) VALUES
(1, 150, '2025-10-07 14:35:35'),
(2, 200, '2025-10-07 14:35:35'),
(3, 350, '2025-10-07 14:35:35');

-- --------------------------------------------------------

--
-- Table structure for table `trips`
--

CREATE TABLE `trips` (
  `trip_id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `destination` varchar(255) DEFAULT NULL,
  `trip_date` date DEFAULT NULL,
  `trip_time` time DEFAULT NULL,
  `status` enum('completed','ongoing','scheduled','cancelled') DEFAULT NULL,
  `distance_km` decimal(6,2) DEFAULT NULL,
  `fuel_used` decimal(6,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trips`
--

INSERT INTO `trips` (`trip_id`, `driver_id`, `vehicle_id`, `destination`, `trip_date`, `trip_time`, `status`, `distance_km`, `fuel_used`) VALUES
(1, 1, 1, 'Manila to Batangas', '2025-10-10', '08:00:00', 'completed', 110.50, 25.00),
(2, 1, 1, 'Batangas to Cavite', '2025-10-11', '09:30:00', 'ongoing', 70.30, 15.50),
(3, 1, 1, 'Cavite to Quezon City', '2025-10-13', '06:30:00', 'scheduled', 95.00, 20.00);

-- --------------------------------------------------------

--
-- Table structure for table `trip_acknowledgements`
--

CREATE TABLE `trip_acknowledgements` (
  `ack_id` int(11) NOT NULL,
  `trip_id` int(11) DEFAULT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `acknowledged_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trip_logs`
--

CREATE TABLE `trip_logs` (
  `log_id` int(11) NOT NULL,
  `trip_id` int(11) DEFAULT NULL,
  `log_date` date NOT NULL,
  `origin` varchar(100) NOT NULL,
  `destination` varchar(100) NOT NULL,
  `mileage_km` decimal(8,2) DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `time_in` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` varchar(50) NOT NULL DEFAULT 'user',
  `profile_pic` varchar(255) DEFAULT 'default.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `role`, `profile_pic`) VALUES
(1, 'claudenine', 'claude@gmail.com', '$2y$10$VZjK06qoclO0rSM9uGQmfO48q1rQs1lj6k90VyX/hWmwF2qXCjoze', '2025-10-02 18:42:56', 'user', 'default.png'),
(2, 'jean claude', 'querty@gmail.com', '$2y$10$8dWqaxFP96x38BW1buptXOWoSqb.s4oZ8l8LzBzeHPNX47Yp/lNzC', '2025-10-02 18:48:05', 'user', 'default.png'),
(3, 'jean claude', 'yoww@gmail.com', '$2y$10$0eYikpmUZ3GZDBtclOuhJuLIfo6ezgpCAj0IP4OjwJY/0GEzseUFK', '2025-10-03 15:08:14', 'user', 'default.png'),
(4, 'claude', 'jaycee@gmail.com', '$2y$10$6YM0X5P/BQnMEsloGs/uAOD8MmnhcW.ml8Gh1kjfQnI5cgzLc.Msy', '2025-10-03 15:17:32', 'user', 'default.png'),
(5, 'admin', 'admin@gmail.com', '$2y$10$qM4aJG0ocNCnG1f2kbPMouagZy5pRfyyCX/6kRRm88II4KnJ5AWwK', '2025-10-13 15:34:00', 'admin', 'default.png'),
(6, 'angelo', 'angelojumamil@gmail.com', '$2y$10$1xQBaG8PSqxk.HPRk88lt.WcGBt7UhnxgMahHh1vL6OkXPuen8EZq', '2025-10-17 03:35:30', 'user', 'default.png');

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `vehicle_id` int(11) NOT NULL,
  `plate_no` varchar(50) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `status` enum('available','in-use','maintenance') DEFAULT 'available',
  `capacity` varchar(50) DEFAULT NULL,
  `maintenance_status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`vehicle_id`, `plate_no`, `model`, `type`, `status`, `capacity`, `maintenance_status`) VALUES
(1, 'ABC123', 'Isuzu Giga', 'Truck', 'in-use', NULL, NULL),
(2, 'XYZ456', 'Fuso Fighter', 'Truck', 'available', NULL, NULL),
(3, 'ABC-1234', 'Isuzu Giga', 'Truck', 'in-use', '12 Tons', 'Up to Date'),
(4, 'XYZ-5678', 'Fuso Fighter', 'Truck', 'available', '10 Tons', 'Needs Maintenance');

-- --------------------------------------------------------

--
-- Table structure for table `vehicle_reservations`
--

CREATE TABLE `vehicle_reservations` (
  `reservation_id` int(11) NOT NULL,
  `driver_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`);

--
-- Indexes for table `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`driver_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- Indexes for table `edrivers`
--
ALTER TABLE `edrivers`
  ADD PRIMARY KEY (`driver_id`);

--
-- Indexes for table `expense_table`
--
ALTER TABLE `expense_table`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fuel_logs`
--
ALTER TABLE `fuel_logs`
  ADD PRIMARY KEY (`fuel_id`),
  ADD KEY `trip_id` (`trip_id`);

--
-- Indexes for table `income_table`
--
ALTER TABLE `income_table`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `performance_summary`
--
ALTER TABLE `performance_summary`
  ADD PRIMARY KEY (`summary_id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `reports_table`
--
ALTER TABLE `reports_table`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `traffic_table`
--
ALTER TABLE `traffic_table`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `trips`
--
ALTER TABLE `trips`
  ADD PRIMARY KEY (`trip_id`),
  ADD KEY `driver_id` (`driver_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- Indexes for table `trip_acknowledgements`
--
ALTER TABLE `trip_acknowledgements`
  ADD PRIMARY KEY (`ack_id`),
  ADD KEY `trip_id` (`trip_id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `trip_logs`
--
ALTER TABLE `trip_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `trip_id` (`trip_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email_unique` (`email`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`vehicle_id`);

--
-- Indexes for table `vehicle_reservations`
--
ALTER TABLE `vehicle_reservations`
  ADD PRIMARY KEY (`reservation_id`),
  ADD KEY `driver_id` (`driver_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `drivers`
--
ALTER TABLE `drivers`
  MODIFY `driver_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `edrivers`
--
ALTER TABLE `edrivers`
  MODIFY `driver_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `expense_table`
--
ALTER TABLE `expense_table`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `fuel_logs`
--
ALTER TABLE `fuel_logs`
  MODIFY `fuel_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `income_table`
--
ALTER TABLE `income_table`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `performance_summary`
--
ALTER TABLE `performance_summary`
  MODIFY `summary_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reports_table`
--
ALTER TABLE `reports_table`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `traffic_table`
--
ALTER TABLE `traffic_table`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `trips`
--
ALTER TABLE `trips`
  MODIFY `trip_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `trip_acknowledgements`
--
ALTER TABLE `trip_acknowledgements`
  MODIFY `ack_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trip_logs`
--
ALTER TABLE `trip_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `vehicle_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `drivers`
--
ALTER TABLE `drivers`
  ADD CONSTRAINT `drivers_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`);

--
-- Constraints for table `fuel_logs`
--
ALTER TABLE `fuel_logs`
  ADD CONSTRAINT `fuel_logs_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE;

--
-- Constraints for table `performance_summary`
--
ALTER TABLE `performance_summary`
  ADD CONSTRAINT `performance_summary_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`);

--
-- Constraints for table `trips`
--
ALTER TABLE `trips`
  ADD CONSTRAINT `trips_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`),
  ADD CONSTRAINT `trips_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`);

--
-- Constraints for table `trip_acknowledgements`
--
ALTER TABLE `trip_acknowledgements`
  ADD CONSTRAINT `trip_acknowledgements_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`),
  ADD CONSTRAINT `trip_acknowledgements_ibfk_2` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`);

--
-- Constraints for table `trip_logs`
--
ALTER TABLE `trip_logs`
  ADD CONSTRAINT `trip_logs_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
