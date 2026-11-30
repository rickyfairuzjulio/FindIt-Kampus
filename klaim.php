<?php
$pageTitle = 'Pusat Klaim';
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

$currentUser = authUser();
$selectedItemId = (int)($_GET['item_id'] ?? 0);
$statusFilter = trim($_GET['status'] ?? '');
$searchClaim = trim($_GET['q'] ?? '');

// Fetch items available for claiming (Barang Temuan)
$availableItemsStmt = $pdo->query("SELECT id, item_code, title, location_name FROM items WHERE type = 'temuan' ORDER BY id DESC");
$availableItems = $availatytty8bleItemsStmt->fetchAll();

// Fetch claims for current user, or allow guest lookup by claim code
$claimsList = [];
if ($currentUser || !empty($searchClaim)) {
    $claimsSql = "SELECT c.*, i.title as item_title, i.item_code, i.primary_image as item_image 
                  FROM claims c 
                  JOIN items i ON c.item_id = i.id 
                  WHERE 1=1";
    $params = [];

    if ($currentUser) {
        $claimsSql .= " AND (c.user_id = ? OR c.claimant_email = ?)";
        $params[] = $currentUser['id'];
        $params[] = $currentUser['email'];
    } elseif (!empty($searchClaim)) {
        // Guest lookup by exact claim code or partial code
        $claimsSql .= " AND c.claim_code LIKE ?";
        $params[] = "%{$searchClaim}%";
    }

    if (!empty($statusFilter)) {
        $claimsSql .= " AND c.status = ?";
        $params[] = $statusFilter;
    }

    if (!empty($searchClaim) && $currentUser) {
        $claimsSql .= " AND (c.claim_code LIKE ? OR i.title LIKE ?)";
        $params[] = "%{$searchClaim}%";
        $params[] = "%{$searchClaim}%";
    }

    $claimsSql .= " ORDER BY c.id DESC";
    $claimsStmt = $pdo->prepare($claimsSql);
    $claimsStmt->execute($params);
    $claimsList = $claimsStmt->fetchAll();
}

