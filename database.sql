-- phpMyAdmin SQL Dump
-- Database: `gold_shop`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `gold_shop` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `gold_shop`;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL DEFAULT 'Admin',
  `role` enum('Admin','Employee') NOT NULL DEFAULT 'Employee',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `users` (`username`, `password`, `name`, `role`) VALUES
('admin', '$2y$10$YZgJ4Y/A5J4O1H5r.2u4i.Vl/9U9k5dE6e/2F2f6.y4r.i7l/5H3W', 'ผู้ดูแลระบบ', 'Admin'), -- pass: 123456
('employee', '$2y$10$YZgJ4Y/A5J4O1H5r.2u4i.Vl/9U9k5dE6e/2F2f6.y4r.i7l/5H3W', 'พนักงานขาย', 'Employee'); -- pass: 123456

-- --------------------------------------------------------
-- Table structure for table `customers`
-- --------------------------------------------------------

CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_card` varchar(13) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_card` (`id_card`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `pawn_tickets`
-- --------------------------------------------------------

CREATE TABLE `pawn_tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_number` varchar(20) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `pawn_date` date NOT NULL,
  `due_date` date NOT NULL,
  `status` varchar(20) DEFAULT 'Active',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `daily_finance` (Gold Shop Daily)
-- --------------------------------------------------------

CREATE TABLE `daily_finance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `record_date` date NOT NULL,
  `starting_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sales` decimal(15,2) NOT NULL DEFAULT 0.00,
  `redemption` decimal(15,2) NOT NULL DEFAULT 0.00,
  `redemption_interest` decimal(15,2) NOT NULL DEFAULT 0.00,
  `renew_interest` decimal(15,2) NOT NULL DEFAULT 0.00,
  `income` decimal(15,2) NOT NULL DEFAULT 0.00,
  `expenses` decimal(15,2) NOT NULL DEFAULT 0.00,
  `gold_saving` decimal(15,2) NOT NULL DEFAULT 0.00,
  `withdraw_saving` decimal(15,2) NOT NULL DEFAULT 0.00,
  `pawn` decimal(15,2) NOT NULL DEFAULT 0.00,
  `old_gold_bought` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remaining_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `record_date` (`record_date`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `daily_finance_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `pawn_daily` (Pawn System Summary)
-- --------------------------------------------------------

CREATE TABLE `pawn_daily` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `record_date` date NOT NULL,
  `new_customer_count` int(11) DEFAULT 0,
  `new_customer_amount` decimal(15,2) DEFAULT 0,
  `old_customer_count` int(11) DEFAULT 0,
  `old_customer_amount` decimal(15,2) DEFAULT 0,
  `interest_amount` decimal(15,2) DEFAULT 0,
  `add_amount` decimal(15,2) DEFAULT 0,
  `reduce_amount` decimal(15,2) DEFAULT 0,
  `note` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `record_date` (`record_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `gold_stock`
-- --------------------------------------------------------

CREATE TABLE `gold_stock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_date` date NOT NULL,
  `type` enum('Add','Buy_Old','Sell') NOT NULL,
  `weight_gram` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `gold_stock_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;
