-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 18, 2026 at 09:35 AM
-- Server version: 8.0.46-0ubuntu0.24.04.6
-- PHP Version: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `task_manager`
--

-- --------------------------------------------------------

--
-- Table structure for table `Categories`
--

CREATE TABLE `Categories` (
  `idCategory` int NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `Categories`
--

INSERT INTO `Categories` (`idCategory`, `category`) VALUES
(5, 'Finance'),
(9, 'Fitness'),
(4, 'Health'),
(8, 'Home'),
(10, 'Other'),
(3, 'Personal'),
(6, 'Shopping'),
(2, 'Study'),
(7, 'Travel'),
(1, 'Work');

-- --------------------------------------------------------

--
-- Table structure for table `Priorities`
--

CREATE TABLE `Priorities` (
  `idPriority` int NOT NULL,
  `priority` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `Priorities`
--

INSERT INTO `Priorities` (`idPriority`, `priority`) VALUES
(5, 'Critical'),
(3, 'High'),
(1, 'Low'),
(2, 'Medium'),
(4, 'Urgent');

-- --------------------------------------------------------

--
-- Table structure for table `Requirements`
--

CREATE TABLE `Requirements` (
  `idRequirement` int NOT NULL,
  `requirement` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `Requirements`
--

INSERT INTO `Requirements` (`idRequirement`, `requirement`) VALUES
(7, 'Documents'),
(6, 'Energy'),
(10, 'Groceries list'),
(9, 'Gym membership'),
(1, 'Internet connection'),
(2, 'Laptop'),
(3, 'Money'),
(8, 'Phone'),
(5, 'Time'),
(4, 'Transport');

-- --------------------------------------------------------

--
-- Table structure for table `Statuses`
--

CREATE TABLE `Statuses` (
  `idStatus` int NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `Statuses`
--

INSERT INTO `Statuses` (`idStatus`, `status`) VALUES
(4, 'Cancelled'),
(3, 'Completed'),
(2, 'In Progress'),
(1, 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `Tasks`
--

CREATE TABLE `Tasks` (
  `idTask` int NOT NULL,
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `deadline` date DEFAULT NULL,
  `createdAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `idCategory` int NOT NULL,
  `idPriority` int NOT NULL,
  `idStatus` int NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `Tasks`
--

INSERT INTO `Tasks` (`idTask`, `title`, `description`, `deadline`, `createdAt`, `updatedAt`, `idCategory`, `idPriority`, `idStatus`) VALUES
(1, 'Finish report', 'Complete final report', '2026-12-05', '2026-12-01 09:00:00', '2026-12-01 10:00:00', 1, 3, 2),
(2, 'Team meeting', 'Discuss project progress', '2026-12-03', '2026-12-01 09:15:00', '2026-12-01 09:15:00', 1, 2, 1),
(3, 'Update CV', 'Add new skills and experience', '2026-12-10', '2026-12-01 09:30:00', '2026-12-01 09:30:00', 3, 1, 1),
(4, 'Study SQL', 'Review joins and queries', '2026-12-04', '2026-12-01 10:00:00', '2026-12-01 11:00:00', 2, 5, 2),
(5, 'Gym session', 'Workout for 1 hour', '2026-12-02', '2026-12-01 08:00:00', '2026-12-01 12:00:00', 9, 3, 2),
(6, 'Call friend', 'Catch up call', '2026-11-30', '2026-12-01 08:00:00', '2026-12-01 10:00:00', 3, 1, 3),
(7, 'Doctor visit', 'Health check', '2026-12-08', '2026-12-01 10:30:00', '2026-12-01 10:30:00', 4, 4, 1),
(8, 'Pay bills', 'Electricity and Internet', '2026-11-28', '2026-12-01 11:00:00', '2026-12-01 11:00:00', 5, 4, 1),
(9, 'Shopping', 'Buy groceries', '2026-12-02', '2026-12-01 08:00:00', '2026-12-01 11:00:00', 6, 2, 3),
(10, 'Plan trip', 'Book tickets', '2026-12-15', '2026-12-01 09:00:00', '2026-12-01 12:00:00', 7, 2, 4),
(11, 'Back-End Homework Project', 'Develop a PHP and MySQL task management application', '2026-12-04', '2026-12-04 08:51:54', '2026-12-04 09:24:23', 2, 5, 3);

-- --------------------------------------------------------

--
-- Table structure for table `TaskStatusHistory`
--

CREATE TABLE `TaskStatusHistory` (
  `idHistory` int NOT NULL,
  `idTask` int NOT NULL,
  `oldStatus` int DEFAULT NULL,
  `newStatus` int NOT NULL,
  `changedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `TaskStatusHistory`
--

INSERT INTO `TaskStatusHistory` (`idHistory`, `idTask`, `oldStatus`, `newStatus`, `changedAt`) VALUES
(1, 1, NULL, 1, '2026-12-01 09:00:00'),
(2, 1, 1, 2, '2026-12-01 10:00:00'),
(3, 2, NULL, 1, '2026-12-01 09:15:00'),
(4, 3, NULL, 1, '2026-12-01 09:30:00'),
(5, 4, NULL, 1, '2026-12-01 10:00:00'),
(6, 4, 1, 2, '2026-12-01 11:00:00'),
(7, 5, NULL, 1, '2026-12-01 08:00:00'),
(8, 5, 1, 2, '2026-12-01 12:00:00'),
(9, 6, NULL, 1, '2026-12-01 08:00:00'),
(10, 6, 1, 2, '2026-12-01 09:00:00'),
(11, 6, 2, 3, '2026-12-01 10:00:00'),
(12, 7, NULL, 1, '2026-12-01 10:30:00'),
(13, 8, NULL, 1, '2026-12-01 11:00:00'),
(14, 9, NULL, 1, '2026-12-01 08:00:00'),
(15, 9, 1, 2, '2026-12-01 09:00:00'),
(16, 9, 2, 3, '2026-12-01 11:00:00'),
(17, 10, NULL, 1, '2026-12-01 09:00:00'),
(18, 10, 1, 4, '2026-12-01 12:00:00'),
(19, 11, NULL, 1, '2026-12-04 08:51:54'),
(20, 11, 1, 2, '2026-12-04 09:10:43'),
(22, 11, 2, 3, '2026-12-04 09:22:06'),
(23, 11, 3, 4, '2026-12-04 09:24:17'),
(24, 11, 4, 3, '2026-12-04 09:24:23');

-- --------------------------------------------------------

--
-- Table structure for table `toRequire`
--

CREATE TABLE `toRequire` (
  `idTask` int NOT NULL,
  `idRequirement` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `toRequire`
--

INSERT INTO `toRequire` (`idTask`, `idRequirement`) VALUES
(1, 1),
(4, 1),
(10, 1),
(11, 1),
(1, 2),
(3, 2),
(4, 2),
(11, 2),
(7, 3),
(8, 3),
(9, 3),
(10, 3),
(2, 4),
(7, 4),
(10, 4),
(2, 5),
(5, 5),
(11, 5),
(11, 6),
(6, 8),
(11, 8),
(5, 9),
(9, 10);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `Categories`
--
ALTER TABLE `Categories`
  ADD PRIMARY KEY (`idCategory`),
  ADD UNIQUE KEY `category` (`category`);

--
-- Indexes for table `Priorities`
--
ALTER TABLE `Priorities`
  ADD PRIMARY KEY (`idPriority`),
  ADD UNIQUE KEY `priority` (`priority`);

--
-- Indexes for table `Requirements`
--
ALTER TABLE `Requirements`
  ADD PRIMARY KEY (`idRequirement`),
  ADD UNIQUE KEY `requirement` (`requirement`);

--
-- Indexes for table `Statuses`
--
ALTER TABLE `Statuses`
  ADD PRIMARY KEY (`idStatus`),
  ADD UNIQUE KEY `status` (`status`);

--
-- Indexes for table `Tasks`
--
ALTER TABLE `Tasks`
  ADD PRIMARY KEY (`idTask`),
  ADD KEY `idCategory` (`idCategory`),
  ADD KEY `idPriority` (`idPriority`),
  ADD KEY `idStatus` (`idStatus`);

--
-- Indexes for table `TaskStatusHistory`
--
ALTER TABLE `TaskStatusHistory`
  ADD PRIMARY KEY (`idHistory`),
  ADD KEY `idTask` (`idTask`),
  ADD KEY `oldStatus` (`oldStatus`),
  ADD KEY `newStatus` (`newStatus`);

--
-- Indexes for table `toRequire`
--
ALTER TABLE `toRequire`
  ADD PRIMARY KEY (`idTask`,`idRequirement`),
  ADD KEY `idRequirement` (`idRequirement`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Categories`
--
ALTER TABLE `Categories`
  MODIFY `idCategory` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `Priorities`
--
ALTER TABLE `Priorities`
  MODIFY `idPriority` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `Requirements`
--
ALTER TABLE `Requirements`
  MODIFY `idRequirement` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `Statuses`
--
ALTER TABLE `Statuses`
  MODIFY `idStatus` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `Tasks`
--
ALTER TABLE `Tasks`
  MODIFY `idTask` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `TaskStatusHistory`
--
ALTER TABLE `TaskStatusHistory`
  MODIFY `idHistory` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `Tasks`
--
ALTER TABLE `Tasks`
  ADD CONSTRAINT `Tasks_ibfk_1` FOREIGN KEY (`idCategory`) REFERENCES `Categories` (`idCategory`),
  ADD CONSTRAINT `Tasks_ibfk_2` FOREIGN KEY (`idPriority`) REFERENCES `Priorities` (`idPriority`),
  ADD CONSTRAINT `Tasks_ibfk_3` FOREIGN KEY (`idStatus`) REFERENCES `Statuses` (`idStatus`);

--
-- Constraints for table `TaskStatusHistory`
--
ALTER TABLE `TaskStatusHistory`
  ADD CONSTRAINT `TaskStatusHistory_ibfk_1` FOREIGN KEY (`idTask`) REFERENCES `Tasks` (`idTask`) ON DELETE CASCADE,
  ADD CONSTRAINT `TaskStatusHistory_ibfk_2` FOREIGN KEY (`oldStatus`) REFERENCES `Statuses` (`idStatus`),
  ADD CONSTRAINT `TaskStatusHistory_ibfk_3` FOREIGN KEY (`newStatus`) REFERENCES `Statuses` (`idStatus`);

--
-- Constraints for table `toRequire`
--
ALTER TABLE `toRequire`
  ADD CONSTRAINT `toRequire_ibfk_1` FOREIGN KEY (`idTask`) REFERENCES `Tasks` (`idTask`) ON DELETE CASCADE,
  ADD CONSTRAINT `toRequire_ibfk_2` FOREIGN KEY (`idRequirement`) REFERENCES `Requirements` (`idRequirement`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
