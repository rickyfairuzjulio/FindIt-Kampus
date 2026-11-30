<?php
/**
 * FindIt - Initial Data Seeder
 */

function getUinwsLocations(): array {
    return [
        // Kampus 1
        ['name' => 'Rektorat lama', 'faculty' => 'Kampus 1', 'storage' => 'Pos Satpam Kampus 1'],
        ['name' => 'Auditorium 1', 'faculty' => 'Kampus 1', 'storage' => 'Pos Satpam Kampus 1'],
        ['name' => 'Masjid Baitul Huda Kampus I', 'faculty' => 'Kampus 1', 'storage' => 'Kantor Takmir / Pos Satpam Kampus 1'],
        ['name' => 'Klinik Pratama UIN Walisongo', 'faculty' => 'Kampus 1', 'storage' => 'Resepsionis Klinik / Pos Satpam Kampus 1'],
        ['name' => 'Perpustakaan Pascasarjana', 'faculty' => 'Kampus 1', 'storage' => 'Lobi Perpustakaan Pascasarjana'],

        // Kampus 2
        ['name' => 'Fakultas Ilmu Tarbiyah dan Keguruan (FITK)', 'faculty' => 'Kampus 2', 'storage' => 'Pos Satpam Kampus 2'],
        ['name' => 'Fakultas Ushuluddin dan Humaniora (FUHUM)', 'faculty' => 'Kampus 2', 'storage' => 'Pos Satpam Kampus 2'],
        ['name' => 'Sebagian area Fakultas Sains dan Teknologi (FST)', 'faculty' => 'Kampus 2', 'storage' => 'Pos Satpam Kampus 2'],
        ['name' => "Ma'had Al-Jami'ah (Tower A dan B)", 'faculty' => 'Kampus 2', 'storage' => "Pos Keamanan Ma'had Al-Jami'ah"],

        // Kampus 3
        ['name' => 'Fakultas Ekonomi dan Bisnis Islam (FEBI)', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Kampus 3'],
        ['name' => 'Fakultas Dakwah dan Komunikasi (FDK)', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Kampus 3'],
        ['name' => 'Fakultas Syariah dan Hukum (FSH)', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Kampus 3'],
        ['name' => 'Fakultas Ilmu Sosial dan Ilmu Politik (FISIP)', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Kampus 3'],
        ['name' => 'Fakultas Psikologi dan Kesehatan', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Kampus 3'],
        ['name' => 'Fakultas Sains dan Teknologi (FST)', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Kampus 3'],
        ['name' => 'Gedung Rektorat baru', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Utama Kampus 3'],
        ['name' => 'Auditorium 2', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Utama Kampus 3'],
        ['name' => 'ICT Center & Integrated Laboratory', 'faculty' => 'Kampus 3', 'storage' => 'Resepsionis ICT / Pos Satpam Kampus 3'],
        ['name' => 'Planetarium dan Observatorium UIN Walisongo', 'faculty' => 'Kampus 3', 'storage' => 'Pos Satpam Kampus 3'],
    ];
}

function syncUinwsLocations(PDO $pdo): int {
    $pdo->exec("DELETE FROM locations");
    $stmt = $pdo->prepare("INSERT INTO locations (name, faculty, storage_point) VALUES (?, ?, ?)");
    $locations = getUinwsLocations();
    foreach ($locations as $loc) {
        $stmt->execute([$loc['name'], $loc['faculty'], $loc['storage']]);
    }
    return count($locations);
}

function seedInitialData(PDO $pdo) {
    // 1. Seed Categories
    $categories = [
        ['name' => 'Elektronik & Gadget', 'slug' => 'elektronik', 'icon' => 'laptop'],
        ['name' => 'Identitas & Dokumen', 'slug' => 'identitas', 'icon' => 'id-card'],
        ['name' => 'Dompet & Uang', 'slug' => 'dompet', 'icon' => 'wallet'],
        ['name' => 'Kunci & Aksesori Kendaraan', 'slug' => 'kunci', 'icon' => 'key'],
        ['name' => 'Tas, Ransel & Koper', 'slug' => 'tas', 'icon' => 'briefcase'],
        ['name' => 'Pakaian & Jaket', 'slug' => 'pakaian', 'icon' => 'shirt'],
        ['name' => 'Alat Tulis & Buku', 'slug' => 'alat-tulis', 'icon' => 'book-open'],
        ['name' => 'Lain-lain', 'slug' => 'lainnya', 'icon' => 'box']
    ];

    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, icon) VALUES (?, ?, ?)");
    foreach ($categories as $cat) {
        $stmt->execute([$cat['name'], $cat['slug'], $cat['icon']]);
    }

    // 2. Seed Campus Locations (UIN Walisongo Semarang)
    $locations = getUinwsLocations();

    $stmt = $pdo->prepare("INSERT INTO locations (name, faculty, storage_point) VALUES (?, ?, ?)");
    foreach ($locations as $loc) {
        $stmt->execute([$loc['name'], $loc['faculty'], $loc['storage']]);
    }

    // 3. Seed Users (Demo Accounts)
    $passwordHash = password_hash('password123', PASSWORD_BCRYPT);
    $users = [
        [
            'name' => 'Rian Pratama',
            'nim_nip' => '21010120140001',
            'role' => 'Mahasiswa',
            'campus' => 'UIN Walisongo Semarang',
            'email' => 'rian@students.uinws.ac.id',
            'phone' => '081234567890',
            'password' => $passwordHash,
            'is_admin' => 0
        ],
        [
            'name' => 'Siti Nurhaliza',
            'nim_nip' => '21020120130045',
            'role' => 'Mahasiswa',
            'campus' => 'UIN Walisongo Semarang',
            'email' => 'siti@students.uinws.ac.id',
            'phone' => '081398765432',
            'password' => $passwordHash,
            'is_admin' => 0
        ],
        [
            'name' => 'Admin Satpam Pusat',
            'nim_nip' => '198503122010121002',
            'role' => 'Tenaga Kependidikan / Staf',
            'campus' => 'UIN Walisongo Semarang',
            'email' => 'admin@findit.id',
            'phone' => '081122334455',
            'password' => $passwordHash,
            'is_admin' => 1
        ]
    ];

    $stmt = $pdo->prepare("INSERT INTO users (name, nim_nip, role, campus, email, phone, password, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($users as $u) {
        $stmt->execute([$u['name'], $u['nim_nip'], $u['role'], $u['campus'], $u['email'], $u['phone'], $u['password'], $u['is_admin']]);
    }

    // 4. Seed Items (Lost and Found)
    $items = [
        [
            'item_code' => 'FND-2610-0032',
            'type' => 'temuan',
            'title' => 'MacBook Pro M2 14 Inch Space Grey',
            'category_id' => 1,
            'category_name' => 'Elektronik & Gadget',
            'event_date' => '2026-10-24',
            'event_time' => '14:15',
            'location_name' => 'Perpustakaan Pascasarjana',
            'specific_location' => 'Lantai 2, Meja Baca Mandiri Pojok Barat',
            'storage_location' => 'Pos Satpam Kampus 1',
            'item_condition' => 'Sangat Baik',
            'description' => 'Ditemukan sebuah unit laptop MacBook Pro 14 Inch berwarna Space Grey dalam kondisi mati, tersimpan di dalam sleeve kulit cokelat gelap. Ditinggalkan di meja belajar pojok perpustakaan.',
            'secret_features' => 'Ada stiker kecil NASA vintage di bagian bawah casing aluminium, wallpaper lockscreen foto kucing oranye dengan kalung merah, serial number belakang berakhiran Q9821.',
            'primary_image' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=800&q=80',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=800&q=80',
                'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?auto=format&fit=crop&w=800&q=80'
            ]),
            'reporter_id' => 2,
            'reporter_name' => 'Siti Nurhaliza',
            'reporter_phone' => '081398765432',
            'reporter_email' => 'siti@students.uinws.ac.id',
            'status' => 'Dipublikasikan'
        ],
        [
            'item_code' => 'HLG-2611-0012',
            'type' => 'hilang',
            'title' => 'Dompet Kulit Cokelat Eiger (KTM & SIM)',
            'category_id' => 3,
            'category_name' => 'Dompet & Uang',
            'event_date' => '2026-11-05',
            'event_time' => '11:45',
            'location_name' => 'ICT Center & Integrated Laboratory',
            'specific_location' => 'Meja ruang tunggu lantai 1',
            'storage_location' => 'Belum ditemukan',
            'item_condition' => 'Terpakai wajar',
            'description' => 'Kehilangan dompet lipat kulit merk Eiger warna cokelat tua berisi KTM atas nama Rian Pratama, SIM A, STNK Vario, dan beberapa lembar uang tunai.',
            'secret_features' => 'Di slot tersembunyi ada selipan struk minimarket tanggal 1 Nov dan foto polaroid keluarga ukuran 2x3.',
            'primary_image' => 'https://images.unsplash.com/photo-1627123424574-724758594e93?auto=format&fit=crop&w=800&q=80',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1627123424574-724758594e93?auto=format&fit=crop&w=800&q=80'
            ]),
            'reporter_id' => 1,
            'reporter_name' => 'Rian Pratama',
            'reporter_phone' => '081234567890',
            'reporter_email' => 'rian@students.uinws.ac.id',
            'status' => 'Dipublikasikan'
        ],
        [
            'item_code' => 'FND-2611-0044',
            'type' => 'temuan',
            'title' => 'Kunci Motor Honda Vario dengan Gantungan Kulit Hitam',
            'category_id' => 4,
            'category_name' => 'Kunci & Aksesori Kendaraan',
            'event_date' => '2026-11-08',
            'event_time' => '08:30',
            'location_name' => 'Auditorium 2',
            'specific_location' => 'Parkiran motor area Auditorium 2 Kampus 3',
            'storage_location' => 'Pos Satpam Utama Kampus 3',
            'item_condition' => 'Baik',
            'description' => 'Ditemukan kunci remote smartkey motor Honda beserta anak kunci darurat dan gantungan berbahan kulit sintetis warna hitam.',
            'secret_features' => 'Ada gantungan kecil berbentuk gitar akustik mini berbahan logam kuningan dan stiker nomor seri 452 di bagian belakang remote.',
            'primary_image' => 'https://images.unsplash.com/photo-1618354691373-d851c5c3a990?auto=format&fit=crop&w=800&q=80',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1618354691373-d851c5c3a990?auto=format&fit=crop&w=800&q=80'
            ]),
            'reporter_id' => 3,
            'reporter_name' => 'Pak Bambang (Satpam)',
            'reporter_phone' => '081122334455',
            'reporter_email' => 'satpam.gkb@kampus.ac.id',
            'status' => 'Dipublikasikan'
        ],
        [
            'item_code' => 'FND-2611-0051',
            'type' => 'temuan',
            'title' => 'Earphone Sony WF-1000XM4 Casing Hitam',
            'category_id' => 1,
            'category_name' => 'Elektronik & Gadget',
            'event_date' => '2026-11-09',
            'event_time' => '16:00',
            'location_name' => 'Masjid Baitul Huda Kampus I',
            'specific_location' => 'Rak penitipan barang lantai dasar pria',
            'storage_location' => 'Kantor Takmir / Pos Satpam Kampus 1',
            'item_condition' => 'Mulus',
            'description' => 'Ditemukan casing earphone nirkabel warna hitam beserta sepasang earbuds di dalamnya. Tertinggal di atas loker sepatu masjid.',
            'secret_features' => 'Casing terpasang silicone case pelindung warna merah maroon dengan carabiner kaitan warna hitam.',
            'primary_image' => 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=800&q=80',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=800&q=80'
            ]),
            'reporter_id' => 3,
            'reporter_name' => 'Pengurus Takmir',
            'reporter_phone' => '081987654321',
            'reporter_email' => 'takmir@kampus.ac.id',
            'status' => 'Dipublikasikan'
        ],
        [
            'item_code' => 'HLG-2611-0018',
            'type' => 'hilang',
            'title' => 'Kalkulator Ilmiah Casio fx-991EX ClassWiz',
            'category_id' => 7,
            'category_name' => 'Alat Tulis & Buku',
            'event_date' => '2026-11-06',
            'event_time' => '13:00',
            'location_name' => 'Fakultas Sains dan Teknologi (FST)',
            'specific_location' => 'Ruang Ujian Gedung Kuliah Lantai 3 Ruang 302',
            'storage_location' => 'Belum ditemukan',
            'item_condition' => 'Baik',
            'description' => 'Tertinggal setelah ujian Kalkulus Lanjut di ruang 302 Teknik Mesin. Kalkulator warna hitam putih.',
            'secret_features' => 'Di tutup belakang ada tulisan spidol perak nama inisial "RP" dan rumus ditulis tipis di penutup geser.',
            'primary_image' => 'https://images.unsplash.com/photo-1594980596870-8aa52a78d8cd?auto=format&fit=crop&w=800&q=80',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1594980596870-8aa52a78d8cd?auto=format&fit=crop&w=800&q=80'
            ]),
            'reporter_id' => 1,
            'reporter_name' => 'Rian Pratama',
            'reporter_phone' => '081234567890',
            'reporter_email' => 'rian@students.uinws.ac.id',
            'status' => 'Dipublikasikan'
        ],
        [
            'item_code' => 'FND-2611-0060',
            'type' => 'temuan',
            'title' => 'Tumbler Corkcicle Canteen 16oz Turquoise',
            'category_id' => 8,
            'category_name' => 'Lain-lain',
            'event_date' => '2026-11-10',
            'event_time' => '10:15',
            'location_name' => 'Fakultas Ekonomi dan Bisnis Islam (FEBI)',
            'specific_location' => 'Bangku taman selasar gedung FEBI',
            'storage_location' => 'Pos Satpam Kampus 3',
            'item_condition' => 'Ada sedikit penyok di bagian dasar botol',
            'description' => 'Botol minum stainless warna toska/turquoise ditinggalkan di bangku taman saat istirahat kuliah.',
            'secret_features' => 'Bagian tutup ada gantungan pita rajut ungu buatan tangan, dan stiker kucing hologram kecil.',
            'primary_image' => 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=800&q=80',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=800&q=80'
            ]),
            'reporter_id' => 2,
            'reporter_name' => 'Siti Nurhaliza',
            'reporter_phone' => '081398765432',
            'reporter_email' => 'siti@students.uinws.ac.id',
            'status' => 'Dipublikasikan'
        ]
    ];

    $stmt = $pdo->prepare("INSERT INTO items (
        item_code, type, title, category_id, category_name, event_date, event_time,
        location_name, specific_location, storage_location, item_condition, description,
        secret_features, primary_image, images, reporter_id, reporter_name, reporter_phone, reporter_email, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($items as $item) {
        $stmt->execute([
            $item['item_code'], $item['type'], $item['title'], $item['category_id'], $item['category_name'],
            $item['event_date'], $item['event_time'], $item['location_name'], $item['specific_location'],
            $item['storage_location'], $item['item_condition'], $item['description'], $item['secret_features'],
            $item['primary_image'], $item['images'], $item['reporter_id'], $item['reporter_name'],
            $item['reporter_phone'], $item['reporter_email'], $item['status']
        ]);
    }

    // 5. Seed Claims (Matching Pusat Klaim & Detail Klaim designs)
    $claims = [
        [
            'claim_code' => 'CLM-2411-0017',
            'item_id' => 1, // MacBook Pro M2
            'user_id' => 1, // Rian Pratama
            'claimant_name' => 'Rian Pratama',
            'claimant_email' => 'rian@students.uinws.ac.id',
            'claimant_phone' => '081234567890',
            'secret_features' => 'Di casing bawah ada stiker NASA vintage, wallpaper layar kunci foto kucing oranye berkalung merah, nomor seri diakhiri Q9821, dan di dalam sleeve ada kain microfiber abu-abu.',
            'proof_images' => json_encode([
                'https://images.unsplash.com/photo-1554415707-9e44667ff612?auto=format&fit=crop&w=600&q=80'
            ]),
            'status' => 'Klaim Disetujui',
            'admin_notes' => 'Data ciri khusus dan bukti pembelian iBox yang dilampirkan sangat sesuai dengan unit fisik yang disimpan. Silakan ambil barang di Pos Satpam Utama membawa KTM asli.',
            'pickup_location' => 'Pos Satpam Utama Gerbang Depan (Bapak Sudarman)',
            'submitted_at' => '2026-11-02 09:30:00',
            'verified_at' => '2026-11-03 11:15:00',
            'approved_at' => '2026-11-04 14:00:00',
            'completed_at' => null
        ],
        [
            'claim_code' => 'CLM-2411-0022',
            'item_id' => 3, // Kunci Motor Vario
            'user_id' => 1,
            'claimant_name' => 'Rian Pratama',
            'claimant_email' => 'rian@students.uinws.ac.id',
            'claimant_phone' => '081234567890',
            'secret_features' => 'Kunci remote ada gantungan miniatur gitar akustik logam dan stiker nomor 452. Saya bawa STNK motor H 4120 BZ untuk bukti.',
            'proof_images' => null,
            'status' => 'Sedang Diproses',
            'admin_notes' => 'Petugas sedang mencocokkan nomor barcode kunci dengan data pelapor.',
            'pickup_location' => 'Pos Satpam GKB Lt. 1',
            'submitted_at' => '2026-11-08 14:20:00',
            'verified_at' => '2026-11-09 09:00:00',
            'approved_at' => null,
            'completed_at' => null
        ],
        [
            'claim_code' => 'CLM-2411-0009',
            'item_id' => 4, // Earphone Sony
            'user_id' => 2, // Siti
            'claimant_name' => 'Siti Nurhaliza',
            'claimant_email' => 'siti@students.uinws.ac.id',
            'claimant_phone' => '081398765432',
            'secret_features' => 'Case silikon warna merah maroon, eartip sebelah kiri diganti ukuran S.',
            'proof_images' => null,
            'status' => 'Menunggu Verifikasi',
            'admin_notes' => null,
            'pickup_location' => 'Kantor Takmir Masjid',
            'submitted_at' => '2026-11-10 11:00:00',
            'verified_at' => null,
            'approved_at' => null,
            'completed_at' => null
        ]
    ];

    $stmt = $pdo->prepare("INSERT INTO claims (
        claim_code, item_id, user_id, claimant_name, claimant_email, claimant_phone,
        secret_features, proof_images, status, admin_notes, pickup_location, submitted_at, verified_at, approved_at, completed_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($claims as $c) {
        $stmt->execute([
            $c['claim_code'], $c['item_id'], $c['user_id'], $c['claimant_name'], $c['claimant_email'],
            $c['claimant_phone'], $c['secret_features'], $c['proof_images'], $c['status'],
            $c['admin_notes'], $c['pickup_location'], $c['submitted_at'], $c['verified_at'],
            $c['approved_at'], $c['completed_at']
        ]);
    }
}

// Allow direct execution to update locations on existing database: /database/seed.php?update_locations=1
if (php_sapi_name() !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    require_once dirname(__DIR__) . '/config/database.php';
    $pdo = getDbConnection();
    if (isset($_GET['update_locations'])) {
        $count = syncUinwsLocations($pdo);
        echo "Berhasil memperbarui {$count} area lokasi UIN Walisongo (Kampus 1, Kampus 2, Kampus 3).";
    } else {
        echo "Database siap. Tambahkan ?update_locations=1 pada URL untuk memperbarui daftar lokasi UIN Walisongo.";
    }
}

