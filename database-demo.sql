-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping structure for table taphadir.attendances
CREATE TABLE IF NOT EXISTS `attendances` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `session_id` int unsigned NOT NULL,
  `student_id` int unsigned NOT NULL,
  `card_id` int unsigned DEFAULT NULL,
  `status` enum('hadir','izin','sakit','alpa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hadir',
  `source` enum('rfid','manual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'rfid',
  `tapped_at` datetime NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_att` (`session_id`,`student_id`),
  KEY `fk_att_student` (`student_id`),
  CONSTRAINT `fk_att_session` FOREIGN KEY (`session_id`) REFERENCES `class_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=166 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table taphadir.attendances: ~162 rows (approximately)
INSERT INTO `attendances` (`id`, `session_id`, `student_id`, `card_id`, `status`, `source`, `tapped_at`, `note`) VALUES
	(1, 1, 1, NULL, 'hadir', 'rfid', '2026-10-23 08:12:01', ''),
	(2, 1, 2, NULL, 'hadir', 'rfid', '2026-10-23 08:03:27', ''),
	(3, 1, 3, NULL, 'hadir', 'rfid', '2026-10-23 08:05:28', ''),
	(4, 1, 4, NULL, 'hadir', 'rfid', '2026-10-23 08:10:31', ''),
	(5, 1, 5, NULL, 'hadir', 'rfid', '2026-10-23 08:03:02', ''),
	(6, 1, 6, NULL, 'hadir', 'rfid', '2026-10-23 08:24:52', ''),
	(7, 1, 7, NULL, 'hadir', 'rfid', '2026-10-23 08:24:36', ''),
	(8, 1, 8, NULL, 'hadir', 'rfid', '2026-10-23 08:25:51', ''),
	(9, 1, 9, NULL, 'hadir', 'rfid', '2026-10-23 08:16:23', ''),
	(10, 1, 10, NULL, 'hadir', 'rfid', '2026-10-23 08:06:38', ''),
	(11, 1, 11, NULL, 'hadir', 'rfid', '2026-10-23 08:10:36', ''),
	(12, 1, 12, NULL, 'hadir', 'rfid', '2026-10-23 08:25:36', ''),
	(13, 2, 1, NULL, 'hadir', 'rfid', '2026-10-30 08:13:05', ''),
	(14, 2, 2, NULL, 'hadir', 'rfid', '2026-10-30 08:23:41', ''),
	(15, 2, 3, NULL, 'hadir', 'rfid', '2026-10-30 08:06:32', ''),
	(16, 2, 4, NULL, 'hadir', 'rfid', '2026-10-30 08:04:38', ''),
	(17, 2, 5, NULL, 'hadir', 'rfid', '2026-10-30 08:18:09', ''),
	(18, 2, 6, NULL, 'hadir', 'rfid', '2026-10-30 08:09:03', ''),
	(19, 2, 7, NULL, 'hadir', 'rfid', '2026-10-30 08:07:20', ''),
	(20, 2, 8, NULL, 'hadir', 'rfid', '2026-10-30 08:22:12', ''),
	(21, 2, 9, NULL, 'hadir', 'rfid', '2026-10-30 08:05:53', ''),
	(22, 2, 10, NULL, 'hadir', 'rfid', '2026-10-30 08:18:00', ''),
	(23, 2, 11, NULL, 'hadir', 'rfid', '2026-10-30 08:07:02', ''),
	(24, 2, 12, NULL, 'hadir', 'rfid', '2026-10-30 08:19:32', ''),
	(25, 3, 1, NULL, 'hadir', 'rfid', '2026-11-06 08:11:47', ''),
	(26, 3, 2, NULL, 'sakit', 'manual', '2026-11-06 08:15:56', ''),
	(27, 3, 3, NULL, 'hadir', 'rfid', '2026-11-06 08:08:31', ''),
	(28, 3, 4, NULL, 'hadir', 'rfid', '2026-11-06 08:15:35', ''),
	(29, 3, 5, NULL, 'hadir', 'rfid', '2026-11-06 08:01:59', ''),
	(30, 3, 6, NULL, 'hadir', 'rfid', '2026-11-06 08:16:19', ''),
	(31, 3, 7, NULL, 'hadir', 'rfid', '2026-11-06 08:07:38', ''),
	(32, 3, 8, NULL, 'hadir', 'rfid', '2026-11-06 08:17:13', ''),
	(33, 3, 9, NULL, 'hadir', 'rfid', '2026-11-06 08:23:43', ''),
	(34, 3, 10, NULL, 'hadir', 'rfid', '2026-11-06 08:04:27', ''),
	(35, 3, 11, NULL, 'hadir', 'rfid', '2026-11-06 08:20:49', ''),
	(36, 3, 12, NULL, 'hadir', 'rfid', '2026-11-06 08:03:59', ''),
	(37, 4, 1, NULL, 'hadir', 'rfid', '2026-11-13 08:11:00', ''),
	(38, 4, 2, NULL, 'hadir', 'rfid', '2026-11-13 08:09:15', ''),
	(39, 4, 3, NULL, 'hadir', 'rfid', '2026-11-13 08:23:40', ''),
	(40, 4, 4, NULL, 'hadir', 'rfid', '2026-11-13 08:12:58', ''),
	(41, 4, 5, NULL, 'hadir', 'rfid', '2026-11-13 08:12:41', ''),
	(42, 4, 6, NULL, 'hadir', 'rfid', '2026-11-13 08:15:19', ''),
	(43, 4, 7, NULL, 'hadir', 'rfid', '2026-11-13 08:16:48', ''),
	(44, 4, 8, NULL, 'hadir', 'rfid', '2026-11-13 08:04:54', ''),
	(45, 4, 9, NULL, 'hadir', 'rfid', '2026-11-13 08:10:51', ''),
	(46, 4, 10, NULL, 'hadir', 'rfid', '2026-11-13 08:07:09', ''),
	(47, 4, 11, NULL, 'hadir', 'rfid', '2026-11-13 08:17:07', ''),
	(48, 4, 12, NULL, 'hadir', 'rfid', '2026-11-13 08:12:32', ''),
	(49, 5, 1, NULL, 'hadir', 'rfid', '2026-11-20 08:05:56', ''),
	(50, 5, 3, NULL, 'hadir', 'rfid', '2026-11-20 08:17:22', ''),
	(51, 5, 5, NULL, 'hadir', 'rfid', '2026-11-20 08:23:31', ''),
	(52, 5, 6, NULL, 'hadir', 'rfid', '2026-11-20 08:12:11', ''),
	(53, 5, 7, NULL, 'hadir', 'rfid', '2026-11-20 08:12:32', ''),
	(54, 5, 8, NULL, 'hadir', 'rfid', '2026-11-20 08:11:49', ''),
	(55, 5, 9, NULL, 'hadir', 'rfid', '2026-11-20 08:16:32', ''),
	(56, 5, 10, NULL, 'hadir', 'rfid', '2026-11-20 08:06:02', ''),
	(57, 5, 11, NULL, 'hadir', 'rfid', '2026-11-20 08:22:40', ''),
	(58, 6, 1, NULL, 'hadir', 'rfid', '2026-11-27 08:02:18', ''),
	(59, 6, 3, NULL, 'hadir', 'rfid', '2026-11-27 08:07:14', ''),
	(60, 6, 4, NULL, 'hadir', 'rfid', '2026-11-27 08:21:49', ''),
	(61, 6, 5, NULL, 'hadir', 'rfid', '2026-11-27 08:13:50', ''),
	(62, 6, 6, NULL, 'hadir', 'rfid', '2026-11-27 08:09:28', ''),
	(63, 6, 7, NULL, 'izin', 'manual', '2026-11-27 08:04:55', ''),
	(64, 6, 8, NULL, 'hadir', 'rfid', '2026-11-27 08:17:39', ''),
	(65, 6, 9, NULL, 'hadir', 'rfid', '2026-11-27 08:22:15', ''),
	(66, 6, 10, NULL, 'hadir', 'rfid', '2026-11-27 08:23:55', ''),
	(67, 6, 11, NULL, 'hadir', 'rfid', '2026-11-27 08:14:21', ''),
	(68, 6, 12, NULL, 'hadir', 'rfid', '2026-11-27 08:01:26', ''),
	(69, 7, 1, NULL, 'hadir', 'rfid', '2026-12-04 08:10:20', ''),
	(70, 7, 2, NULL, 'hadir', 'rfid', '2026-12-04 08:19:47', ''),
	(71, 7, 3, NULL, 'hadir', 'rfid', '2026-12-04 08:24:40', ''),
	(72, 7, 4, NULL, 'hadir', 'rfid', '2026-12-04 08:06:23', ''),
	(73, 7, 5, NULL, 'hadir', 'rfid', '2026-12-04 08:22:13', ''),
	(74, 7, 6, NULL, 'hadir', 'rfid', '2026-12-04 08:21:35', ''),
	(75, 7, 7, NULL, 'hadir', 'rfid', '2026-12-04 08:20:51', ''),
	(76, 7, 8, NULL, 'hadir', 'rfid', '2026-12-04 08:04:01', ''),
	(77, 7, 9, NULL, 'hadir', 'rfid', '2026-12-04 08:03:52', ''),
	(78, 7, 10, NULL, 'hadir', 'rfid', '2026-12-04 08:25:51', ''),
	(79, 7, 11, NULL, 'hadir', 'rfid', '2026-12-04 08:19:28', ''),
	(80, 7, 12, NULL, 'hadir', 'rfid', '2026-12-04 08:23:22', ''),
	(81, 8, 1, NULL, 'hadir', 'rfid', '2026-11-11 08:17:06', ''),
	(82, 8, 2, NULL, 'hadir', 'rfid', '2026-11-11 08:22:39', ''),
	(83, 8, 3, NULL, 'hadir', 'rfid', '2026-11-11 08:19:06', ''),
	(84, 8, 4, NULL, 'hadir', 'rfid', '2026-11-11 08:03:09', ''),
	(85, 8, 5, NULL, 'hadir', 'rfid', '2026-11-11 08:17:51', ''),
	(86, 8, 6, NULL, 'hadir', 'rfid', '2026-11-11 08:19:54', ''),
	(87, 8, 7, NULL, 'hadir', 'rfid', '2026-11-11 08:10:53', ''),
	(88, 8, 8, NULL, 'hadir', 'rfid', '2026-11-11 08:04:33', ''),
	(89, 8, 10, NULL, 'hadir', 'rfid', '2026-11-11 08:15:34', ''),
	(90, 8, 11, NULL, 'izin', 'manual', '2026-11-11 08:25:54', ''),
	(91, 8, 12, NULL, 'hadir', 'rfid', '2026-11-11 08:20:40', ''),
	(92, 9, 1, NULL, 'hadir', 'rfid', '2026-11-18 08:19:48', ''),
	(93, 9, 2, NULL, 'sakit', 'manual', '2026-11-18 08:21:57', ''),
	(94, 9, 3, NULL, 'hadir', 'rfid', '2026-11-18 08:17:40', ''),
	(95, 9, 4, NULL, 'hadir', 'rfid', '2026-11-18 08:09:06', ''),
	(96, 9, 5, NULL, 'hadir', 'rfid', '2026-11-18 08:10:07', ''),
	(97, 9, 6, NULL, 'hadir', 'rfid', '2026-11-18 08:05:48', ''),
	(98, 9, 7, NULL, 'hadir', 'rfid', '2026-11-18 08:21:04', ''),
	(99, 9, 8, NULL, 'hadir', 'rfid', '2026-11-18 08:16:32', ''),
	(100, 9, 9, NULL, 'hadir', 'rfid', '2026-11-18 08:04:36', ''),
	(101, 9, 10, NULL, 'hadir', 'rfid', '2026-11-18 08:20:59', ''),
	(102, 9, 11, NULL, 'hadir', 'rfid', '2026-11-18 08:21:25', ''),
	(103, 9, 12, NULL, 'hadir', 'rfid', '2026-11-18 08:11:51', ''),
	(104, 10, 1, NULL, 'hadir', 'rfid', '2026-11-25 08:06:40', ''),
	(105, 10, 2, NULL, 'hadir', 'rfid', '2026-11-25 08:25:48', ''),
	(106, 10, 3, NULL, 'hadir', 'rfid', '2026-11-25 08:05:41', ''),
	(107, 10, 4, NULL, 'hadir', 'rfid', '2026-11-25 08:06:34', ''),
	(108, 10, 5, NULL, 'hadir', 'rfid', '2026-11-25 08:02:07', ''),
	(109, 10, 6, NULL, 'hadir', 'rfid', '2026-11-25 08:12:31', ''),
	(110, 10, 7, NULL, 'hadir', 'rfid', '2026-11-25 08:10:40', ''),
	(111, 10, 8, NULL, 'hadir', 'rfid', '2026-11-25 08:13:06', ''),
	(112, 10, 9, NULL, 'hadir', 'rfid', '2026-11-25 08:19:43', ''),
	(113, 10, 10, NULL, 'hadir', 'rfid', '2026-11-25 08:11:00', ''),
	(114, 10, 11, NULL, 'hadir', 'rfid', '2026-11-25 08:09:45', ''),
	(115, 10, 12, NULL, 'hadir', 'rfid', '2026-11-25 08:04:17', ''),
	(116, 11, 1, NULL, 'hadir', 'rfid', '2026-12-02 08:11:40', ''),
	(117, 11, 2, NULL, 'hadir', 'rfid', '2026-12-02 08:19:25', ''),
	(118, 11, 4, NULL, 'hadir', 'rfid', '2026-12-02 08:15:26', ''),
	(119, 11, 5, NULL, 'hadir', 'rfid', '2026-12-02 08:24:59', ''),
	(120, 11, 6, NULL, 'hadir', 'rfid', '2026-12-02 08:04:53', ''),
	(121, 11, 7, NULL, 'hadir', 'rfid', '2026-12-02 08:04:40', ''),
	(122, 11, 8, NULL, 'hadir', 'rfid', '2026-12-02 08:05:37', ''),
	(123, 11, 9, NULL, 'sakit', 'manual', '2026-12-02 08:20:46', ''),
	(124, 11, 10, NULL, 'hadir', 'rfid', '2026-12-02 08:11:54', ''),
	(125, 11, 11, NULL, 'hadir', 'rfid', '2026-12-02 08:07:58', ''),
	(126, 11, 12, NULL, 'hadir', 'rfid', '2026-12-02 08:08:20', ''),
	(127, 12, 13, NULL, 'hadir', 'rfid', '2026-11-05 08:14:11', ''),
	(128, 12, 14, NULL, 'hadir', 'rfid', '2026-11-05 08:16:16', ''),
	(129, 12, 15, NULL, 'hadir', 'rfid', '2026-11-05 08:20:33', ''),
	(130, 12, 16, NULL, 'izin', 'manual', '2026-11-05 08:08:37', ''),
	(131, 12, 17, NULL, 'hadir', 'rfid', '2026-11-05 08:07:49', ''),
	(132, 12, 18, NULL, 'hadir', 'rfid', '2026-11-05 08:20:11', ''),
	(133, 13, 13, NULL, 'sakit', 'manual', '2026-11-12 08:22:22', ''),
	(134, 13, 14, NULL, 'hadir', 'rfid', '2026-11-12 08:10:16', ''),
	(135, 13, 15, NULL, 'hadir', 'rfid', '2026-11-12 08:22:05', ''),
	(136, 13, 16, NULL, 'hadir', 'rfid', '2026-11-12 08:12:34', ''),
	(137, 13, 17, NULL, 'hadir', 'rfid', '2026-11-12 08:19:19', ''),
	(138, 13, 18, NULL, 'hadir', 'rfid', '2026-11-12 08:21:24', ''),
	(139, 14, 13, NULL, 'hadir', 'rfid', '2026-11-19 08:08:17', ''),
	(140, 14, 14, NULL, 'hadir', 'rfid', '2026-11-19 08:09:13', ''),
	(141, 14, 15, NULL, 'hadir', 'rfid', '2026-11-19 08:01:51', ''),
	(142, 14, 16, NULL, 'hadir', 'rfid', '2026-11-19 08:16:58', ''),
	(143, 14, 17, NULL, 'hadir', 'rfid', '2026-11-19 08:21:38', ''),
	(144, 14, 18, NULL, 'hadir', 'rfid', '2026-11-19 08:06:01', ''),
	(145, 15, 13, NULL, 'hadir', 'rfid', '2026-11-26 08:25:40', ''),
	(146, 15, 14, NULL, 'hadir', 'rfid', '2026-11-26 08:19:29', ''),
	(147, 15, 15, NULL, 'hadir', 'rfid', '2026-11-26 08:04:20', ''),
	(148, 15, 16, NULL, 'hadir', 'rfid', '2026-11-26 08:07:33', ''),
	(149, 15, 17, NULL, 'hadir', 'rfid', '2026-11-26 08:17:35', ''),
	(150, 15, 18, NULL, 'hadir', 'rfid', '2026-11-26 08:00:36', ''),
	(151, 16, 13, NULL, 'hadir', 'rfid', '2026-12-03 08:25:49', ''),
	(152, 16, 14, NULL, 'hadir', 'rfid', '2026-12-03 08:19:59', ''),
	(153, 16, 15, NULL, 'sakit', 'manual', '2026-12-03 08:10:07', ''),
	(154, 16, 16, NULL, 'hadir', 'rfid', '2026-12-03 08:18:57', ''),
	(155, 16, 17, NULL, 'izin', 'manual', '2026-12-03 08:15:50', ''),
	(156, 16, 18, NULL, 'hadir', 'rfid', '2026-12-03 08:05:36', ''),
	(157, 17, 1, NULL, 'hadir', 'rfid', '2026-12-11 08:00:10', ''),
	(158, 17, 2, NULL, 'hadir', 'rfid', '2026-12-11 08:01:11', ''),
	(159, 17, 3, NULL, 'hadir', 'rfid', '2026-12-11 08:02:12', ''),
	(160, 17, 4, NULL, 'hadir', 'rfid', '2026-12-11 08:03:13', ''),
	(161, 17, 6, NULL, 'hadir', 'rfid', '2026-12-11 08:05:15', ''),
	(162, 17, 7, NULL, 'hadir', 'rfid', '2026-12-11 08:06:16', ''),
	(163, 17, 5, 5, 'hadir', 'rfid', '2026-12-11 09:51:38', ''),
	(164, 17, 8, 8, 'hadir', 'rfid', '2026-12-11 09:51:52', ''),
	(165, 17, 9, 9, 'hadir', 'rfid', '2026-12-11 09:52:00', '');

-- Dumping structure for table taphadir.cards
CREATE TABLE IF NOT EXISTS `cards` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` int unsigned NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `registered_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uid` (`uid`),
  KEY `idx_card_student` (`student_id`),
  CONSTRAINT `fk_card_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table taphadir.cards: ~18 rows (approximately)
INSERT INTO `cards` (`id`, `uid`, `student_id`, `active`, `registered_at`) VALUES
	(1, '04A35F1C', 1, 1, '2026-12-11 09:12:39'),
	(2, '04B7218E', 2, 1, '2026-12-11 09:12:39'),
	(3, '04C19D42', 3, 1, '2026-12-11 09:12:39'),
	(4, '04D56AF0', 4, 1, '2026-12-11 09:12:39'),
	(5, '04E23B77', 5, 1, '2026-12-11 09:12:39'),
	(6, '04F9C41A', 6, 1, '2026-12-11 09:12:39'),
	(7, '04087ED3', 7, 0, '2026-12-11 09:12:39'),
	(8, '041A926B', 8, 1, '2026-12-11 09:12:39'),
	(9, '042CE835', 9, 1, '2026-12-11 09:12:39'),
	(10, '043D50A9', 10, 1, '2026-12-11 09:12:39'),
	(11, '044E6B12', 11, 1, '2026-12-11 09:12:39'),
	(12, '045F7C23', 12, 1, '2026-12-11 09:12:39'),
	(13, '046A8D34', 13, 1, '2026-12-11 09:12:39'),
	(14, '047B9E45', 14, 1, '2026-12-11 09:12:39'),
	(15, '048CAF56', 15, 1, '2026-12-11 09:12:39'),
	(16, '049DB067', 16, 1, '2026-12-11 09:12:39'),
	(17, '04AEC178', 17, 1, '2026-12-11 09:12:39'),
	(18, '04BFD289', 18, 1, '2026-12-11 09:12:39');

-- Dumping structure for table taphadir.classes
CREATE TABLE IF NOT EXISTS `classes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `wali_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `fk_class_wali` (`wali_id`),
  CONSTRAINT `fk_class_wali` FOREIGN KEY (`wali_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table taphadir.classes: ~2 rows (approximately)
INSERT INTO `classes` (`id`, `name`, `semester`, `wali_id`) VALUES
	(1, 'TRPL 3A', 'Semester 5', 2),
	(2, 'TRPL 3B', 'Semester 5', 3);

-- Dumping structure for table taphadir.class_sessions
CREATE TABLE IF NOT EXISTS `class_sessions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `class_id` int unsigned NOT NULL,
  `course` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meeting_no` int unsigned NOT NULL,
  `session_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('draft','active','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sess_date` (`session_date`),
  KEY `idx_sess_class_course` (`class_id`,`course`),
  CONSTRAINT `fk_sess_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table taphadir.class_sessions: ~18 rows (approximately)
INSERT INTO `class_sessions` (`id`, `class_id`, `course`, `meeting_no`, `session_date`, `start_time`, `end_time`, `status`, `created_by`) VALUES
	(1, 1, 'Pemrograman Web Lanjut', 1, '2026-10-23', '08:00:00', '10:30:00', 'closed', 1),
	(2, 1, 'Pemrograman Web Lanjut', 2, '2026-10-30', '08:00:00', '10:30:00', 'closed', 1),
	(3, 1, 'Pemrograman Web Lanjut', 3, '2026-11-06', '08:00:00', '10:30:00', 'closed', 1),
	(4, 1, 'Pemrograman Web Lanjut', 4, '2026-11-13', '08:00:00', '10:30:00', 'closed', 1),
	(5, 1, 'Pemrograman Web Lanjut', 5, '2026-11-20', '08:00:00', '10:30:00', 'closed', 1),
	(6, 1, 'Pemrograman Web Lanjut', 6, '2026-11-27', '08:00:00', '10:30:00', 'closed', 1),
	(7, 1, 'Pemrograman Web Lanjut', 7, '2026-12-04', '08:00:00', '10:30:00', 'closed', 1),
	(8, 1, 'Basis Data', 1, '2026-11-11', '13:00:00', '15:30:00', 'closed', 1),
	(9, 1, 'Basis Data', 2, '2026-11-18', '13:00:00', '15:30:00', 'closed', 1),
	(10, 1, 'Basis Data', 3, '2026-11-25', '13:00:00', '15:30:00', 'closed', 1),
	(11, 1, 'Basis Data', 4, '2026-12-02', '13:00:00', '15:30:00', 'closed', 1),
	(12, 2, 'Rekayasa Perangkat Lunak', 1, '2026-11-05', '09:00:00', '11:30:00', 'closed', 1),
	(13, 2, 'Rekayasa Perangkat Lunak', 2, '2026-11-12', '09:00:00', '11:30:00', 'closed', 1),
	(14, 2, 'Rekayasa Perangkat Lunak', 3, '2026-11-19', '09:00:00', '11:30:00', 'closed', 1),
	(15, 2, 'Rekayasa Perangkat Lunak', 4, '2026-11-26', '09:00:00', '11:30:00', 'closed', 1),
	(16, 2, 'Rekayasa Perangkat Lunak', 5, '2026-12-03', '09:00:00', '11:30:00', 'closed', 1),
	(17, 1, 'Pemrograman Web Lanjut', 8, '2026-12-11', '08:00:00', '17:00:00', 'active', 1),
	(18, 2, 'Rekayasa Perangkat Lunak', 6, '2026-12-11', '09:00:00', '11:30:00', 'draft', 1);

-- Dumping structure for table taphadir.students
CREATE TABLE IF NOT EXISTS `students` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nim` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `class_id` int unsigned NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nim` (`nim`),
  KEY `idx_student_class` (`class_id`),
  CONSTRAINT `fk_student_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table taphadir.students: ~18 rows (approximately)
INSERT INTO `students` (`id`, `nim`, `name`, `email`, `class_id`, `active`) VALUES
	(1, '2301001', 'Ahmad Fauzi Ramadhan', 'ahmad.001@manahijulhuda.ac.id', 1, 1),
	(2, '2301002', 'Alya Nur Rahmawati', 'alya.002@manahijulhuda.ac.id', 1, 1),
	(3, '2301003', 'Bagas Prasetyo', 'bagas.003@manahijulhuda.ac.id', 1, 1),
	(4, '2301004', 'Citra Ayu Lestari', 'citra.004@manahijulhuda.ac.id', 1, 1),
	(5, '2301005', 'Dimas Arya Pratama', 'dimas.005@manahijulhuda.ac.id', 1, 1),
	(6, '2301006', 'Elsa Fitriani', 'elsa.006@manahijulhuda.ac.id', 1, 1),
	(7, '2301007', 'Farhan Maulana', 'farhan.007@manahijulhuda.ac.id', 1, 1),
	(8, '2301008', 'Gina Salsabila', 'gina.008@manahijulhuda.ac.id', 1, 1),
	(9, '2301009', 'Hilman Nurzaman', 'hilman.009@manahijulhuda.ac.id', 1, 1),
	(10, '2301010', 'Intan Permatasari', 'intan.010@manahijulhuda.ac.id', 1, 1),
	(11, '2301011', 'Jaka Wiratama', 'jaka.011@manahijulhuda.ac.id', 1, 1),
	(12, '2301012', 'Kirana Putri Anggraeni', 'kirana.012@manahijulhuda.ac.id', 1, 1),
	(13, '2302001', 'Lutfi Hakim', 'lutfi.001@manahijulhuda.ac.id', 2, 1),
	(14, '2302002', 'Maya Sari Dewi', 'maya.002@manahijulhuda.ac.id', 2, 1),
	(15, '2302003', 'Naufal Rizky', 'naufal.003@manahijulhuda.ac.id', 2, 1),
	(16, '2302004', 'Olivia Tamara', 'olivia.004@manahijulhuda.ac.id', 2, 1),
	(17, '2302005', 'Putra Ramadhan', 'putra.005@manahijulhuda.ac.id', 2, 1),
	(18, '2302006', 'Qonita Azzahra', 'qonita.006@manahijulhuda.ac.id', 2, 1);

-- Dumping structure for table taphadir.tap_log
CREATE TABLE IF NOT EXISTS `tap_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `uid` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `session_id` int unsigned DEFAULT NULL,
  `student_id` int unsigned DEFAULT NULL,
  `result` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_log_time` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table taphadir.tap_log: ~6 rows (approximately)
INSERT INTO `tap_log` (`id`, `uid`, `session_id`, `student_id`, `result`, `ip`, `created_at`) VALUES
	(1, '04A35F1C', 17, 1, 'duplicate', '127.0.0.1', '2026-12-11 09:51:21'),
	(2, '04E23B77', 17, 5, 'success', '127.0.0.1', '2026-12-11 09:51:38'),
	(3, '041A926B', 17, 8, 'success', '127.0.0.1', '2026-12-11 09:51:52'),
	(4, '042CE835', 17, 9, 'success', '127.0.0.1', '2026-12-11 09:52:00'),
	(5, '04087ED3', 17, 7, 'inactive', '127.0.0.1', '2026-12-11 09:52:09'),
	(6, '04AAAAAA', 17, NULL, 'unregistered', '127.0.0.1', '2026-12-11 09:52:22'),
	(7, '046A8D34', 17, 13, 'not_member', '127.0.0.1', '2026-12-11 09:52:31');

-- Dumping structure for table taphadir.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','wali','kiosk') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'wali',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table taphadir.users: ~4 rows (approximately)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `active`, `created_at`) VALUES
	(1, 'Rudi Hartono', 'admin@taphadir.test', '$2y$10$5rWY4dHfDiJrpi6uxI6wKeXb687msmCrl/SiQXbI96Ac.JtL75Pq6', 'admin', 1, '2026-12-11 09:12:39'),
	(2, 'Dewi Lestari, M.Kom.', 'wali@taphadir.test', '$2y$10$A7zCTmTFX.57yHNpR5FoquOmwDebcxCNBxbkZ7hcr1AJJXeYAy4vu', 'wali', 1, '2026-12-11 09:12:39'),
	(3, 'Anwar Sadikin, M.T.', 'wali2@taphadir.test', '$2y$10$ASxY2if6XvzOoQbgLg9uje3pIxfnhpUmMvhPI6kGUFH4XL3fTMUxC', 'wali', 1, '2026-12-11 09:12:39'),
	(4, 'Kiosk Ruang Lab 1', 'kiosk@taphadir.test', '$2y$10$i7TARBrfIl.FhhqafjUqcO1CnflyofxtjtcyVwD.Ik38sk.IaATmi', 'kiosk', 1, '2026-12-11 09:12:39');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
