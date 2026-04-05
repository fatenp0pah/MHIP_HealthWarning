-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 05, 2026 at 03:48 PM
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
-- Database: `mhip_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `health_warnings`
--

CREATE TABLE `health_warnings` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `severity` enum('Critical','High','Medium','Low','Informational') NOT NULL,
  `location` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `status` enum('Active','Expired','Draft') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `health_warnings`
--

INSERT INTO `health_warnings` (`id`, `title`, `category`, `severity`, `location`, `description`, `status`, `created_at`, `expires_at`) VALUES
(2, 'Malaria Infectious Disease', 'Infectious Disease', 'High', 'Kuantan', 'Please Stay At home safely And Stay Safe', 'Active', '2026-04-05 09:34:05', '2026-04-07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `health_warnings`
--
ALTER TABLE `health_warnings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `health_warnings`
--
ALTER TABLE `health_warnings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
