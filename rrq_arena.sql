-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 30, 2026 at 06:43 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/* Ensure database exists and select it for import */
CREATE DATABASE IF NOT EXISTS `rrq_arena` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `rrq_arena`;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rrq_arena`
--

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gallery`
--

INSERT INTO `gallery` (`id`, `title`, `image_path`, `created_at`) VALUES
(1, 'Main Arena Setup', 'assets/images/galery/bg1.jpg', '2026-01-23 01:03:08'),
(2, 'Community Meetup 2024', 'assets/images/galery/bg2.jpg', '2026-01-23 01:03:08'),
(3, 'VIP Room Experience', 'assets/images/galery/bg3.jpg', '2026-01-23 01:03:08'),
(4, 'Weekend Tournament Action', 'assets/images/galery/bg4.jpg', '2026-01-23 01:03:08');

-- --------------------------------------------------------

--
-- Table structure for table `match_results`
--

CREATE TABLE `match_results` (
  `id` int(10) UNSIGNED NOT NULL,
  `tournament_id` int(10) UNSIGNED NOT NULL,
  `stage` enum('qualifier','swiss_stage','grand_final') NOT NULL,
  `stage_format` enum('bo1','bo3','bo5') NOT NULL DEFAULT 'bo3',
  `round` int(11) NOT NULL,
  `match_date` datetime NOT NULL,
  `team_a_id` int(10) UNSIGNED NOT NULL,
  `team_b_id` int(10) UNSIGNED NOT NULL,
  `winner_id` int(10) UNSIGNED DEFAULT NULL,
  `score_a` int(11) DEFAULT 0,
  `score_b` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mlbb_rosters`
--

CREATE TABLE `mlbb_rosters` (
  `id` int(10) UNSIGNED NOT NULL,
  `team_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `player_id` int(10) UNSIGNED NOT NULL,
  `role` enum('main_1','main_2','main_3','main_4','main_5','sub_1') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) NOT NULL COMMENT 'Path gambar berita',
  `type` enum('rrq_global','rrq_arena','esport_umum') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `partners`
--

CREATE TABLE `partners` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `logo_path` varchar(255) NOT NULL,
  `website_url` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `partners`
--

INSERT INTO `partners` (`id`, `name`, `description`, `logo_path`, `website_url`) VALUES
(1, 'realme', 'Official Smartphone Partner yang mendukung performa gaming maksimal bagi para pemain di RRQ Arena.', 'assets/images/partners/realme.png', 'https://www.realme.com/id'),
(2, 'ROG', 'Penyedia hardware gaming kasta tertinggi untuk memastikan pengalaman bermain tanpa lag.', 'assets/images/partners/rog.png', 'https://rog.asus.com'),
(3, 'Biznet', 'Infrastruktur internet ultra-cepat yang menjadi tulang punggung konektivitas di seluruh area RRQ Arena.', 'assets/images/partners/biznet.png', 'https://www.biznetnetworks.com'),
(4, 'Ayana', 'Partner hospitality yang mendukung kenyamanan akomodasi bagi tamu dan atlet esports.', 'assets/images/partners/ayana.png', 'https://www.ayana.com'),
(5, 'Pop Mie', 'Penyedia konsumsi cepat saji yang menemani momen seru komunitas saat menonton turnamen.', 'assets/images/partners/popmie.png', 'https://www.popmie.com'),
(6, 'Sukro', 'Snack resmi yang selalu hadir dalam setiap aktivitas komunitas di RRQ Arena Manado.', 'assets/images/partners/sukro.png', 'https://www.instagram.com/sukro?igsh=eWt6MWU5cHNkMGti'),
(7, 'Virtu Digital', 'Partner strategis dalam pengembangan aset digital dan inovasi teknologi di ekosistem lokal.', 'assets/images/partners/virtu.png', 'https://virtuhealth.id/'),
(8, 'Goda', 'Solusi mobilitas listrik ramah lingkungan untuk operasional dan gaya hidup komunitas.', 'assets/images/partners/goda.png', 'https://www.instagram.com/godaindonesia/'),
(9, 'ShopeePay', 'Solusi pembayaran digital terintegrasi untuk memudahkan transaksi non-tunai (cashless) di cafe dan area gaming RRQ Arena Manado.', 'assets/images/partners/shopeepay.png', 'https://app.shopeepay.co.id/u/hUtTe5B');

-- --------------------------------------------------------

--
-- Table structure for table `players`
--

