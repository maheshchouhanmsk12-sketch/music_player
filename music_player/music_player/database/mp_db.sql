-- phpMyAdmin SQL Dump (Aiven Cloud MySQL Compatible)
-- Database: `mp_db`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(150) NOT NULL DEFAULT 'Administrator',
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Default admin credentials: admin / admin123
--
INSERT IGNORE INTO `users` (`id`, `username`, `password`, `fullname`) VALUES
(1, 'admin', '$2y$10$wEjJ9wIGA2HyBiFrK.uRq.xxClm/VZR2p0N0IbPu15MUtZYhLUZH.', 'Administrator');

-- --------------------------------------------------------
-- Table structure for table `music_list`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `music_list` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `title` text NOT NULL,
  `description` text NOT NULL,
  `audio_path` text DEFAULT NULL,
  `image_path` text DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=8;

-- --------------------------------------------------------
-- Dumping data for table `music_list`
-- --------------------------------------------------------

INSERT IGNORE INTO `music_list` (`id`, `title`, `description`, `audio_path`, `image_path`, `date_created`, `date_updated`) VALUES
(1, 'Dance', 'Sample Audio 101', './audio/Danc.mp3?v=1645771470', './images/logo1.jpg?v=1645771470', '2022-02-25 14:44:30', '2022-02-25 15:06:12'),
(2, 'Summer', 'Sample Audio 102', './audio/Summer.mp3?v=1645771544', NULL, '2022-02-25 14:45:44', NULL),
(7, 'Head Candy', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Nullam feugiat sodales mattis. Quisque a tortor ultrices, viverra erat non, auctor diam. Mauris pulvinar sodales sagittis. Curabitur iaculis odio ac urna dictum, et vehicula nunc accumsan. Curabitur euismod in dolor eget rutrum. Morbi purus nunc, cursus in eleifend ut, vestibulum a dui. Vestibulum aliquet risus sit amet elementum eleifend. Vivamus scelerisque fringilla orci, sed elementum tortor placerat eu.', './audio/Head_Candy.mp3?v=1645777121', './images/logo1.jpg?v=1645777121', '2022-02-25 16:18:41', '2022-02-25 16:18:41');
