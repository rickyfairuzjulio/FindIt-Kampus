<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . baseUrl('jelajah.php'));
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    setFlash('error', 'Laporan barang tidak ditemukan.');
    header('Location: ' . baseUrl('jelajah.php'));
    exit;
}

// Handle Admin Delete Item Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_item') {
    if (!isAdmin()) {
        setFlash('error', 'Akses ditolak. Hanya petugas yang dapat menghapus laporan barang.');
        header('Location: ' . baseUrl('detail.php?id=' . $id));
        exit;
    }
    if (!verifyCsrf()) {
        setFlash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.');
        header('Location: ' . baseUrl('detail.php?id=' . $id));
        exit;
    }
    if (deleteItemAndAssets($pdo, $id)) {
        setFlash('info', 'Laporan barang #' . $item['item_code'] . ' telah dihapus oleh petugas.');
    }
    header('Location: ' . baseUrl('jelajah.php'));
    exit;
}

$pageTitle = $item['title'];

// Decode extra images
$gallery = [];
if (!empty($item['images'])) {
    $gallery = json_decode($item['images'], true) ?: [];
}
if (empty($gallery) && !empty($item['primary_image'])) {
    $gallery = [$item['primary_image']];
}

// Fetch similar items
$similarStmt = $pdo->prepare("SELECT * FROM items WHERE id != ? AND (category_id = ? OR type = ?) LIMIT 3");
$similarStmt->execute([$id, $item['category_id'], $item['type']]);
$similarItems = $similarStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="bg-white border-b border-slate-100 py-3">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-2 text-xs text-slate-500">
            <a href="<?= baseUrl('index.php') ?>" class="hover:text-orange-600 transition whitespace-nowrap">Beranda</a>
            <span>/</span>
            <a href="<?= baseUrl('jelajah.php') ?>" class="hover:text-orange-600 transition whitespace-nowrap">Jelajah Barang</a>
            <span>/</span>
            <span class="text-slate-800 font-semibold truncate min-w-0 flex-1"><?= htmlspecialchars($item['title']) ?></span>
        </nav>
    </div>
</div>