CREATE TABLE `players` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `mlbb_uid` varchar(50) NOT NULL,
  `mlbb_rank` varchar(50) NOT NULL,
  `mythic_stars` int(11) DEFAULT 0,
  `weekly_entry_count` int(11) DEFAULT 0,
  `last_weekly_reset` date DEFAULT NULL,
  `mlbb_profile_img` varchar(255) DEFAULT NULL,
  `efootball_wins` int(11) DEFAULT 0,
  `efootball_losses` int(11) DEFAULT 0,
  `tekken_wins` int(11) DEFAULT 0,
  `tekken_losses` int(11) DEFAULT 0,
  `mlbb_wins` int(11) DEFAULT 0,
  `mlbb_losses` int(11) DEFAULT 0,
  `verification_status` enum('verified','pending','rejected') NOT NULL DEFAULT 'verified'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `id` int(10) UNSIGNED NOT NULL,
  `team_name` varchar(100) NOT NULL,
  `tagline` varchar(150) DEFAULT NULL,
  `captain_user_id` int(10) UNSIGNED DEFAULT NULL,
  `current_points` int(11) DEFAULT 0,
  `win_rate` decimal(5,2) DEFAULT 0.00,
  `current_streak` varchar(10) DEFAULT 'N/A',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tournaments`
--

CREATE TABLE `tournaments` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `game_category` enum('mlbb','efootball','tekken') NOT NULL,
  `type` enum('weekly','monthly') NOT NULL,
  `subtype` enum('rookie','semipro') NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `reg_deadline` datetime NOT NULL,
  `is_offline` tinyint(1) NOT NULL DEFAULT 1,
  `location_venue` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `cost_type` enum('free','paid') NOT NULL DEFAULT 'paid',
  `registration_fee` decimal(10,2) DEFAULT 0.00,
  `prize_pool_playoff` decimal(15,2) DEFAULT 0.00,
  `prize_1st` decimal(15,2) DEFAULT 0.00,
  `prize_2nd` decimal(15,2) DEFAULT 0.00,
  `prize_3rd_4th` decimal(15,2) DEFAULT 0.00,
  `max_teams_per_day` int(11) NOT NULL DEFAULT 4,
  `banlist_pros` tinyint(1) NOT NULL DEFAULT 1,
  `banned_players` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`banned_players`)),
  `status` enum('upcoming','ongoing','finished') NOT NULL,
  `banner_url` varchar(255) DEFAULT NULL,
  `created_by_user_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tournaments`
--

INSERT INTO `tournaments` (`id`, `title`, `game_category`, `type`, `subtype`, `start_date`, `end_date`, `reg_deadline`, `is_offline`, `location_venue`, `description`, `cost_type`, `registration_fee`, `prize_pool_playoff`, `prize_1st`, `prize_2nd`, `prize_3rd_4th`, `max_teams_per_day`, `banlist_pros`, `banned_players`, `status`, `banner_url`, `created_by_user_id`, `created_at`) VALUES
(1, 'RRQ VS EVOS', 'mlbb', 'weekly', 'rookie', '2025-12-10 10:10:00', '2025-12-10 15:15:00', '2025-12-05 10:10:00', 1, 'RRQ ARENA', 'Riot Games presents VALORANT: a 5v5 character-based tactical FPS where precise gunplay meets unique agent abilities. Learn about VALORANT and its st', 'paid', 6500.00, 0.00, 1000000.00, 100000.00, 1000.00, 8, 1, '[9,1]', 'upcoming', '/RRQArena/assets/images/turnamen/tournament_1763513746.jpg', 1, '2025-11-19 00:55:46'),
(2, 'TOURNAMENT EFOOTBALL', 'efootball', 'monthly', 'semipro', '2025-10-10 15:15:00', '2025-12-15 16:16:00', '2025-09-12 10:10:00', 1, 'RRQ ARENA', 'DELETE FROM tournaments WHERE subtype = \'playoff\';', 'paid', 6000.00, 200000.00, 100000.00, 10000.00, 1000.00, 8, 1, '[9]', 'upcoming', '/RRQArena/assets/images/turnamen/tournament_1763514393.webp', 1, '2025-11-19 01:06:33');

-- --------------------------------------------------------

--
-- Table structure for table `tournament_registrations`
--

CREATE TABLE `tournament_registrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `tournament_id` int(10) UNSIGNED NOT NULL,
  `team_id` int(10) UNSIGNED NOT NULL,
  `registration_date` datetime DEFAULT current_timestamp(),
  `payment_status` enum('pending','paid','free') NOT NULL DEFAULT 'pending',
  `registration_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `calculated_category` enum('rookie','semipro') NOT NULL,
  `day_slot` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `is_email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_img` varchar(255) DEFAULT '/RRQArena/assets/images/default_profile.png',
  `last_img_upload` datetime DEFAULT '2000-01-01 00:00:00',
  `phone` varchar(20) DEFAULT NULL,
  `domicile` varchar(100) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `last_username_change` datetime DEFAULT '2000-01-01 00:00:00',
  `date_of_birth` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `is_email_verified`, `created_at`, `profile_img`, `last_img_upload`, `phone`, `domicile`, `full_name`, `last_username_change`, `date_of_birth`) VALUES
(1, 'hariee', 'hansca24@gmail.com', '$2y$10$4K5rWqNLOLBxAg6piKJrlOt70Prph4hHXjRxjjNe5p509JVHVY9mi', 'admin', 1, '2025-11-11 01:30:44', '/RRQArena/assets/images/profile_player/user_1_1762832188.png', '2025-11-11 11:36:28', '0812838183', 'manado', 'hans arief', '2025-11-11 11:36:42', NULL),
(9, 'hansarief_', 'firecatsgt@gmail.com', '$2y$10$VlksZdDze9oS8cZ6.hBRLOmsUvkHadoomk2YqaZBAHdJ8i3pbuXPK', 'user', 1, '2025-11-13 01:22:38', '/RRQArena/assets/images/default_profile.png', '2000-01-01 00:00:00', NULL, NULL, NULL, '2000-01-01 00:00:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `verification_tokens`
--

CREATE TABLE `verification_tokens` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token` varchar(64) NOT NULL,
  `type` enum('email','password') NOT NULL,
  `new_value` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `match_results`
