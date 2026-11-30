<?php
$pageTitle = 'Jelajah Barang';
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

// Filters from GET
$search = trim($_GET['q'] ?? '');
$filterType = trim($_GET['type'] ?? ''); // 'temuan', 'hilang', or ''
$filterCat = trim($_GET['kategori'] ?? '');
$filterLoc = trim($_GET['lokasi'] ?? '');
$filterDate = trim($_GET['tanggal'] ?? '');
$sortBy = trim($_GET['sort'] ?? 'newest'); // 'newest' or 'oldest'
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;

// Categories & Locations for dropdowns
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$locations = $pdo->query("SELECT * FROM locations ORDER BY faculty ASC, id ASC")->fetchAll();
$groupedLocations = [];
foreach ($locations as $loc) {
    $groupedLocations[$loc['faculty'] ?: 'Lainnya'][] = $loc;
}

// Resolve category slug to ID if a slug was passed (e.g., ?kategori=elektronik)
if (!empty($filterCat) && !ctype_digit($filterCat)) {
    foreach ($categories as $cat) {
        if (strcasecmp($cat['slug'], $filterCat) === 0) {
            $filterCat = (string)$cat['id'];
            break;
        }
    }
}

// Build WHERE Clause
$where = " WHERE status = 'Dipublikasikan'";
$params = [];

if (!empty($search)) {
    $where .= " AND (title LIKE ? OR description LIKE ? OR item_code LIKE ? OR location_name LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if (!empty($filterType) && in_array($filterType, ['temuan', 'hilang'])) {
    $where .= " AND type = ?";
    $params[] = $filterType;
}

if (!empty($filterCat)) {
    $where .= " AND (category_id = ? OR category_name LIKE ?)";
    $params[] = $filterCat;
    $params[] = "%{$filterCat}%";
}

if (!empty($filterLoc)) {
    $where .= " AND location_name LIKE ?";
    $params[] = "%{$filterLoc}%";
}

if (!empty($filterDate)) {
    if ($filterDate === 'today') {
        $where .= " AND event_date = ?";
        $params[] = date('Y-m-d');
    } elseif ($filterDate === '7days') {
        $where .= " AND event_date >= ?";
        $params[] = date('Y-m-d', strtotime('-7 days'));
    } elseif ($filterDate === '30days') {
        $where .= " AND event_date >= ?";
        $params[] = date('Y-m-d', strtotime('-30 days'));
    }
}

