<?php
/**
 * FindIt - Database Connection Handler
 * Supports both SQLite and MySQL with seamless fallback and auto-migration
 */

function loadEnvFile(string $path): void {
    if (!is_file($path)) {
        return;
    }
    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || strpos($trimmed, '=') === false) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
        }
    }
}

loadEnvFile(dirname(__DIR__) . '/.env');

function getDbConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dbHost = getenv('DB_HOST') ?: '127.0.0.1';
    $dbPort = getenv('DB_PORT') ?: '3306';
    $dbName = getenv('DB_DATABASE') ?: 'findit';
    $dbUser = getenv('DB_USERNAME') ?: 'root';
    $dbPass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
    $driver = getenv('DB_DRIVER') ?: 'auto'; // 'mysql', 'sqlite', or 'auto'

    if ($driver === 'mysql' || $driver === 'auto') {
        try {
            try {
                // Connect directly to the database first (required on shared hosting like InfinityFree/cPanel)
                $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_TIMEOUT => 5,
                ]);
            } catch (Exception $dbEx) {
                // If database does not exist yet (e.g. local Laragon), try creating it
                $serverPdo = @new PDO("mysql:host={$dbHost};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 2,
                ]);
                $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

                $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            }
            initTables($pdo, 'mysql');
            return $pdo;
        } catch (Exception $e) {
            if ($driver === 'mysql') {
                throw new Exception("MySQL Connection failed: " . $e->getMessage());
            }
            // Auto fallback to SQLite
        }
    }

    // SQLite Setup
    $sqliteDir = dirname(__DIR__) . '/database';
    if (!is_dir($sqliteDir)) {
        mkdir($sqliteDir, 0777, true);
    }
    $sqliteFile = $sqliteDir . '/findit.sqlite';
    $pdo = new PDO('sqlite:' . $sqliteFile, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    initTables($pdo, 'sqlite');
    return $pdo;
}

function initTables(PDO $pdo, string $driver) {
    // Check if users table exists
    try {
        $check = $pdo->query("SELECT 1 FROM users LIMIT 1");
        if ($check !== false) {
            return; // Tables already initialized
        }
    } catch (Exception $e) {
        // Table doesn't exist, proceed to create
    }

    $autoInc = ($driver === 'sqlite') ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $nowDefault = ($driver === 'sqlite') ? "DATETIME DEFAULT CURRENT_TIMESTAMP" : "DATETIME DEFAULT CURRENT_TIMESTAMP";

    $queries = [
        // Users table
        "CREATE TABLE IF NOT EXISTS users (
            id {$autoInc},
            name VARCHAR(150) NOT NULL,
            nim_nip VARCHAR(50) NULL,
            role VARCHAR(50) DEFAULT 'Mahasiswa',
            campus VARCHAR(150) NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            phone VARCHAR(30) NULL,
            password VARCHAR(255) NOT NULL,
            avatar VARCHAR(255) NULL,
            is_admin TINYINT DEFAULT 0,
            created_at {$nowDefault}
        )",

        // Categories table
        "CREATE TABLE IF NOT EXISTS categories (
            id {$autoInc},
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            icon VARCHAR(50) NULL
        )",

        // Locations table
        "CREATE TABLE IF NOT EXISTS locations (
            id {$autoInc},
            name VARCHAR(150) NOT NULL,
            faculty VARCHAR(100) NULL,
            storage_point VARCHAR(150) NULL
        )",

        // Items table (Reports)
        "CREATE TABLE IF NOT EXISTS items (
            id {$autoInc},
            item_code VARCHAR(50) NOT NULL UNIQUE,
            type VARCHAR(20) NOT NULL, -- 'hilang' (Barang Hilang) or 'temuan' (Barang Temuan)
            title VARCHAR(255) NOT NULL,
            category_id INT NULL,
            category_name VARCHAR(100) NULL,
            event_date DATE NOT NULL,
            event_time VARCHAR(20) NULL,
            location_name VARCHAR(150) NOT NULL,
            specific_location VARCHAR(255) NULL,
            storage_location VARCHAR(150) NULL,
            item_condition VARCHAR(100) NULL,
            description TEXT NOT NULL,
            secret_features TEXT NOT NULL, -- Ciri khusus rahasia
            primary_image VARCHAR(255) NULL,
            images TEXT NULL, -- JSON array of image URLs
            reporter_id INT NULL,
            reporter_name VARCHAR(150) NOT NULL,
            reporter_phone VARCHAR(30) NOT NULL,
            reporter_email VARCHAR(150) NOT NULL,
            status VARCHAR(30) DEFAULT 'Menunggu Verifikasi', -- 'Menunggu Verifikasi', 'Dipublikasikan', 'Selesai', 'Dibatalkan'
            created_at {$nowDefault}
        )",

        // Claims table
        "CREATE TABLE IF NOT EXISTS claims (
            id {$autoInc},
            claim_code VARCHAR(50) NOT NULL UNIQUE,
            item_id INT NOT NULL,
            user_id INT NULL,
            claimant_name VARCHAR(150) NOT NULL,
            claimant_email VARCHAR(150) NOT NULL,
            claimant_phone VARCHAR(30) NOT NULL,
            secret_features TEXT NOT NULL,
            proof_images TEXT NULL, -- JSON array of uploaded proof files
            status VARCHAR(50) DEFAULT 'Menunggu Verifikasi', 
            -- 'Menunggu Verifikasi', 'Sedang Diproses', 'Klaim Disetujui', 'Klaim Ditolak', 'Barang Telah Diambil', 'Dibatalkan'
            admin_notes TEXT NULL,
            pickup_location VARCHAR(150) NULL,
            submitted_at {$nowDefault},
            verified_at DATETIME NULL,
            approved_at DATETIME NULL,
            completed_at DATETIME NULL,
            cancelled_at DATETIME NULL
        )",

        // Inquiries / Help Contact messages table
        "CREATE TABLE IF NOT EXISTS inquiries (
            id {$autoInc},
            name VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            topic VARCHAR(100) NOT NULL,
            message TEXT NOT NULL,
            created_at {$nowDefault}
        )"
    ];

    foreach ($queries as $sql) {
        $pdo->exec($sql);
    }

    // Auto-seed initial data
    require_once dirname(__DIR__) . '/database/seed.php';
    seedInitialData($pdo);
}

