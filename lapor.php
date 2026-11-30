<?php
$pageTitle = 'Lapor Barang';
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

$currentUser = authUser();
$type = $_GET['type'] ?? 'temuan';
if (!in_array($type, ['temuan', 'hilang'])) {
    $type = 'temuan';
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$locations = $pdo->query("SELECT * FROM locations ORDER BY faculty ASC, id ASC")->fetchAll();
$groupedLocations = [];
foreach ($locations as $loc) {
    $groupedLocations[$loc['faculty'] ?: 'Lainnya'][] = $loc;
}

$error = '';
$success = '';
$old = [
    'title' => '',
    'category_id' => '',
    'event_date' => date('Y-m-d'),
    'event_time' => '14:00',
    'location_name' => '',
    'specific_location' => '',
    'storage_location' => ($type === 'temuan' ? 'Pos Satpam Kampus' : ''),
    'condition' => 'Baik',
    'description' => '',
    'secret_features' => '',
    'reporter_name' => $currentUser['name'] ?? '',
    'reporter_phone' => $currentUser['phone'] ?? '',
    'reporter_email' => $currentUser['email'] ?? '',
];

$refItem = null;
$refCode = trim($_GET['ref'] ?? '');
if ($refCode !== '') {
    $refStmt = $pdo->prepare("SELECT item_code, title, category_id, location_name, item_condition FROM items WHERE item_code = ? LIMIT 1");
    $refStmt->execute([$refCode]);
    $refItem = $refStmt->fetch() ?: null;
    if ($refItem && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $old['title'] = $refItem['title'];
        $old['category_id'] = (string)($refItem['category_id'] ?? '');
        $old['location_name'] = $refItem['location_name'] ?? '';
        $old['condition'] = !empty($refItem['item_condition']) ? $refItem['item_condition'] : 'Baik';
        $old['description'] = 'Menemukan barang sesuai laporan #' . $refItem['item_code'] . ' (' . $refItem['title'] . ').';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportType = $_POST['type'] ?? 'temuan';
    $title = trim($_POST['title'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $eventDate = trim($_POST['event_date'] ?? date('Y-m-d'));
    $eventTime = trim($_POST['event_time'] ?? '');
    $locationName = trim($_POST['location_name'] ?? '');
    $specificLocation = trim($_POST['specific_location'] ?? '');
    $storageLocation = trim($_POST['storage_location'] ?? 'Pos Satpam Utama Gerbang Depan');
    $condition = trim($_POST['condition'] ?? 'Baik');
    $description = trim($_POST['description'] ?? '');
    $secretFeatures = trim($_POST['secret_features'] ?? '');
    
    $reporterName = trim($_POST['reporter_name'] ?? ($currentUser['name'] ?? ''));
    $reporterPhone = trim($_POST['reporter_phone'] ?? ($currentUser['phone'] ?? ''));
    $reporterEmail = trim($_POST['reporter_email'] ?? ($currentUser['email'] ?? ''));
    $confirmation = isset($_POST['confirmation']);

    $old = [
        'title' => $title,
        'category_id' => (string)$categoryId,
        'event_date' => $eventDate,
        'event_time' => $eventTime,
        'location_name' => $locationName,
        'specific_location' => $specificLocation,
        'storage_location' => $storageLocation,
        'condition' => $condition,
        'description' => $description,
        'secret_features' => $secretFeatures,
        'reporter_name' => $reporterName,
        'reporter_phone' => $reporterPhone,
        'reporter_email' => $reporterEmail,
    ];

    if (empty($title) || empty($locationName) || empty($description) || empty($secretFeatures) || empty($reporterName) || empty($reporterPhone)) {
        $error = 'Silakan lengkapi semua kolom yang bertanda bintang (*).';
    } elseif (!$confirmation) {
        $error = 'Harap centang persetujuan kebenaran informasi sebelum mengirim laporan.';
    } else {
        // Resolve category name
        $categoryName = 'Umum';
        foreach ($categories as $c) {
            if ($c['id'] == $categoryId) {
                $categoryName = $c['name'];
                break;
            }
        }

        // Handle uploaded photos (up to 3)
        $uploadedImages = [];
        if (!empty($_FILES['photos']['name'][0])) {
            $savedPaths = handleMultipleUploads($_FILES['photos'], 'items', 3);
            foreach ($savedPaths as $p) {
                $uploadedImages[] = baseUrl($p);
            }
        } elseif (!empty($_FILES['photo']['name'])) {
            $path = handleUpload($_FILES['photo'], 'items');
            if ($path) {
                $uploadedImages[] = baseUrl($path);
            }
        }

        // Fallback placeholder image if none uploaded
        if (empty($uploadedImages)) {
            if ($reportType === 'temuan') {
                $uploadedImages[] = 'https://images.unsplash.com/photo-1584438784894-089d6a62b8fa?auto=format&fit=crop&w=800&q=80';
            } else {
                $uploadedImages[] = 'https://images.unsplash.com/photo-1544816155-12df9643f363?auto=format&fit=crop&w=800&q=80';
            }
        }

        $primaryImage = $uploadedImages[0];
        $itemCode = generateItemCode($reportType);
        $reporterId = $currentUser ? $currentUser['id'] : null;

        $stmt = $pdo->prepare("INSERT INTO items (
            item_code, type, title, category_id, category_name, event_date, event_time,
            location_name, specific_location, storage_location, item_condition, description,
            secret_features, primary_image, images, reporter_id, reporter_name, reporter_phone, reporter_email, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Dipublikasikan')");

        $stmt->execute([
            $itemCode, $reportType, $title, $categoryId, $categoryName, $eventDate, $eventTime,
            $locationName, $specificLocation, $storageLocation, $condition, $description,
            $secretFeatures, $primaryImage, json_encode($uploadedImages), $reporterId,
            $reporterName, $reporterPhone, $reporterEmail
        ]);

        $newId = $pdo->lastInsertId();
        setFlash('success', 'Laporan berhasil dibuat dengan kode #' . $itemCode . '! Ciri rahasia barang telah tersimpan aman.');
        header('Location: ' . baseUrl('detail.php?id=' . $newId));
        exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<!-- Header Banner -->
<section class="bg-white border-b border-slate-100 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Formulir Lapor Barang</h1>
        <p class="text-sm text-slate-500 mt-1">Laporkan barang hilang atau barang temuan agar dapat segera diproses oleh tim keamanan kampus.</p>
        
        <!-- Tabs Switcher -->
        <div class="mt-6 flex items-center p-1 bg-slate-100 rounded-2xl max-w-md">
            <a href="<?= baseUrl('lapor.php?type=hilang') ?>" 
               class="flex-1 text-center py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition <?= $type === 'hilang' ? 'bg-orange-600 text-white shadow-md shadow-orange-600/30' : 'text-slate-600 hover:text-slate-900' ?>">
                BARANG HILANG
            </a>
            <a href="<?= baseUrl('lapor.php?type=temuan') ?>" 
               class="flex-1 text-center py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition <?= $type === 'temuan' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30' : 'text-slate-600 hover:text-slate-900' ?>">
                BARANG TEMUAN
            </a>
        </div>
    </div>
</section>

<!-- Form Body -->
<section class="py-10 bg-slate-50 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <?php if (!empty($error)): ?>
            <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($refItem): ?>
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-3">
                <svg class="w-5 h-5 flex-shrink-0 text-emerald-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>
                    <strong class="font-bold">Melaporkan Temuan untuk #<?= htmlspecialchars($refItem['item_code']) ?></strong>
                    <p class="text-emerald-700 mt-0.5">Nama, kategori, kondisi, dan lokasi barang telah diisi otomatis. Silakan lengkapi detail penemuan, foto, dan kontak Anda.</p>
                </div>
            </div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" class="space-y-8">
            <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">

            <!-- SECTION 01: INFORMASI BARANG -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
                <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                    <span class="w-8 h-8 rounded-xl bg-orange-100 text-orange-600 text-xs font-bold flex items-center justify-center">01</span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900 uppercase tracking-wider">Informasi Barang</h2>
                        <p class="text-xs text-slate-500">Detail umum barang yang dapat dilihat oleh publik di halaman jelajah.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <!-- Nama Barang -->
                    <div>
                        <label for="title" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Nama Barang <span class="text-orange-600">*</span>
                        </label>
                        <input type="text" id="title" name="title" required
                               value="<?= htmlspecialchars($old['title']) ?>"
                               placeholder="cth. MacBook Pro M2 14 Inch Space Grey / Kunci Motor Vario"
                               class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Kategori -->
                        <div>
                            <label for="category_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Kategori Barang <span class="text-orange-600">*</span>
                            </label>
                            <select id="category_id" name="category_id" required
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $old['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Kondisi -->
                        <div>
                            <label for="condition" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Kondisi Fisik Barang
                            </label>
                            <select id="condition" name="condition"
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                                <option value="Sangat Baik" <?= $old['condition'] === 'Sangat Baik' ? 'selected' : '' ?>>Sangat Baik / Mulus</option>
                                <option value="Baik" <?= $old['condition'] === 'Baik' ? 'selected' : '' ?>>Baik / Terpakai Wajar</option>
                                <option value="Rusak Ringan" <?= $old['condition'] === 'Rusak Ringan' ? 'selected' : '' ?>>Ada goresan / Rusak Ringan</option>
                                <option value="Rusak Berat" <?= $old['condition'] === 'Rusak Berat' ? 'selected' : '' ?>>Rusak / Tidak Berfungsi</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Tanggal Kejadian -->
                        <div>
                            <label for="event_date" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Tanggal Kejadian <span class="text-orange-600">*</span>
                            </label>
                            <input type="date" id="event_date" name="event_date" required value="<?= htmlspecialchars($old['event_date']) ?>"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        </div>

                        <!-- Waktu Kejadian -->
                        <div>
                            <label for="event_time" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Perkiraan Jam Kejadian
                            </label>
                            <input type="time" id="event_time" name="event_time" value="<?= htmlspecialchars($old['event_time']) ?>"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Lokasi Kampus -->
                        <div>
                            <label for="location_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Lokasi Area Kampus <span class="text-orange-600">*</span>
                            </label>
                            <select id="location_name" name="location_name" required
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                                <option value="">-- Pilih Lokasi Kampus --</option>
                                <?php foreach ($groupedLocations as $campusGroup => $campusLocs): ?>
                                    <optgroup label="<?= htmlspecialchars($campusGroup) ?>">
                                        <?php foreach ($campusLocs as $loc): ?>
                                            <option value="<?= htmlspecialchars($loc['name']) ?>" <?= $old['location_name'] === $loc['name'] ? 'selected' : '' ?>><?= htmlspecialchars($loc['name']) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Titik Penitipan (Khusus temuan) / Detail Lokasi -->
                        <div>
                            <label for="storage_location" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                <?= $type === 'temuan' ? 'Titik Penitipan Barang' : 'Lokasi Terakhir Diingat' ?>
                            </label>
                            <input type="text" id="storage_location" name="storage_location" 
                                   value="<?= htmlspecialchars($old['storage_location']) ?>"
                                   placeholder="cth. Pos Satpam Perpustakaan / Gedung A"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        </div>
                    </div>

                    <!-- Detail Spesifik -->
                    <div>
                        <label for="specific_location" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Detail Titik Lokasi Spesifik
                        </label>
                        <input type="text" id="specific_location" name="specific_location"
                               value="<?= htmlspecialchars($old['specific_location']) ?>"
                               placeholder="cth. Lantai 2 area baca mandiri meja nomor 14 dekat jendela"
                               class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>

                    <!-- Deskripsi Publik -->
                    <div>
                        <label for="description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Deskripsi Publik <span class="text-orange-600">*</span>
                        </label>
                        <textarea id="description" name="description" rows="3" required
                                  placeholder="Jelaskan ciri umum barang yang aman dibaca publik: warna, merek, jenis sleeve/casing..."
                                  class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition"><?= htmlspecialchars($old['description']) ?></textarea>
                    </div>

                    <!-- Unggah Foto Barang -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Unggah Foto Barang (Maksimal 3 Foto)
                        </label>
                        <div id="dropzone" class="dropzone border-2 border-dashed border-slate-300 rounded-2xl p-6 text-center hover:border-orange-500 transition cursor-pointer bg-slate-50">
                            <input type="file" id="file-input" name="photos[]" accept="image/*" multiple class="hidden">
                            <div class="space-y-2 pointer-events-none">
                                <div class="w-10 h-10 rounded-full bg-orange-100 text-orange-600 mx-auto flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </div>
                                <p class="text-xs font-semibold text-slate-700">Tarik &amp; lepas foto di sini, atau <span class="text-orange-600 underline">klik untuk memilih</span></p>
                                <p class="text-[11px] text-slate-400">Format JPG, PNG, WEBP (Maksimal 3 foto, 5MB/foto)</p>
                            </div>
                        </div>
                        <div id="preview-container" class="flex items-center gap-3 mt-3 flex-wrap"></div>
                    </div>
                </div>
            </div>

            <!-- SECTION 02: VERIFIKASI & DATA PELAPOR -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
                <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                    <span class="w-8 h-8 rounded-xl bg-orange-100 text-orange-600 text-xs font-bold flex items-center justify-center">02</span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900 uppercase tracking-wider">Verifikasi &amp; Data Pelapor</h2>
                        <p class="text-xs text-slate-500">Ciri khusus rahasia ini HANYA dapat dibaca oleh staf/satpam untuk mencocokkan kepemilikan.</p>
                    </div>
                </div>

                <div class="space-y-5">
                    <!-- Ciri Khusus Rahasia -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="secret_features" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Ciri Khusus Rahasia (Admin Only) <span class="text-orange-600">*</span>
                            </label>
                            <span class="text-[11px] font-semibold text-amber-600 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                Dirahasiakan dari publik
                            </span>
                        </div>
                        <textarea id="secret_features" name="secret_features" rows="3" required
                                  placeholder="Sebutkan ciri unik yang membuktikan kepemilikan asli: wallpaper lockscreen HP, nomor seri, goresan tertentu, isi dalam dompet, gantungan kunci tersembunyi..."
                                  class="w-full px-4 py-2.5 bg-amber-50/50 border border-amber-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition"><?= htmlspecialchars($old['secret_features']) ?></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Nama Pelapor -->
                        <div>
                            <label for="reporter_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Nama Pelapor <span class="text-orange-600">*</span>
                            </label>
                            <input type="text" id="reporter_name" name="reporter_name" required
                                   value="<?= htmlspecialchars($old['reporter_name']) ?>"
                                   placeholder="cth. Rian Pratama"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        </div>

                        <!-- WhatsApp Pelapor -->
                        <div>
                            <label for="reporter_phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                No. WhatsApp Aktif <span class="text-orange-600">*</span>
                            </label>
                            <input type="tel" id="reporter_phone" name="reporter_phone" required
                                   value="<?= htmlspecialchars($old['reporter_phone']) ?>"
                                   placeholder="cth. 081234567890"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        </div>

                        <!-- Email Kampus -->
                        <div>
                            <label for="reporter_email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Email Kampus <span class="text-orange-600">*</span>
                            </label>
                            <input type="email" id="reporter_email" name="reporter_email" required
                                   value="<?= htmlspecialchars($old['reporter_email']) ?>"
                                   placeholder="cth. nama@kampus.ac.id"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        </div>
                    </div>

                    <!-- Checkbox Konfirmasi -->
                    <div class="flex items-start pt-2">
                        <input type="checkbox" id="confirmation" name="confirmation" required class="w-4 h-4 mt-0.5 rounded text-orange-600 border-slate-300 focus:ring-orange-500">
                        <label for="confirmation" class="ml-2.5 text-xs text-slate-600 cursor-pointer leading-relaxed">
                            Saya menyatakan bahwa informasi yang saya laporkan di atas adalah benar dan dapat dipertanggungjawabkan sesuai tata tertib kampus.
                        </label>
                    </div>
                </div>
            </div>

            <!-- Form Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="<?= baseUrl('jelajah.php') ?>" class="px-6 py-3 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit" class="px-8 py-3 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-orange-600/30 transition hover:shadow-lg flex items-center gap-2">
                    <span>Kirim Laporan</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </div>

        </form>

    </div>
</section>

<script>
document.getElementById('dropzone')?.addEventListener('click', () => {
    document.getElementById('file-input')?.click();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

