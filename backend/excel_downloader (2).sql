-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 27, 2026 at 11:17 AM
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
-- Database: `excel_downloader`
--

-- --------------------------------------------------------

--
-- Table structure for table `download_logs`
--

CREATE TABLE `download_logs` (
  `id` int(11) NOT NULL,
  `row_id` int(11) NOT NULL,
  `data_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `folder_path` text NOT NULL,
  `status` enum('success','failed') NOT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `imported_data`
--

CREATE TABLE `imported_data` (
  `id` int(11) NOT NULL,
  `batch_id` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `url` text NOT NULL,
  `status` enum('pending','success','failed') DEFAULT 'pending',
  `zip_path` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `imported_data`
--

INSERT INTO `imported_data` (`id`, `batch_id`, `name`, `url`, `status`, `zip_path`, `created_at`) VALUES
(26, 'batch_69d3a0f96a398', 'Yuvaraja', '', 'success', NULL, '2026-04-06 12:03:05'),
(27, 'batch_69d3a134c944c', 'Yuvaraja', '', 'success', NULL, '2026-04-06 12:04:04'),
(28, 'batch_69d3aa048c721', 'Yuvaraja', '', 'success', NULL, '2026-04-06 12:41:40');

-- --------------------------------------------------------

--
-- Table structure for table `imported_files`
--

CREATE TABLE `imported_files` (
  `id` int(11) NOT NULL,
  `row_id` int(11) NOT NULL,
  `label` varchar(255) NOT NULL,
  `url` text NOT NULL,
  `status` enum('pending','success','failed') DEFAULT 'pending',
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `file_type` varchar(20) DEFAULT 'auto'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `imported_files`
--

INSERT INTO `imported_files` (`id`, `row_id`, `label`, `url`, `status`, `message`, `created_at`, `file_type`) VALUES
(1096, 26, 'certificate ', 'https://drive.google.com/file/d/1wfDFwECLMHub_tkqvjJBDE8qGWNuBxXb/view?usp=drive_link', 'success', NULL, '2026-04-06 12:03:05', 'auto'),
(1097, 26, 'Photo ', 'https://drive.google.com/file/d/1n5bVFLuCnUuAiaKMioJNssouYbtCedeb/view?usp=sharing', 'success', NULL, '2026-04-06 12:03:05', 'auto'),
(1098, 27, 'certificate ', 'https://drive.google.com/file/d/1wfDFwECLMHub_tkqvjJBDE8qGWNuBxXb/view?usp=drive_link', 'success', NULL, '2026-04-06 12:04:04', 'auto'),
(1099, 27, 'Photo ', 'https://drive.google.com/file/d/1xCXnA1R2-X_7xJCHRtwunVvRiqiMsi3j/view?usp=sharing', 'success', NULL, '2026-04-06 12:04:04', 'auto'),
(1100, 28, 'certificate ', 'https://drive.google.com/file/d/1wfDFwECLMHub_tkqvjJBDE8qGWNuBxXb/view?usp=drive_link', 'success', NULL, '2026-04-06 12:41:40', 'auto'),
(1101, 28, 'Photo ', 'https://drive.google.com/file/d/1xCXnA1R2-X_7xJCHRtwunVvRiqiMsi3j/view?usp=sharing', 'success', NULL, '2026-04-06 12:41:40', 'auto');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `key` varchar(255) NOT NULL,
  `value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`key`, `value`) VALUES
('default_download_path', 'D:\\New folder (3)');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `download_logs`
--
ALTER TABLE `download_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `data_id` (`data_id`),
  ADD KEY `fk_row_id` (`row_id`);

--
-- Indexes for table `imported_data`
--
ALTER TABLE `imported_data`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `imported_files`
--
ALTER TABLE `imported_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `row_id` (`row_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `download_logs`
--
ALTER TABLE `download_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `imported_data`
--
ALTER TABLE `imported_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `imported_files`
--
ALTER TABLE `imported_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1102;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `download_logs`
--
ALTER TABLE `download_logs`
  ADD CONSTRAINT `download_logs_ibfk_1` FOREIGN KEY (`data_id`) REFERENCES `imported_data` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_row_id` FOREIGN KEY (`row_id`) REFERENCES `imported_data` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `imported_files`
--
ALTER TABLE `imported_files`
  ADD CONSTRAINT `imported_files_ibfk_1` FOREIGN KEY (`row_id`) REFERENCES `imported_data` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
