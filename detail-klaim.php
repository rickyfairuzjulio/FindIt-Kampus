<?php
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . baseUrl('klaim.php'));
    exit;
}

// Fetch Claim with item details
$stmt = $pdo->prepare("SELECT c.*, i.title as item_title, i.item_code, i.primary_image as item_image, 
                              i.location_name, i.storage_location, i.category_name, i.event_date
                       FROM claims c
                       JOIN items i ON c.item_id = i.id
                       WHERE c.id = ?");
$stmt->execute([$id]);
$claim = $stmt->fetch();

if (!$claim) {
    setFlash('error', 'Data klaim tidak ditemukan.');
    header('Location: ' . baseUrl('klaim.php'));
    exit;
}

// Restrict access to secret claim details: only officer (admin), claim owner, or session submitter
$currentUser = authUser();
$isOwner = false;
if ($currentUser) {
    if (!empty($claim['user_id']) && (int)$claim['user_id'] === (int)$currentUser['id']) {
        $isOwner = true;
    } elseif (!empty($claim['claimant_email']) && strcasecmp($claim['claimant_email'], $currentUser['email']) === 0) {
        $isOwner = true;
    }
}
$sessionClaims = array_map('intval', $_SESSION['my_claim_ids'] ?? []);
if (in_array((int)$claim['id'], $sessionClaims, true)) {
    $isOwner = true;
}

if (!isAdmin() && !$isOwner) {
    setFlash('error', 'Akses ditolak. Detail klaim dan ciri rahasia hanya dapat dilihat oleh pemilik klaim atau petugas.');
    header('Location: ' . baseUrl('klaim.php'));
    exit;
}

$pageTitle = 'Detail Klaim #' . $claim['claim_code'];

// Handle cancel claim action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_claim') {
    if (!verifyCsrf()) {
        setFlash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.');
        header('Location: ' . baseUrl('detail-klaim.php?id=' . $id));
        exit;
    }
    if (in_array($claim['status'], ['Menunggu Verifikasi', 'Sedang Diproses'])) {
        $update = $pdo->prepare("UPDATE claims SET status = 'Dibatalkan', cancelled_at = CURRENT_TIMESTAMP WHERE id = ?");
        $update->execute([$id]);
        setFlash('info', 'Pengajuan klaim #' . $claim['claim_code'] . ' telah dibatalkan.');
        header('Location: ' . baseUrl('detail-klaim.php?id=' . $id));
        exit;
    } else {
        setFlash('error', 'Klaim dengan status ini tidak dapat dibatalkan.');
    }
}

// Decode proof images
$proofFiles = [];
if (!empty($claim['proof_images'])) {
    $decoded = json_decode($claim['proof_images'], true);
    if (is_array($decoded)) {
        $proofFiles = $decoded;
    }
}

// Determine timeline steps active state
$status = $claim['status'];
$isRejected = ($status === 'Klaim Ditolak');
$isCancelled = ($status === 'Dibatalkan');
$isStep1Done = true;
$isStep2Done = in_array($status, ['Sedang Diproses', 'Klaim Disetujui', 'Barang Telah Diambil', 'Klaim Ditolak']);
$isStep2Active = ($status === 'Sedang Diproses');
$isStep3Done = in_array($status, ['Klaim Disetujui', 'Barang Telah Diambil']);
$isStep3Active = ($status === 'Klaim Disetujui');
$isStep4Done = ($status === 'Barang Telah Diambil');

include __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="bg-white border-b border-slate-100 py-3">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-2 text-xs text-slate-500">
            <a href="<?= baseUrl('index.php') ?>" class="hover:text-orange-600 transition">Beranda</a>
            <span>/</span>
            <a href="<?= baseUrl('klaim.php') ?>" class="hover:text-orange-600 transition">Pusat Klaim</a>
            <span>/</span>
            <span class="text-slate-800 font-semibold">Klaim #<?= htmlspecialchars($claim['claim_code']) ?></span>
        </nav>
    </div>
</div>

