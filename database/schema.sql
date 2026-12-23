-- ============================================================
-- Database Schema: SiRahmat (MMTC Radio 107.7 FM & AI Agent Rahmat)
-- Charset: utf8mb4_unicode_ci
-- ============================================================

CREATE DATABASE IF NOT EXISTS `sirahmat`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sirahmat`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `chat_messages`;
DROP TABLE IF EXISTS `loans`;
DROP TABLE IF EXISTS `equipment`;
DROP TABLE IF EXISTS `broadcast_schedules`;
DROP TABLE IF EXISTS `radio_profile`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Pengguna (Mahasiswa & Admin Staf Teknik)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('mahasiswa', 'admin') NOT NULL DEFAULT 'mahasiswa',
  `nim` VARCHAR(40) NULL,
  `divisi_prodi` VARCHAR(100) NULL,
  `no_hp` VARCHAR(30) NULL,
  `avatar` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Profil Stasiun Radio (Sumber data radio.mmtc.ac.id)
CREATE TABLE `radio_profile` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `station_name` VARCHAR(100) NOT NULL,
  `frequency` VARCHAR(30) NOT NULL,
  `tagline` VARCHAR(160) NOT NULL,
  `website_url` VARCHAR(120) NOT NULL,
  `studio_location` VARCHAR(200) NOT NULL,
  `vault_hours` VARCHAR(100) NOT NULL,
  `max_loan_days` INT NOT NULL DEFAULT 3,
  `about_text` TEXT NOT NULL,
  `loan_rules` TEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Jadwal Siaran
CREATE TABLE `broadcast_schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_title` VARCHAR(140) NOT NULL,
  `host_name` VARCHAR(120) NOT NULL,
  `genre` VARCHAR(80) NOT NULL,
  `day_of_week` ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `studio_room` VARCHAR(80) NOT NULL DEFAULT 'Studio Utama 107.7 FM',
  `status` ENUM('on_air','terjadwal','selesai') NOT NULL DEFAULT 'terjadwal',
  `is_priority_event` TINYINT(1) NOT NULL DEFAULT 0,
  `thumbnail` VARCHAR(255) NULL,
  `description` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_schedules_day_status` (`day_of_week`, `status`),
  KEY `idx_schedules_priority` (`is_priority_event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Inventaris Alat (Equipment Vault)
CREATE TABLE `equipment` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `category` ENUM('Mikrofon','Audio Recorder','Mixer & Interface','Headphone','Kabel & Stand') NOT NULL,
  `badge_label` VARCHAR(40) NOT NULL,
  `short_desc` VARCHAR(200) NOT NULL,
  `spec_1_label` VARCHAR(50) NULL,
  `spec_1_value` VARCHAR(60) NULL,
  `spec_1_sub` VARCHAR(60) NULL,
  `spec_2_label` VARCHAR(50) NULL,
  `spec_2_value` VARCHAR(60) NULL,
  `spec_2_sub` VARCHAR(60) NULL,
  `spec_3_label` VARCHAR(50) NULL,
  `spec_3_value` VARCHAR(60) NULL,
  `spec_3_sub` VARCHAR(60) NULL,
  `kit_items` TEXT NULL,
  `locker_location` VARCHAR(80) NOT NULL DEFAULT 'Loker #01 (Teknik)',
  `total_units` INT UNSIGNED NOT NULL DEFAULT 1,
  `maintenance_units` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_studio_only` TINYINT(1) NOT NULL DEFAULT 0,
  `image` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_equipment_code` (`code`),
  KEY `idx_equipment_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Peminjaman Alat
CREATE TABLE `loans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_code` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `equipment_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NOT NULL,
  `purpose` VARCHAR(120) NOT NULL,
  `notes` TEXT NULL,
  `attachment_path` VARCHAR(255) NULL,
  `status` ENUM('pending','disetujui','dipinjam','dikembalikan','terlambat','ditolak','dibatalkan') NOT NULL DEFAULT 'pending',
  `rejection_reason` TEXT NULL,
  `alternative_note` TEXT NULL,
  `approved_by` INT UNSIGNED NULL,
  `approved_at` DATETIME NULL,
  `checked_out_at` DATETIME NULL,
  `returned_at` DATETIME NULL,
  `return_condition` VARCHAR(120) NULL,
  `source` ENUM('form','rahmat_ai') NOT NULL DEFAULT 'form',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_loans_ticket` (`ticket_code`),
  KEY `idx_loans_status_dates` (`status`, `start_datetime`, `end_datetime`),
  KEY `idx_loans_user` (`user_id`),
  KEY `idx_loans_equipment` (`equipment_id`),
  CONSTRAINT `fk_loans_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_loans_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_loans_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Riwayat Chat AI Agent Rahmat
CREATE TABLE `chat_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `sender` ENUM('user','rahmat') NOT NULL,
  `message_text` TEXT NOT NULL,
  `booking_payload` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chat_user_time` (`user_id`, `created_at`),
  CONSTRAINT `fk_chat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Notifikasi Pengguna
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `loan_id` INT UNSIGNED NULL,
  `title` VARCHAR(120) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','approved','rejected','reminder','conflict') NOT NULL DEFAULT 'info',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notif_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Audit Log & Sinkronisasi
CREATE TABLE `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_user_id` INT UNSIGNED NULL,
  `action` VARCHAR(80) NOT NULL,
  `entity_type` VARCHAR(40) NOT NULL,
  `entity_id` INT UNSIGNED NULL,
  `details` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`, `created_at`),
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