<!-- Main Detail Content -->
<section class="py-10 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        
        <!-- Card Detail -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12 gap-0">
            
            <!-- Left Column: Gallery (5 cols on lg) -->
            <div class="lg:col-span-5 p-6 sm:p-8 bg-slate-50/50 border-b lg:border-b-0 lg:border-r border-slate-100 flex flex-col justify-between space-y-4">
                <div class="space-y-4">
                    <!-- Main Image Display -->
                    <div class="relative w-full h-80 sm:h-96 rounded-2xl bg-white border border-slate-200/80 overflow-hidden shadow-inner flex items-center justify-center">
                        <img id="main-image" src="<?= htmlspecialchars($gallery[0] ?? $item['primary_image']) ?>" 
                             alt="<?= htmlspecialchars($item['title']) ?>" 
                             class="w-full h-full object-cover">
                        
                        <div class="absolute top-4 left-4">
                            <?= renderStatusBadge($item['type'] === 'temuan' ? 'Barang Temuan' : 'Barang Hilang') ?>
                        </div>
                    </div>

                    <!-- Thumbnails if multiple -->
                    <?php if (count($gallery) > 1): ?>
                        <div class="flex items-center gap-3 overflow-x-auto pb-2">
                            <?php foreach ($gallery as $idx => $imgUrl): ?>
                                <button type="button" onclick="document.getElementById('main-image').src='<?= htmlspecialchars($imgUrl) ?>'" 
                                        class="w-16 h-16 rounded-xl border-2 border-transparent hover:border-orange-500 overflow-hidden focus:outline-none focus:border-orange-500 flex-shrink-0 transition">
                                    <img src="<?= htmlspecialchars($imgUrl) ?>" alt="Thumbnail <?= $idx ?>" class="w-full h-full object-cover">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Verified Security Badge -->
                <div class="p-4 rounded-2xl bg-orange-50/80 border border-orange-100 flex items-start gap-3 text-xs text-orange-950">
                    <svg class="w-5 h-5 text-orange-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <div>
                        <strong class="font-bold block text-orange-900">Perlindungan Ciri Khusus</strong>
                        Ciri rahasia barang ini tersimpan aman di database dan hanya dapat dicocokkan oleh petugas verifikasi saat proses klaim.
                    </div>
                </div>
            </div>

            <!-- Right Column: Metadata & Actions (7 cols on lg) -->
            <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-between space-y-8">
                <div class="space-y-6">
                    
                    <!-- Header & Reference Code -->
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-md text-xs font-mono font-bold bg-slate-100 text-slate-700">
                                #<?= htmlspecialchars($item['item_code']) ?>
                            </span>
                            <span class="text-xs text-slate-400">&bull;</span>
                            <span class="text-xs font-medium text-slate-500">
                                Dilaporkan pada <?= formatDateIndo($item['created_at'], true) ?>
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            <?= htmlspecialchars($item['title']) ?>
                        </h1>
                    </div>

                    <!-- Metadata Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-5 rounded-2xl bg-slate-50 border border-slate-100 text-xs">
                        <div>
                            <span class="text-slate-400 block font-medium">Kategori</span>
                            <span class="text-slate-800 font-bold text-sm mt-0.5 block">
                                <?= htmlspecialchars($item['category_name'] ?? 'Umum') ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block font-medium">Waktu Kejadian</span>
                            <span class="text-slate-800 font-bold text-sm mt-0.5 block">
                                <?= formatDateIndo($item['event_date']) ?> <?= !empty($item['event_time']) ? '(' . htmlspecialchars($item['event_time']) . ' WIB)' : '' ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block font-medium">Lokasi Kejadian</span>
                            <span class="text-slate-800 font-bold text-sm mt-0.5 block">
                                <?= htmlspecialchars($item['location_name']) ?>
                            </span>
                            <?php if (!empty($item['specific_location'])): ?>
                                <span class="text-slate-500 text-[11px] block mt-0.5"><?= htmlspecialchars($item['specific_location']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="text-slate-400 block font-medium">Titik Penitipan Resmi</span>
                            <span class="text-slate-800 font-bold text-sm mt-0.5 block">
                                <?= htmlspecialchars($item['storage_location'] ?? 'Pos Satpam Utama') ?>
                            </span>
                        </div>
                        <?php if (!empty($item['item_condition'])): ?>
                            <div class="sm:col-span-2 pt-2 border-t border-slate-200/60">
                                <span class="text-slate-400 block font-medium">Kondisi Fisik</span>
                                <span class="text-slate-800 font-semibold text-xs mt-0.5 block">
                                    <?= htmlspecialchars($item['item_condition']) ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Description Section -->
                    <div class="space-y-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Deskripsi Barang</h3>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-white p-4 rounded-2xl border border-slate-100">
                            <?= htmlspecialchars($item['description']) ?>
                        </p>
                    </div>

                </div>

                <!-- CTA Action Buttons -->
                <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center gap-3">
                    <?php if ($item['type'] === 'temuan'): ?>
                        <a href="<?= baseUrl('klaim.php?item_id=' . $item['id']) ?>" 
                           class="w-full sm:flex-1 py-3.5 px-6 bg-orange-600 hover:bg-orange-700 text-white font-bold text-sm rounded-xl shadow-md shadow-orange-600/30 transition flex items-center justify-center gap-2 group">
                            <span>Ajukan Klaim Barang Ini</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    <?php else: ?>
                        <a href="<?= baseUrl('lapor.php?type=temuan&ref=' . urlencode($item['item_code'])) ?>" 
                           class="w-full sm:flex-1 py-3.5 px-6 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-600/30 transition flex items-center justify-center gap-2 group">
                            <span>Saya Menemukan Barang Ini!</span>
                            <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </a>
                    <?php endif; ?>

                    <button type="button" onclick="navigator.clipboard.writeText(window.location.href); alert('Tautan halaman berhasil disalin!');" 
                            class="w-full sm:w-auto py-3.5 px-5 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-sm rounded-xl border border-slate-200 transition flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                        <span>Bagikan</span>
                    </button>

                    <?php if (isAdmin()): ?>
                        <form action="" method="POST" onsubmit="return confirm('Hapus laporan barang ini secara permanen beserta file terkait?');" class="w-full sm:w-auto">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete_item">
                            <button type="submit" class="w-full sm:w-auto py-3.5 px-5 bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-sm rounded-xl border border-rose-200 transition flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Hapus Barang</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

            </div>

        </div>

        <!-- Section: Barang Serupa (Related Items) -->
        <?php if (!empty($similarItems)): ?>
            <div class="space-y-6">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 tracking-tight">Barang Serupa</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Laporan barang lain dalam kategori atau status yang berdekatan</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <?php foreach ($similarItems as $sItem): ?>
                        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm card-hover flex flex-col justify-between">
                            <div>
                                <div class="relative h-40 bg-slate-100 overflow-hidden">
                                    <img src="<?= htmlspecialchars($sItem['primary_image']) ?>" alt="<?= htmlspecialchars($sItem['title']) ?>" class="w-full h-full object-cover">
                                    <div class="absolute top-3 left-3">
                                        <?= renderStatusBadge($sItem['type'] === 'temuan' ? 'Barang Temuan' : 'Barang Hilang') ?>
                                    </div>
                                </div>
                                <div class="p-4 space-y-2">
                                    <h4 class="font-bold text-sm text-slate-900 line-clamp-1 hover:text-orange-600 transition">
                                        <a href="<?= baseUrl('detail.php?id=' . $sItem['id']) ?>">
                                            <?= htmlspecialchars($sItem['title']) ?>
                                        </a>
                                    </h4>
                                    <p class="text-xs text-slate-500 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span class="truncate"><?= htmlspecialchars($sItem['location_name']) ?></span>
                                    </p>
                                </div>
                            </div>
                            <div class="p-4 pt-0">
                                <a href="<?= baseUrl('detail.php?id=' . $sItem['id']) ?>" class="block text-center py-2 bg-slate-50 hover:bg-orange-50 hover:text-orange-600 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 transition">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

