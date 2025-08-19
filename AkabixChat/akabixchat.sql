-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 19, 2025 at 07:00 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `akabixchat`
--

-- --------------------------------------------------------

--
-- Table structure for table `ads`
--

CREATE TABLE `ads` (
  `ad_id` bigint(20) NOT NULL,
  `advertiser_id` bigint(20) NOT NULL,
  `title` varchar(100) NOT NULL,
  `media_url` varchar(255) NOT NULL,
  `media_type` enum('image','video') NOT NULL,
  `target_location` varchar(100) DEFAULT NULL,
  `target_interests` text DEFAULT NULL,
  `clicks` int(11) DEFAULT 0,
  `budget` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `calls`
--

CREATE TABLE `calls` (
  `call_id` bigint(20) NOT NULL,
  `caller_id` bigint(20) NOT NULL,
  `receiver_id` bigint(20) NOT NULL,
  `call_type` enum('audio','video') NOT NULL,
  `duration` int(11) DEFAULT NULL,
  `status` enum('missed','answered','rejected') NOT NULL,
  `called_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chats`
--

CREATE TABLE `chats` (
  `chat_id` bigint(20) NOT NULL,
  `sender_id` bigint(20) NOT NULL,
  `receiver_id` bigint(20) NOT NULL,
  `message` text DEFAULT NULL,
  `message_type` enum('text','image','video','audio','file') DEFAULT 'text',
  `file_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chats`
--

INSERT INTO `chats` (`chat_id`, `sender_id`, `receiver_id`, `message`, `message_type`, `file_url`, `is_read`, `created_at`) VALUES
(1, 3, 1, '', 'text', NULL, 1, '2025-08-17 13:47:20'),
(2, 3, 2, '', 'text', NULL, 1, '2025-08-17 18:28:02'),
(3, 6, 3, '', 'text', NULL, 1, '2025-08-17 18:36:04'),
(4, 6, 2, '', 'text', NULL, 1, '2025-08-17 19:52:45'),
(5, 6, 3, 'hello', 'text', NULL, 0, '2025-08-17 20:31:03'),
(6, 3, 6, 'hey', 'text', NULL, 0, '2025-08-17 20:31:38'),
(7, 3, 2, 'hello akab', 'text', NULL, 0, '2025-08-17 20:33:46'),
(8, 6, 4, '', 'text', NULL, 1, '2025-08-17 20:54:16'),
(9, 6, 1, '', 'text', NULL, 1, '2025-08-17 21:10:00'),
(10, 6, 1, 'heyur', 'text', NULL, 0, '2025-08-17 21:25:09'),
(11, 3, 6, 'ystssvdegjgdsj', 'text', NULL, 0, '2025-08-17 21:25:37'),
(12, 6, 3, '', 'audio', 'chat_68a24b35864ff4.07673730.webm', 0, '2025-08-17 21:35:49'),
(13, 6, 3, '', 'audio', 'chat_68a24b699430e6.49322408.webm', 0, '2025-08-17 21:36:41'),
(14, 6, 3, '', 'audio', 'chat_68a24e0e60fce0.16950894.webm', 0, '2025-08-17 21:47:58'),
(15, 3, 6, '', 'audio', 'chat_68a25ae485b447.53154047.webm', 0, '2025-08-17 22:42:44'),
(16, 3, 6, 'hey', 'text', NULL, 0, '2025-08-17 22:42:51'),
(17, 3, 6, 'hope yu', 'text', NULL, 0, '2025-08-17 22:43:01'),
(18, 3, 6, '', 'audio', 'chat_68a4718fd17046.89280611.webm', 0, '2025-08-19 12:43:59'),
(19, 3, 4, '', 'text', NULL, 1, '2025-08-19 12:45:21'),
(20, 3, 4, 'hey, my name is sopie wanna talk to you', 'text', NULL, 0, '2025-08-19 12:45:56'),
(21, 3, 4, '', 'audio', 'chat_68a4720e8d6276.43348495.webm', 0, '2025-08-19 12:46:06'),
(22, 4, 3, 'i appreciate to be honest', 'text', NULL, 0, '2025-08-19 12:47:01'),
(23, 3, 4, '', 'audio', 'chat_68a47359295ca1.42059226.webm', 0, '2025-08-19 12:51:37'),
(24, 3, 4, '', 'audio', 'chat_68a474c524ac41.45323213.webm', 0, '2025-08-19 12:57:41'),
(25, 3, 4, '', 'audio', 'chat_68a47586697963.19774791.webm', 0, '2025-08-19 13:00:54'),
(26, 3, 4, '', 'audio', 'chat_68a480b49093b5.67106851.webm', 0, '2025-08-19 13:48:36'),
(27, 4, 1, '', 'text', NULL, 1, '2025-08-19 13:51:45'),
(28, 4, 1, '', 'audio', 'chat_68a48291e7b906.73915107.webm', 0, '2025-08-19 13:56:33'),
(29, 3, 4, '', 'audio', 'chat_68a48974308243.08980183.webm', 0, '2025-08-19 14:25:56'),
(30, 3, 4, '', 'audio', 'chat_68a4897c601db2.19020978.webm', 0, '2025-08-19 14:26:04'),
(31, 3, 4, '', 'audio', 'chat_68a48981acbd76.26146921.webm', 0, '2025-08-19 14:26:09'),
(32, 3, 4, '', 'image', 'chat_68a489926093e9.12856352.jpg', 0, '2025-08-19 14:26:26'),
(33, 3, 4, '', 'video', 'chat_68a489d81ab448.56519228.webm', 0, '2025-08-19 14:27:36'),
(34, 3, 4, '', 'video', 'chat_68a48a29d9e856.32046652.webm', 0, '2025-08-19 14:28:57'),
(35, 3, 4, '', 'video', 'chat_68a48a3b985ce2.30129622.webm', 0, '2025-08-19 14:29:15'),
(36, 3, 4, '', '', 'chat_68a48a496a89f0.79350230.docx', 0, '2025-08-19 14:29:29'),
(37, 3, 6, 'juj', 'text', NULL, 0, '2025-08-19 14:49:30'),
(38, 3, 1, 'hey', 'text', NULL, 0, '2025-08-19 16:04:04'),
(39, 4, 6, 'hey emma', 'text', NULL, 0, '2025-08-19 16:22:12');

-- --------------------------------------------------------

--
-- Table structure for table `friends`
--

CREATE TABLE `friends` (
  `id` bigint(20) NOT NULL,
  `user1_id` bigint(20) NOT NULL,
  `user2_id` bigint(20) NOT NULL,
  `status` enum('pending','accepted','blocked') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `friends`
--

INSERT INTO `friends` (`id`, `user1_id`, `user2_id`, `status`, `created_at`) VALUES
(1, 3, 1, 'pending', '2025-08-16 20:14:19'),
(2, 3, 2, 'pending', '2025-08-16 20:17:14'),
(3, 3, 4, 'pending', '2025-08-16 20:21:13'),
(4, 4, 1, 'pending', '2025-08-16 20:30:51'),
(5, 3, 6, 'accepted', '2025-08-17 10:18:24'),
(6, 6, 2, 'pending', '2025-08-17 19:52:45'),
(7, 6, 4, 'pending', '2025-08-17 20:54:15'),
(8, 6, 1, 'pending', '2025-08-17 21:10:00');

-- --------------------------------------------------------

--
-- Table structure for table `groups`
--

CREATE TABLE `groups` (
  `group_id` bigint(20) NOT NULL,
  `group_name` varchar(100) NOT NULL,
  `group_photo` varchar(255) DEFAULT 'group_default.jpg',
  `created_by` bigint(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `group_members`
--

CREATE TABLE `group_members` (
  `id` bigint(20) NOT NULL,
  `group_id` bigint(20) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `role` enum('admin','member') DEFAULT 'member',
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `group_messages`
--

CREATE TABLE `group_messages` (
  `message_id` bigint(20) NOT NULL,
  `group_id` bigint(20) NOT NULL,
  `sender_id` bigint(20) NOT NULL,
  `message` text DEFAULT NULL,
  `message_type` enum('text','image','video','audio','file') DEFAULT 'text',
  `file_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` bigint(20) NOT NULL,
  `chat_id` bigint(20) NOT NULL,
  `sender_id` bigint(20) NOT NULL,
  `receiver_id` bigint(20) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `otp_verifications`
--

CREATE TABLE `otp_verifications` (
  `id` bigint(20) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `expiry_time` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_verifications`
--

INSERT INTO `otp_verifications` (`id`, `phone_number`, `otp_code`, `is_verified`, `expiry_time`, `created_at`, `ip_address`) VALUES
(1, '+256744593272', '131437', 1, '2025-08-16 10:22:01', '2025-08-16 10:14:14', NULL),
(2, '+256744593272', '866462', 1, '2025-08-16 10:22:01', '2025-08-16 10:20:21', NULL),
(3, '+256744593272', '472860', 1, '2025-08-16 10:22:01', '2025-08-16 10:20:57', NULL),
(4, '+256744593272', '384229', 0, '2025-08-16 09:27:16', '2025-08-16 10:22:16', NULL),
(5, '+256726832382', '614281', 1, '2025-08-16 10:31:35', '2025-08-16 10:25:01', NULL),
(6, '+256726832382', '899796', 1, '2025-08-16 10:31:35', '2025-08-16 10:25:21', NULL),
(7, '+256726832382', '896860', 1, '2025-08-16 10:31:35', '2025-08-16 10:31:23', NULL),
(8, '+256744593272', '641746', 0, '2025-08-16 09:44:08', '2025-08-16 10:39:08', NULL),
(9, '+256782922661', '751735', 1, '2025-08-16 10:55:17', '2025-08-16 10:50:08', NULL),
(10, '+256782922661', '997155', 1, '2025-08-16 10:55:17', '2025-08-16 10:55:09', NULL),
(11, '+256744593272', '550936', 1, '2025-08-16 13:51:42', '2025-08-16 13:51:32', '::1'),
(12, '+256703209966', '798208', 1, '2025-08-16 13:59:47', '2025-08-16 13:59:39', '::1'),
(13, '+256703209966', '487432', 1, '2025-08-16 14:14:05', '2025-08-16 14:13:48', '::1'),
(14, '+256703209966', '534021', 1, '2025-08-16 14:15:03', '2025-08-16 14:14:56', '::1'),
(15, '+256744593272', '420292', 1, '2025-08-16 14:18:47', '2025-08-16 14:18:39', '::1'),
(16, '+256703209966', '284902', 1, '2025-08-16 14:20:07', '2025-08-16 14:20:00', '::1'),
(17, '+256744593272', '886266', 1, '2025-08-16 14:25:47', '2025-08-16 14:25:40', '::1'),
(18, '+256703209966', '680732', 1, '2025-08-16 14:26:11', '2025-08-16 14:26:02', '::1'),
(19, '+256703209966', '661341', 1, '2025-08-16 14:31:22', '2025-08-16 14:31:14', '::1'),
(20, '+256744593272', '497230', 1, '2025-08-16 14:34:32', '2025-08-16 14:34:15', '::1'),
(21, '+256703209966', '946509', 1, '2025-08-16 14:37:37', '2025-08-16 14:37:29', '::1'),
(22, '+256703209966', '629837', 1, '2025-08-16 14:42:54', '2025-08-16 14:42:46', '::1'),
(23, '+256744593272', '896253', 1, '2025-08-16 14:45:24', '2025-08-16 14:45:08', '::1'),
(24, '+256703209966', '710327', 1, '2025-08-16 20:16:26', '2025-08-16 20:16:17', '::1'),
(25, '+256744593272', '632281', 1, '2025-08-16 20:17:08', '2025-08-16 20:16:59', '::1'),
(26, '+256703209966', '919159', 1, '2025-08-16 20:21:44', '2025-08-16 20:21:37', '::1'),
(27, '+256765095588', '390097', 1, '2025-08-16 20:33:15', '2025-08-16 20:33:06', '::1'),
(28, '+256703209966', '840102', 1, '2025-08-19 11:13:33', '2025-08-19 11:13:20', '::1'),
(29, '+256703209966', '742251', 1, '2025-08-19 12:41:49', '2025-08-19 12:41:41', '::1'),
(30, '+256744593272', '418307', 1, '2025-08-19 12:42:51', '2025-08-19 12:42:44', '::1'),
(31, '+256703209966', '833646', 1, '2025-08-19 16:48:21', '2025-08-19 16:48:15', '::1'),
(32, '+256744593272', '840745', 1, '2025-08-19 16:54:20', '2025-08-19 16:54:14', '::1'),
(33, '+256703209966', '960328', 1, '2025-08-19 16:57:47', '2025-08-19 16:57:41', '::1');

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` bigint(20) NOT NULL,
  `event_id` varchar(32) NOT NULL,
  `event_type` varchar(64) NOT NULL,
  `user_id` bigint(20) DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `data` text DEFAULT NULL,
  `event_hash` varchar(128) DEFAULT NULL,
  `previous_hash` varchar(128) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `security_logs`
--

INSERT INTO `security_logs` (`id`, `event_id`, `event_type`, `user_id`, `session_id`, `ip_address`, `data`, `event_hash`, `previous_hash`, `created_at`) VALUES
(1, 'c904a8000d5f6cf3', 'login_success', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '{\"phone\":\"+256703209966\",\"device\":\"5c32e12520cf1d677a1d0fc7b792725873d9e052fe0ebf0b29dc5439ef50af5e\"}', '5a475ee4ffbb6244ea8ad8010b8024cf53e3b2e0f32c29b538fcbcdfdbe84fb6', 'f85e6809416c02bef25890102f1fb24738ed8f15fa5f51ccbbca7485ee0f17da', '2025-08-16 14:20:07'),
(2, '4890fd69a5338cd4', 'csrf_token_mismatch', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '[]', '915dc658ca7307cbbbc505698b9c549002d02c67a969b35ff5ba999bbc77eebf', '5a475ee4ffbb6244ea8ad8010b8024cf53e3b2e0f32c29b538fcbcdfdbe84fb6', '2025-08-16 14:22:19'),
(3, '7ca1a5f76090b589', 'login_success', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '{\"phone\":\"+256703209966\",\"device\":\"5c32e12520cf1d677a1d0fc7b792725873d9e052fe0ebf0b29dc5439ef50af5e\"}', '1bfd925ed9739fbe57abd497b03ac544c3961a99eca1657b2bdf6b27e11749cf', '915dc658ca7307cbbbc505698b9c549002d02c67a969b35ff5ba999bbc77eebf', '2025-08-16 14:26:11'),
(4, 'ab28df7320da09bc', 'csrf_token_mismatch', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '[]', 'cd67779e2ef5a35355c200e28ccb2d23a23c5cc36dfc184a4f2502b9350192e6', '1bfd925ed9739fbe57abd497b03ac544c3961a99eca1657b2bdf6b27e11749cf', '2025-08-16 14:33:59'),
(5, '95b778e7e5b7c8c3', 'login_success', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '{\"phone\":\"+256703209966\"}', 'd5a60cc75b4a72e75a80b85ec5106474d85544e57538260bf58696047f4d4a82', 'cd67779e2ef5a35355c200e28ccb2d23a23c5cc36dfc184a4f2502b9350192e6', '2025-08-16 14:37:37'),
(6, 'f11e988a09a9ae73', 'login_success', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '{\"phone\":\"+256703209966\"}', '08868780acd1a9f26c69885fa8936d4c8ebb647cb65ecb0cfa869a884bba4253', 'd5a60cc75b4a72e75a80b85ec5106474d85544e57538260bf58696047f4d4a82', '2025-08-16 14:42:54'),
(7, '02a7368ed352bcfd', 'login_success', 4, 'np42slajmhqr8v6vjkn6655brf', '::1', '{\"phone\":\"+256744593272\"}', '582e2a9ed643c91ff7cd19f457fbb432f233b5a1db02eea865e5fe165a8ea55d', NULL, '2025-08-16 14:45:24'),
(8, '0ea5965f9b3b03eb', 'csrf_token_missing', NULL, '', '::1', '[]', 'bcebc119243307a862309941c8cc19743dccbed35380e9ae127355bb351d424f', NULL, '2025-08-16 20:15:55'),
(9, '4fa439a74fde5a12', 'csrf_token_mismatch', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '[]', '46610d261220affb3199f1065dffca0e632d14d11f62445ee18914507cfd843b', '08868780acd1a9f26c69885fa8936d4c8ebb647cb65ecb0cfa869a884bba4253', '2025-08-16 20:16:09'),
(10, '25ce35d30d1f3d7e', 'login_success', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '{\"phone\":\"+256703209966\"}', 'd59dfc9de163d501606dd75ab8774971187d0f8b6aa91cbcb1c8b86c2711713a', '46610d261220affb3199f1065dffca0e632d14d11f62445ee18914507cfd843b', '2025-08-16 20:16:26'),
(11, '4826587e0793169f', 'csrf_token_mismatch', 3, 'np42slajmhqr8v6vjkn6655brf', '::1', '[]', 'b5a43b0e8914fd2c5e34f7b6fc9634bacd50ff33d0437b3089a9e7ac27f41b7c', '582e2a9ed643c91ff7cd19f457fbb432f233b5a1db02eea865e5fe165a8ea55d', '2025-08-16 20:16:48'),
(12, '53f11714384414cc', 'login_success', 3, 'np42slajmhqr8v6vjkn6655brf', '::1', '{\"phone\":\"+256744593272\"}', 'd28d028a578b37635e8a72f946d96e7ff4e3267abca046b4ebbc69f36939f73b', 'b5a43b0e8914fd2c5e34f7b6fc9634bacd50ff33d0437b3089a9e7ac27f41b7c', '2025-08-16 20:17:08'),
(13, '787c7ea63c79f439', 'login_success', 4, 'laigebis0mhfvtoc8m9l91f212', '::1', '{\"phone\":\"+256703209966\"}', 'a36e23902be8fce96cb9dd48c34291436ea1c8684de5d1bbd0cb4057b7f75844', 'd59dfc9de163d501606dd75ab8774971187d0f8b6aa91cbcb1c8b86c2711713a', '2025-08-16 20:21:44'),
(14, '1d03fcc987216b6f', 'registration_complete', NULL, 'lom829ucpcpgdg25dgb2o2hi9k', '::1', '{\"user_id\":6,\"username\":\"emma\"}', '1d83c4016fa5de1119847f4a53439c6ca9967e57af9c3068d972bec7d0faba45', NULL, '2025-08-16 20:34:21'),
(15, 'b753e1284ff7745f', 'login_success', NULL, 'u08jv6gnhu4gbavba684vjtfd1', '::1', '{\"phone\":\"+256703209966\"}', '63a895a912d78dc304cdebb2f3cd77d2c665a2073bfab04ebeecb348bf2a516b', NULL, '2025-08-19 11:13:33'),
(16, '9c6fe705680396a7', 'login_success', NULL, '8ktsdtq04up5lg55hv0q5ngtbl', '::1', '{\"phone\":\"+256703209966\"}', '298bf96518b3952530289f7d39ea34beb6ba0ad7f7da44a72bfb1674cce78564', NULL, '2025-08-19 12:41:49'),
(17, '712af2666490f3cc', 'csrf_token_mismatch', 4, '8ktsdtq04up5lg55hv0q5ngtbl', '::1', '[]', 'a8bea3243c26b0b8936eeabf8e5b80dc198f16f29e76ade067d160b2b31040fa', '298bf96518b3952530289f7d39ea34beb6ba0ad7f7da44a72bfb1674cce78564', '2025-08-19 12:42:12'),
(18, '9eabbcceb3526bd3', 'login_success', 4, '8ktsdtq04up5lg55hv0q5ngtbl', '::1', '{\"phone\":\"+256744593272\"}', 'ab07d378701189985aa8a6c6ed544f223f1e04fc8a8ec2da34f9441b7b537044', 'a8bea3243c26b0b8936eeabf8e5b80dc198f16f29e76ade067d160b2b31040fa', '2025-08-19 12:42:51'),
(19, '523aae04b32dc2c4', 'csrf_token_mismatch', 4, 'u08jv6gnhu4gbavba684vjtfd1', '::1', '[]', 'd255edde7ebdca2f4d77b9dfa1a03f5afbed024ebc3d6a4d890d78b9b54c3f2a', '63a895a912d78dc304cdebb2f3cd77d2c665a2073bfab04ebeecb348bf2a516b', '2025-08-19 16:48:11'),
(20, '479c054050044210', 'login_success', 4, 'u08jv6gnhu4gbavba684vjtfd1', '::1', '{\"phone\":\"+256703209966\"}', 'b5da815295a82f1aeccd91187f9809d7f6b1c3b7933450cafbc0df41cfe8917a', 'd255edde7ebdca2f4d77b9dfa1a03f5afbed024ebc3d6a4d890d78b9b54c3f2a', '2025-08-19 16:48:21'),
(21, 'b4261707e20411b9', 'login_success', 3, '8ktsdtq04up5lg55hv0q5ngtbl', '::1', '{\"phone\":\"+256744593272\"}', '8cc68b15680a7b8fee63596741a926e2a0c4f284864773795fba87312bece42b', 'ab07d378701189985aa8a6c6ed544f223f1e04fc8a8ec2da34f9441b7b537044', '2025-08-19 16:54:20'),
(22, 'a0f801a6f60beb89', 'login_success', 4, 'u08jv6gnhu4gbavba684vjtfd1', '::1', '{\"phone\":\"+256703209966\"}', '06e8b3baf3b032232042fe26d5516960eaac0b1b6c56cdb96781b8cc024b026f', 'b5da815295a82f1aeccd91187f9809d7f6b1c3b7933450cafbc0df41cfe8917a', '2025-08-19 16:57:48');

-- --------------------------------------------------------

--
-- Table structure for table `stories`
--

CREATE TABLE `stories` (
  `story_id` bigint(20) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `media_url` varchar(255) NOT NULL,
  `media_type` enum('image','video') NOT NULL,
  `caption` text DEFAULT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_permanent` tinyint(1) DEFAULT 0,
  `view_count` int(11) DEFAULT 0,
  `file_type` varchar(10) DEFAULT 'image',
  `file_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stories`
--

INSERT INTO `stories` (`story_id`, `user_id`, `media_url`, `media_type`, `caption`, `expires_at`, `created_at`, `is_permanent`, `view_count`, `file_type`, `file_path`) VALUES
(1, 3, '', 'image', NULL, '0000-00-00 00:00:00', '2025-08-19 16:13:58', 0, 0, 'image', 'story_68a4a2c6d25833.47785559.jpg'),
(2, 3, '', 'image', NULL, '0000-00-00 00:00:00', '2025-08-19 16:14:06', 1, 0, 'image', 'story_68a4a2ceb65269.11185528.jpg'),
(3, 4, '', 'image', NULL, '0000-00-00 00:00:00', '2025-08-19 16:14:50', 0, 0, 'video', 'story_68a4a2fa340d71.38620574.webm'),
(4, 4, '', 'image', NULL, '0000-00-00 00:00:00', '2025-08-19 16:14:57', 1, 0, 'video', 'story_68a4a30117b8c3.73592843.webm');

-- --------------------------------------------------------

--
-- Table structure for table `story_views`
--

CREATE TABLE `story_views` (
  `view_id` bigint(20) NOT NULL,
  `story_id` bigint(20) NOT NULL,
  `viewer_id` bigint(20) NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` bigint(20) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT 'default.jpg',
  `bio` text DEFAULT NULL,
  `status` enum('online','offline','away') DEFAULT 'offline',
  `last_seen` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `theme_pref` varchar(20) DEFAULT 'light-mode'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `phone_number`, `username`, `profile_pic`, `bio`, `status`, `last_seen`, `created_at`, `updated_at`, `theme_pref`) VALUES
(1, '+256726832382', 'hamza', 'profile_68a05e58b71b9.jpg', '', 'offline', '2025-08-16 10:32:56', '2025-08-16 10:32:56', '2025-08-16 10:32:56', 'light-mode'),
(2, '+256782922661', 'akab', 'profile_68a063c33e52a.png', 'hey there i am using akabixchat', 'offline', '2025-08-16 10:56:03', '2025-08-16 10:56:03', '2025-08-16 10:56:03', 'light-mode'),
(3, '+256744593272', 'sopie', 'profile_68a08e8eb712d5.36144462.jpg', 'Computer Teacher', 'online', '2025-08-19 16:56:17', '2025-08-16 13:58:38', '2025-08-19 16:56:17', 'light-mode'),
(4, '+256703209966', 'sophia', 'profile_68a08eec3a8594.66235484.jpg', 'still me', 'online', '2025-08-19 16:57:48', '2025-08-16 14:00:12', '2025-08-19 16:57:48', 'light-mode'),
(6, '+256765095588', 'emma', 'profile_68a0eb4bab7bf9.84657386.png', 'his say', 'online', '2025-08-17 22:44:05', '2025-08-16 20:34:21', '2025-08-17 22:44:05', 'light-mode');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ads`
--
ALTER TABLE `ads`
  ADD PRIMARY KEY (`ad_id`),
  ADD KEY `advertiser_id` (`advertiser_id`);

--
-- Indexes for table `calls`
--
ALTER TABLE `calls`
  ADD PRIMARY KEY (`call_id`),
  ADD KEY `caller_id` (`caller_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `chats`
--
ALTER TABLE `chats`
  ADD PRIMARY KEY (`chat_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `sender_id` (`sender_id`,`receiver_id`);

--
-- Indexes for table `friends`
--
ALTER TABLE `friends`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_friendship` (`user1_id`,`user2_id`),
  ADD KEY `user2_id` (`user2_id`);

--
-- Indexes for table `groups`
--
ALTER TABLE `groups`
  ADD PRIMARY KEY (`group_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `group_members`
--
ALTER TABLE `group_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_membership` (`group_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `group_messages`
--
ALTER TABLE `group_messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `group_id` (`group_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stories`
--
ALTER TABLE `stories`
  ADD PRIMARY KEY (`story_id`),
  ADD KEY `idx_stories_user_id` (`user_id`),
  ADD KEY `idx_stories_created_at` (`created_at`),
  ADD KEY `idx_stories_expires_at` (`expires_at`);

--
-- Indexes for table `story_views`
--
ALTER TABLE `story_views`
  ADD PRIMARY KEY (`view_id`),
  ADD UNIQUE KEY `unique_view` (`story_id`,`viewer_id`),
  ADD KEY `viewer_id` (`viewer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `phone_number` (`phone_number`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ads`
--
ALTER TABLE `ads`
  MODIFY `ad_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `calls`
--
ALTER TABLE `calls`
  MODIFY `call_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `chats`
--
ALTER TABLE `chats`
  MODIFY `chat_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `friends`
--
ALTER TABLE `friends`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `groups`
--
ALTER TABLE `groups`
  MODIFY `group_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `group_members`
--
ALTER TABLE `group_members`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `group_messages`
--
ALTER TABLE `group_messages`
  MODIFY `message_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `security_logs`
--
ALTER TABLE `security_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `stories`
--
ALTER TABLE `stories`
  MODIFY `story_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `story_views`
--
ALTER TABLE `story_views`
  MODIFY `view_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ads`
--
ALTER TABLE `ads`
  ADD CONSTRAINT `ads_ibfk_1` FOREIGN KEY (`advertiser_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `calls`
--
ALTER TABLE `calls`
  ADD CONSTRAINT `calls_ibfk_1` FOREIGN KEY (`caller_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `calls_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `chats`
--
ALTER TABLE `chats`
  ADD CONSTRAINT `chats_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `chats_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `friends`
--
ALTER TABLE `friends`
  ADD CONSTRAINT `friends_ibfk_1` FOREIGN KEY (`user1_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `friends_ibfk_2` FOREIGN KEY (`user2_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `groups`
--
ALTER TABLE `groups`
  ADD CONSTRAINT `groups_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `group_members`
--
ALTER TABLE `group_members`
  ADD CONSTRAINT `group_members_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `groups` (`group_id`),
  ADD CONSTRAINT `group_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `group_messages`
--
ALTER TABLE `group_messages`
  ADD CONSTRAINT `group_messages_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `groups` (`group_id`),
  ADD CONSTRAINT `group_messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `stories`
--
ALTER TABLE `stories`
  ADD CONSTRAINT `stories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `story_views`
--
ALTER TABLE `story_views`
  ADD CONSTRAINT `story_views_ibfk_1` FOREIGN KEY (`story_id`) REFERENCES `stories` (`story_id`),
  ADD CONSTRAINT `story_views_ibfk_2` FOREIGN KEY (`viewer_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
