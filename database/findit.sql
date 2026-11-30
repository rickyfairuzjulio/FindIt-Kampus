-- FindIt MySQL Schema
-- Opsional (aktifkan jika import ke server MySQL lokal baru):
-- CREATE DATABASE IF NOT EXISTS `findit` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `findit`;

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


-- --------------------------------------------------------
-- Data Awal (Seed Data FindIt - UIN Walisongo Semarang)
-- --------------------------------------------------------

-- Data tabel `users` (3 baris)
INSERT INTO `users` (`id`, `name`, `nim_nip`, `role`, `campus`, `email`, `phone`, `password`, `avatar`, `is_admin`, `created_at`) VALUES (1, 'Rian Pratama', '21010120140001', 'Mahasiswa', 'UIN Walisongo Semarang', 'rian@students.uinws.ac.id', '081234567890', '$2y$12$SSfCY.jPvN3rb4mPxGIaaOwa6wg6Q0DITwWW4FHpZRZJYhSu/0yFK', NULL, 0, '2026-11-14 02:42:01');
INSERT INTO `users` (`id`, `name`, `nim_nip`, `role`, `campus`, `email`, `phone`, `password`, `avatar`, `is_admin`, `created_at`) VALUES (2, 'Siti Nurhaliza', '21020120130045', 'Mahasiswa', 'UIN Walisongo Semarang', 'siti@students.uinws.ac.id', '081398765432', '$2y$12$SSfCY.jPvN3rb4mPxGIaaOwa6wg6Q0DITwWW4FHpZRZJYhSu/0yFK', NULL, 0, '2026-11-14 02:42:01');
INSERT INTO `users` (`id`, `name`, `nim_nip`, `role`, `campus`, `email`, `phone`, `password`, `avatar`, `is_admin`, `created_at`) VALUES (3, 'Admin Satpam Pusat', '198503122010121002', 'Tenaga Kependidikan / Staf', 'UIN Walisongo Semarang', 'admin@findit.id', '081122334455', '$2y$12$SSfCY.jPvN3rb4mPxGIaaOwa6wg6Q0DITwWW4FHpZRZJYhSu/0yFK', NULL, 1, '2026-11-14 02:42:02');

-- Data tabel `categories` (8 baris)
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES (1, 'Elektronik & Gadget', 'elektronik', 'laptop');
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES (2, 'Identitas & Dokumen', 'identitas', 'id-card');
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES (3, 'Dompet & Uang', 'dompet', 'wallet');
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES (4, 'Kunci & Aksesori Kendaraan', 'kunci', 'key');
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES (5, 'Tas, Ransel & Koper', 'tas', 'briefcase');
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES (6, 'Pakaian & Jaket', 'pakaian', 'shirt');
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES (7, 'Alat Tulis & Buku', 'alat-tulis', 'book-open');
INSERT INTO `categories` (`id`, `name`, `slug`, `icon`) VALUES (8, 'Lain-lain', 'lainnya', 'box');

