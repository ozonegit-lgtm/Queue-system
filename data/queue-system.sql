-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 28, 2026 at 11:08 AM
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
-- Database: `queue-system`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `get_next_queue` ()   BEGIN

    SELECT *
    FROM queues
    WHERE status = 'waiting'
    ORDER BY priority_level DESC, id ASC
    LIMIT 1;

END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `counters`
--

CREATE TABLE `counters` (
  `id` int(11) NOT NULL,
  `room_id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `counter_no` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `counter_name` varchar(100) NOT NULL,
  `service_id` int(11) DEFAULT NULL,
  `counter_status` enum('open','close','break') DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `counters`
--

INSERT INTO `counters` (`id`, `room_id`, `counter_no`, `counter_name`, `service_id`, `counter_status`, `created_at`) VALUES
(1, 1, 1, 'ห้อง 1 ช่อง 1', NULL, 'open', '2026-05-16 07:19:23'),
(2, 1, 2, 'ห้อง 1 ช่อง 2', NULL, 'open', '2026-05-16 07:19:23'),
(3, 1, 3, 'ห้อง 1 ช่อง 3', NULL, 'open', '2026-05-16 07:19:23'),
(4, 1, 4, 'ห้อง 1 ช่อง 4', NULL, 'open', '2026-05-16 07:19:23'),
(5, 1, 5, 'ห้อง 1 ช่อง 5', NULL, 'open', '2026-05-16 07:19:23'),
(6, 2, 1, 'ห้อง 2 ช่อง 1', NULL, 'open', '2026-05-23 10:59:19'),
(7, 2, 2, 'ห้อง 2 ช่อง 2', NULL, 'open', '2026-05-23 10:59:19');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `queue_id` int(11) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `verify_status` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `queues`
--

CREATE TABLE `queues` (
  `id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `counter_id` int(11) DEFAULT NULL,
  `queue_number` varchar(20) NOT NULL,
  `cycle_no` int(11) NOT NULL DEFAULT 1,
  `queue_date` date NOT NULL,
  `priority_level` int(11) DEFAULT 0,
  `status` enum('waiting','calling','serving','completed','cancelled') NOT NULL DEFAULT 'waiting',
  `called_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `queue_cancel_backups`
--

CREATE TABLE `queue_cancel_backups` (
  `id` int(11) NOT NULL,
  `queue_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `counter_id` int(11) DEFAULT NULL,
  `queue_number` varchar(20) NOT NULL,
  `cycle_no` int(11) NOT NULL DEFAULT 1,
  `queue_date` date NOT NULL,
  `old_status` varchar(30) NOT NULL,
  `called_count` int(11) NOT NULL DEFAULT 0,
  `cancelled_by` int(11) DEFAULT NULL,
  `cancelled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `note` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `queue_displays`
--

CREATE TABLE `queue_displays` (
  `id` int(11) NOT NULL,
  `counter_id` int(11) DEFAULT NULL,
  `current_queue` varchar(20) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queue_displays`
--

INSERT INTO `queue_displays` (`id`, `counter_id`, `current_queue`, `updated_at`) VALUES
(1, 1, NULL, '2026-05-23 17:06:18'),
(2, 2, NULL, '2026-05-23 17:06:18'),
(3, 3, NULL, '2026-05-23 17:06:18'),
(4, 4, NULL, '2026-05-23 17:06:18'),
(5, 5, NULL, '2026-05-23 17:06:18'),
(6, 6, NULL, '2026-05-23 17:06:18'),
(7, 7, NULL, '2026-05-23 17:06:18');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `room_name` varchar(100) NOT NULL,
  `staff_page` tinyint(3) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `room_name`, `staff_page`, `created_at`) VALUES
(1, 'ห้องที่ 1', 1, '2026-05-23 10:56:32'),
(2, 'ห้องที่ 2', 2, '2026-05-23 10:56:32');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `service_name` varchar(255) NOT NULL,
  `prefix` varchar(5) NOT NULL,
  `active_status` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `service_name`, `prefix`, `active_status`, `created_at`) VALUES
(1, 'Visa Extension', 'A', 1, '2026-05-16 07:19:23'),
(2, '90 Days Report', 'B', 1, '2026-05-16 07:19:23'),
(3, 'Work Permit', 'C', 1, '2026-05-16 07:19:23'),
(4, 'Document Verification', 'D', 1, '2026-05-16 07:19:23'),
(5, 'Passport Service', 'E', 1, '2026-05-16 07:19:23');