// Handle new claim submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemId = (int)($_POST['item_id'] ?? 0);
    $secretFeatures = trim($_POST['secret_features'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $claimantName = trim($_POST['claimant_name'] ?? ($currentUser['name'] ?? ''));
    $claimantEmail = trim($_POST['claimant_email'] ?? ($currentUser['email'] ?? ''));

    if ($itemId <= 0 || empty($secretFeatures) || empty($contact) || empty($claimantName) || empty($claimantEmail)) {
        $error = 'Silakan lengkapi barang yang diklaim, nama, email, kontak WhatsApp, serta ciri khusus barang.';
    } else {
        // Handle proof uploads (up to 2 files)
        $proofImages = [];
        if (!empty($_FILES['proofs']['name'][0])) {
            $savedPaths = handleMultipleUploads($_FILES['proofs'], 'proofs', 2);
            foreach ($savedPaths as $p) {
                $proofImages[] = baseUrl($p);
            }
        } elseif (!empty($_FILES['proof']['name'])) {
            $path = handleUpload($_FILES['proof'], 'proofs');
            if ($path) {
                $proofImages[] = baseUrl($path);
            }
        }

        $claimCode = generateClaimCode();
        $userId = $currentUser ? $currentUser['id'] : null;

        $insertClaim = $pdo->prepare("INSERT INTO claims (
            claim_code, item_id, user_id, claimant_name, claimant_email, claimant_phone,
            secret_features, proof_images, status, submitted_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Verifikasi', CURRENT_TIMESTAMP)");

        $insertClaim->execute([
            $claimCode, $itemId, $userId, $claimantName, $claimantEmail, $contact,
            $secretFeatures, !empty($proofImages) ? json_encode($proofImages) : null
        ]);

        $newClaimId = (int)$pdo->lastInsertId();
        if (!isset($_SESSION['my_claim_ids']) || !is_array($_SESSION['my_claim_ids'])) {
            $_SESSION['my_claim_ids'] = [];
        }
        $_SESSION['my_claim_ids'][] = $newClaimId;
        setFlash('success', 'Pengajuan klaim berhasil dikirim dengan kode #' . $claimCode . '! Petugas akan segera memverifikasi.');
        header('Location: ' . baseUrl('detail-klaim.php?id=' . $newClaimId));
        exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<!-- Header Banner -->
<section class="bg-white border-b border-slate-100 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-1">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Pusat Klaim Barang</h1>
        <p class="text-sm text-slate-500">Ajukan verifikasi kepemilikan dan pantau proses pengembalian barangmu secara transparan.</p>
    </div>
</section>

<!-- Split Main Section -->
<section class="py-10 bg-slate-50 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- LEFT COLUMN: KLAIM SAYA (7 cols on lg) -->
            <div class="lg:col-span-7 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
                
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 tracking-tight">Klaim Saya</h2>
                        <p class="text-xs text-slate-500">Riwayat pengajuan klaim barang yang sedang berlangsung atau selesai.</p>
                    </div>

                    <!-- Search Input -->
                    <form action="" method="GET" class="relative">
                        <input type="text" name="q" value="<?= htmlspecialchars($searchClaim) ?>" placeholder="Cari kode klaim / barang..."
                               class="pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20">
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </form>
                </div>

                <!-- Status Filter Pills -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <a href="<?= baseUrl('klaim.php') ?>" 
                       class="px-3 py-1 rounded-full text-xs font-semibold transition <?= empty($statusFilter) ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                        Semua
                    </a>
                    <a href="<?= baseUrl('klaim.php?status=Menunggu Verifikasi') ?>" 
                       class="px-3 py-1 rounded-full text-xs font-semibold transition <?= $statusFilter === 'Menunggu Verifikasi' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200' ?>">
                        Menunggu Verifikasi
                    </a>
                    <a href="<?= baseUrl('klaim.php?status=Sedang Diproses') ?>" 
                       class="px-3 py-1 rounded-full text-xs font-semibold transition <?= $statusFilter === 'Sedang Diproses' ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200' ?>">
                        Sedang Diproses
                    </a>
                    <a href="<?= baseUrl('klaim.php?status=Klaim Disetujui') ?>" 
                       class="px-3 py-1 rounded-full text-xs font-semibold transition <?= $statusFilter === 'Klaim Disetujui' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' ?>">
                        Klaim Disetujui
                    </a>
                </div>

                <!-- Claims List -->
                <div class="space-y-4">
                    <?php if (!empty($claimsList)): ?>
                        <?php foreach ($claimsList as $claim): ?>
                            <div class="p-4 rounded-2xl border border-slate-200/80 hover:border-orange-200 bg-white hover:bg-orange-50/20 transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 card-hover">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-14 h-14 rounded-xl bg-slate-100 overflow-hidden flex-shrink-0 border border-slate-100">
                                        <img src="<?= htmlspecialchars($claim['item_image']) ?>" alt="<?= htmlspecialchars($claim['item_title']) ?>" class="w-full h-full object-cover">
                                    </div>
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-mono font-bold text-slate-700">#<?= htmlspecialchars($claim['claim_code']) ?></span>
                                            <?= renderStatusBadge($claim['status']) ?>
                                        </div>
                                        <h3 class="font-bold text-sm text-slate-900 leading-snug">
                                            <?= htmlspecialchars($claim['item_title']) ?>
                                        </h3>
                                        <p class="text-[11px] text-slate-400">
                                            Diajukan: <?= formatDateIndo($claim['submitted_at'], true) ?>
                                        </p>
                                    </div>
                                </div>

                                <div class="w-full sm:w-auto">
                                    <a href="<?= baseUrl('detail-klaim.php?id=' . $claim['id']) ?>" 
                                       class="block text-center sm:inline-flex items-center gap-1.5 px-4 py-2 bg-slate-50 hover:bg-orange-600 hover:text-white text-slate-700 text-xs font-bold rounded-xl border border-slate-200 hover:border-orange-600 transition">
                                        <span>Lihat Detail</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-8 text-center bg-slate-50 rounded-2xl border border-slate-100 space-y-3">
                            <?php if (!$currentUser): ?>
                                <p class="text-xs font-bold text-slate-700">Masuk untuk Melihat Riwayat Klaimmu</p>
                                <p class="text-xs text-slate-500">Atau masukkan kode klaim (misal <code class="px-1.5 py-0.5 bg-white border border-slate-200 rounded">CLM-2411-0017</code>) pada kotak pencarian di atas untuk melacak status klaim.</p>
                                <div class="pt-1">
                                    <a href="<?= baseUrl('login.php?redirect=klaim.php') ?>" class="inline-flex items-center gap-1.5 px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl transition">
                                        Login Sekarang
                                    </a>
                                </div>
                            <?php else: ?>
                                <p class="text-xs font-bold text-slate-700">Belum ada pengajuan klaim</p>
                                <p class="text-xs text-slate-400">Gunakan formulir di sebelah kanan untuk mengajukan klaim baru.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- RIGHT COLUMN: AJUKAN KLAIM BARU (5 cols on lg) -->
            <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
                
                <div class="space-y-1 pb-4 border-b border-slate-100">
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-orange-100 text-orange-700">
                        Verifikasi Kepemilikan
                    </span>
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">Ajukan Klaim Baru</h2>
                    <p class="text-xs text-slate-500">Isi bukti dan ciri khusus yang membuktikan barang tersebut milikmu.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2.5">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                    
                    <!-- Pilih Barang (Custom Dropdown agar rapi & tidak melebar keluar) -->
                    <?php
                    $selectedItemLabel = '-- Pilih Barang Temuan --';
                    $selectedItemObj = null;
                    foreach ($availableItems as $ai) {
                        if ($selectedItemId == $ai['id']) {
                            $selectedItemObj = $ai;
                            $selectedItemLabel = '[#' . $ai['item_code'] . '] ' . $ai['title'];
                            break;
                        }
                    }
                    ?>
                    <div class="relative" id="claim-item-picker">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Pilih Barang yang Diklaim <span class="text-orange-600">*</span>
                        </label>
                        <input type="hidden" id="item_id" name="item_id" value="<?= $selectedItemObj ? (int)$selectedItemObj['id'] : '' ?>">

                        <button type="button" id="claim-item-trigger"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-left flex items-center justify-between gap-2 hover:bg-white focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                            <span id="claim-item-label" class="truncate <?= $selectedItemObj ? 'text-slate-800 font-semibold' : 'text-slate-400' ?>">
                                <?= htmlspecialchars($selectedItemLabel) ?>
                            </span>
                            <svg class="w-4 h-4 text-slate-400 flex-shrink-0 transition-transform" id="claim-item-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <p id="claim-item-error" class="hidden text-[11px] text-rose-600 font-medium mt-1">Silakan pilih barang temuan terlebih dahulu.</p>

                        <div id="claim-item-menu" class="hidden absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-900/10 z-30 overflow-hidden">
                            <div class="p-2 border-b border-slate-100 bg-slate-50/70">
                                <input type="text" id="claim-item-search" placeholder="Cari kode, nama barang, atau lokasi..."
                                       class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500">
                            </div>
                            <div class="max-h-60 overflow-y-auto divide-y divide-slate-100" id="claim-item-list">
                                <?php if (empty($availableItems)): ?>
                                    <div class="p-4 text-center text-xs text-slate-400">Belum ada barang temuan yang tersedia.</div>
                                <?php else: ?>
                                    <?php foreach ($availableItems as $ai): ?>
                                        <?php $isSelected = ($selectedItemId == $ai['id']); ?>
                                        <button type="button"
                                                data-id="<?= (int)$ai['id'] ?>"
                                                data-label="[#<?= htmlspecialchars($ai['item_code']) ?>] <?= htmlspecialchars($ai['title']) ?>"
                                                data-search="<?= htmlspecialchars(strtolower($ai['item_code'] . ' ' . $ai['title'] . ' ' . $ai['location_name'])) ?>"
                                                class="claim-item-option w-full px-3.5 py-2.5 text-left hover:bg-orange-50/70 transition flex flex-col gap-0.5 <?= $isSelected ? 'bg-orange-50' : '' ?>">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-mono text-[10px] font-bold text-orange-600">#<?= htmlspecialchars($ai['item_code']) ?></span>
                                                <span class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($ai['location_name']) ?></span>
                                            </div>
                                            <span class="text-xs font-semibold text-slate-800 leading-snug"><?= htmlspecialchars($ai['title']) ?></span>
                                        </button>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Ciri Khusus Bukti Kepemilikan -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="secret_features" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                Deskripsi Ciri Khusus Barang <span class="text-orange-600">*</span>
                            </label>
                            <span class="text-[10px] text-amber-600 font-semibold">Admin Only</span>
                        </div>
                        <textarea id="secret_features" name="secret_features" rows="4" required
                                  placeholder="Sebutkan ciri spesifik yang hanya kamu yang tahu: wallpaper layar kunci, isi dompet, goresan di sudut, gantungan unik, atau invoice pembelian..."
                                  class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition"></textarea>
                    </div>

                    <!-- Kontak / WhatsApp & Identitas Pemohon -->
                    <?php if (!$currentUser): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="claimant_name" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Nama Lengkap <span class="text-orange-600">*</span>
                                </label>
                                <input type="text" id="claimant_name" name="claimant_name" required
                                       placeholder="cth. Rian Pratama"
                                       class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                            </div>
                            <div>
                                <label for="claimant_email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Email Kampus <span class="text-orange-600">*</span>
                                </label>
                                <input type="email" id="claimant_email" name="claimant_email" required
                                       placeholder="nama@kampus.ac.id"
                                       class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                            </div>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="claimant_name" value="<?= htmlspecialchars($currentUser['name']) ?>">
                        <input type="hidden" name="claimant_email" value="<?= htmlspecialchars($currentUser['email']) ?>">
                    <?php endif; ?>

                    <div>
                        <label for="contact" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Kontak WhatsApp Aktif <span class="text-orange-600">*</span>
                        </label>
                        <input type="tel" id="contact" name="contact" required
                               value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>"
                               placeholder="cth. 081234567890"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>

                    <!-- Unggah Bukti Kepemilikan -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Unggah Bukti Kepemilikan (Maks. 2 File)
                        </label>
                        <input type="file" name="proofs[]" accept="image/*,application/pdf" multiple
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-500 file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 transition">
                        <p class="text-[10px] text-slate-400 mt-1">Nota pembelian, kardus box, kartu garansi, atau foto bersama barang (JPG/PNG/PDF, maks. 5MB/file).</p>
                    </div>

                    <!-- Privacy Note -->
                    <div class="p-3 rounded-xl bg-orange-50/60 border border-orange-100 text-[11px] text-orange-900 leading-relaxed">
                        Data bukti dan nomor kontakmu hanya dapat diakses oleh petugas verifikasi resmi universitas.
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full py-3 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-orange-600/30 transition hover:shadow-lg flex items-center justify-center gap-2">
                        <span>Kirim Pengajuan Klaim</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>

                </form>

            </div>

        </div>

        <!-- BOTTOM SECTION: KENALI STATUS KLAIMMU -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 space-y-6">
            <div class="space-y-1">
                <h3 class="text-base font-bold text-slate-900 tracking-tight">Kenali Status Klaimmu</h3>
                <p class="text-xs text-slate-500">Arti dari setiap tahapan status verifikasi pada sistem FindIt.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-100 space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Menunggu Verifikasi
                    </span>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Pengajuan klaim telah masuk ke dalam antrean petugas keamanan kampus untuk ditinjau.
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-100 space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                        Sedang Diproses
                    </span>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Petugas sedang mencocokkan ciri khusus dan bukti dokumen dengan unit fisik di pos satpam.
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-100 space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Klaim Disetujui
                    </span>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Verifikasi sukses! Silakan datang ke pos satpam yang ditentukan dengan membawa KTM asli.
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-purple-50/60 border border-purple-100 space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-100 text-purple-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                        Barang Telah Diambil
                    </span>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Barang telah berhasil diserahterimakan dan proses klaim dinyatakan selesai sepenuhnya.
                    </p>
                </div>
            </div>
        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const picker = document.getElementById('claim-item-picker');
    if (!picker) return;

    const trigger = document.getElementById('claim-item-trigger');
    const menu = document.getElementById('claim-item-menu');
    const chevron = document.getElementById('claim-item-chevron');
    const searchInput = document.getElementById('claim-item-search');
    const hiddenInput = document.getElementById('item_id');
    const labelSpan = document.getElementById('claim-item-label');
    const errorMsg = document.getElementById('claim-item-error');
    const options = picker.querySelectorAll('.claim-item-option');
    const form = picker.closest('form');

    function openMenu() {
        menu.classList.remove('hidden');
        chevron.classList.add('rotate-180');
        setTimeout(() => searchInput && searchInput.focus(), 20);
    }

    function closeMenu() {
        menu.classList.add('hidden');
        chevron.classList.remove('rotate-180');
    }

    trigger.addEventListener('click', function() {
        if (menu.classList.contains('hidden')) {
            openMenu();
        } else {
            closeMenu();
        }
    });

    options.forEach(function(opt) {
        opt.addEventListener('click', function() {
            hiddenInput.value = this.dataset.id;
            labelSpan.textContent = this.dataset.label;
            labelSpan.classList.remove('text-slate-400');
            labelSpan.classList.add('text-slate-800', 'font-semibold');
            options.forEach(o => o.classList.remove('bg-orange-50'));
            this.classList.add('bg-orange-50');
            errorMsg.classList.add('hidden');
            closeMenu();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            options.forEach(function(opt) {
                const hay = opt.dataset.search || '';
                opt.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        });
    }

    document.addEventListener('click', function(e) {
        if (!picker.contains(e.target)) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeMenu();
    });

    if (form) {
        form.addEventListener('submit', function(e) {
            if (!hiddenInput.value) {
                e.preventDefault();
                errorMsg.classList.remove('hidden');
                openMenu();
            }
        });
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