--
ALTER TABLE `match_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tournament_id` (`tournament_id`),
  ADD KEY `team_a_id` (`team_a_id`),
  ADD KEY `team_b_id` (`team_b_id`),
  ADD KEY `winner_id` (`winner_id`);

--
-- Indexes for table `mlbb_rosters`
--
ALTER TABLE `mlbb_rosters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_team_slot` (`team_id`,`role`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `player_id` (`player_id`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `partners`
--
ALTER TABLE `partners`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `players`
--
ALTER TABLE `players`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `mlbb_uid` (`mlbb_uid`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `team_name` (`team_name`),
  ADD KEY `captain_user_id` (`captain_user_id`);

--
-- Indexes for table `tournaments`
--
ALTER TABLE `tournaments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by_user_id` (`created_by_user_id`);

--
-- Indexes for table `tournament_registrations`
--
ALTER TABLE `tournament_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_registration` (`tournament_id`,`team_id`),
  ADD KEY `team_id` (`team_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `verification_tokens`
--
ALTER TABLE `verification_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `match_results`
--
ALTER TABLE `match_results`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mlbb_rosters`
--
ALTER TABLE `mlbb_rosters`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `partners`
--
ALTER TABLE `partners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `players`
--
ALTER TABLE `players`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tournaments`
--
ALTER TABLE `tournaments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tournament_registrations`
--
ALTER TABLE `tournament_registrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `verification_tokens`
--
ALTER TABLE `verification_tokens`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `match_results`
--
ALTER TABLE `match_results`
  ADD CONSTRAINT `match_results_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `match_results_ibfk_2` FOREIGN KEY (`team_a_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `match_results_ibfk_3` FOREIGN KEY (`team_b_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `match_results_ibfk_4` FOREIGN KEY (`winner_id`) REFERENCES `teams` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `mlbb_rosters`
--
ALTER TABLE `mlbb_rosters`
  ADD CONSTRAINT `mlbb_rosters_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mlbb_rosters_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mlbb_rosters_ibfk_3` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `players`
--
ALTER TABLE `players`
  ADD CONSTRAINT `players_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teams`
--
ALTER TABLE `teams`
  ADD CONSTRAINT `teams_ibfk_1` FOREIGN KEY (`captain_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tournaments`
--
ALTER TABLE `tournaments`
  ADD CONSTRAINT `tournaments_ibfk_1` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tournament_registrations`
--
ALTER TABLE `tournament_registrations`
  ADD CONSTRAINT `tournament_registrations_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tournament_registrations_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `verification_tokens`
--
ALTER TABLE `verification_tokens`
  ADD CONSTRAINT `verification_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
