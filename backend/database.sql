-- ====================================================================
-- Database Absensi Karyawan & Kepala Cabang Mandiri Taspen KCP Cibinong
-- Konfigurasi Default Laragon MySQL (Host: 127.0.0.1:3306, User: root)
-- ====================================================================

CREATE DATABASE IF NOT EXISTS `db_absensi_tugas2` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_absensi_tugas2`;

-- 1. TABEL PENGGUNA (USERS)
CREATE TABLE IF NOT EXISTS `users` (
  `id` VARCHAR(64) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `birth_date` DATE DEFAULT NULL,
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `avatar` LONGTEXT DEFAULT NULL,
  `gender` VARCHAR(30) DEFAULT NULL,
  `domicile` VARCHAR(100) DEFAULT NULL,
  `specialization` VARCHAR(100) DEFAULT NULL,
  `institution` VARCHAR(100) DEFAULT NULL,
  `is_phone_verified` TINYINT(1) DEFAULT 0,
  `is_email_verified` TINYINT(1) DEFAULT 1,
  `role` ENUM('karyawan', 'kepala_cabang') NOT NULL DEFAULT 'karyawan',
  `password_salt` VARCHAR(255) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_username` (`username`),
  UNIQUE KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. TABEL ABSENSI KEHADIRAN & LEMBUR (ATTENDANCE)
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` VARCHAR(64) NOT NULL,
  `user_id` VARCHAR(64) NOT NULL,
  `employee_name` VARCHAR(100) NOT NULL,
  `date` DATE NOT NULL,
  `check_in` VARCHAR(10) DEFAULT NULL,
  `check_out` VARCHAR(10) DEFAULT NULL,
  `overtime_check_in` VARCHAR(10) DEFAULT NULL,
  `overtime_check_out` VARCHAR(10) DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `check_in_location` JSON DEFAULT NULL,
  `check_out_location` JSON DEFAULT NULL,
  `overtime_check_in_location` JSON DEFAULT NULL,
  `overtime_check_out_location` JSON DEFAULT NULL,
  `check_in_photo` LONGTEXT DEFAULT NULL,
  `check_out_photo` LONGTEXT DEFAULT NULL,
  `overtime_check_in_photo` LONGTEXT DEFAULT NULL,
  `overtime_check_out_photo` LONGTEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_att_user_date` (`user_id`, `date`),
  KEY `idx_att_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. TABEL PERMOHONAN CUTI KARYAWAN (LEAVE_REQUESTS)
CREATE TABLE IF NOT EXISTS `leave_requests` (
  `id` VARCHAR(64) NOT NULL,
  `user_id` VARCHAR(64) NOT NULL,
  `employee_name` VARCHAR(100) NOT NULL,
  `leave_type` VARCHAR(100) NOT NULL DEFAULT 'Cuti Tahunan',
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `days` DECIMAL(4, 1) NOT NULL DEFAULT 1.0,
  `reason` TEXT NOT NULL,
  `emergency_contact` VARCHAR(100) DEFAULT NULL,
  `supervisor_name` VARCHAR(100) DEFAULT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Menunggu Persetujuan Atasan',
  `approved_by` VARCHAR(100) DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `approval_note` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_leave_user` (`user_id`),
  KEY `idx_leave_status` (`status`),
  KEY `idx_leave_start` (`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. TABEL PERMOHONAN IZIN HARIAN & DISPENSASI (PERMISSION_REQUESTS)
CREATE TABLE IF NOT EXISTS `permission_requests` (
  `id` VARCHAR(64) NOT NULL,
  `user_id` VARCHAR(64) NOT NULL,
  `employee_name` VARCHAR(100) NOT NULL,
  `permission_type` VARCHAR(100) NOT NULL DEFAULT 'Izin Terlambat',
  `date` DATE NOT NULL,
  `duration` VARCHAR(100) DEFAULT NULL,
  `time_range` VARCHAR(100) DEFAULT NULL,
  `reason` TEXT NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Menunggu Persetujuan Atasan',
  `approved_by` VARCHAR(100) DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `approval_note` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_perm_user` (`user_id`),
  KEY `idx_perm_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TABEL KODE VERIFIKASI OTP (SESUAI STANDAR FONNTE GATEWAY)
CREATE TABLE IF NOT EXISTS `otp` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nomor` VARCHAR(100) NOT NULL,
  `otp` INT(4) NOT NULL,
  `waktu` INT(20) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nomor` (`nomor`),
  KEY `idx_waktu` (`waktu`)
) ENGINE = InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. TABEL PENGUMUMAN OPERASIONAL & ACARA RESMI CABANG
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` VARCHAR(64) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `letter_number` VARCHAR(120) DEFAULT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'Pengumuman Operasional',
  `event_date` DATE DEFAULT NULL,
  `content` TEXT DEFAULT NULL,
  `file_name` VARCHAR(255) DEFAULT NULL,
  `file_path` VARCHAR(500) DEFAULT NULL,
  `file_mime` VARCHAR(120) DEFAULT NULL,
  `file_size` BIGINT DEFAULT 0,
  `created_by` VARCHAR(120) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ann_active_created` (`is_active`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. TABEL KEBIJAKAN OPERASIONAL & BATASAN LEMBUR CABANG
CREATE TABLE IF NOT EXISTS `branch_policy` (
  `id` INT NOT NULL DEFAULT 1,
  `checkin_time` VARCHAR(10) NOT NULL DEFAULT '07:30',
  `late_tolerance` INT NOT NULL DEFAULT 15,
  `checkout_time` VARCHAR(10) NOT NULL DEFAULT '17:00',
  `geofence_radius` INT NOT NULL DEFAULT 100,
  `overtime_start_time` VARCHAR(10) NOT NULL DEFAULT '17:00',
  `overtime_end_time` VARCHAR(10) NOT NULL DEFAULT '21:00',
  `overtime_max_minutes` INT NOT NULL DEFAULT 180,
  `overtime_warning_minutes` INT NOT NULL DEFAULT 15,
  `auto_checkout_enabled` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. TABEL ARSIPAN CADANGAN OTOMATIS DATABASE & EXCEL
CREATE TABLE IF NOT EXISTS `archive_backups` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `backup_key` VARCHAR(100) NOT NULL,
  `trigger_reason` VARCHAR(120) NOT NULL DEFAULT 'auto',
  `record_summary` VARCHAR(255) NOT NULL DEFAULT '',
  `payload_json` LONGTEXT NOT NULL,
  `csv_excel` LONGTEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_archive_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