-- --------------------------------------------------------

--
-- Table structure for table `staffs`
--

CREATE TABLE `staffs` (
  `id` int(11) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `staff_page` int(11) NOT NULL,
  `role` enum('admin','officer','supervisor') DEFAULT 'officer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staffs`
--

INSERT INTO `staffs` (`id`, `fullname`, `username`, `password`, `staff_page`, `role`, `created_at`) VALUES
(1, 'System Admin', 'admin', '$2y$10$abcdefghijklmnopqrstuv', 0, 'admin', '2026-05-16 07:19:23'),
(2, 'testadmin', 'TEST', '$2y$10$FlnS7wxlog2a7bm6nedvaOS1aSX04wRdxUvwpKmwFfqv/g9ig5SrG', 1, 'admin', '2026-05-16 14:21:19'),
(3, 'faces', 'uuu', '$2y$10$TJTVDUees7ED0dEE9rEONe9FuwETz5RCW59Q/5PpaYX7j2hDBvFX6', 0, 'supervisor', '2026-05-16 14:29:44'),
(4, 'testadmin2', 'TEST2', '$2y$10$MmHkpfK4.pxVaFSGwNdA0u5TL7q6el/2iZYflL640orbgXHjIEdc.', 0, 'admin', '2026-05-19 15:22:38'),
(5, 'ALPHA', 'TESTALPHA', '$2y$10$sCaIaU00HaVzB9kbxlabNux.eA68F1kCTlysg1QJwOVu2X3H4FQki', 2, 'admin', '2026-05-23 10:23:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `counters`
--
ALTER TABLE `counters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_counters_room_counter` (`room_id`,`counter_no`),
  ADD KEY `idx_counters_service_id` (`service_id`),
  ADD KEY `idx_counters_room_id` (`room_id`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `queue_id` (`queue_id`);

--
-- Indexes for table `queues`
--
ALTER TABLE `queues`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_queue_service_date_cycle_number` (`service_id`,`queue_date`,`cycle_no`,`queue_number`),
  ADD KEY `idx_queue_status` (`status`),
  ADD KEY `idx_queue_date` (`queue_date`),
  ADD KEY `idx_queue_service` (`service_id`),
  ADD KEY `idx_queue_priority` (`priority_level`),
  ADD KEY `idx_queues_service_id` (`service_id`),
  ADD KEY `idx_queues_counter_id` (`counter_id`);

--
-- Indexes for table `queue_cancel_backups`
--
ALTER TABLE `queue_cancel_backups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_qcb_queue_id` (`queue_id`),
  ADD KEY `idx_qcb_service_date` (`service_id`,`queue_date`);

--
-- Indexes for table `queue_displays`
--
ALTER TABLE `queue_displays`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_queue_displays_counter_id` (`counter_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rooms_staff_page` (`staff_page`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staffs`
--
ALTER TABLE `staffs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `counters`
--
ALTER TABLE `counters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `queues`
--
ALTER TABLE `queues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `queue_cancel_backups`
--
ALTER TABLE `queue_cancel_backups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `queue_displays`
--
ALTER TABLE `queue_displays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `staffs`
--
ALTER TABLE `staffs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `counters`
--
ALTER TABLE `counters`
  ADD CONSTRAINT `counters_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_counters_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_counters_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`queue_id`) REFERENCES `queues` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `queues`
--
ALTER TABLE `queues`
  ADD CONSTRAINT `fk_queues_counter` FOREIGN KEY (`counter_id`) REFERENCES `counters` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_queues_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `queues_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `queues_ibfk_2` FOREIGN KEY (`counter_id`) REFERENCES `counters` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `queue_cancel_backups`
--
ALTER TABLE `queue_cancel_backups`
  ADD CONSTRAINT `fk_qcb_queue` FOREIGN KEY (`queue_id`) REFERENCES `queues` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `queue_displays`
--
ALTER TABLE `queue_displays`
  ADD CONSTRAINT `fk_queue_displays_counter` FOREIGN KEY (`counter_id`) REFERENCES `counters` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `queue_displays_ibfk_1` FOREIGN KEY (`counter_id`) REFERENCES `counters` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