-- Data tabel `locations` (19 baris)
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (1, 'Rektorat lama', 'Kampus 1', 'Pos Satpam Kampus 1');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (2, 'Auditorium 1', 'Kampus 1', 'Pos Satpam Kampus 1');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (3, 'Masjid Baitul Huda Kampus I', 'Kampus 1', 'Kantor Takmir / Pos Satpam Kampus 1');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (4, 'Klinik Pratama UIN Walisongo', 'Kampus 1', 'Resepsionis Klinik / Pos Satpam Kampus 1');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (5, 'Perpustakaan Pascasarjana', 'Kampus 1', 'Lobi Perpustakaan Pascasarjana');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (6, 'Fakultas Ilmu Tarbiyah dan Keguruan (FITK)', 'Kampus 2', 'Pos Satpam Kampus 2');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (7, 'Fakultas Ushuluddin dan Humaniora (FUHUM)', 'Kampus 2', 'Pos Satpam Kampus 2');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (8, 'Sebagian area Fakultas Sains dan Teknologi (FST)', 'Kampus 2', 'Pos Satpam Kampus 2');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (9, 'Ma\'had Al-Jami\'ah (Tower A dan B)', 'Kampus 2', 'Pos Keamanan Ma\'had Al-Jami\'ah');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (10, 'Fakultas Ekonomi dan Bisnis Islam (FEBI)', 'Kampus 3', 'Pos Satpam Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (11, 'Fakultas Dakwah dan Komunikasi (FDK)', 'Kampus 3', 'Pos Satpam Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (12, 'Fakultas Syariah dan Hukum (FSH)', 'Kampus 3', 'Pos Satpam Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (13, 'Fakultas Ilmu Sosial dan Ilmu Politik (FISIP)', 'Kampus 3', 'Pos Satpam Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (14, 'Fakultas Psikologi dan Kesehatan', 'Kampus 3', 'Pos Satpam Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (15, 'Fakultas Sains dan Teknologi (FST)', 'Kampus 3', 'Pos Satpam Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (16, 'Gedung Rektorat baru', 'Kampus 3', 'Pos Satpam Utama Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (17, 'Auditorium 2', 'Kampus 3', 'Pos Satpam Utama Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (18, 'ICT Center & Integrated Laboratory', 'Kampus 3', 'Resepsionis ICT / Pos Satpam Kampus 3');
INSERT INTO `locations` (`id`, `name`, `faculty`, `storage_point`) VALUES (19, 'Planetarium dan Observatorium UIN Walisongo', 'Kampus 3', 'Pos Satpam Kampus 3');

-- Data tabel `items` (6 baris)
INSERT INTO `items` (`id`, `item_code`, `type`, `title`, `category_id`, `category_name`, `event_date`, `event_time`, `location_name`, `specific_location`, `storage_location`, `item_condition`, `description`, `secret_features`, `primary_image`, `images`, `reporter_id`, `reporter_name`, `reporter_phone`, `reporter_email`, `status`, `created_at`) VALUES (1, 'FND-2610-0032', 'temuan', 'MacBook Pro M2 14 Inch Space Grey', 1, 'Elektronik & Gadget', '2026-10-24', '14:15', 'Perpustakaan Pascasarjana', 'Lantai 2, Meja Baca Mandiri Pojok Barat', 'Pos Satpam Kampus 1', 'Sangat Baik', 'Ditemukan sebuah unit laptop MacBook Pro 14 Inch berwarna Space Grey dalam kondisi mati, tersimpan di dalam sleeve kulit cokelat gelap. Ditinggalkan di meja belajar pojok perpustakaan.', 'Ada stiker kecil NASA vintage di bagian bawah casing aluminium, wallpaper lockscreen foto kucing oranye dengan kalung merah, serial number belakang berakhiran Q9821.', 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=800&q=80', '["https:\\/\\/images.unsplash.com\\/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=800&q=80","https:\\/\\/images.unsplash.com\\/photo-1611186871348-b1ce696e52c9?auto=format&fit=crop&w=800&q=80"]', 2, 'Siti Nurhaliza', '081398765432', 'siti@students.uinws.ac.id', 'Dipublikasikan', '2026-11-14 02:42:02');
INSERT INTO `items` (`id`, `item_code`, `type`, `title`, `category_id`, `category_name`, `event_date`, `event_time`, `location_name`, `specific_location`, `storage_location`, `item_condition`, `description`, `secret_features`, `primary_image`, `images`, `reporter_id`, `reporter_name`, `reporter_phone`, `reporter_email`, `status`, `created_at`) VALUES (2, 'HLG-2611-0012', 'hilang', 'Dompet Kulit Cokelat Eiger (KTM & SIM)', 3, 'Dompet & Uang', '2026-11-05', '11:45', 'ICT Center & Integrated Laboratory', 'Meja ruang tunggu lantai 1', 'Belum ditemukan', 'Terpakai wajar', 'Kehilangan dompet lipat kulit merk Eiger warna cokelat tua berisi KTM atas nama Rian Pratama, SIM A, STNK Vario, dan beberapa lembar uang tunai.', 'Di slot tersembunyi ada selipan struk minimarket tanggal 1 Nov dan foto polaroid keluarga ukuran 2x3.', 'https://images.unsplash.com/photo-1627123424574-724758594e93?auto=format&fit=crop&w=800&q=80', '["https:\\/\\/images.unsplash.com\\/photo-1627123424574-724758594e93?auto=format&fit=crop&w=800&q=80"]', 1, 'Rian Pratama', '081234567890', 'rian@students.uinws.ac.id', 'Dipublikasikan', '2026-11-14 02:42:02');
INSERT INTO `items` (`id`, `item_code`, `type`, `title`, `category_id`, `category_name`, `event_date`, `event_time`, `location_name`, `specific_location`, `storage_location`, `item_condition`, `description`, `secret_features`, `primary_image`, `images`, `reporter_id`, `reporter_name`, `reporter_phone`, `reporter_email`, `status`, `created_at`) VALUES (3, 'FND-2611-0044', 'temuan', 'Kunci Motor Honda Vario dengan Gantungan Kulit Hitam', 4, 'Kunci & Aksesori Kendaraan', '2026-11-08', '08:30', 'Auditorium 2', 'Parkiran motor area Auditorium 2 Kampus 3', 'Pos Satpam Utama Kampus 3', 'Baik', 'Ditemukan kunci remote smartkey motor Honda beserta anak kunci darurat dan gantungan berbahan kulit sintetis warna hitam.', 'Ada gantungan kecil berbentuk gitar akustik mini berbahan logam kuningan dan stiker nomor seri 452 di bagian belakang remote.', 'https://images.unsplash.com/photo-1618354691373-d851c5c3a990?auto=format&fit=crop&w=800&q=80', '["https:\\/\\/images.unsplash.com\\/photo-1618354691373-d851c5c3a990?auto=format&fit=crop&w=800&q=80"]', 3, 'Pak Bambang (Satpam)', '081122334455', 'satpam.gkb@kampus.ac.id', 'Dipublikasikan', '2026-11-14 02:42:02');
INSERT INTO `items` (`id`, `item_code`, `type`, `title`, `category_id`, `category_name`, `event_date`, `event_time`, `location_name`, `specific_location`, `storage_location`, `item_condition`, `description`, `secret_features`, `primary_image`, `images`, `reporter_id`, `reporter_name`, `reporter_phone`, `reporter_email`, `status`, `created_at`) VALUES (4, 'FND-2611-0051', 'temuan', 'Earphone Sony WF-1000XM4 Casing Hitam', 1, 'Elektronik & Gadget', '2026-11-09', '16:00', 'Masjid Baitul Huda Kampus I', 'Rak penitipan barang lantai dasar pria', 'Kantor Takmir / Pos Satpam Kampus 1', 'Mulus', 'Ditemukan casing earphone nirkabel warna hitam beserta sepasang earbuds di dalamnya. Tertinggal di atas loker sepatu masjid.', 'Casing terpasang silicone case pelindung warna merah maroon dengan carabiner kaitan warna hitam.', 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=800&q=80', '["https:\\/\\/images.unsplash.com\\/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=800&q=80"]', 3, 'Pengurus Takmir', '081987654321', 'takmir@kampus.ac.id', 'Dipublikasikan', '2026-11-14 02:42:02');
INSERT INTO `items` (`id`, `item_code`, `type`, `title`, `category_id`, `category_name`, `event_date`, `event_time`, `location_name`, `specific_location`, `storage_location`, `item_condition`, `description`, `secret_features`, `primary_image`, `images`, `reporter_id`, `reporter_name`, `reporter_phone`, `reporter_email`, `status`, `created_at`) VALUES (5, 'HLG-2611-0018', 'hilang', 'Kalkulator Ilmiah Casio fx-991EX ClassWiz', 7, 'Alat Tulis & Buku', '2026-11-06', '13:00', 'Fakultas Sains dan Teknologi (FST)', 'Ruang Ujian Gedung Kuliah Lantai 3 Ruang 302', 'Belum ditemukan', 'Baik', 'Tertinggal setelah ujian Kalkulus Lanjut di ruang 302 Teknik Mesin. Kalkulator warna hitam putih.', 'Di tutup belakang ada tulisan spidol perak nama inisial "RP" dan rumus ditulis tipis di penutup geser.', 'https://images.unsplash.com/photo-1594980596870-8aa52a78d8cd?auto=format&fit=crop&w=800&q=80', '["https:\\/\\/images.unsplash.com\\/photo-1594980596870-8aa52a78d8cd?auto=format&fit=crop&w=800&q=80"]', 1, 'Rian Pratama', '081234567890', 'rian@students.uinws.ac.id', 'Dipublikasikan', '2026-11-14 02:42:02');
INSERT INTO `items` (`id`, `item_code`, `type`, `title`, `category_id`, `category_name`, `event_date`, `event_time`, `location_name`, `specific_location`, `storage_location`, `item_condition`, `description`, `secret_features`, `primary_image`, `images`, `reporter_id`, `reporter_name`, `reporter_phone`, `reporter_email`, `status`, `created_at`) VALUES (6, 'FND-2611-0060', 'temuan', 'Tumbler Corkcicle Canteen 16oz Turquoise', 8, 'Lain-lain', '2026-11-10', '10:15', 'Fakultas Ekonomi dan Bisnis Islam (FEBI)', 'Bangku taman selasar gedung FEBI', 'Pos Satpam Kampus 3', 'Ada sedikit penyok di bagian dasar botol', 'Botol minum stainless warna toska/turquoise ditinggalkan di bangku taman saat istirahat kuliah.', 'Bagian tutup ada gantungan pita rajut ungu buatan tangan, dan stiker kucing hologram kecil.', 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=800&q=80', '["https:\\/\\/images.unsplash.com\\/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=800&q=80"]', 2, 'Siti Nurhaliza', '081398765432', 'siti@students.uinws.ac.id', 'Dipublikasikan', '2026-11-14 02:42:02');

-- Data tabel `claims` (3 baris)
INSERT INTO `claims` (`id`, `claim_code`, `item_id`, `user_id`, `claimant_name`, `claimant_email`, `claimant_phone`, `secret_features`, `proof_images`, `status`, `admin_notes`, `pickup_location`, `submitted_at`, `verified_at`, `approved_at`, `completed_at`, `cancelled_at`) VALUES (1, 'CLM-2411-0017', 1, 1, 'Rian Pratama', 'rian@students.uinws.ac.id', '081234567890', 'Di casing bawah ada stiker NASA vintage, wallpaper layar kunci foto kucing oranye berkalung merah, nomor seri diakhiri Q9821, dan di dalam sleeve ada kain microfiber abu-abu.', '["https:\\/\\/images.unsplash.com\\/photo-1554415707-9e44667ff612?auto=format&fit=crop&w=600&q=80"]', 'Klaim Disetujui', 'Data ciri khusus dan bukti pembelian iBox yang dilampirkan sangat sesuai dengan unit fisik yang disimpan. Silakan ambil barang di Pos Satpam Utama membawa KTM asli.', 'Pos Satpam Utama Gerbang Depan (Bapak Sudarman)', '2026-11-02 09:30:00', '2026-11-03 11:15:00', '2026-11-04 14:00:00', NULL, NULL);
INSERT INTO `claims` (`id`, `claim_code`, `item_id`, `user_id`, `claimant_name`, `claimant_email`, `claimant_phone`, `secret_features`, `proof_images`, `status`, `admin_notes`, `pickup_location`, `submitted_at`, `verified_at`, `approved_at`, `completed_at`, `cancelled_at`) VALUES (2, 'CLM-2411-0022', 3, 1, 'Rian Pratama', 'rian@students.uinws.ac.id', '081234567890', 'Kunci remote ada gantungan miniatur gitar akustik logam dan stiker nomor 452. Saya bawa STNK motor H 4120 BZ untuk bukti.', NULL, 'Sedang Diproses', 'Petugas sedang mencocokkan nomor barcode kunci dengan data pelapor.', 'Pos Satpam GKB Lt. 1', '2026-11-08 14:20:00', '2026-11-09 09:00:00', NULL, NULL, NULL);
INSERT INTO `claims` (`id`, `claim_code`, `item_id`, `user_id`, `claimant_name`, `claimant_email`, `claimant_phone`, `secret_features`, `proof_images`, `status`, `admin_notes`, `pickup_location`, `submitted_at`, `verified_at`, `approved_at`, `completed_at`, `cancelled_at`) VALUES (3, 'CLM-2411-0009', 4, 2, 'Siti Nurhaliza', 'siti@students.uinws.ac.id', '081398765432', 'Case silikon warna merah maroon, eartip sebelah kiri diganti ukuran S.', NULL, 'Menunggu Verifikasi', NULL, 'Kantor Takmir Masjid', '2026-11-10 11:00:00', NULL, NULL, NULL, NULL);