// Count total matching items
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM items" . $where);
$countStmt->execute($params);
$totalCount = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalCount / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Sorting & Pagination
$orderSql = ($sortBy === 'oldest') ? " ORDER BY event_date ASC, id ASC" : " ORDER BY event_date DESC, id DESC";
$sql = "SELECT * FROM items" . $where . $orderSql . " LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Jelajah Header & Filter Section -->
<section class="bg-white border-b border-slate-200/80 pt-8 pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Jelajah Barang Kampus</h1>
            <p class="text-sm text-slate-500 mt-1">Telusuri laporan barang temuan dan hilang di seluruh area lingkungan universitas.</p>
        </div>

        <!-- Filter Form -->
        <form action="<?= baseUrl('jelajah.php') ?>" method="GET" class="space-y-4">
            
            <!-- Search Row -->
            <div class="relative flex items-center">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                       placeholder="Cari berdasarkan nama barang, nomor referensi, merek, atau lokasi..."
                       class="w-full pl-11 pr-28 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition shadow-sm">
                
                <button type="submit" class="absolute right-2 px-5 py-2 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs sm:text-sm rounded-xl transition shadow-sm shadow-orange-600/30">
                    Cari
                </button>
            </div>

            <!-- Dropdown Filters Row -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <!-- Dropdown Kategori -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Kategori</label>
                    <select name="kategori" onchange="this.form.submit()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat['id']) ?>" <?= $filterCat == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Dropdown Lokasi -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Lokasi Kampus</label>
                    <select name="lokasi" onchange="this.form.submit()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                        <option value="">Semua Lokasi</option>
                        <?php foreach ($groupedLocations as $campusGroup => $campusLocs): ?>
                            <optgroup label="<?= htmlspecialchars($campusGroup) ?>">
                                <?php foreach ($campusLocs as $loc): ?>
                                    <option value="<?= htmlspecialchars($loc['name']) ?>" <?= $filterLoc == $loc['name'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($loc['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Dropdown Tanggal -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Waktu Kejadian</label>
                    <select name="tanggal" onchange="this.form.submit()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                        <option value="" <?= empty($filterDate) ? 'selected' : '' ?>>Kapan Saja</option>
                        <option value="today" <?= $filterDate === 'today' ? 'selected' : '' ?>>Hari Ini</option>
                        <option value="7days" <?= $filterDate === '7days' ? 'selected' : '' ?>>7 Hari Terakhir</option>
                        <option value="30days" <?= $filterDate === '30days' ? 'selected' : '' ?>>30 Hari Terakhir</option>
                    </select>
                </div>

                <!-- Dropdown Urutkan -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Urutkan</label>
                    <select name="sort" onchange="this.form.submit()" class="w-full py-2 px-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
                        <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Paling Baru</option>
                        <option value="oldest" <?= $sortBy === 'oldest' ? 'selected' : '' ?>>Paling Lama</option>
                    </select>
                </div>
            </div>

            <!-- Status Quick Pills -->
            <div class="flex flex-wrap items-center gap-2 pt-2">
                <span class="text-xs font-semibold text-slate-400 mr-1">Status:</span>

                <!-- Pill Semua -->
                <a href="<?= baseUrl('jelajah.php?' . http_build_query(array_merge($_GET, ['type' => '', 'page' => 1]))) ?>" 
                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition <?= empty($filterType) ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Semua
                </a>

                <!-- Pill Barang Temuan -->
                <a href="<?= baseUrl('jelajah.php?' . http_build_query(array_merge($_GET, ['type' => 'temuan', 'page' => 1]))) ?>" 
                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition <?= $filterType === 'temuan' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' ?>">
                    Barang Temuan
                </a>

                <!-- Pill Barang Hilang -->
                <a href="<?= baseUrl('jelajah.php?' . http_build_query(array_merge($_GET, ['type' => 'hilang', 'page' => 1]))) ?>" 
                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition <?= $filterType === 'hilang' ? 'bg-orange-600 text-white shadow-sm shadow-orange-600/30' : 'bg-orange-50 text-orange-700 hover:bg-orange-100 border border-orange-200' ?>">
                    Barang Hilang
                </a>

                <?php if (!empty($search) || !empty($filterType) || !empty($filterCat) || !empty($filterLoc) || !empty($filterDate)): ?>
                    <a href="<?= baseUrl('jelajah.php') ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-medium text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition ml-auto">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Reset Filter</span>
                    </a>
                <?php endif; ?>
            </div>

        </form>

    </div>
</section>

<!-- Items Grid Section -->
<section class="py-10 bg-slate-50 min-h-[500px]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        
        <!-- Summary Counter -->
        <div class="flex items-center justify-between text-xs text-slate-500">
            <p>
                Menampilkan <strong class="text-slate-800 font-bold"><?= $totalCount ?></strong> laporan barang
                <?php if (!empty($search)): ?>
                    dengan kata kunci "<span class="text-orange-600 font-semibold"><?= htmlspecialchars($search) ?></span>"
                <?php endif; ?>
            </p>
        </div>

        <?php if ($totalCount > 0): ?>
            <!-- Results Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($items as $item): ?>
                    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm hover:shadow-md transition card-hover flex flex-col justify-between">
                        <div>
                            <!-- Image Container with Badges -->
                            <div class="relative h-48 bg-slate-100 overflow-hidden">
                                <img src="<?= htmlspecialchars($item['primary_image']) ?>" 
                                     alt="<?= htmlspecialchars($item['title']) ?>" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                
                                <!-- Status Badge Top Left -->
                                <div class="absolute top-3 left-3">
                                    <?= renderStatusBadge($item['type'] === 'temuan' ? 'Barang Temuan' : 'Barang Hilang') ?>
                                </div>

                                <!-- Reference Code Top Right -->
                                <div class="absolute top-3 right-3 bg-black/60 backdrop-blur-md px-2.5 py-1 rounded-md text-[11px] font-mono font-medium text-white">
                                    #<?= htmlspecialchars($item['item_code']) ?>
                                </div>
                            </div>

                            <!-- Card Content -->
                            <div class="p-5 space-y-3">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-600">
                                        <?= htmlspecialchars($item['category_name'] ?? 'Umum') ?>
                                    </span>
                                </div>

                                <h3 class="font-bold text-base text-slate-900 line-clamp-1 hover:text-orange-600 transition">
                                    <a href="<?= baseUrl('detail.php?id=' . $item['id']) ?>">
                                        <?= htmlspecialchars($item['title']) ?>
                                    </a>
                                </h3>

                                <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                                    <?= htmlspecialchars($item['description']) ?>
                                </p>

                                <div class="pt-2 border-t border-slate-100 space-y-1.5 text-xs text-slate-500">
                                    <div class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span class="truncate"><?= htmlspecialchars($item['location_name']) ?></span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span><?= formatDateIndo($item['event_date']) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Action Button -->
                        <div class="p-5 pt-0">
                            <a href="<?= baseUrl('detail.php?id=' . $item['id']) ?>" 
                               class="w-full py-2.5 px-4 bg-slate-50 hover:bg-orange-50 hover:text-orange-600 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 hover:border-orange-200 transition flex items-center justify-center gap-1.5">
                                <span>Lihat Detail</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Real Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pt-8 flex items-center justify-center gap-2 flex-wrap">
                    <?php if ($page > 1): ?>
                        <a href="<?= baseUrl('jelajah.php?' . http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>"
                           class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                            Sebelumnya
                        </a>
                    <?php else: ?>
                        <span class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-400 bg-white border border-slate-200 cursor-not-allowed">
                            Sebelumnya
                        </span>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="<?= baseUrl('jelajah.php?' . http_build_query(array_merge($_GET, ['page' => $p]))) ?>"
                           class="px-3.5 py-2 rounded-xl text-xs transition <?= $p === $page ? 'font-bold text-white bg-orange-600 shadow-sm shadow-orange-600/30' : 'font-medium text-slate-600 bg-white border border-slate-200 hover:bg-slate-50' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= baseUrl('jelajah.php?' . http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>"
                           class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                            Selanjutnya
                        </a>
                    <?php else: ?>
                        <span class="px-3.5 py-2 rounded-xl text-xs font-medium text-slate-400 bg-white border border-slate-200 cursor-not-allowed">
                            Selanjutnya
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- Empty State -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-12 text-center max-w-lg mx-auto space-y-4 my-8">
                <div class="w-16 h-16 rounded-full bg-orange-50 text-orange-500 mx-auto flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900">Barang Tidak Ditemukan</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Tidak ada laporan barang yang cocok dengan kata kunci atau kombinasi filter saat ini. Coba gunakan kata kunci yang lebih umum.
                </p>
                <div class="pt-2">
                    <a href="<?= baseUrl('jelajah.php') ?>" class="inline-flex items-center gap-2 px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs rounded-xl shadow-sm transition">
                        <span>Reset Filter Pencarian</span>
                    </a>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

