-- FindIt MySQL Schema
CREATE DATABASE IF NOT EXISTS `findit` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `findit`;

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `nim_nip` VARCHAR(50) NULL,
    `role` VARCHAR(50) DEFAULT 'Mahasiswa',
    `campus` VARCHAR(150) NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(30) NULL,
    `password` VARCHAR(255) NOT NULL,
    `avatar` VARCHAR(255) NULL,
    `is_admin` TINYINT DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories table
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `icon` VARCHAR(50) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Locations table
CREATE TABLE IF NOT EXISTS `locations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `faculty` VARCHAR(100) NULL,
    `storage_point` VARCHAR(150) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Items table (Lost & Found reports)
CREATE TABLE IF NOT EXISTS `items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `item_code` VARCHAR(50) NOT NULL UNIQUE,
    `type` VARCHAR(20) NOT NULL, -- 'hilang' or 'temuan'
    `title` VARCHAR(255) NOT NULL,
    `category_id` INT NULL,
    `category_name` VARCHAR(100) NULL,
    `event_date` DATE NOT NULL,
    `event_time` VARCHAR(20) NULL,
    `location_name` VARCHAR(150) NOT NULL,
    `specific_location` VARCHAR(255) NULL,
    `storage_location` VARCHAR(150) NULL,
    `item_condition` VARCHAR(100) NULL,
    `description` TEXT NOT NULL,
    `secret_features` TEXT NOT NULL,
    `primary_image` VARCHAR(255) NULL,
    `images` TEXT NULL,
    `reporter_id` INT NULL,
    `reporter_name` VARCHAR(150) NOT NULL,
    `reporter_phone` VARCHAR(30) NOT NULL,
    `reporter_email` VARCHAR(150) NOT NULL,
    `status` VARCHAR(30) DEFAULT 'Dipublikasikan',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Claims table
CREATE TABLE IF NOT EXISTS `claims` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `claim_code` VARCHAR(50) NOT NULL UNIQUE,
    `item_id` INT NOT NULL,
    `user_id` INT NULL,
    `claimant_name` VARCHAR(150) NOT NULL,
    `claimant_email` VARCHAR(150) NOT NULL,
    `claimant_phone` VARCHAR(30) NOT NULL,
    `secret_features` TEXT NOT NULL,
    `proof_images` TEXT NULL,
    `status` VARCHAR(50) DEFAULT 'Menunggu Verifikasi',
    `admin_notes` TEXT NULL,
    `pickup_location` VARCHAR(150) NULL,
    `submitted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `verified_at` DATETIME NULL,
    `approved_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `cancelled_at` DATETIME NULL,
    INDEX (`item_id`),
    INDEX (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inquiries table
CREATE TABLE IF NOT EXISTS `inquiries` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `topic` VARCHAR(100) NOT NULL,
    `message` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

