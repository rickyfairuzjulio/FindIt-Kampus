<?php
$pageTitle = 'Beranda';
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

// Fetch dynamic counts
$totalReports = (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
$totalReturned = (int)$pdo->query("SELECT COUNT(*) FROM claims WHERE status IN ('Barang Telah Diambil', 'Klaim Disetujui')")->fetchColumn();
$totalClaims = (int)$pdo->query("SELECT COUNT(*) FROM claims WHERE status != 'Dibatalkan'")->fetchColumn();
$successRate = $totalClaims > 0 ? min(100, (int)round(($totalReturned / $totalClaims) * 100)) : 0;
$totalLocations = (int)$pdo->query("SELECT COUNT(*) FROM locations")->fetchColumn();

// Fetch latest items (limit 6)
$stmt = $pdo->query("SELECT * FROM items WHERE status = 'Dipublikasikan' ORDER BY id DESC LIMIT 6");
$latestItems = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="relative bg-gradient-to-b from-orange-50/60 via-white to-slate-50 pt-12 pb-20 overflow-hidden border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="max-w-3xl mx-auto text-center space-y-6">
            
            <!-- Category Tagline -->
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-orange-100/80 border border-orange-200/80 text-xs font-bold text-orange-700 uppercase tracking-widest">
                <span class="w-2 h-2 rounded-full bg-orange-500 animate-pulse"></span>
                FINDIT / LOST &amp; FOUND KAMPUS
            </div>

            <!-- Big Main Headline -->
            <h1 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-extrabold text-slate-900 tracking-tight leading-[1.15]">
                TEMUKAN KEMBALI BARANG <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-amber-500">BERHARGAMU</span> DI KAMPUS.
            </h1>

            <!-- Subtitle -->
            <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl mx-auto">
                Platform terintegrasi untuk mencari, melaporkan, dan mengklaim barang hilang atau temuan di lingkungan universitas secara cepat, transparan, dan aman.
            </p>

            <!-- Search Bar in Hero -->
            <form action="<?= baseUrl('jelajah.php') ?>" method="GET" class="pt-4 max-w-2xl mx-auto">
                <div class="relative flex flex-col sm:flex-row items-center gap-2 p-2 bg-white rounded-2xl shadow-xl shadow-slate-200/60 border border-slate-200/80">
                    <div class="flex items-center w-full pl-3 gap-2.5">
                        <svg class="w-5 h-5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" name="q" placeholder="Cari nama barang, kategori, atau lokasi kampus..." 
                               class="w-full py-2.5 text-sm sm:text-base text-slate-800 placeholder-slate-400 bg-transparent focus:outline-none">
                    </div>
                    <button type="submit" class="w-full sm:w-auto px-7 py-3 text-sm sm:text-base font-bold text-white bg-orange-600 hover:bg-orange-700 rounded-xl transition shadow-md shadow-orange-600/30 flex items-center justify-center gap-2 whitespace-nowrap">
                        <span>Cari Barang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-2 mt-3 text-xs text-slate-500">
                    <span class="font-medium text-slate-400">Pencarian populer:</span>
                    <a href="<?= baseUrl('jelajah.php?kategori=elektronik') ?>" class="hover:text-orange-600 hover:underline">Laptop</a> &bull;
                    <a href="<?= baseUrl('jelajah.php?kategori=kunci') ?>" class="hover:text-orange-600 hover:underline">Kunci Motor</a> &bull;
                    <a href="<?= baseUrl('jelajah.php?kategori=dompet') ?>" class="hover:text-orange-600 hover:underline">KTM / Dompet</a>
                </div>
            </form>

        </div>

        <!-- Metric Counter Grid -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6 mt-16 max-w-5xl mx-auto">
            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-sm text-center card-hover">
                <p class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight"><?= number_format($totalReports, 0, ',', '.') ?></p>
                <p class="text-xs sm:text-sm font-medium text-slate-500 mt-1">Laporan Diterima</p>
            </div>
            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-sm text-center card-hover">
                <p class="text-3xl sm:text-4xl font-extrabold text-orange-600 tracking-tight"><?= number_format($totalReturned, 0, ',', '.') ?></p>
                <p class="text-xs sm:text-sm font-medium text-slate-500 mt-1">Barang Kembali</p>
            </div>
            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-sm text-center card-hover">
                <p class="text-3xl sm:text-4xl font-extrabold text-emerald-600 tracking-tight"><?= $successRate ?>%</p>
                <p class="text-xs sm:text-sm font-medium text-slate-500 mt-1">Klaim Terverifikasi</p>
            </div>
            <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-sm text-center card-hover">
                <p class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight"><?= $totalLocations ?></p>
                <p class="text-xs sm:text-sm font-medium text-slate-500 mt-1">Titik Pos Keamanan</p>
            </div>
        </div>

    </div>
</section>

<!-- Action Callouts (Kehilangan vs Menemukan) -->
<section class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Kehilangan Barang Card -->
            <div class="relative bg-gradient-to-br from-orange-50 to-amber-50/40 p-8 rounded-3xl border border-orange-100/80 flex flex-col justify-between overflow-hidden card-hover">
                <div class="space-y-3 relative z-10">
                    <span class="inline-block px-3 py-1 bg-orange-100 text-orange-700 text-xs font-bold rounded-lg uppercase tracking-wider">
                        Kehilangan Barang?
                    </span>
                    <h3 class="text-2xl font-bold text-slate-900">
                        Laporkan Barangmu yang Hilang
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Segera daftarkan ciri-ciri barangmu. Sistem akan mencocokkan dengan laporan barang temuan di seluruh titik kampus.
                    </p>
                </div>
                <div class="mt-8 relative z-10">
                    <a href="<?= baseUrl('lapor.php?type=hilang') ?>" class="inline-flex items-center gap-2 px-6 py-3 bg-orange-600 hover:bg-orange-700 text-white font-bold text-sm rounded-xl transition shadow-md shadow-orange-600/20">
                        <span>Lapor Barang Hilang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>
                <!-- Decorative Icon Background -->
                <div class="absolute -right-4 -bottom-4 text-orange-200/40 pointer-events-none">
                    <svg class="w-44 h-44" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                </div>
            </div>

            <!-- Menemukan Barang Card -->
            <div class="relative bg-gradient-to-br from-emerald-50 to-teal-50/40 p-8 rounded-3xl border border-emerald-100/80 flex flex-col justify-between overflow-hidden card-hover">
                <div class="space-y-3 relative z-10">
                    <span class="inline-block px-3 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-lg uppercase tracking-wider">
                        Menemukan Barang?
                    </span>
                    <h3 class="text-2xl font-bold text-slate-900">
                        Bantu Kembalikan ke Pemiliknya
                    </h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Jadilah pahlawan kampus! Laporkan barang yang kamu temukan dan titipkan ke pos satpam atau sekretariat fakultas terdekat.
                    </p>
                </div>
                <div class="mt-8 relative z-10">
                    <a href="<?= baseUrl('lapor.php?type=temuan') ?>" class="inline-flex items-center gap-2 px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl transition shadow-md shadow-emerald-600/20">
                        <span>Lapor Barang Temuan</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>
                <!-- Decorative Icon Background -->
                <div class="absolute -right-4 -bottom-4 text-emerald-200/40 pointer-events-none">
                    <svg class="w-44 h-44" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Latest Items Section (Laporan Terbaru) -->
<section class="py-16 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section Header -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div>
                <p class="text-xs font-bold text-orange-600 uppercase tracking-widest">Laporan Terbaru</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Barang Temuan &amp; Hilang Terkini</h2>
                <p class="text-sm text-slate-500 mt-1">Pantau perkembangan laporan barang terbaru di lingkungan kampus</p>
            </div>
            <div>
                <a href="<?= baseUrl('jelajah.php') ?>" class="inline-flex items-center gap-2 text-sm font-bold text-orange-600 hover:text-orange-700 transition group">
                    <span>Lihat Semua Barang</span>
                    <svg class="w-4 h-4 group-hover:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        <!-- Items Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($latestItems as $item): ?>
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

    </div>
</section>

<!-- How It Works (Alur Kerja FindIt) -->
<section class="py-16 bg-white border-t border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="text-center max-w-2xl mx-auto space-y-3 mb-12">
            <p class="text-xs font-bold text-orange-600 uppercase tracking-widest">Alur Kerja Sistem</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Bagaimana FindIt Bekerja?</h2>
            <p class="text-sm text-slate-500">Tiga langkah mudah dan aman untuk mengembalikan barang ke pemilik yang berhak.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Step 1 -->
            <div class="bg-slate-50/70 p-8 rounded-3xl border border-slate-100 space-y-4 card-hover">
                <div class="w-12 h-12 rounded-2xl bg-orange-100 text-orange-600 font-extrabold text-xl flex items-center justify-center shadow-sm">
                    1
                </div>
                <h3 class="text-lg font-bold text-slate-900">Lapor Cepat &amp; Mudah</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Unggah detail barang hilang atau temuan beserta lokasi kejadian dan foto pendukung hanya dalam 2 menit.
                </p>
            </div>

            <!-- Step 2 -->
            <div class="bg-slate-50/70 p-8 rounded-3xl border border-slate-100 space-y-4 card-hover">
                <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 font-extrabold text-xl flex items-center justify-center shadow-sm">
                    2
                </div>
                <h3 class="text-lg font-bold text-slate-900">Verifikasi Ciri Khusus</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Sistem melindungi privasimu. Ciri khusus rahasia dirahasiakan dari publik dan diverifikasi langsung oleh petugas satpam resmi.
                </p>
            </div>

            <!-- Step 3 -->
            <div class="bg-slate-50/70 p-8 rounded-3xl border border-slate-100 space-y-4 card-hover">
                <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 font-extrabold text-xl flex items-center justify-center shadow-sm">
                    3
                </div>
                <h3 class="text-lg font-bold text-slate-900">Pengambilan Resmi di Kampus</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Setelah klaim disetujui, ambil barang di pos satpam atau titik penitipan kampus resmi dengan menunjukkan KTM/identitas.
                </p>
            </div>
        </div>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