<!-- Header Detail Klaim -->
<section class="bg-white border-b border-slate-100 py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                    Klaim #<?= htmlspecialchars($claim['claim_code']) ?>
                </h1>
                <?= renderStatusBadge($claim['status']) ?>
            </div>
            <p class="text-xs text-slate-400">
                Diajukan pada <?= formatDateIndo($claim['submitted_at'], true) ?>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if (isAdmin()): ?>
            <a href="<?= baseUrl('admin.php?focus=' . $claim['id']) ?>" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-md shadow-orange-600/20 transition flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span>Proses di Panel Satpam</span>
            </a>
            <?php endif; ?>

            <button type="button" onclick="window.print()" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 transition flex items-center gap-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zM9 9h6v-2H9v2z"/></svg>
                <span>Cetak Bukti</span>
            </button>
            <?php if (in_array($claim['status'], ['Menunggu Verifikasi', 'Sedang Diproses'])): ?>
                <button type="button" onclick="openModal('cancel-modal')" class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-xl border border-rose-200 transition">
                    Batalkan Klaim
                </button>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Content -->
<section class="py-10 bg-slate-50 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- LEFT COLUMN: PERJALANAN KLAIM TIMELINE (5 cols on lg) -->
            <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
                <div>
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-orange-100 text-orange-700">
                        Progres
                    </span>
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight mt-1">Perjalanan Klaimmu</h2>
                    <p class="text-xs text-slate-500">Tahapan verifikasi kepemilikan oleh satuan pengamanan kampus.</p>
                </div>

                <!-- Stepped Vertical Timeline -->
                <div class="space-y-8 relative pl-2 pt-2">
                    
                    <!-- STEP 1: Pengajuan Dikirim -->
                    <div class="relative flex items-start gap-4 timeline-step">
                        <div class="timeline-stem"></div>
                        <div class="w-9 h-9 rounded-full bg-emerald-500 text-white flex items-center justify-center flex-shrink-0 z-10 shadow-sm shadow-emerald-500/20">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div class="space-y-1 pt-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900">1. Pengajuan Dikirim</h3>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700">Selesai</span>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Formulir klaim berhasil diterima sistem dan masuk ke dalam antrean verifikasi satpam.
                            </p>
                            <p class="text-[11px] font-mono text-slate-400">
                                <?= formatDateIndo($claim['submitted_at'], true) ?>
                            </p>
                        </div>
                    </div>

                    <!-- STEP 2: Verifikasi Administrator -->
                    <div class="relative flex items-start gap-4 timeline-step">
                        <div class="timeline-stem"></div>
                        <div class="w-9 h-9 rounded-full <?= $isStep2Done ? 'bg-emerald-500 text-white' : ($isStep2Active ? 'bg-orange-500 text-white pulse-step' : 'bg-slate-200 text-slate-400') ?> flex items-center justify-center flex-shrink-0 z-10 shadow-sm">
                            <?php if ($isStep2Done): ?>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <?php elseif ($isStep2Active): ?>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <?php else: ?>
                                <span class="text-xs font-bold">2</span>
                            <?php endif; ?>
                        </div>
                        <div class="space-y-1 pt-0.5">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-bold <?= $isStep2Done || $isStep2Active ? 'text-slate-900' : 'text-slate-400' ?>">2. Verifikasi Administrator</h3>
                                <?php if ($isStep2Active): ?>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-blue-50 text-blue-700">Sedang Berlangsung</span>
                                <?php elseif ($isStep2Done): ?>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-700">Selesai</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Petugas satpam sedang mencocokkan ciri khusus dan berkas bukti dengan barang fisik.
                            </p>
                            <?php if (!empty($claim['verified_at'])): ?>
                                <p class="text-[11px] font-mono text-slate-400">
                                    <?= formatDateIndo($claim['verified_at'], true) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- STEP 3: Klaim Disetujui / Ditolak / Dibatalkan -->
                    <?php if ($isRejected): ?>
                        <div class="relative flex items-start gap-4 timeline-step">
                            <div class="w-9 h-9 rounded-full bg-rose-600 text-white flex items-center justify-center flex-shrink-0 z-10 shadow-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </div>
                            <div class="space-y-1 pt-0.5">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-rose-700">3. Klaim Ditolak</h3>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-rose-50 text-rose-700">Tidak Cocok</span>
                                </div>
                                <p class="text-xs text-slate-500 leading-relaxed">
                                    Ciri khusus atau bukti yang diajukan belum sesuai dengan data barang fisik. Periksa catatan petugas di sebelah kanan.
                                </p>
                            </div>
                        </div>
                    <?php elseif ($isCancelled): ?>
                        <div class="relative flex items-start gap-4 timeline-step">
                            <div class="w-9 h-9 rounded-full bg-slate-500 text-white flex items-center justify-center flex-shrink-0 z-10 shadow-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </div>
                            <div class="space-y-1 pt-0.5">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-slate-700">Klaim Dibatalkan</h3>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600">Dibatalkan Pemohon</span>
                                </div>
                                <p class="text-xs text-slate-500 leading-relaxed">
                                    Pengajuan klaim ini telah dibatalkan oleh pemohon.
                                </p>
                                <?php if (!empty($claim['cancelled_at'])): ?>
                                    <p class="text-[11px] font-mono text-slate-400">
                                        <?= formatDateIndo($claim['cancelled_at'], true) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="relative flex items-start gap-4 timeline-step">
                            <div class="timeline-stem"></div>
                            <div class="w-9 h-9 rounded-full <?= $isStep3Done ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-400' ?> flex items-center justify-center flex-shrink-0 z-10 shadow-sm">
                                <?php if ($isStep3Done): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <?php else: ?>
                                    <span class="text-xs font-bold">3</span>
                                <?php endif; ?>
                            </div>
                            <div class="space-y-1 pt-0.5">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold <?= $isStep3Done ? 'text-slate-900' : 'text-slate-400' ?>">3. Klaim Disetujui</h3>
                                    <?php if ($isStep3Active): ?>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-100 text-emerald-800">Siap Diambil</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-slate-500 leading-relaxed">
                                    Verifikasi berhasil! Silakan ambil barang di pos satpam dengan membawa KTM asli.
                                </p>
                                <?php if (!empty($claim['approved_at'])): ?>
                                    <p class="text-[11px] font-mono text-slate-400">
                                        <?= formatDateIndo($claim['approved_at'], true) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- STEP 4: Barang Diambil -->
                        <div class="relative flex items-start gap-4 timeline-step">
                            <div class="w-9 h-9 rounded-full <?= $isStep4Done ? 'bg-purple-600 text-white' : 'bg-slate-200 text-slate-400' ?> flex items-center justify-center flex-shrink-0 z-10 shadow-sm">
                                <?php if ($isStep4Done): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <?php else: ?>
                                    <span class="text-xs font-bold">4</span>
                                <?php endif; ?>
                            </div>
                            <div class="space-y-1 pt-0.5">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold <?= $isStep4Done ? 'text-slate-900' : 'text-slate-400' ?>">4. Barang Diambil</h3>
                                    <?php if ($isStep4Done): ?>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-purple-50 text-purple-700">Selesai</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-slate-500 leading-relaxed">
                                    Serah terima fisik barang kepada pemilik yang sah telah selesai dilakukan.
                                </p>
                                <?php if (!empty($claim['completed_at'])): ?>
                                    <p class="text-[11px] font-mono text-slate-400">
                                        <?= formatDateIndo($claim['completed_at'], true) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

            <!-- RIGHT COLUMN: RINGKASAN KLAIM & BARANG (7 cols on lg) -->
            <div class="lg:col-span-7 space-y-6">
                
                <!-- Box Ringkasan Klaim -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <h2 class="text-base font-bold text-slate-900 tracking-tight uppercase tracking-wider">Ringkasan Klaim</h2>
                        <span class="text-xs font-mono font-bold text-slate-400">#<?= htmlspecialchars($claim['claim_code']) ?></span>
                    </div>

                    <!-- Item Detail Snippet -->
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 flex items-center gap-4">
                        <div class="w-16 h-16 rounded-xl bg-white border border-slate-200 overflow-hidden flex-shrink-0">
                            <img src="<?= htmlspecialchars($claim['item_image']) ?>" alt="<?= htmlspecialchars($claim['item_title']) ?>" class="w-full h-full object-cover">
                        </div>
                        <div class="space-y-1 flex-1">
                            <span class="text-[10px] font-bold text-orange-600 uppercase tracking-wider">Barang yang Diklaim</span>
                            <h3 class="text-sm font-bold text-slate-900 leading-snug">
                                <?= htmlspecialchars($claim['item_title']) ?>
                            </h3>
                            <p class="text-xs text-slate-500">
                                Pos Penyimpanan: <strong class="text-slate-800"><?= htmlspecialchars($claim['pickup_location'] ?? $claim['storage_location'] ?? 'Pos Satpam Utama') ?></strong>
                            </p>
                        </div>
                        <div>
                            <a href="<?= baseUrl('detail.php?id=' . $claim['item_id']) ?>" target="_blank" class="p-2 text-slate-400 hover:text-orange-600 transition" title="Buka Detail Barang">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            </a>
                        </div>
                    </div>

                    <!-- Data Pemohon -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-slate-400 block font-medium">Nama Pemohon</span>
                            <strong class="text-slate-800 font-bold block mt-0.5"><?= htmlspecialchars($claim['claimant_name']) ?></strong>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="text-slate-400 block font-medium">Nomor WhatsApp</span>
                            <strong class="text-slate-800 font-bold block mt-0.5"><?= htmlspecialchars($claim['claimant_phone']) ?></strong>
                        </div>
                    </div>

                    <!-- Ciri Khusus yang Diajukan -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400">
                            Ciri Khusus yang Diajukan
                        </label>
                        <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200/80 text-xs text-slate-800 leading-relaxed whitespace-pre-line">
                            <?= htmlspecialchars($claim['secret_features']) ?>
                        </div>
                    </div>

                    <!-- Bukti Kepemilikan yang Diunggah -->
                    <?php if (!empty($proofFiles)): ?>
                        <div class="space-y-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-400">
                                Bukti Kepemilikan yang Diunggah
                            </label>
                            <div class="flex flex-wrap gap-3">
                                <?php foreach ($proofFiles as $pf): 
                                    $isPdf = strtolower(pathinfo(parse_url($pf, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) === 'pdf';
                                ?>
                                    <?php if ($isPdf): ?>
                                        <a href="<?= htmlspecialchars($pf) ?>" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 hover:border-orange-400 hover:text-orange-600 transition">
                                            <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            <span>Lihat Dokumen PDF</span>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= htmlspecialchars($pf) ?>" target="_blank" class="group relative w-28 h-28 rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 shadow-sm hover:border-orange-500 transition">
                                            <img src="<?= htmlspecialchars($pf) ?>" alt="Bukti Kepemilikan" class="w-full h-full object-cover group-hover:scale-105 transition">
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Catatan Administrator / Satpam -->
                    <?php if (!empty($claim['admin_notes'])): ?>
                        <div class="space-y-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-400">
                                Catatan Administrator / Satpam
                            </label>
                            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-950 leading-relaxed flex items-start gap-3">
                                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <div>
                                    <strong class="font-bold block text-emerald-900">Catatan Petugas:</strong>
                                    <?= htmlspecialchars($claim['admin_notes']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>
</section>

<!-- Cancel Modal -->
<div id="cancel-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 space-y-5 shadow-2xl border border-slate-200">
        <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        </div>
        <div class="space-y-1">
            <h3 class="text-lg font-bold text-slate-900">Batalkan Pengajuan Klaim?</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Tindakan ini akan menghentikan proses verifikasi untuk klaim #<?= htmlspecialchars($claim['claim_code']) ?>. Kamu dapat mengajukan klaim baru sewaktu-waktu jika diperlukan.
            </p>
        </div>
        <form action="" method="POST" class="flex items-center justify-end gap-3 pt-2">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="cancel_claim">
            <button type="button" onclick="closeModal('cancel-modal')" class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                Kembali
            </button>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-600/30">
                Ya, Batalkan Klaim
            </button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

