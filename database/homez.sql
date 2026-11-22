-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 21, 2025 at 02:36 PM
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
-- Database: `homez`
--
CREATE DATABASE IF NOT EXISTS `homez` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `homez`;

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` char(10) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_selected` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `added_at`, `is_selected`) VALUES
(50, 34, 'PRD0000010', 50, '2025-12-13 16:58:36', 0),
(102, 62, 'PRD0000002', 1, '2025-12-16 14:56:18', 0),
(103, 29, 'PRD0000006', 1, '2025-12-16 14:59:52', 0),
(132, 44, 'PRD0000002', 1, '2025-12-19 02:01:05', 0),
(134, 44, 'PRD0000010', 5, '2025-12-19 02:14:33', 0),
(135, 44, 'PRD0000006', 2, '2025-12-19 02:14:42', 0),
(169, 25, 'PRD0000002', 5, '2025-12-21 12:00:18', 0),
(178, 28, 'PRD0000003', 1, '2025-12-21 13:18:40', 0);

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `id` char(10) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`id`, `name`) VALUES
('CAT0000001', 'Iron'),
('CAT0000002', 'Water Heater'),
('CAT0000003', 'Vacuum Cleaner '),
('CAT0000004', 'Laundry Care');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `sender` enum('user','admin') NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `user_id`, `sender`, `message`, `is_read`, `created_at`) VALUES
(1, 44, 'user', 'Hi, I have a question about: ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, '2025-12-16 05:17:44'),
(2, 44, 'user', 'Hi, I have a question about: PILIPS 1000W Dry Iron HD1172', 1, '2025-12-16 05:27:12'),
(3, 44, 'user', 'Hi, I have a question about: TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 1, '2025-12-16 05:34:20'),
(4, 44, 'user', 'Hi, I have a question about: LIVNOX Water Heater (DC Pump/Matt Black) LWH-TS-DC-MB', 1, '2025-12-16 05:36:19'),
(5, 44, 'admin', 'hi hi zygege', 0, '2025-12-16 05:39:53'),
(6, 44, 'user', 'okay understood', 1, '2025-12-16 05:40:25'),
(7, 44, 'user', 'Hi, I have a question about: ELECTRIX 2000W Vacuum Cleaner Bagless EC41-2DB', 1, '2025-12-16 05:42:59'),
(8, 44, 'user', 'Hi, I have a question about: ELECTRIX 2000W Vacuum Cleaner Bagless EC41-2DB', 1, '2025-12-16 05:46:52'),
(9, 44, 'user', 'Hi, I have a question about: ELECTRIX 2000W Vacuum Cleaner Bagless EC41-2DB', 1, '2025-12-16 05:48:38'),
(10, 44, 'user', '1', 1, '2025-12-16 05:48:52'),
(11, 44, 'user', 'Hi, I have a question about: ELECTRIX 2000W Vacuum Cleaner Bagless EC41-2DB', 1, '2025-12-16 05:49:21'),
(12, 44, 'user', '1', 1, '2025-12-16 05:49:33'),
(13, 44, 'user', '1', 1, '2025-12-16 05:50:03'),
(14, 44, 'admin', '？', 0, '2025-12-16 05:50:16'),
(15, 44, 'user', 'Hi, I have a question about: ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, '2025-12-16 05:55:23'),
(16, 44, 'admin', 'okay', 0, '2025-12-16 05:55:49'),
(17, 44, 'user', 'i want to ask you about', 1, '2025-12-16 05:59:55'),
(18, 44, 'user', 'hi admin', 1, '2025-12-16 06:00:22'),
(19, 44, 'admin', 'hi', 0, '2025-12-16 06:01:12'),
(20, 44, 'user', 'Hi, I have a question about: HAIRE 15.0KG Front Load Washer Inverter HW150-BP14986ES8', 1, '2025-12-16 06:01:29'),
(21, 44, 'admin', 'okay', 0, '2025-12-16 06:01:47'),
(22, 44, 'user', 'hi may i know...', 1, '2025-12-16 06:16:00'),
(23, 25, 'user', 'hi hi', 1, '2025-12-16 06:16:18'),
(24, 44, 'admin', 'okok', 0, '2025-12-16 06:16:41'),
(25, 25, 'admin', 'ok', 1, '2025-12-16 06:16:46'),
(26, 44, 'user', 'understood', 1, '2025-12-16 06:17:25'),
(27, 44, 'admin', 'Okay', 0, '2025-12-16 06:19:11'),
(28, 25, 'user', 'Hi, I have a question about: PILIPS Garment Steamer STE-3170', 1, '2025-12-16 06:26:28'),
(29, 25, 'admin', '/', 1, '2025-12-16 06:26:53'),
(30, 25, 'admin', 'bro', 1, '2025-12-16 06:27:20'),
(31, 25, 'admin', 'listen to me', 1, '2025-12-16 06:27:36'),
(32, 25, 'admin', 'bro', 1, '2025-12-16 06:27:50'),
(33, 25, 'admin', '...', 1, '2025-12-16 06:28:11'),
(34, 25, 'admin', '...', 1, '2025-12-16 06:28:19'),
(35, 25, 'admin', '..', 1, '2025-12-16 06:30:10'),
(36, 25, 'admin', '...', 1, '2025-12-16 06:30:20'),
(37, 25, 'user', 'ok', 1, '2025-12-16 06:30:27'),
(38, 25, 'admin', '??', 1, '2025-12-16 06:30:34'),
(39, 25, 'user', 'Hi, I have a question about: TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 1, '2025-12-16 06:30:40'),
(40, 25, 'admin', ',,', 1, '2025-12-16 06:30:58'),
(41, 25, 'admin', '..', 1, '2025-12-16 06:31:25'),
(42, 25, 'admin', 'hi', 1, '2025-12-16 06:35:35'),
(43, 44, 'user', 'Hi, I have a question about: PILIPS 25.2V Vacuum Cleaner (Handheld) (Wet & Dry) XC-7055', 1, '2025-12-16 06:38:12'),
(44, 44, 'admin', 'impossible', 0, '2025-12-16 06:38:23'),
(45, 44, 'user', 'Hi, I have a question about: PILIPS 25.2V Vacuum Cleaner (Handheld) (Wet & Dry) XC-7055', 1, '2025-12-16 07:10:57'),
(46, 44, 'user', 'okay', 1, '2025-12-16 07:11:08'),
(47, 62, 'user', 'Hi, I have a question about: MIDRA 21.6V Vacuum Cleaner (Handheld) Wet & Dry MVC-X8', 1, '2025-12-16 20:51:42'),
(48, 62, 'user', 'Hey!', 1, '2025-12-16 20:51:51'),
(49, 62, 'admin', 'Dear customer what can I help you <3', 0, '2025-12-16 20:52:33'),
(50, 13, 'user', 'jhi', 1, '2025-12-19 10:56:58'),
(51, 13, 'admin', 's', 0, '2025-12-19 10:59:10'),
(52, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-19 11:20:41'),
(53, 73, 'user', 'Hi, I have a question about: PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, '2025-12-19 11:22:14'),
(54, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-19 11:25:03'),
(55, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-19 11:28:41'),
(56, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-19 11:31:58'),
(57, 73, 'user', 'hi', 1, '2025-12-19 11:32:01'),
(58, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-19 11:32:22'),
(59, 73, 'user', 'hi may i know....', 1, '2025-12-19 11:32:34'),
(60, 73, 'admin', 'okay', 1, '2025-12-19 11:32:49'),
(61, 73, 'admin', '???', 1, '2025-12-19 11:33:04'),
(62, 73, 'user', 'okay', 1, '2025-12-19 11:33:13'),
(63, 73, 'user', 'Hi, I have a question about: LIVNOX Water Heater (DC Pump/Matt Black) LWH-TS-DC-MB', 1, '2025-12-19 11:38:00'),
(64, 44, 'admin', 'noted', 0, '2025-12-19 11:40:35'),
(65, 73, 'user', 'Hi, I have a question about: ELECTRIX 1500W Vacuum Cleaner Bagless Z1230', 1, '2025-12-20 00:10:16'),
(66, 73, 'user', 'testing function', 1, '2025-12-20 00:56:03'),
(67, 73, 'admin', 'what did you want', 1, '2025-12-20 00:56:24'),
(68, 73, 'user', 'hi', 1, '2025-12-20 00:57:09'),
(69, 73, 'admin', 'hye bnro', 1, '2025-12-20 00:57:59'),
(70, 73, 'user', 'test', 1, '2025-12-20 00:59:17'),
(71, 73, 'admin', 'have to reply', 1, '2025-12-20 00:59:59'),
(72, 73, 'user', '?', 1, '2025-12-20 01:00:59'),
(73, 73, 'user', 'testing', 1, '2025-12-20 01:07:47'),
(74, 73, 'user', 'just testing', 1, '2025-12-20 01:13:04'),
(75, 73, 'user', 'heyyyy', 1, '2025-12-20 01:13:14'),
(76, 73, 'admin', 'okay', 1, '2025-12-20 01:13:24'),
(77, 73, 'admin', 'okok', 1, '2025-12-20 01:13:30'),
(78, 73, 'admin', 'wait', 1, '2025-12-20 01:13:31'),
(79, 73, 'admin', 'anser', 1, '2025-12-20 01:14:45'),
(80, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-20 01:14:51'),
(81, 73, 'user', 'anser me', 1, '2025-12-20 01:15:10'),
(82, 73, 'admin', 'okok', 1, '2025-12-20 01:15:32'),
(83, 73, 'user', '1 am', 1, '2025-12-20 01:15:39'),
(84, 73, 'user', 'crazyt', 1, '2025-12-20 01:16:21'),
(85, 73, 'user', 'no', 1, '2025-12-20 01:16:27'),
(86, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-20 01:20:22'),
(87, 73, 'admin', 'ok?', 1, '2025-12-20 01:20:27'),
(88, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-20 01:23:32'),
(89, 73, 'admin', 'ok', 1, '2025-12-20 01:23:44'),
(90, 73, 'user', '..4', 1, '2025-12-20 01:23:52'),
(91, 73, 'user', 'read', 1, '2025-12-20 01:43:43'),
(92, 73, 'admin', '.', 1, '2025-12-20 01:43:50'),
(93, 73, 'user', 'read', 1, '2025-12-20 01:44:01'),
(94, 73, 'admin', 'read', 1, '2025-12-20 01:44:06'),
(95, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-20 01:46:32'),
(96, 73, 'user', 'Hi, I have a question about: PILIPS 25.2V Vacuum Cleaner (Handheld) (Wet & Dry) XC-7055', 1, '2025-12-20 01:50:07'),
(97, 73, 'admin', 'okay', 1, '2025-12-20 01:50:17'),
(98, 73, 'user', 'Hi, I have a question about: PILIPS 25.2V Vacuum Cleaner (Handheld) (Wet & Dry) XC-7055', 1, '2025-12-20 01:50:29'),
(99, 73, 'admin', 'test', 1, '2025-12-20 01:50:36'),
(100, 73, 'admin', 'test', 1, '2025-12-20 01:50:52'),
(101, 73, 'admin', '?', 1, '2025-12-20 01:51:05'),
(102, 73, 'user', 'heyman', 1, '2025-12-20 01:55:38'),
(103, 73, 'admin', 'hey', 1, '2025-12-20 01:55:44'),
(104, 73, 'user', 'Hi, I have a question about: PILIPS 1000W Dry Iron HD1172', 1, '2025-12-20 01:56:05'),
(105, 73, 'admin', 'i will reply you soon', 1, '2025-12-20 01:56:27'),
(106, 73, 'admin', 'ok', 1, '2025-12-20 01:56:35'),
(107, 73, 'admin', 'what', 1, '2025-12-20 01:56:47'),
(108, 73, 'user', 'ok', 1, '2025-12-20 01:57:07'),
(109, 73, 'user', 'ok', 1, '2025-12-20 01:57:41'),
(110, 73, 'user', 'Hi, I have a question about: TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 1, '2025-12-20 01:58:07'),
(111, 73, 'user', '4', 1, '2025-12-20 02:00:11'),
(112, 73, 'admin', 'uderstood', 1, '2025-12-20 02:00:25'),
(113, 73, 'user', 'ok', 1, '2025-12-20 02:00:38'),
(114, 73, 'user', 'hihi', 1, '2025-12-20 02:00:40'),
(115, 73, 'user', 'jjj', 1, '2025-12-20 02:02:44'),
(116, 73, 'admin', 'ok', 1, '2025-12-20 02:02:49'),
(117, 73, 'user', 'Hi, I have a question about: ELECTRIX 11.0KG/7.0KG Washer Dryer ELE-EWW-1143R7SC', 1, '2025-12-20 02:04:01'),
(118, 73, 'admin', 'i will reply you', 1, '2025-12-20 02:04:16'),
(119, 73, 'user', 'Hi, I have a question about: PILIPS 1000W Dry Iron HD1172', 1, '2025-12-20 02:04:30'),
(120, 73, 'admin', 'okay', 1, '2025-12-20 02:04:39'),
(121, 73, 'user', 'noted', 1, '2025-12-20 02:05:01'),
(122, 73, 'user', 'Hi, I have a question about: PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, '2025-12-20 02:05:58'),
(123, 73, 'admin', 'ok', 1, '2025-12-20 02:06:06'),
(124, 73, 'user', 'Hi, I have a question about: PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, '2025-12-20 02:06:13'),
(125, 73, 'admin', 'ok', 1, '2025-12-20 02:06:24'),
(126, 73, 'user', '1', 1, '2025-12-20 02:08:10'),
(127, 73, 'user', 'Hi, I have a question about: ELECTRIX 2000W Vacuum Cleaner Bagless EC41-2DB', 1, '2025-12-20 02:11:15'),
(128, 73, 'admin', 'ok', 1, '2025-12-20 02:11:42'),
(129, 73, 'user', '1', 1, '2025-12-20 02:11:56'),
(130, 73, 'admin', 'understand', 1, '2025-12-20 02:12:06'),
(131, 73, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-20 02:12:56'),
(132, 73, 'admin', 'k', 1, '2025-12-20 02:13:05'),
(133, 73, 'user', '1', 1, '2025-12-20 02:14:26'),
(134, 73, 'admin', 'k', 1, '2025-12-20 02:14:33'),
(135, 73, 'admin', 'l', 1, '2025-12-20 02:14:42'),
(136, 73, 'user', '123', 1, '2025-12-20 04:54:57'),
(137, 73, 'admin', 'oktesting', 1, '2025-12-20 04:55:15'),
(138, 73, 'user', 'fine', 1, '2025-12-20 04:55:31'),
(139, 73, 'user', 'h', 1, '2025-12-20 04:57:21'),
(140, 73, 'admin', 'op', 1, '2025-12-20 04:57:35'),
(141, 73, 'user', '1', 1, '2025-12-20 05:16:03'),
(142, 73, 'user', '1', 1, '2025-12-20 05:19:01'),
(143, 73, 'admin', '11', 1, '2025-12-20 05:19:41'),
(144, 73, 'user', 'no', 1, '2025-12-20 05:19:55'),
(145, 73, 'admin', 'why', 1, '2025-12-20 05:20:03'),
(146, 73, 'user', 'Hi, I have a question about: ELECTRIX 1600W Vacuum Cleaner Bagless Z1231', 1, '2025-12-20 05:20:24'),
(147, 73, 'admin', '.', 1, '2025-12-20 05:20:38'),
(148, 73, 'user', '123', 1, '2025-12-20 14:14:22'),
(149, 73, 'admin', 'ok', 1, '2025-12-20 14:14:29'),
(150, 73, 'admin', 'ok', 1, '2025-12-20 14:14:29'),
(151, 73, 'user', '。。', 1, '2025-12-20 14:14:40'),
(152, 73, 'admin', 'l', 1, '2025-12-20 14:14:47'),
(153, 73, 'admin', 'l', 1, '2025-12-20 14:14:47'),
(154, 73, 'user', 'Hi, I have a question about: FABOR 600W Vacuum Cleaner (Handheld) FVC-D-CYCLONE600', 1, '2025-12-20 14:20:21'),
(155, 73, 'admin', 'ok', 1, '2025-12-20 14:20:33'),
(156, 73, 'admin', 'ok', 1, '2025-12-20 14:20:33'),
(157, 73, 'admin', 'okay', 1, '2025-12-20 14:20:38'),
(158, 73, 'admin', 'okay', 1, '2025-12-20 14:20:38'),
(159, 73, 'user', 'Hi, I have a question about: FABOR 600W Vacuum Cleaner (Handheld) FVC-D-CYCLONE600', 1, '2025-12-20 14:25:31'),
(160, 73, 'admin', 'ok', 1, '2025-12-20 14:25:37'),
(161, 73, 'admin', '?//', 1, '2025-12-20 14:26:30'),
(162, 73, 'user', 'Hi, I have a question about: FABOR 600W Vacuum Cleaner (Handheld) FVC-D-CYCLONE600', 1, '2025-12-20 14:30:38'),
(163, 73, 'admin', '。。', 1, '2025-12-20 14:30:44'),
(164, 73, 'admin', '。', 1, '2025-12-20 14:31:37'),
(165, 73, 'user', 'Hi, I have a question about: FABOR 600W Vacuum Cleaner (Handheld) FVC-D-CYCLONE600', 1, '2025-12-20 14:32:01'),
(166, 73, 'admin', '。', 1, '2025-12-20 14:32:09'),
(167, 78, 'user', 'hi', 1, '2025-12-20 17:14:00'),
(168, 78, 'user', 'ok', 1, '2025-12-20 18:11:03'),
(169, 78, 'admin', 'opk', 1, '2025-12-20 18:11:13'),
(170, 78, 'admin', 'opk', 1, '2025-12-20 18:11:13'),
(171, 78, 'admin', 'why tiwc?', 1, '2025-12-20 18:11:22'),
(172, 78, 'admin', 'why tiwc?', 1, '2025-12-20 18:11:22'),
(173, 78, 'user', 'a', 1, '2025-12-20 18:11:39'),
(174, 78, 'admin', 'll', 1, '2025-12-20 18:11:48'),
(175, 78, 'admin', 'll', 1, '2025-12-20 18:11:48'),
(176, 78, 'user', 'heyman', 1, '2025-12-21 10:43:46'),
(177, 78, 'admin', 'ok', 1, '2025-12-21 10:47:25'),
(178, 78, 'admin', 'ok', 1, '2025-12-21 10:47:25'),
(179, 78, 'admin', 'why twice', 1, '2025-12-21 10:47:47'),
(180, 78, 'admin', 'why twice', 1, '2025-12-21 10:47:47'),
(181, 78, 'admin', 'ok', 1, '2025-12-21 10:50:20'),
(182, 78, 'admin', 'ok', 1, '2025-12-21 10:50:21'),
(183, 78, 'admin', 's', 1, '2025-12-21 10:50:49'),
(184, 78, 'admin', 'sada', 1, '2025-12-21 10:50:53'),
(185, 78, 'admin', 'asd', 1, '2025-12-21 10:51:47'),
(186, 78, 'admin', 'asd', 1, '2025-12-21 10:51:47'),
(187, 78, 'admin', 'ss', 1, '2025-12-21 10:51:58'),
(188, 78, 'admin', 'a', 1, '2025-12-21 10:52:01'),
(189, 78, 'admin', 'a', 1, '2025-12-21 10:52:01'),
(190, 78, 'admin', 'a', 1, '2025-12-21 10:55:40'),
(191, 78, 'admin', 's', 1, '2025-12-21 10:55:42'),
(192, 78, 'admin', 'bc', 1, '2025-12-21 10:55:43'),
(193, 78, 'user', 'so', 1, '2025-12-21 10:55:49'),
(194, 78, 'admin', 'test123', 1, '2025-12-21 10:55:57'),
(195, 78, 'admin', 'test', 1, '2025-12-21 10:56:02'),
(196, 78, 'admin', 's', 1, '2025-12-21 10:57:55'),
(197, 78, 'admin', 's', 1, '2025-12-21 10:57:57'),
(198, 78, 'admin', 'a', 1, '2025-12-21 10:57:59'),
(199, 78, 'admin', 'ab', 1, '2025-12-21 10:58:01'),
(200, 78, 'admin', 'ss', 1, '2025-12-21 10:58:04'),
(201, 78, 'user', 'kk', 1, '2025-12-21 10:58:16'),
(202, 78, 'admin', 'hj', 1, '2025-12-21 10:58:23'),
(203, 79, 'user', 'Hi, I have a question about: PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, '2025-12-21 14:36:45'),
(204, 79, 'admin', 'ok', 1, '2025-12-21 14:40:09'),
(205, 79, 'admin', 'fff', 1, '2025-12-21 14:40:19'),
(206, 79, 'user', 'fff', 1, '2025-12-21 14:40:29'),
(207, 79, 'user', 'gg', 1, '2025-12-21 14:40:40'),
(208, 25, 'user', 'Hi, I have a question about: RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, '2025-12-21 20:02:12'),
(209, 25, 'user', 'Hi, I have a question about: PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, '2025-12-21 20:16:14'),
(210, 25, 'admin', 'hi', 1, '2025-12-21 20:19:30'),
(211, 25, 'user', 'hi', 1, '2025-12-21 20:19:45'),
(212, 25, 'admin', 'ok', 1, '2025-12-21 20:19:49'),
(213, 80, 'user', 'Hi, I have a question about: ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, '2025-12-21 20:38:53'),
(214, 80, 'admin', '1', 1, '2025-12-21 20:39:02');

-- --------------------------------------------------------

--
-- Table structure for table `image`
--

CREATE TABLE `image` (
  `id` char(10) NOT NULL,
  `filename` varchar(100) NOT NULL,
  `file_path` varchar(255) GENERATED ALWAYS AS (concat('assets/images/',`filename`)) VIRTUAL,
  `is_thumbnail` tinyint(1) NOT NULL,
  `product_id` char(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `image`
--

INSERT INTO `image` (`id`, `filename`, `is_thumbnail`, `product_id`) VALUES
('IMG00001', 'c9d4decd8b0f4.jpg', 1, 'PRD0000001'),
('IMG00002', 'ea166065a8614.jpg', 1, 'PRD0000002'),
('IMG00005', 'c68f393c94e34.png', 1, 'PRD0000003'),
('IMG00006', 'fc8d055a95824.jpg', 1, 'PRD0000004'),
('IMG00007', 'e00521f199684.jpg', 1, 'PRD0000005'),
('IMG00008', '5287be85590d4.jpg', 1, 'PRD0000006'),
('IMG00009', '3a095e66a18b4.jpg', 0, 'PRD0000006'),
('IMG00010', '7cd380a5eb7e4.jpg', 0, 'PRD0000006'),
('IMG00011', 'ee9d094eff184.jpg', 0, 'PRD0000006'),
('IMG00012', 'f66f883cf7194.jpg', 0, 'PRD0000006'),
('IMG00013', '917dce2dc85d4.jpg', 0, 'PRD0000006'),
('IMG00014', 'd685938c87d34.jpg', 1, 'PRD0000007'),
('IMG00015', 'efa8f0fc24434.png', 0, 'PRD0000007'),
('IMG00016', '7a3013c881794.png', 0, 'PRD0000007'),
('IMG00017', '7de7ed50c7b74.png', 0, 'PRD0000007'),
('IMG00018', '0722d80e3e984.png', 0, 'PRD0000007'),
('IMG00019', '48d330e2cc174.jpg', 1, 'PRD0000008'),
('IMG00020', 'e08214d62e8f4.jpg', 1, 'PRD0000009'),
('IMG00021', '503e318bd4d34.jpg', 0, 'PRD0000009'),
('IMG00022', '9045298786074.jpg', 0, 'PRD0000009'),
('IMG00023', 'e0ed775bcc0e4.jpg', 1, 'PRD0000010'),
('IMG00024', 'e5c20237953d4.png', 0, 'PRD0000010'),
('IMG00025', '97b7cb3718714.png', 0, 'PRD0000010'),
('IMG00026', 'bced7837b08a4.png', 0, 'PRD0000010'),
('IMG00027', '06ce268eb99f4.png', 0, 'PRD0000010'),
('IMG00028', '6e5cb22445e24.jpg', 1, 'PRD0000011'),
('IMG00029', 'e4c1242ee4324.png', 0, 'PRD0000011'),
('IMG00030', 'a4f6d4859f694.png', 0, 'PRD0000011'),
('IMG00031', 'a8dfdefe6d864.jpg', 1, 'PRD0000012'),
('IMG00032', 'c795358875eb4.jpg', 1, 'PRD0000013'),
('IMG00033', 'eee48e00f79e4.jpg', 0, 'PRD0000013'),
('IMG00034', '76da048233004.jpg', 0, 'PRD0000013'),
('IMG00035', '715691a43f924.jpg', 0, 'PRD0000013'),
('IMG00036', '3d1cfa775d954.jpg', 0, 'PRD0000013'),
('IMG00037', 'c419ee0172d24.jpg', 1, 'PRD0000014'),
('IMG00038', 'c53ea21e95ab4.jpg', 1, 'PRD0000015'),
('IMG00039', 'a9f1cc288f894.jpg', 1, 'PRD0000016'),
('IMG00040', 'ffe8f5826bcf4.jpg', 0, 'PRD0000016'),
('IMG00041', '30b3ffe4d8284.jpg', 0, 'PRD0000016'),
('IMG00042', '74b2d3520f194.jpg', 1, 'PRD0000017'),
('IMG00043', '39241376d1a34.jpg', 1, 'PRD0000018'),
('IMG00044', '3bc49a03ca0e4.jpg', 1, 'PRD0000019'),
('IMG00045', '15688be128a74.jpg', 0, 'PRD0000019'),
('IMG00046', 'd7e3b10587774.jpg', 0, 'PRD0000019'),
('IMG00047', '775ac82ef0ce4.jpg', 0, 'PRD0000019'),
('IMG00048', '108a29ab6fe74.jpg', 0, 'PRD0000019'),
('IMG00049', 'e429d5b58e664.jpg', 1, 'PRD0000020'),
('IMG00050', '6680258badc84.jpg', 0, 'PRD0000020'),
('IMG00051', 'b40e00387a294.jpg', 0, 'PRD0000020'),
('IMG00052', '83510bfb226f4.jpg', 0, 'PRD0000020'),
('IMG00053', '81d6f9ede8544.jpg', 0, 'PRD0000020'),
('IMG00054', '6a72319ad9974.jpg', 0, 'PRD0000020'),
('IMG00055', '5b28ec6bb89e4.jpg', 0, 'PRD0000020'),
('IMG00056', 'bee98558eed34.jpg', 0, 'PRD0000020'),
('IMG00057', 'dc915301f3c74.jpg', 1, 'PRD0000021'),
('IMG00058', '6b70a65258a64.jpg', 0, 'PRD0000021'),
('IMG00059', '3cf8a73093394.jpg', 0, 'PRD0000021'),
('IMG00060', 'ca21e731c5204.jpg', 0, 'PRD0000021'),
('IMG00061', 'e86ec719ad074.jpg', 0, 'PRD0000021'),
('IMG00062', '445763dfaebd4.jpg', 1, 'PRD0000022'),
('IMG00063', 'f4b28db48f194.png', 0, 'PRD0000022'),
('IMG00064', '4a52132828af4.png', 0, 'PRD0000022'),
('IMG00065', '04b1438b6a084.png', 0, 'PRD0000022'),
('IMG00066', '8d34be1547484.png', 0, 'PRD0000022'),
('IMG00067', '96f9d04a94224.jpg', 1, 'PRD0000023'),
('IMG00068', 'b4de8b966ba64.jpg', 0, 'PRD0000023'),
('IMG00069', 'c372ea46a8a84.jpg', 1, 'PRD0000024'),
('IMG00070', 'd1e54f2237f94.jpg', 0, 'PRD0000024'),
('IMG00071', '267235334fb34.jpg', 0, 'PRD0000024'),
('IMG00072', 'f92938eeb76c4.jpg', 0, 'PRD0000024'),
('IMG00073', '3ea825848e0c4.jpg', 0, 'PRD0000024'),
('IMG00074', 'd92b5c406c904.jpg', 0, 'PRD0000024'),
('IMG00075', 'f6d54a45a60e4.jpg', 1, 'PRD0000025'),
('IMG00076', '4e614c6d430d4.jpg', 0, 'PRD0000025'),
('IMG00077', 'da847551162e4.jpg', 1, 'PRD0000026'),
('IMG00078', 'a5051abbfd134.jpg', 1, 'PRD0000027'),
('IMG00079', 'e943217c55744.jpg', 1, 'PRD0000028'),
('IMG00080', '8b42cac46c4a4.jpg', 1, 'PRD0000029'),
('IMG00081', '9b7d77cf81c54.jpg', 1, 'PRD0000030'),
('IMG00082', 'd20eac5ebf164.jpg', 1, 'PRD0000031'),
('IMG00083', '2a639c3427634.jpeg', 0, 'PRD0000031'),
('IMG00084', '2f9e5a8d8c0c4.jpeg', 0, 'PRD0000031'),
('IMG00085', 'f6d4551b78b14.jpeg', 0, 'PRD0000031'),
('IMG00086', 'b1b00d937aba4.jpeg', 0, 'PRD0000031'),
('IMG00087', 'b4d368c7c2bc4.jpeg', 0, 'PRD0000031'),
('IMG00088', '58dcc8ca67164.jpeg', 0, 'PRD0000031'),
('IMG00089', 'f2274ac6e07b4.jpeg', 0, 'PRD0000031'),
('IMG00090', '21025ddc18794.jpg', 1, 'PRD0000032'),
('IMG00091', '467e1098356c4.jpg', 1, 'PRD0000033'),
('IMG00092', '15df2e2133644.jpg', 0, 'PRD0000033'),
('IMG00093', 'b55d2b13b0d34.jpg', 0, 'PRD0000033'),
('IMG00094', '6a2b1dc2127f4.jpg', 1, 'PRD0000034'),
('IMG00095', '95135092e80d4.jpeg', 0, 'PRD0000034'),
('IMG00096', '2cfc245457524.jpeg', 0, 'PRD0000034'),
('IMG00097', '43973d3195ca4.jpeg', 0, 'PRD0000034'),
('IMG00098', 'b13075235ef24.jpeg', 0, 'PRD0000034'),
('IMG00099', '61a7f179c84e4.png', 0, 'PRD0000034'),
('IMG00100', '482923175eab4.jpg', 1, 'PRD0000035'),
('IMG00101', 'd4b1d27fe12e4.jpg', 1, 'PRD0000036'),
('IMG00102', '46225c720aa14.jpg', 1, 'PRD0000037'),
('IMG00103', 'e3b70b1a78714.jpg', 0, 'PRD0000037'),
('IMG00104', 'bbecb7dfc04e4.jpg', 0, 'PRD0000037'),
('IMG00105', 'aa5cf7e7c4bb4.jpg', 1, 'PRD0000038'),
('IMG00106', '9d3d5037580b4.jpg', 0, 'PRD0000038'),
('IMG00107', '7a3a82e70c1c4.jpg', 1, 'PRD0000039'),
('IMG00108', 'b37ca309695a4.jpg', 0, 'PRD0000039'),
('IMG00109', 'a85b009c51174.jpg', 0, 'PRD0000039'),
('IMG00110', 'a11476978a274.jpg', 1, 'PRD0000040'),
('IMG00111', 'fe16a37ca39d4.jpg', 0, 'PRD0000040'),
('IMG00112', '5d7cc5f084f14.jpg', 0, 'PRD0000040'),
('IMG00113', 'f056802afd354.jpg', 0, 'PRD0000040'),
('IMG00114', 'c8ab7fee3e754.jpg', 0, 'PRD0000040'),
('IMG00115', '787db3ef701b4.jpg', 0, 'PRD0000040'),
('IMG00116', '516639a2986f4.jpg', 1, 'PRD0000041'),
('IMG00117', 'f0b7311ca67a4.jpg', 1, 'PRD0000042'),
('IMG00118', '0f16e36e45a34.jpg', 1, 'PRD0000043'),
('IMG00119', '2460e57550684.jpg', 0, 'PRD0000043'),
('IMG00120', '24cbc5322e7d4.jpg', 1, 'PRD0000044'),
('IMG00121', '87d67ebf3d394.jpeg', 0, 'PRD0000044'),
('IMG00122', 'c3cf81d0a0a64.jpeg', 0, 'PRD0000044'),
('IMG00123', '2cca7ebb005b4.jpeg', 0, 'PRD0000044'),
('IMG00124', '0a95d2644b194.jpg', 1, 'PRD0000045'),
('IMG00125', 'd43026a35ca04.jpg', 1, 'PRD0000046'),
('IMG00126', 'b595327122914.jpg', 1, 'PRD0000047'),
('IMG00127', 'd2acde0347a04.jpg', 1, 'PRD0000048'),
('IMG00128', '3878b10f3b794.jpg', 0, 'PRD0000048'),
('IMG00129', 'fbf35f23a5ec4.jpg', 0, 'PRD0000048'),
('IMG00130', 'fdf1af4387e24.jpg', 0, 'PRD0000048'),
('IMG00131', '15126dbe4fc84.jpg', 0, 'PRD0000048'),
('IMG00132', '8aeba86eaf534.jpg', 1, 'PRD0000049'),
('IMG00133', '115e311374d64.jpg', 0, 'PRD0000049'),
('IMG00134', '88ddab1569334.jpg', 0, 'PRD0000049'),
('IMG00135', 'f2f18c9e457f4.jpg', 0, 'PRD0000049'),
('IMG00136', '6608139651ec4.jpg', 0, 'PRD0000049'),
('IMG00137', 'd518b61dba2b4.jpg', 1, 'PRD0000050'),
('IMG00138', 'a40569c6e7624.jpg', 1, 'PRD0000051'),
('IMG00139', '8ce07677b3024.jpg', 0, 'PRD0000051'),
('IMG00140', 'dcabbf034a744.jpg', 0, 'PRD0000051'),
('IMG00141', '444bdddeabc14.jpg', 0, 'PRD0000051'),
('IMG00142', 'd5c7359f4e364.jpg', 1, 'PRD0000052'),
('IMG00143', '4289ee4007904.jpg', 1, 'PRD0000053'),
('IMG00144', '4d96aacc6c454.jpg', 0, 'PRD0000053'),
('IMG00145', '89ed8ded4e7f4.jpg', 0, 'PRD0000053'),
('IMG00146', '38ed2bc7f2f34.jpg', 1, 'PRD0000054'),
('IMG00147', 'f8f2419e87594.jpg', 0, 'PRD0000054'),
('IMG00148', 'bf050fc81cb44.jpg', 0, 'PRD0000054'),
('IMG00149', 'ce4bde32d2394.jpg', 0, 'PRD0000054'),
('IMG00150', '33517623563a4.jpg', 0, 'PRD0000054'),
('IMG00151', 'ccbce002e0694.jpg', 1, 'PRD0000055'),
('IMG00152', 'e59b4b6999e24.jpg', 1, 'PRD0000056'),
('IMG00153', '75a5a48b43f64.png', 0, 'PRD0000056'),
('IMG00154', 'dd23950841424.png', 0, 'PRD0000056'),
('IMG00155', '41f3f5b142af4.png', 0, 'PRD0000056'),
('IMG00156', 'cdccca47f1a64.jpg', 1, 'PRD0000057'),
('IMG00157', '8dedebb6c6474.jpg', 1, 'PRD0000058'),
('IMG00158', '8697b8acf12f4.jpg', 1, 'PRD0000059'),
('IMG00159', 'f971ee5338024.jpg', 1, 'PRD0000060'),
('IMG00160', '0e21957481564.jpeg', 0, 'PRD0000060'),
('IMG00161', 'efe1082ca9bc4.jpeg', 0, 'PRD0000060'),
('IMG00162', '66119ea62c074.jpeg', 0, 'PRD0000060'),
('IMG00163', '4d64017b62c24.jpeg', 0, 'PRD0000060'),
('IMG00164', '40ceb08d42484.jpeg', 0, 'PRD0000060'),
('IMG00165', '2d1294edb0c84.png', 0, 'PRD0000061'),
('IMG00166', '2dab52d134a14.png', 0, 'PRD0000061'),
('IMG00167', '22d0024a1a2b4.png', 0, 'PRD0000061'),
('IMG00168', '655e7a618c094.png', 0, 'PRD0000061'),
('IMG00169', '472be5d5908a4.png', 0, 'PRD0000061'),
('IMG00170', '6d631f2e5bb84.jpg', 1, 'PRD0000062'),
('IMG00171', '902191cc744a4.jpg', 1, 'PRD0000063'),
('IMG00172', 'ada8692c3c9e4.jpg', 1, 'PRD0000064'),
('IMG00173', 'dbc57a6a5d294.jpg', 1, 'PRD0000065'),
('IMG00174', 'd190df9d50db4.jpg', 1, 'PRD0000066'),
('IMG00175', '66b786d86f394.jpg', 1, 'PRD0000067'),
('IMG00176', 'd9794b93d0474.jpg', 1, 'PRD0000068'),
('IMG00177', 'bb7c9a07418a4.png', 0, 'PRD0000068'),
('IMG00178', 'f9ee59ddd7334.png', 0, 'PRD0000068'),
('IMG00179', 'c2fe9530c5e24.png', 0, 'PRD0000068'),
('IMG00180', '141b50b539ba4.png', 0, 'PRD0000068'),
('IMG00181', '9551bf5422c44.png', 0, 'PRD0000068'),
('IMG00182', 'b5caf3317f684.png', 0, 'PRD0000068'),
('IMG00183', '181fac83fab94.jpg', 1, 'PRD0000069'),
('IMG00184', 'a467b3c75dee4.jpg', 0, 'PRD0000069'),
('IMG00185', '3b1e9ebbab294.jpg', 0, 'PRD0000069'),
('IMG00186', 'c81359cf08394.jpg', 0, 'PRD0000069'),
('IMG00187', '1540270a6fd24.jpg', 0, 'PRD0000069'),
('IMG00188', '457846271a7f4.jpg', 0, 'PRD0000069'),
('IMG00189', '7b07ea69f1364.jpg', 0, 'PRD0000069'),
('IMG00190', 'd1fa755148794.jpg', 0, 'PRD0000069'),
('IMG00191', 'aed68febebcf4.jpg', 1, 'PRD0000070'),
('IMG00192', 'b00ab5893f8e4.jpg', 0, 'PRD0000070'),
('IMG00193', 'dd5016c576ea4.jpg', 0, 'PRD0000070'),
('IMG00194', '5ece35dfac0e4.jpg', 1, 'PRD0000071'),
('IMG00195', '93c6ae33c7a54.jpg', 0, 'PRD0000071'),
('IMG00196', '6e132e96682d4.jpg', 0, 'PRD0000071'),
('IMG00197', 'a61f9ff38e034.jpg', 0, 'PRD0000071'),
('IMG00198', 'f3e966cca13e4.jpg', 0, 'PRD0000071'),
('IMG00199', 'f287f293405b4.jpg', 0, 'PRD0000071'),
('IMG00200', '3aaca75882534.jpg', 0, 'PRD0000071'),
('IMG00201', '2fd5a56851104.jpg', 1, 'PRD0000072'),
('IMG00202', '347cbab4cc774.png', 0, 'PRD0000072'),
('IMG00203', 'fc6d21b387cc4.png', 0, 'PRD0000072'),
('IMG00204', 'df9ab0c71ef44.png', 0, 'PRD0000072'),
('IMG00205', '25d817a9f6394.png', 0, 'PRD0000072'),
('IMG00206', 'b082b7b8dc794.jpg', 1, 'PRD0000073'),
('IMG00207', '3c7968eabdcf4.jpeg', 0, 'PRD0000073'),
('IMG00208', 'c00ebdc7747a4.png', 0, 'PRD0000073'),
('IMG00209', '9a90140b05eb4.jpeg', 0, 'PRD0000073'),
('IMG00210', '18f5b62c42f34.jpeg', 0, 'PRD0000073'),
('IMG00211', 'f86dfb8d11d84.jpeg', 0, 'PRD0000073'),
('IMG00212', '2762257b7e534.jpeg', 0, 'PRD0000073'),
('IMG00213', 'e24b2324de2e4.jpg', 1, 'PRD0000074'),
('IMG00214', '1b38c28694c14.jpg', 1, 'PRD0000075'),
('IMG00215', '65498d4ecfac4.jpg', 1, 'PRD0000076'),
('IMG00216', '17a92f29b2484.jpg', 1, 'PRD0000077'),
('IMG00217', '4ff5cf50c4524.jpg', 0, 'PRD0000077'),
('IMG00218', '1a30ac81c3d54.jpg', 1, 'PRD0000078'),
('IMG00219', 'c00414cc8d674.jpg', 0, 'PRD0000078'),
('IMG00220', '224cd33648c74.jpg', 0, 'PRD0000078'),
('IMG00221', '3f59de8e71af4.jpg', 0, 'PRD0000078'),
('IMG00222', '6e5f2238be894.jpg', 1, 'PRD0000079'),
('IMG00223', '8bd4cbf31a0f4.jpg', 0, 'PRD0000079'),
('IMG00224', '147d2b04b8a94.jpg', 0, 'PRD0000079'),
('IMG00225', '917cd0d55e9d4.png', 0, 'PRD0000079'),
('IMG00226', '0f5d2ac07a704.png', 0, 'PRD0000079'),
('IMG00227', '1c09c85a7ca54.png', 0, 'PRD0000079'),
('IMG00228', '424af4e19e1d4.jpg', 1, 'PRD0000080'),
('IMG00229', 'f0d6b13fe8bd4.jpg', 1, 'PRD0000081'),
('IMG00230', '6c687e3c38234.jpg', 1, 'PRD0000082'),
('IMG00231', '46342674cb164.jpg', 0, 'PRD0000082'),
('IMG00232', 'a63fd2cb81034.jpg', 0, 'PRD0000082'),
('IMG00233', '86e4cf99f1674.jpg', 0, 'PRD0000082'),
('IMG00234', '69401523d1400.jpg', 0, 'PRD0000002'),
('IMG00235', '69401532dd95a.jpg', 0, 'PRD0000002'),
('IMG00236', '69459e16f3f61.png', 1, 'PRD0000083'),
('IMG00237', '69459e16f41f0.png', 0, 'PRD0000083'),
('IMG00239', '69459e17001f0.png', 0, 'PRD0000083');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `points` int(11) NOT NULL DEFAULT 0,
  `tier` varchar(50) DEFAULT 'Bronze',
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `user_id`, `points`, `tier`, `joined_at`) VALUES
(2, 25, 420, 'Bronze', '2025-12-01 13:42:25'),
(4, 13, 0, 'Bronze', '2025-12-07 00:32:48'),
(6, 29, 2885, 'Bronze', '2025-12-07 01:51:43'),
(7, 30, 44771, 'Platinum', '2025-12-07 09:11:01'),
(8, 34, 100, 'Bronze', '2025-12-13 17:06:07'),
(10, 28, 68323, 'Platinum', '2025-12-15 02:23:02'),
(12, 44, 1762, 'Bronze', '2025-12-15 10:25:18'),
(16, 62, 27712, 'Platinum', '2025-12-16 13:05:50'),
(21, 72, 100, 'Bronze', '2025-12-18 15:40:51'),
(22, 64, 569, 'Bronze', '2025-12-18 21:30:42'),
(23, 73, 2499, 'Silver', '2025-12-20 08:45:49'),
(24, 80, 100, 'Bronze', '2025-12-21 12:46:51'),
(25, 81, 100, 'Bronze', '2025-12-21 13:33:31');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `tracking_code` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_voucher_id` int(11) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `payment_status` varchar(50) DEFAULT 'Pending',
  `old_status` varchar(50) DEFAULT NULL,
  `old_delivery_status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_no`, `total_amount`, `payment_method`, `shipping_address`, `tracking_code`, `created_at`, `user_voucher_id`, `status`, `payment_status`, `old_status`, `old_delivery_status`) VALUES
(15, 30, 'ORD-6939FCB5BFC31', 6187.00, 'Not Recorded', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-10 23:05:25', NULL, 'Delivered', 'Paid', 'completed', 'Processing'),
(16, 30, 'ORD-6939FEDFD0D06', 518.00, 'Not Recorded', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-10 23:14:39', NULL, 'Cancel', 'Refund', 'cancelled', 'Processing'),
(17, 30, 'ORD-693A9E5F125BC', 65.00, 'Not Recorded', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-11 10:35:11', NULL, 'Received', 'Paid', 'completed', 'Received'),
(18, 30, 'ORD-693AADFE46807', 1199.00, 'Not Recorded', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-11 11:41:50', NULL, 'Delivered', 'Paid', 'completed', 'Shipped'),
(19, 30, 'ORD-693ABA451F6CA', 2399.00, 'Not Recorded', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-11 12:34:13', NULL, 'Cancel', 'Refund', 'cancelled', 'Processing'),
(20, 38, 'ORD-693E9F729FC20', 44363.00, 'Not Recorded', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-14 11:28:50', NULL, 'Cancel', 'Refund', 'cancelled', 'Processing'),
(21, 30, 'ORD-693EE9C21F863', 89.00, 'Not Recorded', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-14 16:45:54', NULL, 'Cancel', 'Refund', 'cancelled', 'Processing'),
(22, 30, 'ORD-693F1B2CC25A8', 4598.00, 'Not Recorded', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-14 20:16:44', NULL, 'Cancel', 'Refund', 'cancelled', 'Processing'),
(23, 30, 'ORD-693F1D29940C4', 2299.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-14 20:25:13', NULL, 'Received', 'Paid', 'completed', 'Received'),
(24, 30, 'ORD-693F1D5789FB7', 4598.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-14 20:25:59', NULL, 'Cancel', 'Refund', 'cancelled', 'Processing'),
(25, 28, 'ORD-693F706BD8E39', 1199.00, 'Alipay', NULL, NULL, '2025-12-15 02:20:27', NULL, 'Received', 'Paid', 'completed', 'Received'),
(26, 28, 'ORD-693F712D9B2FD', 89.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-15 02:23:41', NULL, 'Received', 'Paid', 'completed', 'Received'),
(27, 25, 'ORD-693FAC0526960', 1170.00, 'Alipay', NULL, NULL, '2025-12-15 06:34:45', NULL, 'Shipped', 'Paid', 'completed', 'Shipped'),
(28, 25, 'ORD-693FD42D835CB', 3551.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-15 09:26:05', NULL, 'Cancel', 'Refund', 'cancelled', 'Processing'),
(30, 25, 'ORD-693FDBB9E472F', 469.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-15 09:58:17', NULL, 'Shipped', 'Paid', 'completed', 'Processing'),
(31, 25, 'ORD-693FDC9EE484E', 469.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-15 10:02:06', NULL, 'Shipped', 'Paid', 'pending', 'Processing'),
(32, 44, 'ORD-693FE47B2BE6E', 1199.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-15 10:35:39', NULL, 'Delivered', 'Paid', 'completed', 'Delivered'),
(33, 44, 'ORD-693FE7947D089', 1187.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-15 10:48:52', NULL, 'Cancel', 'Refund', 'cancelled', 'Processing'),
(34, 25, 'ORD-694097759C7F3', 24069.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-15 23:19:17', NULL, 'Shipped', 'Paid', 'pending', 'Processing'),
(35, 29, 'ORD-694119BC975A4', 2885.00, 'Alipay', NULL, NULL, '2025-12-16 08:35:08', NULL, 'Preparing to Ship', 'Paid', 'pending', 'Processing'),
(46, 62, 'ORD-694158EB6778B', 4697.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-16 13:04:43', NULL, 'Received', 'Paid', 'completed', 'Received'),
(47, 62, 'ORD-69415A9A4430F', 339.00, 'Credit / Debit Card', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-16 13:11:54', NULL, 'Received', 'Paid', 'completed', 'Received'),
(48, 62, 'ORD-694172D0CFBED', 27673.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-16 14:55:12', NULL, 'Shipped', 'Paid', 'completed', 'Shipped'),
(51, 30, 'ORD-69434F65DFAAB', 469.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 00:48:37', NULL, 'Delivered', 'Paid', NULL, NULL),
(52, 30, 'ORD-6943700313489', 1554.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 03:07:47', NULL, 'Cancel', 'Refund', NULL, NULL),
(53, 30, 'ORD-694371046EC69', 2399.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 03:12:04', NULL, 'Cancel', 'Refund', NULL, NULL),
(54, 30, 'ORD-694381D9E31D0', 4598.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 04:23:53', NULL, 'Cancel', 'Refund', NULL, NULL),
(55, 30, 'ORD-6943878A91E0D', 89.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 04:48:10', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(56, 30, 'ORD-69438851362BF', 2799.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 04:51:29', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(57, 30, 'ORD-69438A1FC7DA4', 1418.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 04:59:11', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(58, 30, 'ORD-69438C7749299', 1158.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 05:09:11', NULL, 'Shipped', 'Paid', NULL, NULL),
(59, 30, 'ORD-6944015D7AD32', 1000.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 13:27:57', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(60, 30, 'ORD-69440507358A5', 209.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 13:43:35', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(61, 30, 'ORD-694406668B8F5', 1559.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 13:49:26', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(62, 30, 'ORD-694409FF1AB91', 89.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 14:04:47', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(63, 30, 'ORD-69440C832D84F', 279.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 14:15:31', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(64, 30, 'ORD-69440D06B0D4B', 2399.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 14:17:42', NULL, 'Cancel', 'Refund', NULL, NULL),
(65, 30, 'ORD-6944111819F4C', 2399.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 14:35:04', NULL, 'Received', 'Paid', NULL, NULL),
(66, 30, 'ORD-694411495A94D', 2999.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 14:35:53', NULL, 'Cancel', 'Refund', NULL, NULL),
(67, 30, 'ORD-694414AAE4AA0', 15.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 14:50:18', NULL, 'Cancel', 'Refund', NULL, NULL),
(68, 64, 'ORD-69447D4782B6A', 469.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-18 22:16:39', NULL, 'Order Confirmation', 'Pending', NULL, NULL),
(69, 44, 'ORD-69449C4CD4554', 77.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-19 00:29:00', NULL, 'Received', 'Paid', NULL, NULL),
(70, 44, 'ORD-6944B2173B5F6', 1504.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-19 02:01:59', 356, 'Order Confirmation', 'Paid', NULL, NULL),
(71, 44, 'ORD-6944B29AD55B4', 95.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-19 02:04:10', NULL, 'Received', 'Paid', NULL, NULL),
(72, 73, 'ORD-6944CAC4D292F', 89.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-19 03:47:16', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(73, 73, 'ORD-694579C05ED57', 1199.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-19 16:13:52', NULL, 'Received', 'Paid', NULL, NULL),
(74, 73, 'ORD-69463C9959EE8', 1199.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-20 06:05:13', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(75, 73, 'ORD-69463DD0ABAE0', 4289.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-20 06:10:24', NULL, 'Delivered', 'Paid', NULL, NULL),
(76, 73, 'ORD-69463E6E6F921', 89.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-20 06:13:02', NULL, 'Cancel', 'Refund', NULL, NULL),
(77, 73, 'ORD-6946625C5E8F1', 2399.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-20 08:46:20', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(78, 78, 'ORD-694675AEAA34D', 1199.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-20 10:08:46', NULL, 'Received', 'Paid', NULL, NULL),
(79, 78, 'ORD-6946CF5BD9622', 1199.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-20 16:31:23', NULL, 'Delivered', 'Paid', NULL, NULL),
(80, 78, 'ORD-69476A3A1AD06', 409.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 03:32:10', NULL, 'Delivered', 'Paid', NULL, NULL),
(81, 78, 'ORD-69476CF281617', 89.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 03:43:46', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(82, 78, 'ORD-69476D4CAA1A1', 1599.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 03:45:16', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(83, 79, 'ORD-694795D6C68A9', 267.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 06:38:14', NULL, 'Received', 'Paid', NULL, NULL),
(84, 25, 'ORD-6947E046A7720', 63.20, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 11:55:50', 12, 'Cancel', 'Refund', NULL, NULL),
(85, 25, 'ORD-6947E1F2277C5', 3419.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 12:02:58', NULL, 'Received', 'Paid', NULL, NULL),
(86, 25, 'ORD-6947E41F3A1F2', 2198.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 12:12:15', NULL, 'Received', 'Paid', NULL, NULL),
(87, 25, 'ORD-6947E5481741D', 363.00, 'GrabPay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 12:17:12', 351, 'Received', 'Paid', NULL, NULL),
(88, 80, 'ORD-6947EA2733DDE', 1199.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 12:37:59', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(89, 28, 'ORD-6947F2BDC0973', 47970.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 13:14:37', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(90, 28, 'ORD-6947F2F46370B', 36303.00, 'Alipay', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 13:15:32', NULL, 'Order Confirmation', 'Paid', NULL, NULL),
(91, 28, 'ORD-6947F3465790A', 68261.00, 'Link', '{"name":"Demo Customer","phone":"010-0000000","line1":"123 Sample Street","line2":"Setapak","city":"Kuala Lumpur","state":"Kuala Lumpur","postal_code":"53300","country":"MY"}', NULL, '2025-12-21 13:16:54', NULL, 'Order Confirmation', 'Paid', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_products`
--

CREATE TABLE `order_products` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` char(10) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_products`
--

INSERT INTO `order_products` (`id`, `order_id`, `product_id`, `product_name`, `quantity`, `price`) VALUES
(20, 15, 'PRD0000078', 'PASONIC Garment Steamer (Handheld) NI-GHF025WSK', 23, 269.00),
(21, 16, 'PRD0000063', 'RUBINA Water Heater Without Pump White RWH-FS390N-MAW', 2, 259.00),
(22, 17, 'PRD0000053', 'PASONIC 1000W Non-Stick Dry Iron (Blue) NI-317TASK', 1, 65.00),
(23, 18, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(24, 19, 'PRD0000045', 'MIDRA 9.0KG Dryer Heat Pump MD200H90W', 1, 2399.00),
(25, 20, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 37, 1199.00),
(26, 21, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, 89.00),
(27, 22, 'PRD0000006', 'HAIRE 12.0KG Front Load Washer Inverter HW120-BP14959S8', 2, 2299.00),
(28, 23, 'PRD0000006', 'HAIRE 12.0KG Front Load Washer Inverter HW120-BP14959S8', 1, 2299.00),
(29, 24, 'PRD0000006', 'HAIRE 12.0KG Front Load Washer Inverter HW120-BP14959S8', 2, 2299.00),
(30, 25, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(31, 26, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, 89.00),
(32, 27, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(33, 27, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 2, 89.00),
(34, 28, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 3, 1199.00),
(35, 30, 'PRD0000003', 'RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, 469.00),
(36, 31, 'PRD0000004', 'ELECTRIX 2000W Vacuum Cleaner Bagless EC41-2DB', 1, 469.00),
(37, 32, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(38, 33, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(39, 34, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, 89.00),
(40, 34, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 20, 1199.00),
(41, 35, 'PRD0000076', 'HAIRE 15.0KG Top Load Washer HWM150-316S6', 1, 1399.00),
(42, 35, 'PRD0000080', 'MIDRA 21.6V Vacuum Cleaner (Handheld) Wet & Dry MVC-X8', 1, 1099.00),
(43, 35, 'PRD0000082', 'PASONIC 1600W Vacuum Cleaner Bagless Blue MC-CL601AV47', 1, 319.00),
(44, 35, 'PRD0000079', 'PASONIC 2200W Steam Iron NI-S430GSK', 1, 119.00),
(55, 46, 'PRD0000017', 'FABOR Rain Shower Water Heater (DC Pump/Black)', 1, 599.00),
(56, 46, 'PRD0000080', 'MIDRA 21.6V Vacuum Cleaner (Handheld) Wet & Dry MVC-X8', 1, 1099.00),
(57, 46, 'PRD0000007', 'HAIRE 15.0KG Front Load Washer Inverter HW150-BP14986ES8', 1, 2999.00),
(58, 47, 'PRD0000070', 'KHAND 1600W Vacuum Cleaner Wet & Dry VC-3666', 1, 339.00),
(59, 48, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, 89.00),
(60, 48, 'PRD0000006', 'HAIRE 12.0KG Front Load Washer Inverter HW120-BP14959S8', 12, 2299.00),
(63, 51, 'PRD0000003', 'RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, 469.00),
(64, 52, 'PRD0000008', 'LIVNOX Water Heater (DC Pump/Matt Black) LWH-TS-DC-MB', 3, 518.00),
(65, 53, 'PRD0000010', 'TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 1, 2399.00),
(66, 54, 'PRD0000006', 'HAIRE 12.0KG Front Load Washer Inverter HW120-BP14959S8', 2, 2299.00),
(67, 55, 'PRD0000009', 'PILIPS 1000W Dry Iron HD1172', 1, 89.00),
(68, 56, 'PRD0000072', 'TOSHIRA 9.5KG Front Load Washer Inverter TW-T25BZU105MWM(MG)', 1, 2799.00),
(69, 57, 'PRD0000071', 'PILIPS Garment Steamer STE-3170', 2, 709.00),
(70, 58, 'PRD0000019', 'PILIPS PerfectCare Steam Generator GC-7846', 2, 579.00),
(72, 60, 'PRD0000034', 'ELECTRIX 2500W Steam Iron E6SI3-62MN', 1, 209.00),
(73, 61, 'PRD0000081', 'ELECTRIX 8.0KG Dryer Vented ELE-EDV-804H3WC', 1, 1559.00),
(74, 62, 'PRD0000009', 'PILIPS 1000W Dry Iron HD1172', 1, 89.00),
(75, 63, 'PRD0000029', 'ELECTRIX 1500W Vacuum Cleaner Bagless Z1230', 1, 279.00),
(76, 64, 'PRD0000010', 'TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 1, 2399.00),
(77, 65, 'PRD0000010', 'TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 1, 2399.00),
(78, 66, 'PRD0000007', 'HAIRE 15.0KG Front Load Washer Inverter HW150-BP14986ES8', 1, 2999.00),
(79, 67, 'PRD0000023', 'CENTRO Outlet Washer Hose (2m) OUTLETHOSE-2M', 1, 15.00),
(80, 68, 'PRD0000003', 'RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, 469.00),
(81, 69, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, 89.00),
(82, 70, 'PRD0000008', 'LIVNOX Water Heater (DC Pump/Matt Black) LWH-TS-DC-MB', 3, 518.00),
(83, 71, 'PRD0000013', 'PASONIC 1200W Dry Iron PI-500', 1, 95.00),
(84, 72, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, 89.00),
(85, 73, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(86, 74, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(87, 75, 'PRD0000026', 'ELECTRIX 11.0KG/7.0KG Washer Dryer ELE-EWW-1143R7SC', 1, 4289.00),
(88, 76, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, 89.00),
(89, 77, 'PRD0000010', 'TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 1, 2399.00),
(90, 78, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(91, 79, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(92, 80, 'PRD0000014', 'PASONIC 1700W Vacuum Cleaner(Tank Black) MC-YL631', 1, 409.00),
(93, 81, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 1, 89.00),
(94, 82, 'PRD0000005', 'PILIPS 25.2V Vacuum Cleaner (Handheld) (Wet & Dry) XC-7055', 1, 1599.00),
(95, 83, 'PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 3, 89.00),
(96, 84, 'PRD0000009', 'PILIPS 1000W Dry Iron HD1172', 1, 89.00),
(97, 85, 'PRD0000003', 'RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 1, 469.00),
(98, 85, 'PRD0000009', 'PILIPS 1000W Dry Iron HD1172', 2, 89.00),
(99, 85, 'PRD0000008', 'LIVNOX Water Heater (DC Pump/Matt Black) LWH-TS-DC-MB', 6, 518.00),
(100, 86, 'PRD0000080', 'MIDRA 21.6V Vacuum Cleaner (Handheld) Wet & Dry MVC-X8', 2, 1099.00),
(101, 87, 'PRD0000004', 'ELECTRIX 2000W Vacuum Cleaner Bagless EC41-2DB', 1, 469.00),
(102, 88, 'PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 1, 1199.00),
(103, 89, 'PRD0000010', 'TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 20, 2399.00),
(104, 90, 'PRD0000006', 'HAIRE 12.0KG Front Load Washer Inverter HW120-BP14959S8', 16, 2299.00),
(105, 91, 'PRD0000026', 'ELECTRIX 11.0KG/7.0KG Washer Dryer ELE-EWW-1143R7SC', 16, 4289.00);

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Stripe',
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`id`, `order_id`, `amount`, `payment_method`, `payment_date`) VALUES
(15, 15, 6187.00, 'Link', '2025-12-10 23:05:25'),
(16, 16, 518.00, 'Link', '2025-12-10 23:14:39'),
(17, 17, 65.00, 'Link', '2025-12-11 10:35:11'),
(18, 18, 1199.00, 'Link', '2025-12-11 11:41:50'),
(19, 19, 2399.00, 'Link', '2025-12-11 12:34:13'),
(20, 20, 44363.00, 'Alipay', '2025-12-14 11:28:50'),
(21, 21, 89.00, 'Link', '2025-12-14 16:45:54'),
(22, 22, 4598.00, 'Alipay', '2025-12-14 20:16:44'),
(23, 23, 2299.00, 'Link', '2025-12-14 20:25:13'),
(24, 24, 4598.00, 'Link', '2025-12-14 20:25:59'),
(25, 25, 1199.00, 'Alipay', '2025-12-15 02:20:27'),
(26, 26, 89.00, 'Alipay', '2025-12-15 02:23:41'),
(27, 27, 1170.00, 'Alipay', '2025-12-15 06:34:45'),
(28, 28, 3551.00, 'Alipay', '2025-12-15 09:26:05'),
(29, 30, 469.00, 'Alipay', '2025-12-15 09:58:17'),
(30, 31, 469.00, 'Alipay', '2025-12-15 10:02:06'),
(31, 32, 1199.00, 'Alipay', '2025-12-15 10:35:39'),
(32, 33, 1187.00, 'Alipay', '2025-12-15 10:48:52'),
(33, 34, 24069.00, 'Alipay', '2025-12-15 23:19:17'),
(34, 35, 2885.00, 'Alipay', '2025-12-16 08:35:08'),
(45, 46, 4697.00, 'Alipay', '2025-12-16 13:04:43'),
(46, 47, 339.00, 'Credit / Debit Card', '2025-12-16 13:11:54'),
(47, 48, 27673.00, 'Alipay', '2025-12-16 14:55:12'),
(50, 51, 469.00, 'Link', '2025-12-18 00:48:37'),
(51, 52, 1554.00, 'Link', '2025-12-18 03:07:47'),
(52, 53, 2399.00, 'Link', '2025-12-18 03:12:04'),
(53, 54, 4598.00, 'Link', '2025-12-18 04:23:53'),
(54, 55, 89.00, 'Link', '2025-12-18 04:48:10'),
(55, 56, 2799.00, 'Link', '2025-12-18 04:51:29'),
(56, 57, 1418.00, 'Link', '2025-12-18 04:59:11'),
(57, 58, 1158.00, 'Link', '2025-12-18 05:09:11'),
(58, 59, 1000.00, 'Link', '2025-12-18 13:27:57'),
(59, 60, 209.00, 'Link', '2025-12-18 13:43:35'),
(60, 61, 1559.00, 'Link', '2025-12-18 13:49:26'),
(61, 62, 89.00, 'Link', '2025-12-18 14:04:47'),
(62, 63, 279.00, 'Link', '2025-12-18 14:15:31'),
(63, 64, 2399.00, 'Link', '2025-12-18 14:17:42'),
(64, 65, 2399.00, 'Link', '2025-12-18 14:35:04'),
(65, 66, 2999.00, 'Link', '2025-12-18 14:35:53'),
(66, 67, 15.00, 'Link', '2025-12-18 14:50:18'),
(67, 68, 469.00, 'Alipay', '2025-12-18 22:16:39'),
(68, 69, 77.00, 'Alipay', '2025-12-19 00:29:00'),
(69, 70, 1504.00, 'Alipay', '2025-12-19 02:01:59'),
(70, 71, 95.00, 'Alipay', '2025-12-19 02:04:10'),
(71, 72, 89.00, 'Alipay', '2025-12-19 03:47:16'),
(72, 73, 1199.00, 'Alipay', '2025-12-19 16:13:52'),
(73, 74, 1199.00, 'Alipay', '2025-12-20 06:05:13'),
(74, 75, 4289.00, 'Link', '2025-12-20 06:10:24'),
(75, 76, 89.00, 'Link', '2025-12-20 06:13:02'),
(76, 77, 2399.00, 'Link', '2025-12-20 08:46:20'),
(77, 78, 1199.00, 'Link', '2025-12-20 10:08:46'),
(78, 79, 1199.00, 'Link', '2025-12-20 16:31:23'),
(79, 80, 409.00, 'Link', '2025-12-21 03:32:10'),
(80, 81, 89.00, 'Link', '2025-12-21 03:43:46'),
(81, 82, 1599.00, 'Alipay', '2025-12-21 03:45:16'),
(82, 83, 267.00, 'Alipay', '2025-12-21 06:38:14'),
(83, 84, 63.20, 'Link', '2025-12-21 11:55:50'),
(84, 85, 3419.00, 'Link', '2025-12-21 12:02:58'),
(85, 86, 2198.00, 'Link', '2025-12-21 12:12:15'),
(86, 87, 363.00, 'GrabPay', '2025-12-21 12:17:12'),
(87, 88, 1199.00, 'Link', '2025-12-21 12:37:59'),
(88, 89, 47970.00, 'Alipay', '2025-12-21 13:14:37'),
(89, 90, 36303.00, 'Alipay', '2025-12-21 13:15:32'),
(90, 91, 68261.00, 'Link', '2025-12-21 13:16:54');

-- --------------------------------------------------------

--
-- Table structure for table `point_history`
--

CREATE TABLE `point_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `points` int(11) NOT NULL,
  `type` enum('earned','used','refund','deduction') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `point_history`
--

INSERT INTO `point_history` (`id`, `user_id`, `order_id`, `points`, `type`, `created_at`) VALUES
(1, 29, 35, 100, 'used', '2025-12-16 08:35:08'),
(2, 29, 35, 2885, 'earned', '2025-12-16 08:35:08'),
(19, 62, NULL, 100, 'earned', '2025-12-16 13:05:50'),
(20, 62, 47, 339, 'earned', '2025-12-16 13:11:54'),
(21, 62, 48, 400, 'used', '2025-12-16 14:55:12'),
(22, 62, 48, 27673, 'earned', '2025-12-16 14:55:12'),
(27, 30, 51, 469, 'earned', '2025-12-18 00:48:37'),
(28, 30, 52, 1554, 'earned', '2025-12-18 03:07:47'),
(29, 30, 52, 1554, 'deduction', '2025-12-18 03:08:13'),
(30, 30, 53, 2399, 'earned', '2025-12-18 03:12:04'),
(70, 30, 53, 2399, 'deduction', '2025-12-18 04:11:29'),
(71, 30, 54, 4598, 'earned', '2025-12-18 04:23:53'),
(72, 30, 54, 4598, 'deduction', '2025-12-18 04:24:01'),
(74, 30, 55, 89, 'earned', '2025-12-18 04:48:10'),
(75, 30, 56, 2799, 'earned', '2025-12-18 04:51:29'),
(76, 30, 57, 1418, 'earned', '2025-12-18 04:59:11'),
(77, 30, 58, 1158, 'earned', '2025-12-18 05:09:11'),
(78, 30, 59, 1000, 'earned', '2025-12-18 13:27:57'),
(79, 30, 60, 209, 'earned', '2025-12-18 13:43:35'),
(80, 30, 61, 1559, 'earned', '2025-12-18 13:49:26'),
(81, 30, 62, 89, 'earned', '2025-12-18 14:04:47'),
(82, 30, 63, 279, 'earned', '2025-12-18 14:15:31'),
(83, 30, 64, 2399, 'earned', '2025-12-18 14:17:42'),
(84, 30, 64, 2399, 'deduction', '2025-12-18 14:17:50'),
(85, 30, 65, 2399, 'earned', '2025-12-18 14:35:04'),
(86, 30, 66, 2999, 'earned', '2025-12-18 14:35:53'),
(87, 30, 66, 2999, 'deduction', '2025-12-18 14:36:01'),
(88, 30, 67, 15, 'earned', '2025-12-18 14:50:18'),
(89, 30, 67, 15, 'deduction', '2025-12-18 14:50:26'),
(90, 72, NULL, 100, 'earned', '2025-12-18 15:40:51'),
(91, 64, NULL, 100, 'earned', '2025-12-18 21:30:42'),
(92, 64, 68, 469, 'earned', '2025-12-18 22:16:39'),
(93, 44, 69, 1200, 'used', '2025-12-19 00:29:00'),
(94, 44, 69, 77, 'earned', '2025-12-19 00:29:00'),
(95, 44, 70, 1504, 'earned', '2025-12-19 02:01:59'),
(96, 44, 71, 95, 'earned', '2025-12-19 02:04:10'),
(97, 73, NULL, 100, 'earned', '2025-12-20 08:45:49'),
(98, 73, 77, 2399, 'earned', '2025-12-20 08:46:20'),
(99, 25, 84, 1580, 'used', '2025-12-21 11:55:50'),
(100, 25, 84, 63, 'earned', '2025-12-21 11:55:50'),
(101, 25, 84, 1580, 'refund', '2025-12-21 11:57:16'),
(102, 25, 84, 63, 'deduction', '2025-12-21 11:57:16'),
(103, 25, 85, 28600, 'used', '2025-12-21 12:02:58'),
(104, 25, 85, 3419, 'earned', '2025-12-21 12:02:58'),
(105, 25, 86, 2198, 'earned', '2025-12-21 12:12:15'),
(106, 25, 87, 5600, 'used', '2025-12-21 12:17:12'),
(107, 25, 87, 363, 'earned', '2025-12-21 12:17:12'),
(108, 80, NULL, 100, 'earned', '2025-12-21 12:46:51'),
(109, 28, 89, 47970, 'earned', '2025-12-21 13:14:37'),
(110, 28, 90, 48100, 'used', '2025-12-21 13:15:32'),
(111, 28, 90, 36303, 'earned', '2025-12-21 13:15:32'),
(112, 28, 91, 36300, 'used', '2025-12-21 13:16:54'),
(113, 28, 91, 68261, 'earned', '2025-12-21 13:16:54'),
(114, 81, NULL, 100, 'earned', '2025-12-21 13:33:31');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `id` char(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(8,2) NOT NULL,
  `stock` int(100) NOT NULL DEFAULT 50,
  `type_id` char(10) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `category_id` char(10) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`id`, `name`, `description`, `price`, `stock`, `type_id`, `image_path`, `category_id`, `created_at`) VALUES
('PRD0000001', 'ALBA 10.5KG Top Load Washer (Starry Grey) ELB-EWT-R1053(GR)', 'Experience powerful cleaning with this 10.5kg top load washer featuring a stylish Starry Grey finish and user-friendly controls for effortless laundry days.', 1199.00, 9, 'TYP0000013', 'assets/images/c9d4decd8b0f4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000002', 'PASONIC 1550W Steam Iron Green NI-M250TGSK', 'Keep your clothes crisp and wrinkle-free with this 1550W steam iron. Features a durable soleplate and adjustable steam settings in a vibrant green design.', 89.00, 21, 'TYP0000002', 'assets/images/ea166065a8614.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000003', 'RUBINA Water Heater DC Pump White RWH-FS391D-WMW', 'Enjoy a relaxing shower with the RUBINA instant water heater. Equipped with a silent DC pump for consistent water pressure and energy efficiency in a sleek white casing.', 469.00, 18, 'TYP0000006', 'assets/images/c68f393c94e34.png', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000004', 'ELECTRIX 2000W Vacuum Cleaner Bagless EC41-2DB', 'A high-performance 2000W bagless vacuum cleaner designed for deep cleaning. Features a large dust container and HEPA filtration for a healthier home environment.', 469.00, 27, 'TYP0000009', 'assets/images/fc8d055a95824.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000005', 'PILIPS 25.2V Vacuum Cleaner (Handheld) (Wet & Dry) XC-7055', 'The ultimate cleaning companion. This 25.2V cordless handheld vacuum handles both wet spills and dry dust with ease, offering powerful suction and versatility.', 1599.00, 10, 'TYP0000008', 'assets/images/e00521f199684.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000006', 'HAIRE 12.0KG Front Load Washer Inverter HW120-BP14959S8', 'Handle large family loads easily with this 12kg front load washer. Powered by an inverter motor for quiet, energy-efficient operation and superior fabric care.', 2299.00, 27, 'TYP0000011', 'assets/images/5287be85590d4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000007', 'HAIRE 15.0KG Front Load Washer Inverter HW150-BP14986ES8', 'A heavy-duty 15kg washer designed for bulk washing. Features advanced inverter technology and multiple wash programs to suit all fabric types.', 2999.00, 32, 'TYP0000011', 'assets/images/d685938c87d34.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000008', 'LIVNOX Water Heater (DC Pump/Matt Black) LWH-TS-DC-MB', 'Elevate your bathroom aesthetics with this Matt Black water heater. Features a powerful DC pump for excellent water flow and built-in safety protection.', 518.00, 3, 'TYP0000006', 'assets/images/48d330e2cc174.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000009', 'PILIPS 1000W Dry Iron HD1172', 'A classic, reliable dry iron with 1000W power. The non-stick soleplate glides smoothly over fabrics, making ironing quick and simple.', 89.00, 61, 'TYP0000001', 'assets/images/e08214d62e8f4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000010', 'TOSHIRA 10.5KG Front Load Washer TW-T21BU115UWM(MG)', 'Advanced 10.5kg front load washer featuring GreatWaves technology for thorough cleaning and color protection, powered by a durable inverter motor.', 2399.00, 68, 'TYP0000011', 'assets/images/e0ed775bcc0e4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000011', 'TOSHIRA 10.0KG Semi Auto Washer VH-J110MM', 'Robust 10kg semi-auto washer with separate wash and spin tubs. Ideal for flexible laundry management and durable performance.', 799.00, 11, 'TYP0000012', 'assets/images/6e5cb22445e24.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000012', 'MIDRA 450W Vacuum Cleaner (Handheld) MVC-16P-BG', 'Compact and lightweight 450W handheld vacuum. Perfect for quick clean-ups, furniture, and hard-to-reach areas with its versatile nozzle attachments.', 169.00, 41, 'TYP0000008', 'assets/images/a8dfdefe6d864.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000013', 'PASONIC 1200W Dry Iron PI-500', 'Heavy-weight dry iron with 1200W power. Provides excellent pressure for removing stubborn creases and features a thermal safety fuse.', 95.00, 2, 'TYP0000001', 'assets/images/c795358875eb4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000014', 'PASONIC 1700W Vacuum Cleaner(Tank Black) MC-YL631', 'Industrial-strength 1700W tank vacuum cleaner. Designed for large areas with a huge dust capacity and durable body construction.', 409.00, 8, 'TYP0000009', 'assets/images/c419ee0172d24.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000015', 'MIDRA 1800W Vacuum Cleaner (Bagless Black Gold) MVC-V18K-BG', 'Stylish Black Gold bagless vacuum with 1800W motor. Features cyclonic technology for sustained suction power and easy dust disposal.', 239.00, 19, 'TYP0000009', 'assets/images/c53ea21e95ab4.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000016', 'ELECTRIX Dry Iron EDI-1004', 'Simple and efficient dry iron. Features a stainless steel soleplate and precision temperature control for various fabric types.', 75.00, 13, 'TYP0000001', 'assets/images/a9f1cc288f894.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000017', 'FABOR Rain Shower Water Heater (DC Pump/Black)', 'Luxury rain shower experience with a silent DC pump. The sleek black design adds a modern touch to any bathroom while ensuring stable temperature.', 599.00, 40, 'TYP0000007', 'assets/images/74b2d3520f194.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000018', 'PASONIC 1200W Vacuum Cleaner PVC-211', 'Reliable canister vacuum cleaner with 1200W power. Compact design with automatic cord rewind, suitable for everyday home cleaning.', 339.00, 13, 'TYP0000009', 'assets/images/39241376d1a34.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000019', 'PILIPS PerfectCare Steam Generator GC-7846', 'Iron faster with 2x more steam. OptimalTEMP technology requires no temperature settings, ensuring no burns on any ironable fabric.', 579.00, 39, 'TYP0000003', 'assets/images/3bc49a03ca0e4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000020', 'PILIPS PerfectCare Steam Generator PSG-8030', 'Smart steam generator with automatic steam release. Ultra-light iron and powerful steam output make tackling huge ironing piles effortless.', 1669.00, 11, 'TYP0000003', 'assets/images/e429d5b58e664.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000021', 'TEVAL Steam Generator SV4111', 'High-pressure steam generator designed for speed. Compact design with a large water tank for uninterrupted ironing sessions.', 279.00, 19, 'TYP0000003', 'assets/images/dc915301f3c74.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000022', 'TOSHIRA 9.5KG Front Load Washer TW-T21BU105UWM(M', 'Efficient 9.5kg front loader with Ultra Fine Bubble technology to penetrate fabric fibers, ensuring deep cleaning even in cold water.', 2099.00, 23, 'TYP0000011', 'assets/images/445763dfaebd4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000023', 'CENTRO Outlet Washer Hose (2m) OUTLETHOSE-2M', 'Durable 2-meter universal outlet hose for washing machines. Flexible and leak-resistant design ensures safe water drainage.', 15.00, 21, 'TYP0000001', 'assets/images/96f9d04a94224.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000024', 'TEVAL Garment Steamer QT15', 'All-in-one garment care solution. High-pressure steamer with an integrated smart board for vertical or horizontal ironing.', 969.00, 9, 'TYP0000004', 'assets/images/c372ea46a8a84.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000025', 'ELECTRIX 11.0KG Front Load Washer Inverter ELE-EWF-1143R7SC', 'Premium 11kg washing machine with EcoInverter motor. Features hygienic steam cycle to remove allergens and preserve fabric texture.', 4079.00, 243, 'TYP0000011', 'assets/images/f6d54a45a60e4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000026', 'ELECTRIX 11.0KG/7.0KG Washer Dryer ELE-EWW-1143R7SC', 'Ultimate convenience with this 2-in-1 washer dryer. Wash 11kg and dry 7kg in one go using SensorWash technology for optimal results.', 4289.00, 50, 'TYP0000015', 'assets/images/da847551162e4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000027', 'HAIRE 10.0KG Dryer Heat Pump HD100-A2939S', 'Energy-saving 10kg Heat Pump dryer. Gentle drying at lower temperatures protects clothes from shrinking and damage while saving electricity.', 2639.00, 54, 'TYP0000014', 'assets/images/a5051abbfd134.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000028', 'TOSHIRA 12.5KG/8.0KG Washer Dryer TWD-BM135GF4M(SK)', 'Massive capacity combo featuring 12.5kg wash and 8kg dry. Real Inverter motor provides quiet, stable, and energy-efficient performance.', 3699.00, 92, 'TYP0000015', 'assets/images/e943217c55744.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000029', 'ELECTRIX 1500W Vacuum Cleaner Bagless Z1230', 'Compact 1500W bagless vacuum. Easy to empty dust container and wash filters make maintenance a breeze for daily cleaning.', 279.00, 17, 'TYP0000009', 'assets/images/8b42cac46c4a4.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000030', 'TOSHIRA 10.5KG/7.0KG Washer Dryer TWD-T25BZU115MWM', 'Smart washer-dryer combo with IoT capabilities. Control your laundry remotely via app and enjoy the SenseDose detergent system.', 3799.00, 86, 'TYP0000015', 'assets/images/9b7d77cf81c54.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000031', 'ELECTRIX Garment Steamer with Board E5GS1-44MN', 'Professional garment steamer with an integrated ironing board. fast heat-up time and powerful steam output refresh fabrics instantly.', 479.00, 73, 'TYP0000004', 'assets/images/d20eac5ebf164.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000032', 'ELECTRIX 1600W Vacuum Cleaner Bagless Z1231', 'Enhanced 1600W bagless vacuum with cyclonic action. Comes with multiple accessories to clean floors, upholstery, and crevices effectively.', 359.00, 26, 'TYP0000009', 'assets/images/21025ddc18794.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000033', 'PASONIC Non-Stick 1000W Dry Iron (1.6kg) NI-415EWT', 'Heavyweight 1.6kg dry iron for effortless pressing. The polished soleplate ensures smooth gliding while the weight helps flatten tough creases.', 89.00, 23, 'TYP0000001', 'assets/images/467e1098356c4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000034', 'ELECTRIX 2500W Steam Iron E6SI3-62MN', 'Powerful 2500W steam iron for rapid heating. Features anti-calc system and vertical steam capability for hanging garments.', 209.00, 42, 'TYP0000002', 'assets/images/6a2b1dc2127f4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000035', 'MIDRA 8.0KG Dryer Condenser MD200C80W', 'Convenient 8kg condenser dryer that requires no external venting. Features sensor drying to prevent over-drying and save energy.', 1499.00, 234, 'TYP0000014', 'assets/images/482923175eab4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000036', 'ELECTRIX 1800W Vacuum Cleaner Bagless EC31-2BB', 'Efficient 1800W bagless vacuum with 4-step filtration system. effectively separates dust from air for deeper cleaning performance.', 389.00, 37, 'TYP0000009', 'assets/images/d4b1d27fe12e4.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000037', 'PILIPS Garment Steamer STE-1010', 'Compact upright garment steamer for quick touch-ups. Safe for use on delicate fabrics like silk and cashmere.', 229.00, 34, 'TYP0000004', 'assets/images/46225c720aa14.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000038', 'HISENSA 14.0KG Top Load Washer HIS-WT-JA1413UB', 'Large 14kg top load washer with bubble clean technology. The soft-close glass lid adds safety and premium style to your laundry room.', 1299.00, 88, 'TYP0000013', 'assets/images/aa5cf7e7c4bb4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000039', 'SHURP Rain Shower Water Heater with DC Pump WHP-315RN', 'Experience a spa-like rain shower with this SHURP heater. High-efficiency DC pump ensures strong water flow even with low pressure supply.', 759.00, 60, 'TYP0000007', 'assets/images/7a3a82e70c1c4.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000040', 'ALBA Steam Generator ESG-N2258C(PP)', 'Efficient steam generator iron delivering continuous high steam pressure. significantly reduces ironing time for large batches of clothes.', 329.00, 42, 'TYP0000003', 'assets/images/a11476978a274.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000041', 'PASONIC Water Heater (DC Pump) Crystal White DH-3UP1MW', 'Sleek Crystal White water heater with quiet DC pump. Features Ag+ antibacterial shower head for a cleaner, healthier shower experience.', 659.00, 12, 'TYP0000006', 'assets/images/516639a2986f4.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000042', 'SHURP 10.0KG Dryer Heat Pump SHA-KDHT-10JPG', 'Premium 10kg Heat Pump dryer with Plasmacluster ion technology to remove odors and bacteria during the drying process.', 3499.00, 334, 'TYP0000014', 'assets/images/f0b7311ca67a4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000043', 'ELECTRIX 10.0KG Front Load Washer ELE-EWF-1043R7SC', 'Reliable 10kg front washer with UltraMix technology. Dissolves detergent fully before it enters the drum for deeper cleaning at lower temperatures.', 3499.00, 53, 'TYP0000011', 'assets/images/0f16e36e45a34.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000044', 'ELECTRIX 1600W Steam Iron Non-Stick ESI-4007', 'Entry-level 1600W steam iron with non-stick soleplate. Integrated spray function helps smooth out tough creases easily.', 99.00, 7, 'TYP0000002', 'assets/images/24cbc5322e7d4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000045', 'MIDRA 9.0KG Dryer Heat Pump MD200H90W', 'Energy-efficient 9kg Heat Pump dryer. Keeps clothes looking new longer by drying at lower, gentler temperatures compared to standard dryers.', 2399.00, 99, 'TYP0000014', 'assets/images/0a95d2644b194.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000046', 'TOSHIRA 7.0KG Dryer Vented TD-H80SEM(SK)', 'Classic 7kg vented dryer. Simple operation with SenseDry technology to stop the cycle automatically when clothes are dry.', 1079.00, 21, 'TYP0000014', 'assets/images/d43026a35ca04.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000047', 'SHURP Water Heater (Without Pump) WHN115B', 'Affordable instant water heater. Built with high-quality safety standards and simple temperature control knob for ease of use.', 279.00, 67, 'TYP0000005', 'assets/images/b595327122914.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000048', 'MIDRA 7.5KG Front Load Washer MF100W75', 'Space-saving 7.5kg front load washer. Features 15 minute quick wash cycle for lightly soiled loads and busy schedules.', 959.00, 77, 'TYP0000011', 'assets/images/d2acde0347a04.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000049', 'TOSHIRA 7.5KG Semi Auto Washer VH-H85MM', 'Durable 7.5kg twin tub washer. Rust-free body and powerful pulsator ensure long-lasting washing performance.', 579.00, 43, 'TYP0000012', 'assets/images/8aeba86eaf534.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000050', 'PASONIC 1000W Dry Iron (Light Pink) NI-317W', 'Lightweight 1000W dry iron in a charming Light Pink finish. Easy to maneuver with a button groove for ironing around buttons and seams.', 59.00, 45, 'TYP0000001', 'assets/images/d518b61dba2b4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000051', 'PILIPS Garment Steamer (Handheld) STH-3010', 'Portable handheld steamer, ideal for travel. Compact and foldable design delivers quick steam to de-wrinkle clothes anywhere.', 189.00, 61, 'TYP0000004', 'assets/images/a40569c6e7624.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000052', 'ALBA 12.5KG Top Load Washer (Starry Grey) ELB-EWT-R1253(GR)', 'Spacious 12.5kg top loader for larger households. Features advanced soaking function and durable glass lid in a modern Starry Grey finish.', 1399.00, 56, 'TYP0000013', 'assets/images/d5c7359f4e364.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000053', 'PASONIC 1000W Non-Stick Dry Iron (Blue) NI-317TASK', 'Reliable 1000W iron with non-stick coating. The swivel cord allows for tangle-free ironing, making the chore smoother and faster.', 65.00, 52, 'TYP0000001', 'assets/images/4289ee4007904.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000054', 'PASONIC 1430W Dry Iron PI-8502', 'High-power 1430W dry iron. Heats up quickly and maintains stable temperature for crisp, professional ironing results.', 59.00, 34, 'TYP0000001', 'assets/images/38ed2bc7f2f34.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000055', 'FABOR 600W Vacuum Cleaner (Handheld) FVC-D-CYCLONE600', 'Versatile 2-in-1 stick and handheld vacuum. 600W cyclone power effectively cleans floors, carpets, and upholstery.', 199.00, 33, 'TYP0000008', 'assets/images/ccbce002e0694.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000056', 'PASONIC 2400W Steam Iron NI-S630VSK', 'Advanced 2400W steam iron with curved soleplate. Designed to glide smoothly in any direction, reducing ironing time and effort.', 169.00, 33, 'TYP0000002', 'assets/images/e59b4b6999e24.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000057', 'ALBA 2400W Steam Iron ESI-H2223C(VL)', 'Powerful 2400W iron with ceramic soleplate. Delivers strong steam bursts to tackle deep creases in heavy fabrics like denim and linen.', 99.00, 5, 'TYP0000002', 'assets/images/cdccca47f1a64.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000058', 'ALBA 1300W Dry Iron Purple', 'Stylish purple dry iron with 1300W power. Lightweight design and easy-gliding soleplate make it perfect for daily ironing tasks.', 49.00, 12, 'TYP0000001', 'assets/images/8dedebb6c6474.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000059', 'PASONIC Water Heater (Without Pump) DH-3VS1MW', 'Economical water heater with 9 safety features. Simple, elegant design provides a reliable hot shower experience without a pump.', 259.00, 33, 'TYP0000005', 'assets/images/8697b8acf12f4.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000060', 'ELECTRIX 2400W Steam Iron E6SI3-61NW', 'High-performance 2400W steam iron. Features flushable anti-calc system and hot soleplate indicator for safety and longevity.', 139.00, 32, 'TYP0000002', 'assets/images/f971ee5338024.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000061', 'MIDRA 9.0KG Semi Auto Washer MT100W90', 'Practical 9.0kg twin tub washer. High-speed spin dryer removes more water, reducing drying time on the line.', 529.00, 12, 'TYP0000012', 'assets/images/2d1294edb0c84.png', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000062', 'DECA Rain Shower Water Heater (DC Pump/Magnesium) MIIZU90DC/RS-MG', 'Stylish Magnesium-colored water heater with rain shower. Powerful DC pump ensures an invigorating shower even with low water pressure.', 739.00, 32, 'TYP0000007', 'assets/images/6d631f2e5bb84.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000063', 'RUBINA Water Heater Without Pump White RWH-FS390N-MAW', 'Minimalist white water heater. Features extra-safe electronic ELCB and anti-scald protection for peace of mind.', 259.00, 43, 'TYP0000005', 'assets/images/902191cc744a4.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000064', 'ALBA Garment Steamer with Board EGSI-R1864B(BL)', 'Stand garment steamer with tiltable ironing board. Offers dual usage for vertical steaming or horizontal ironing for sharp creases.', 399.00, 87, 'TYP0000004', 'assets/images/ada8692c3c9e4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000065', 'SHURP 10.5KG/7.0KG Washer Dryer Inverter ESDK-1054PMS', 'Intelligent 10.5kg washer dryer combo. J-Tech Inverter technology minimizes energy consumption and noise for a quieter home.', 3149.00, 51, 'TYP0000015', 'assets/images/dbc57a6a5d294.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000066', 'ALBA 2180W Steam Iron ESI-N1852(PP)', 'Efficient 2180W steam iron with self-cleaning function. Ceramic coated soleplate prevents sticking and ensures smooth ironing.', 69.00, 54, 'TYP0000002', 'assets/images/d190df9d50db4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000067', 'RUBINA Water Heater DC Pump Black RWH-SSE891D-BCB', 'Modern black water heater with silent DC pump technology. Provides consistent hot water flow and features splash-proof protection.', 499.00, 37, 'TYP0000006', 'assets/images/66b786d86f394.jpg', 'CAT0000002', '2025-12-01 08:49:38'),
('PRD0000068', 'MIDRA 7.0KG Semi Auto Washer MT100W70', 'Compact 7.0kg semi-auto washer. Air dry function in the spin tub helps to dry clothes faster and prevent mold growth.', 499.00, 26, 'TYP0000012', 'assets/images/d9794b93d0474.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000069', 'PILIPS PerfectCare Steam Generator PSG-6024', 'Powerful steam generator that is guaranteed not to burn. Lightweight iron and large detachable water tank for easy refilling.', 899.00, 21, 'TYP0000003', 'assets/images/181fac83fab94.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000070', 'KHAND 1600W Vacuum Cleaner Wet & Dry VC-3666', 'Robust 1600W wet and dry vacuum. Blower function and large capacity tank make it perfect for heavy-duty garage or patio cleaning.', 339.00, 10, 'TYP0000010', 'assets/images/aed68febebcf4.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000071', 'PILIPS Garment Steamer STE-3170', 'Everyday garment steamer with tilting StyleBoard. Choose your preferred steam setting for optimal results on different fabric types.', 709.00, 43, 'TYP0000004', 'assets/images/5ece35dfac0e4.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000072', 'TOSHIRA 9.5KG Front Load Washer Inverter TW-T25BZU105MWM(MG)', 'Smart 9.5kg front load washer. Connect via TSmartLife app to control cycles and monitor energy usage from your smartphone.', 2799.00, 44, 'TYP0000011', 'assets/images/2fd5a56851104.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000073', 'ELECTRIX 18V Vacuum Cleaner (Handheld) WQ61-10GG', 'Cordless 18V stick vacuum with self-standing design. Grab & Go function allows quick transition from charging to cleaning.', 719.00, 22, 'TYP0000008', 'assets/images/b082b7b8dc794.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000074', 'HAIRE 10.0/6.0KG Washer Dryer Inverter HWD100-BP14959S8', 'Space-saving 10kg/6kg washer dryer with Super Drum. Provides extra space for clothes to tumble, reducing wrinkles and washing time.', 2599.00, 37, 'TYP0000015', 'assets/images/e24b2324de2e4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000075', 'SHURP 7.0KG Front Load Washer Inverter SHA-ESFX-7APG', 'Compact 7kg front washer with sleek design. Inverter technology reduces vibration and noise, ideal for apartment living.', 1199.00, 54, 'TYP0000011', 'assets/images/1b38c28694c14.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000076', 'HAIRE 15.0KG Top Load Washer HWM150-316S6', 'High-capacity 15kg top loader with Pillow Drum design. Cares for delicate fabrics while delivering a powerful deep clean.', 1399.00, 74, 'TYP0000013', 'assets/images/65498d4ecfac4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000077', 'SHURP 15.0KG Top Load Washer ESX156', 'Massive 15kg top load washer for big families. Intelligent waterfall system improves washing efficiency and detergent solubility.', 1729.00, 97, 'TYP0000013', 'assets/images/17a92f29b2484.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000078', 'PASONIC Garment Steamer (Handheld) NI-GHF025WSK', 'Ultra-compact handheld steamer. 2-way ironing capability allows you to steam clothes vertically or iron them horizontally on a flat surface.', 269.00, 0, 'TYP0000004', 'assets/images/1a30ac81c3d54.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000079', 'PASONIC 2200W Steam Iron NI-S430GSK', 'Powerful 2200W steam iron with U-Shape steam circulating soleplate. Distributes steam evenly for smoother and faster ironing.', 119.00, 0, 'TYP0000002', 'assets/images/6e5f2238be894.jpg', 'CAT0000001', '2025-12-01 08:49:38'),
('PRD0000080', 'MIDRA 21.6V Vacuum Cleaner (Handheld) Wet & Dry MVC-X8', 'Versatile wet and dry handheld vacuum. 21.6V battery provides strong suction to clean up spills and dust in one go.', 1099.00, 36, 'TYP0000008', 'assets/images/424af4e19e1d4.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000081', 'ELECTRIX 8.0KG Dryer Vented ELE-EDV-804H3WC', 'Efficient 8kg vented dryer with reverse tumbling. Reduces tangling and wrinkling by alternating drum direction during the drying cycle.', 1559.00, 41, 'TYP0000014', 'assets/images/f0d6b13fe8bd4.jpg', 'CAT0000004', '2025-12-01 08:49:38'),
('PRD0000082', 'PASONIC 1600W Vacuum Cleaner Bagless Blue MC-CL601AV47', 'Vibrant blue bagless vacuum with 1600W motor. Mega Cyclone technology separates dust from air to maintain high suction power.', 319.00, 0, 'TYP0000009', 'assets/images/6c687e3c38234.jpg', 'CAT0000003', '2025-12-01 08:49:38'),
('PRD0000083', 'asd', '', 5.00, 1111, 'TYP0000004', 'images/products/69459e16f3f61.png', 'CAT0000001', '2025-12-19 18:48:55'),
('PRD0000084', 'asda', '', 11.00, 1, 'TYP0000008', 'image/blank.png', 'CAT0000003', '2025-12-19 21:12:32');

-- --------------------------------------------------------

--
-- Table structure for table `receipt`
--

CREATE TABLE `receipt` (
  `id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `receipt_number` varchar(100) NOT NULL,
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `receipt`
--

INSERT INTO `receipt` (`id`, `payment_id`, `receipt_number`, `issued_at`) VALUES
(15, 15, 'RCP-20251211-0015', '2025-12-10 23:05:25'),
(16, 16, 'RCP-20251211-0016', '2025-12-10 23:14:39'),
(17, 17, 'RCP-20251211-0017', '2025-12-11 10:35:11'),
(18, 18, 'RCP-20251211-0018', '2025-12-11 11:41:50'),
(19, 19, 'RCP-20251211-0019', '2025-12-11 12:34:13'),
(20, 20, 'RCP-20251214-0020', '2025-12-14 11:28:50'),
(21, 21, 'RCP-20251215-0021', '2025-12-14 16:45:54'),
(22, 22, 'RCP-20251215-0022', '2025-12-14 20:16:44'),
(23, 23, 'RCP-20251215-0023', '2025-12-14 20:25:13'),
(24, 24, 'RCP-20251215-0024', '2025-12-14 20:25:59'),
(25, 25, 'RCP-20251215-0025', '2025-12-15 02:20:27'),
(26, 26, 'RCP-20251215-0026', '2025-12-15 02:23:41'),
(27, 27, 'RCP-20251215-0027', '2025-12-15 06:34:45'),
(28, 28, 'RCP-20251215-0028', '2025-12-15 09:26:05'),
(29, 29, 'RCP-20251215-0029', '2025-12-15 09:58:17'),
(30, 30, 'RCP-20251215-0030', '2025-12-15 10:02:06'),
(31, 31, 'RCP-20251215-0031', '2025-12-15 10:35:39'),
(32, 32, 'RCP-20251215-0032', '2025-12-15 10:48:52'),
(33, 33, 'RCP-20251216-0033', '2025-12-15 23:19:17'),
(34, 34, 'RCP-20251216-0034', '2025-12-16 08:35:08'),
(45, 45, 'RCP-20251216-0045', '2025-12-16 13:04:43'),
(46, 46, 'RCP-20251216-0046', '2025-12-16 13:11:54'),
(47, 47, 'RCP-20251216-0047', '2025-12-16 14:55:12'),
(50, 50, 'RCP-20251218-0050', '2025-12-18 00:48:37'),
(51, 51, 'RCP-20251218-0051', '2025-12-18 03:07:47'),
(52, 52, 'RCP-20251218-0052', '2025-12-18 03:12:04'),
(53, 53, 'RCP-20251218-0053', '2025-12-18 04:23:53'),
(54, 54, 'RCP-20251218-0054', '2025-12-18 04:48:10'),
(55, 55, 'RCP-20251218-0055', '2025-12-18 04:51:29'),
(56, 56, 'RCP-20251218-0056', '2025-12-18 04:59:11'),
(57, 57, 'RCP-20251218-0057', '2025-12-18 05:09:11'),
(58, 58, 'RCP-20251218-0058', '2025-12-18 13:27:57'),
(59, 59, 'RCP-20251218-0059', '2025-12-18 13:43:35'),
(60, 60, 'RCP-20251218-0060', '2025-12-18 13:49:26'),
(61, 61, 'RCP-20251218-0061', '2025-12-18 14:04:47'),
(62, 62, 'RCP-20251218-0062', '2025-12-18 14:15:31'),
(63, 63, 'RCP-20251218-0063', '2025-12-18 14:17:42'),
(64, 64, 'RCP-20251218-0064', '2025-12-18 14:35:04'),
(65, 65, 'RCP-20251218-0065', '2025-12-18 14:35:53'),
(66, 66, 'RCP-20251218-0066', '2025-12-18 14:50:18'),
(67, 67, 'RCP-20251219-0067', '2025-12-18 22:16:39'),
(68, 68, 'RCP-20251219-0068', '2025-12-19 00:29:00'),
(69, 69, 'RCP-20251219-0069', '2025-12-19 02:01:59'),
(70, 70, 'RCP-20251219-0070', '2025-12-19 02:04:10'),
(71, 71, 'RCP-20251219-0071', '2025-12-19 03:47:16'),
(72, 72, 'RCP-20251220-0072', '2025-12-19 16:13:52'),
(73, 73, 'RCP-20251220-0073', '2025-12-20 06:05:13'),
(74, 74, 'RCP-20251220-0074', '2025-12-20 06:10:24'),
(75, 75, 'RCP-20251220-0075', '2025-12-20 06:13:02'),
(76, 76, 'RCP-20251220-0076', '2025-12-20 08:46:20'),
(77, 77, 'RCP-20251220-0077', '2025-12-20 10:08:46'),
(78, 78, 'RCP-20251221-0078', '2025-12-20 16:31:23'),
(79, 79, 'RCP-20251221-0079', '2025-12-21 03:32:10'),
(80, 80, 'RCP-20251221-0080', '2025-12-21 03:43:46'),
(81, 81, 'RCP-20251221-0081', '2025-12-21 03:45:16'),
(82, 82, 'RCP-20251221-0082', '2025-12-21 06:38:14'),
(83, 83, 'RCP-20251221-0083', '2025-12-21 11:55:50'),
(84, 84, 'RCP-20251221-0084', '2025-12-21 12:02:58'),
(85, 85, 'RCP-20251221-0085', '2025-12-21 12:12:15'),
(86, 86, 'RCP-20251221-0086', '2025-12-21 12:17:12'),
(87, 87, 'RCP-20251221-0087', '2025-12-21 12:37:59'),
(88, 88, 'RCP-20251221-0088', '2025-12-21 13:14:37'),
(89, 89, 'RCP-20251221-0089', '2025-12-21 13:15:32'),
(90, 90, 'RCP-20251221-0090', '2025-12-21 13:16:54');

-- --------------------------------------------------------

--
-- Table structure for table `review`
--

CREATE TABLE `review` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` char(10) NOT NULL,
  `rating` int(1) NOT NULL DEFAULT 5,
  `comment` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `review`
--

INSERT INTO `review` (`id`, `user_id`, `product_id`, `rating`, `comment`, `status`, `created_at`) VALUES
(1, 25, 'PRD0000082', 5, 'Hi, I am interested in PASONIC 1600W Vacuum Cleaner Bagless Blue MC-CL601AV47. I would like to know...', 'active', '2025-12-01 12:29:50'),
(2, 25, 'PRD0000079', 5, 'Hi, I am interested in PASONIC 2200W Steam Iron NI-S430GSK. I would like to know...', 'active', '2025-12-01 12:31:21'),
(3, 30, 'PRD0000082', 5, 'Hi, I am interested in PASONIC 1600W Vacuum Cleaner Bagless Blue MC-CL601AV47. I would like to know...\r\n\r\nchi hao jie jie M3==<', 'active', '2025-12-08 07:19:46'),
(4, 30, 'PRD0000006', 5, 'lol', 'archived', '2025-12-14 21:25:44'),
(5, 28, 'PRD0000001', 3, 'testing review', 'active', '2025-12-15 02:21:22'),
(6, 28, 'PRD0000002', 4, 'Good product', 'active', '2025-12-15 02:24:53'),
(7, 62, 'PRD0000070', 5, 'Good Good', 'active', '2025-12-16 13:16:35'),
(8, 62, 'PRD0000007', 1, 'not functioning :(((((((((', 'active', '2025-12-16 13:18:17'),
(9, 62, 'PRD0000080', 3, 'Overall ok', 'active', '2025-12-16 13:19:00'),
(10, 73, 'PRD0000001', 3, 'ass', 'active', '2025-12-20 08:17:46'),
(11, 79, 'PRD0000002', 4, 'test 123', 'active', '2025-12-21 06:41:17'),
(12, 25, 'PRD0000080', 3, 'hi', 'active', '2025-12-21 12:13:12'),
(13, 25, 'PRD0000003', 1, 'a', 'active', '2025-12-21 12:13:45'),
(14, 25, 'PRD0000009', 3, 'aaa', 'active', '2025-12-21 12:13:50'),
(15, 25, 'PRD0000008', 3, 'aaaa', 'active', '2025-12-21 12:13:52'),
(16, 25, 'PRD0000004', 5, 'Good product', 'active', '2025-12-21 12:18:36');

-- --------------------------------------------------------

--
-- Table structure for table `type`
--

CREATE TABLE `type` (
  `id` char(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category_id` char(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `type`
--

INSERT INTO `type` (`id`, `name`, `category_id`) VALUES
('TYP0000001', 'Dry ', 'CAT0000001'),
('TYP0000002', 'Steam ', 'CAT0000001'),
('TYP0000003', 'Steam Generator ', 'CAT0000001'),
('TYP0000004', 'Garment Stramer', 'CAT0000001'),
('TYP0000005', 'Non-Pump', 'CAT0000002'),
('TYP0000006', 'Pump', 'CAT0000002'),
('TYP0000007', 'Rain Shower', 'CAT0000002'),
('TYP0000008', 'Handheld', 'CAT0000003'),
('TYP0000009', 'Bagless', 'CAT0000003'),
('TYP0000010', 'Wet and Dry', 'CAT0000003'),
('TYP0000011', 'Front-load', 'CAT0000004'),
('TYP0000012', 'Semi-auto', 'CAT0000004'),
('TYP0000013', 'Top-load', 'CAT0000004'),
('TYP0000014', 'Tumble Dryer', 'CAT0000004'),
('TYP0000015', 'Washer Dryer', 'CAT0000004');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `usertype` varchar(50) NOT NULL DEFAULT 'user',
  `points` int(11) NOT NULL DEFAULT 0,
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `last_failed_attempt` bigint(20) DEFAULT NULL,
  `reset_token_hash` varchar(64) DEFAULT NULL,
  `reset_token_expires_at` datetime DEFAULT NULL,
  `avatar_path` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_top_admin` tinyint(1) DEFAULT 0,
  `is_deleted` tinyint(1) DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `username`, `email`, `password`, `usertype`, `points`, `failed_attempts`, `last_failed_attempt`, `reset_token_hash`, `reset_token_expires_at`, `avatar_path`, `bio`, `phone`, `gender`, `birthdate`, `address`, `created_at`, `is_top_admin`, `is_deleted`, `deleted_at`) VALUES
(13, 'Super Admin', 'admin@gmail.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'super_admin', 0, 0, 0, NULL, NULL, NULL, NULL, '010-0000000', NULL, NULL, '123 Sample Street, Kuala Lumpur', '2025-12-01 08:49:38', 1, 0, NULL),
(25, 'Demo Customer', 'user@gmail.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 15727, 0, NULL, NULL, NULL, 'uploads/avatars/avatar_25_1766318052.png', NULL, NULL, NULL, NULL, NULL, '2025-12-01 11:45:09', 0, 0, NULL),
(28, 'Demo User 2', 'test2@gmail.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, NULL, NULL, '010-0000000', 'Male', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-01 14:01:31', 0, 0, NULL),
(29, 'Demo User 29', 'demo_user_29@example.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, NULL, NULL, '010-0000000', 'Female', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-07 01:49:57', 0, 0, NULL),
(30, 'Demo User 3', 'test3@gmail.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 5148, 0, NULL, NULL, NULL, 'uploads/avatars/avatar_30_1765404945.jpeg', NULL, '010-0000000', 'Female', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-07 09:09:04', 0, 0, NULL),
(34, 'Demo User 34', 'demo_user_34@example.com', '772fb704781e37b7f5458ded24283d10ab2cae87', 'user', 0, 0, NULL, NULL, NULL, NULL, NULL, '010-0000000', '', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-13 16:57:24', 0, 0, NULL),
(35, 'Product Manager', 'product@gmail.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'product_admin', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-12-14 06:10:19', 0, 0, NULL),
(38, 'Demo User 38', 'demo_user_38@example.com', 'fb512c41d8cce8d36bd96c29c5d0a25636216b1c', 'user', 0, 1, 1765737887, NULL, NULL, NULL, NULL, '010-0000000', 'Male', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-14 10:30:37', 0, 0, NULL),
(44, 'Demo User 44', 'demo_user_44@example.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, 'uploads/avatars/avatar_44_1766111718.png', NULL, '010-0000000', 'Male', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-15 07:27:52', 0, 0, NULL),
(45, 'Demo User 45', 'demo_user_45@example.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2025-12-15 09:15:40', 0, 0, NULL),
(62, 'Demo User 62', 'demo_user_62@example.com', '4e1c11f014bb3153e84c4c8372b286f20035be25', 'user', 0, 0, NULL, NULL, NULL, 'uploads/avatars/avatar_62_1765890350.jpg', NULL, '010-0000000', 'Other', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-16 12:44:58', 0, 0, NULL),
(64, 'Demo User 64', 'demo_user_64@example.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, 'uploads/avatars/avatar_64_1766093442.jpg', NULL, '010-0000000', 'Male', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-16 23:17:54', 0, 0, NULL),
(72, 'Demo User 72', 'demo_user_72@example.com', 'fb512c41d8cce8d36bd96c29c5d0a25636216b1c', 'user', 0, 0, NULL, NULL, NULL, 'uploads/avatars/avatar_72_1766072812.jpeg', NULL, '010-0000000', 'Other', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-18 15:39:09', 0, 0, NULL),
(73, 'Demo User 73', 'demo_user_73@example.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, 'uploads/avatars/avatar_73_1766160480.png', NULL, '010-0000000', 'Male', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-19 02:42:39', 0, 0, NULL),
(78, 'Demo User 78', 'demo_user_78@example.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, 'uploads/avatars/avatar_78_1766221344.png', NULL, NULL, NULL, NULL, NULL, '2025-12-20 08:53:16', 0, 0, NULL),
(79, 'Demo User 1', 'test1@gmail.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '123 Sample Street, Kuala Lumpur', '2025-12-21 04:12:58', 0, 0, NULL),
(80, 'Demo User 80', 'demo_user_80@example.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, NULL, NULL, '010-0000000', 'Male', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-21 12:35:14', 0, 0, '2025-12-21 21:24:24'),
(81, 'Demo User 81', 'demo_user_81@example.com', 'ec5be4863692fb0480307d8ce081b15b632afbed', 'user', 0, 0, NULL, NULL, NULL, NULL, NULL, '010-0000000', 'Male', '2000-01-01', '123 Sample Street, Kuala Lumpur', '2025-12-21 13:33:02', 0, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_address`
--

CREATE TABLE `user_address` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `postcode` varchar(10) NOT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_address`
--

INSERT INTO `user_address` (`id`, `user_id`, `name`, `phone`, `address`, `city`, `state`, `postcode`, `is_default`, `created_at`) VALUES
(5, 30, 'Demo Recipient 5', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-10 16:24:30'),
(9, 34, 'Demo Recipient 9', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-13 17:06:07'),
(10, 38, 'Demo Recipient 10', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 0, '2025-12-14 10:31:28'),
(11, 38, 'Demo Recipient 11', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-14 15:12:55'),
(14, 28, 'Demo Recipient 14', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-15 02:23:02'),
(18, 45, 'Demo Recipient 18', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 0, '2025-12-15 09:23:45'),
(19, 25, 'Demo Recipient 19', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-15 09:25:12'),
(20, 44, 'Demo Recipient 20', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-15 10:25:18'),
(24, 62, 'Demo Recipient 24', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-16 12:47:03'),
(26, 64, 'Demo Recipient 26', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 0, '2025-12-17 00:10:45'),
(29, 30, 'Demo Recipient 29', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 0, '2025-12-18 02:17:23'),
(33, 72, 'Demo Recipient 33', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-18 15:40:51'),
(34, 73, 'Demo Recipient 34', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-19 02:43:51'),
(35, 78, 'Demo Recipient 35', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-20 10:08:23'),
(36, 79, 'Demo Recipient 36', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-21 04:17:16'),
(37, 80, 'Demo Recipient 37', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-21 12:37:21'),
(38, 81, 'Demo Recipient 38', '010-0000000', '123 Sample Street, Setapak', 'Kuala Lumpur', 'Kuala Lumpur', '53300', 1, '2025-12-21 13:33:31');

-- --------------------------------------------------------

--
-- Table structure for table `user_vouchers`
--

CREATE TABLE `user_vouchers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `voucher_id` char(10) NOT NULL,
  `status` enum('active','used','expired') NOT NULL DEFAULT 'active',
  `redeemed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_vouchers`
--

INSERT INTO `user_vouchers` (`id`, `user_id`, `voucher_id`, `status`, `redeemed_at`) VALUES
(4, 13, 'VOU002', 'active', '2025-12-10 06:19:44'),
(6, 13, 'VOU001', 'active', '2025-12-10 06:19:44'),
(7, 28, 'VOU002', 'active', '2025-12-10 06:19:44'),
(9, 28, 'VOU001', 'active', '2025-12-10 06:19:44'),
(10, 25, 'VOU002', 'active', '2025-12-10 06:19:44'),
(12, 25, 'VOU001', 'used', '2025-12-21 11:55:50'),
(13, 30, 'VOU002', 'active', '2025-12-10 06:19:44'),
(15, 30, 'VOU001', 'used', '2025-12-10 06:47:15'),
(19, 13, 'VOU002', 'active', '2025-12-10 06:20:06'),
(21, 13, 'VOU001', 'active', '2025-12-10 06:20:06'),
(22, 28, 'VOU002', 'active', '2025-12-10 06:20:06'),
(24, 28, 'VOU001', 'active', '2025-12-10 06:20:06'),
(25, 25, 'VOU002', 'active', '2025-12-10 06:20:06'),
(27, 25, 'VOU001', 'active', '2025-12-10 06:20:06'),
(28, 30, 'VOU002', 'active', '2025-12-10 06:20:06'),
(30, 30, 'VOU001', 'active', '2025-12-10 06:20:06'),
(54, 34, 'VOU002', 'active', '2025-12-14 22:21:29'),
(55, 35, 'VOU002', 'active', '2025-12-14 22:21:29'),
(57, 29, 'VOU002', 'active', '2025-12-14 22:21:29'),
(58, 38, 'VOU002', 'active', '2025-12-14 22:21:29'),
(59, 34, 'VOU001', 'active', '2025-12-14 22:21:37'),
(60, 35, 'VOU001', 'active', '2025-12-14 22:21:37'),
(62, 29, 'VOU001', 'active', '2025-12-14 22:21:37'),
(63, 38, 'VOU001', 'active', '2025-12-14 22:21:37'),
(74, 44, 'VOU001', 'active', '2025-12-17 22:05:54'),
(75, 44, 'VOU002', 'active', '2025-12-17 22:05:54'),
(77, 45, 'VOU001', 'active', '2025-12-17 22:05:54'),
(78, 45, 'VOU002', 'active', '2025-12-17 22:05:54'),
(80, 62, 'VOU001', 'active', '2025-12-17 22:05:54'),
(81, 62, 'VOU002', 'active', '2025-12-17 22:05:54'),
(83, 64, 'VOU001', 'active', '2025-12-17 22:05:54'),
(84, 64, 'VOU002', 'active', '2025-12-17 22:05:54'),
(348, 72, 'VOU001', 'active', '2025-12-18 15:39:09'),
(349, 72, 'VOU002', 'active', '2025-12-18 15:39:09'),
(351, 25, 'VOU004', 'used', '2025-12-21 12:17:12'),
(352, 28, 'VOU004', 'active', '2025-12-18 15:40:05'),
(353, 29, 'VOU004', 'active', '2025-12-18 15:40:05'),
(354, 30, 'VOU004', 'active', '2025-12-18 15:40:05'),
(355, 34, 'VOU004', 'active', '2025-12-18 15:40:05'),
(356, 44, 'VOU004', 'used', '2025-12-19 02:01:59'),
(357, 62, 'VOU004', 'active', '2025-12-18 15:40:05'),
(359, 72, 'VOU004', 'active', '2025-12-18 15:41:11'),
(360, 38, 'VOU004', 'active', '2025-12-18 15:41:18'),
(361, 45, 'VOU004', 'active', '2025-12-18 15:41:18'),
(362, 64, 'VOU004', 'active', '2025-12-18 15:41:18'),
(364, 73, 'VOU001', 'active', '2025-12-19 02:42:39'),
(365, 73, 'VOU002', 'active', '2025-12-19 02:42:39'),
(366, 73, 'VOU004', 'active', '2025-12-19 02:42:39'),
(386, 78, 'VOU001', 'active', '2025-12-20 08:53:16'),
(387, 78, 'VOU002', 'active', '2025-12-20 08:53:16'),
(388, 78, 'VOU004', 'active', '2025-12-20 08:53:16'),
(389, 79, 'VOU001', 'active', '2025-12-21 04:12:58'),
(390, 79, 'VOU002', 'active', '2025-12-21 04:12:58'),
(391, 79, 'VOU004', 'active', '2025-12-21 04:12:58'),
(392, 80, 'VOU001', 'active', '2025-12-21 12:35:14'),
(393, 80, 'VOU002', 'active', '2025-12-21 12:35:14'),
(394, 80, 'VOU004', 'active', '2025-12-21 12:35:14'),
(459, 25, 'VOU005', 'active', '2025-12-21 13:25:59'),
(460, 28, 'VOU005', 'active', '2025-12-21 13:25:59'),
(461, 29, 'VOU005', 'active', '2025-12-21 13:25:59'),
(462, 30, 'VOU005', 'active', '2025-12-21 13:25:59'),
(463, 34, 'VOU005', 'active', '2025-12-21 13:25:59'),
(464, 44, 'VOU005', 'active', '2025-12-21 13:25:59'),
(465, 62, 'VOU005', 'active', '2025-12-21 13:25:59'),
(466, 64, 'VOU005', 'active', '2025-12-21 13:25:59'),
(467, 72, 'VOU005', 'active', '2025-12-21 13:25:59'),
(468, 73, 'VOU005', 'active', '2025-12-21 13:25:59'),
(469, 38, 'VOU005', 'active', '2025-12-21 13:27:11'),
(470, 45, 'VOU005', 'active', '2025-12-21 13:27:11'),
(471, 78, 'VOU005', 'active', '2025-12-21 13:27:11'),
(472, 79, 'VOU005', 'active', '2025-12-21 13:27:11'),
(475, 25, 'VOU006', 'active', '2025-12-21 13:31:44'),
(476, 28, 'VOU006', 'active', '2025-12-21 13:31:44'),
(477, 29, 'VOU006', 'active', '2025-12-21 13:31:44'),
(478, 30, 'VOU006', 'active', '2025-12-21 13:31:44'),
(479, 34, 'VOU006', 'active', '2025-12-21 13:31:44'),
(480, 44, 'VOU006', 'active', '2025-12-21 13:31:44'),
(481, 62, 'VOU006', 'active', '2025-12-21 13:31:44'),
(482, 64, 'VOU006', 'active', '2025-12-21 13:31:44'),
(483, 72, 'VOU006', 'active', '2025-12-21 13:31:44'),
(484, 73, 'VOU006', 'active', '2025-12-21 13:31:44'),
(485, 81, 'VOU001', 'active', '2025-12-21 13:33:02'),
(486, 81, 'VOU002', 'active', '2025-12-21 13:33:02'),
(487, 81, 'VOU004', 'active', '2025-12-21 13:33:02'),
(488, 81, 'VOU006', 'active', '2025-12-21 13:33:31');

-- --------------------------------------------------------

--
-- Table structure for table `vouchers`
--

CREATE TABLE `vouchers` (
  `id` char(10) NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_amount` decimal(10,2) NOT NULL,
  `min_spend` decimal(10,2) DEFAULT 0.00,
  `valid_from` datetime DEFAULT NULL,
  `valid_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vouchers`
--

INSERT INTO `vouchers` (`id`, `code`, `name`, `description`, `discount_amount`, `min_spend`, `valid_from`, `valid_until`) VALUES
('VOU001', 'WELCOME10', 'RM10 Off', 'Welcome Voucher', 10.00, 50.00, '2025-12-11 23:09:22', '2026-01-10 23:09:22'),
('VOU002', 'SAVE20', 'RM20 Off', 'Save big on orders over RM100', 20.00, 100.00, '2025-12-11 23:09:22', '2026-01-10 23:09:22'),
('VOU004', 'SAVE50', 'RM50', 'Save RM50', 50.00, 300.00, NULL, NULL),
('VOU005', 'SAVE101111', '1111', '', 100.00, 1000.00, NULL, NULL),
('VOU006', 'VIP50', 'RM50 Off', '', 50.00, 300.00, '2025-12-21 21:31:00', '2026-03-21 21:31:00');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL DEFAULT 'My Wishlist',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id`, `user_id`, `name`, `created_at`) VALUES
(1, 25, 'My Wishlist', '2025-12-01 13:37:13'),
(2, 29, 'My Wishlist', '2025-12-07 02:17:20'),
(3, 30, 'My Wishlist', '2025-12-07 18:08:00'),
(4, 13, 'My Wishlist', '2025-12-08 05:20:02'),
(5, 38, 'My Wishlist', '2025-12-14 15:06:32'),
(7, 28, 'My Wishlist', '2025-12-15 02:23:17'),
(8, 44, 'My Wishlist', '2025-12-15 10:51:28'),
(11, 72, 'My Wishlist', '2025-12-18 15:39:23'),
(12, 64, 'My Wishlist', '2025-12-18 21:20:37'),
(13, 73, 'My Wishlist', '2025-12-19 02:44:13'),
(14, 78, 'My Wishlist', '2025-12-20 09:10:28'),
(15, 79, 'My Wishlist', '2025-12-21 06:36:41'),
(16, 80, 'My Wishlist', '2025-12-21 12:38:51');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist_product`
--

CREATE TABLE `wishlist_product` (
  `id` int(11) NOT NULL,
  `wishlist_id` int(11) NOT NULL,
  `product_id` char(10) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wishlist_product`
--

INSERT INTO `wishlist_product` (`id`, `wishlist_id`, `product_id`, `added_at`) VALUES
(3, 2, 'PRD0000082', '2025-12-07 02:17:20'),
(4, 3, 'PRD0000080', '2025-12-07 18:08:00'),
(7, 3, 'PRD0000076', '2025-12-08 06:13:41'),
(8, 3, 'PRD0000077', '2025-12-08 06:22:34'),
(9, 3, 'PRD0000082', '2025-12-08 07:46:44'),
(10, 5, 'PRD0000001', '2025-12-14 15:06:32'),
(15, 7, 'PRD0000002', '2025-12-15 02:23:17'),
(20, 12, 'PRD0000002', '2025-12-18 22:10:11'),
(21, 12, 'PRD0000003', '2025-12-18 22:10:13'),
(25, 8, 'PRD0000003', '2025-12-19 02:05:45'),
(27, 8, 'PRD0000006', '2025-12-19 02:06:52'),
(29, 8, 'PRD0000010', '2025-12-19 02:06:54'),
(30, 8, 'PRD0000028', '2025-12-19 02:14:52'),
(36, 13, 'PRD0000010', '2025-12-19 17:58:02'),
(40, 14, 'PRD0000004', '2025-12-20 09:10:33'),
(42, 14, 'PRD0000003', '2025-12-20 10:01:53'),
(44, 14, 'PRD0000001', '2025-12-20 10:01:54'),
(45, 14, 'PRD0000007', '2025-12-20 10:01:55'),
(47, 1, 'PRD0000008', '2025-12-20 10:40:32'),
(51, 14, 'PRD0000002', '2025-12-21 03:43:27'),
(53, 15, 'PRD0000002', '2025-12-21 06:37:03'),
(54, 1, 'PRD0000003', '2025-12-21 12:00:14'),
(56, 1, 'PRD0000002', '2025-12-21 12:16:10'),
(57, 16, 'PRD0000001', '2025-12-21 12:38:51');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `image`
--
ALTER TABLE `image`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_no` (`order_no`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `user_voucher_id` (`user_voucher_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `order_products`
--
ALTER TABLE `order_products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `point_history`
--
ALTER TABLE `point_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`id`),
  ADD KEY `type_id` (`type_id`);

--
-- Indexes for table `receipt`
--
ALTER TABLE `receipt`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_number` (`receipt_number`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_product_rating` (`product_id`,`rating`);

--
-- Indexes for table `type`
--
ALTER TABLE `type`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_address`
--
ALTER TABLE `user_address`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_vouchers`
--
ALTER TABLE `user_vouchers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `voucher_id` (`voucher_id`);

--
-- Indexes for table `vouchers`
--
ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `wishlist_product`
--
ALTER TABLE `wishlist_product`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_item` (`wishlist_id`,`product_id`),
  ADD KEY `wishlist_id` (`wishlist_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=179;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=215;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=92;

--
-- AUTO_INCREMENT for table `order_products`
--
ALTER TABLE `order_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=106;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT for table `point_history`
--
ALTER TABLE `point_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `receipt`
--
ALTER TABLE `receipt`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT for table `review`
--
ALTER TABLE `review`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(50) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `user_address`
--
ALTER TABLE `user_address`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `user_vouchers`
--
ALTER TABLE `user_vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=489;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `wishlist_product`
--
ALTER TABLE `wishlist_product`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `image`
--
ALTER TABLE `image`
  ADD CONSTRAINT `image_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`);

--
-- Constraints for table `members`
--
ALTER TABLE `members`
  ADD CONSTRAINT `members_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`user_voucher_id`) REFERENCES `user_vouchers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_products`
--
ALTER TABLE `order_products`
  ADD CONSTRAINT `order_products_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_products_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `point_history`
--
ALTER TABLE `point_history`
  ADD CONSTRAINT `point_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `point_history_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`type_id`) REFERENCES `type` (`id`);

--
-- Constraints for table `receipt`
--
ALTER TABLE `receipt`
  ADD CONSTRAINT `receipt_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payment` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `review`
--
ALTER TABLE `review`
  ADD CONSTRAINT `review_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `review_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `type`
--
ALTER TABLE `type`
  ADD CONSTRAINT `type_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`);

--
-- Constraints for table `user_address`
--
ALTER TABLE `user_address`
  ADD CONSTRAINT `user_address_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_vouchers`
--
ALTER TABLE `user_vouchers`
  ADD CONSTRAINT `user_vouchers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_vouchers_ibfk_2` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist_product`
--
ALTER TABLE `wishlist_product`
  ADD CONSTRAINT `wishlist_product_ibfk_1` FOREIGN KEY (`wishlist_id`) REFERENCES `wishlist` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_product_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `product` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
