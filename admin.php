<?php
$pageTitle = 'Panel Petugas Satpam';
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

// Hanya petugas (admin) yang berhak mengakses panel ini
requireAdmin();
$currentUser = authUser();

$focusId = (int)($_GET['focus'] ?? 0);

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrf()) {
        setFlash('error', 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.');
        header('Location: ' . baseUrl('admin.php'));
        exit;
    }
    if ($_POST['action'] === 'update_claim_status') {
        $claimId = (int)$_POST['claim_id'];
        $newStatus = trim($_POST['status']);
        $notes = trim($_POST['admin_notes'] ?? '');
        $pickupLoc = trim($_POST['pickup_location'] ?? 'Pos Satpam Utama Gerbang Depan');

        $now = date('Y-m-d H:i:s');
        $extraField = '';
        if ($newStatus === 'Sedang Diproses') {
            $extraField = ", verified_at = '{$now}'";
        } elseif ($newStatus === 'Klaim Disetujui') {
            $extraField = ", approved_at = '{$now}', pickup_location = " . $pdo->quote($pickupLoc);
        } elseif ($newStatus === 'Barang Telah Diambil') {
            $extraField = ", completed_at = '{$now}'";
        }

        $stmt = $pdo->prepare("UPDATE claims SET status = ?, admin_notes = ? {$extraField} WHERE id = ?");
        $stmt->execute([$newStatus, $notes, $claimId]);

        setFlash('success', 'Status klaim berhasil diperbarui menjadi: ' . $newStatus);
        header('Location: ' . baseUrl('admin.php' . ($focusId > 0 ? '?focus=' . $focusId : '')));
        exit;
    } elseif ($_POST['action'] === 'update_item_status') {
        $itemId = (int)$_POST['item_id'];
        $itemStatus = trim($_POST['item_status']);
        $allowedStatuses = ['Dipublikasikan', 'Menunggu Verifikasi', 'Selesai', 'Dibatalkan'];
        if (in_array($itemStatus, $allowedStatuses)) {
            $stmt = $pdo->prepare("UPDATE items SET status = ? WHERE id = ?");
            $stmt->execute([$itemStatus, $itemId]);
            setFlash('success', 'Status laporan barang berhasil diubah menjadi: ' . $itemStatus);
        }
        header('Location: ' . baseUrl('admin.php#laporan-barang'));
        exit;
    } elseif ($_POST['action'] === 'delete_item') {
        $itemId = (int)$_POST['item_id'];
        if (deleteItemAndAssets($pdo, $itemId)) {
            setFlash('info', 'Laporan barang berhasil dihapus dari sistem.');
        } else {
            setFlash('error', 'Laporan barang tidak ditemukan.');
        }
        header('Location: ' . baseUrl('admin.php#laporan-barang'));
        exit;
    }
}

// Fetch all claims with item info
$claims = $pdo->query("SELECT c.*, i.title as item_title, i.item_code, i.secret_features as item_secret, i.location_name as item_location
                       FROM claims c 
                       JOIN items i ON c.item_id = i.id 
                       ORDER BY c.id DESC")->fetchAll();

// Fetch all reports for moderation
$reports = $pdo->query("SELECT * FROM items ORDER BY id DESC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section class="bg-navy-900 text-white py-8 border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-500/20 text-orange-400 text-xs font-bold uppercase tracking-wider mb-2">
                <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                Portal Petugas Keamanan Kampus
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Verifikasi &amp; Manajemen Klaim</h1>
            <p class="text-xs text-slate-400 mt-1">Cocokkan ciri rahasia dari pelapor dengan fisik barang di pos satpam.</p>
        </div>

        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            <div class="inline-flex items-center gap-2 bg-slate-800/80 px-3.5 py-2 rounded-2xl border border-slate-700/80 text-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span class="text-slate-400">Petugas:</span>
                <span class="font-bold text-white"><?= htmlspecialchars($currentUser['name'] ?? 'Petugas') ?></span>
            </div>
        </div>
    </div>
</section>

<section class="py-10 bg-slate-50 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        
        <!-- CLAIMS VERIFICATION QUEUE -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">Antrean Verifikasi Klaim (<?= count($claims) ?>)</h2>
                    <p class="text-xs text-slate-500">Bandingkan ciri khusus yang tersimpan di sistem dengan ciri khusus yang diajukan pemohon.</p>
                </div>
            </div>

            <div class="space-y-6">
                <?php foreach ($claims as $c): 
                    $isFocused = ($focusId > 0 && $c['id'] == $focusId);
                ?>
                    <div id="claim-<?= $c['id'] ?>" class="p-6 rounded-2xl border transition <?= $isFocused ? 'border-orange-500 ring-4 ring-orange-500/20 bg-orange-50/20 shadow-lg' : 'border-slate-200 bg-slate-50/50' ?> space-y-4">
                        <!-- Header Row -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-200">
                            <div class="flex items-center gap-3">
                                <span class="px-3 py-1 rounded-lg text-xs font-mono font-bold bg-slate-900 text-white">#<?= htmlspecialchars($c['claim_code']) ?></span>
                                <h3 class="text-base font-bold text-slate-900">
                                    Klaim atas: <?= htmlspecialchars($c['item_title']) ?> (#<?= htmlspecialchars($c['item_code']) ?>)
                                </h3>
                                <?php if ($isFocused): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-500 text-white animate-pulse">Dipilih</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?= renderStatusBadge($c['status']) ?>
                            </div>
                        </div>

                        <!-- Data Comparison Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <!-- Stored Secret Features (From Finder/DB) -->
                            <div class="p-4 rounded-xl bg-slate-100 border border-slate-200 space-y-1.5">
                                <span class="font-bold text-slate-500 uppercase tracking-wider block text-[10px]">Ciri Khusus Fisik Barang (Tersimpan di DB)</span>
                                <p class="text-slate-800 leading-relaxed font-medium">
                                    <?= htmlspecialchars($c['item_secret']) ?>
                                </p>
                            </div>

                            <!-- Submitted Features by Claimant -->
                            <div class="p-4 rounded-xl bg-amber-50/80 border border-amber-200 space-y-1.5">
                                <span class="font-bold text-amber-700 uppercase tracking-wider block text-[10px]">Ciri Khusus yang Diajukan Pemohon</span>
                                <p class="text-slate-900 leading-relaxed font-medium">
                                    <?= htmlspecialchars($c['secret_features']) ?>
                                </p>
                            </div>
                        </div>

                        <!-- Claimant Contact Info -->
                        <div class="flex flex-wrap items-center gap-6 text-xs text-slate-600 bg-white p-3 rounded-xl border border-slate-100">
                            <div>Pemohon: <strong class="text-slate-900"><?= htmlspecialchars($c['claimant_name']) ?></strong></div>
                            <div>WhatsApp: <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $c['claimant_phone']) ?>" target="_blank" class="text-emerald-600 font-bold hover:underline"><?= htmlspecialchars($c['claimant_phone']) ?></a></div>
                            <div>Email: <span class="text-slate-900"><?= htmlspecialchars($c['claimant_email']) ?></span></div>
                            <div class="ml-auto">Diajukan: <?= formatDateIndo($c['submitted_at'], true) ?></div>
                        </div>

                        <?php
                        $cProofs = !empty($c['proof_images']) ? (json_decode($c['proof_images'], true) ?: []) : [];
                        if (!empty($cProofs)):
                        ?>
                            <div class="bg-white p-3.5 rounded-xl border border-slate-100 space-y-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Bukti Kepemilikan Terlampir</span>
                                <div class="flex flex-wrap gap-2.5">
                                    <?php foreach ($cProofs as $pf):
                                        $isPdf = strtolower(pathinfo(parse_url($pf, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) === 'pdf';
                                    ?>
                                        <?php if ($isPdf): ?>
                                            <a href="<?= htmlspecialchars($pf) ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 hover:text-orange-600">
                                                Dokumen PDF
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= htmlspecialchars($pf) ?>" target="_blank" class="w-16 h-16 rounded-lg overflow-hidden border border-slate-200 hover:border-orange-500 transition block">
                                                <img src="<?= htmlspecialchars($pf) ?>" alt="Bukti" class="w-full h-full object-cover">
                                            </a>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Status Update Action Form -->
                        <form action="" method="POST" class="pt-2 flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="update_claim_status">
                            <input type="hidden" name="claim_id" value="<?= $c['id'] ?>">

                            <div class="w-full lg:flex-1">
                                <input type="text" name="admin_notes" value="<?= htmlspecialchars($c['admin_notes'] ?? '') ?>" placeholder="Tuliskan catatan verifikasi atau alasan..."
                                       class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800">
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="submit" name="status" value="Sedang Diproses" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                                    Sedang Diproses
                                </button>
                                <button type="submit" name="status" value="Klaim Disetujui" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                                    Setujui Klaim
                                </button>
                                <button type="submit" name="status" value="Barang Telah Diambil" class="px-3.5 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold transition">
                                    Barang Diambil
                                </button>
                                <button type="submit" name="status" value="Klaim Ditolak" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition">
                                    Tolak Klaim
                                </button>
                                <a href="<?= baseUrl('detail-klaim.php?id=' . $c['id']) ?>" target="_blank" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Lihat Publik
                                </a>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ITEMS / REPORTS MODERATION -->
        <div id="laporan-barang" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">Manajemen Laporan Barang (<?= count($reports) ?>)</h2>
                    <p class="text-xs text-slate-500">Moderasi status publikasi, lihat ciri rahasia barang, atau selesaikan laporan.</p>
                </div>
                <a href="<?= baseUrl('lapor.php') ?>" class="px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold transition">
                    + Tambah Laporan
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase tracking-wider text-[11px]">
                            <th class="py-3 pr-4 font-bold">Barang</th>
                            <th class="py-3 px-4 font-bold">Tipe &amp; Lokasi</th>
                            <th class="py-3 px-4 font-bold">Ciri Rahasia</th>
                            <th class="py-3 px-4 font-bold">Status</th>
                            <th class="py-3 pl-4 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($reports as $rep): ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 pr-4">
                                    <div class="flex items-center gap-3">
                                        <img src="<?= htmlspecialchars($rep['primary_image']) ?>" alt="" class="w-10 h-10 rounded-lg object-cover bg-slate-100 flex-shrink-0">
                                        <div>
                                            <span class="font-mono text-[10px] font-bold text-slate-500">#<?= htmlspecialchars($rep['item_code']) ?></span>
                                            <a href="<?= baseUrl('detail.php?id=' . $rep['id']) ?>" target="_blank" class="font-bold text-slate-900 hover:text-orange-600 block max-w-[200px] truncate">
                                                <?= htmlspecialchars($rep['title']) ?>
                                            </a>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="mb-1"><?= renderStatusBadge($rep['type'] === 'temuan' ? 'Barang Temuan' : 'Barang Hilang') ?></div>
                                    <span class="text-slate-500 block"><?= htmlspecialchars($rep['location_name']) ?></span>
                                </td>
                                <td class="py-3.5 px-4 max-w-[240px]">
                                    <p class="text-slate-700 line-clamp-2"><?= htmlspecialchars($rep['secret_features']) ?></p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?= renderStatusBadge($rep['status']) ?>
                                </td>
                                <td class="py-3.5 pl-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form action="" method="POST" class="inline-flex items-center gap-1.5">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="update_item_status">
                                            <input type="hidden" name="item_id" value="<?= $rep['id'] ?>">
                                            <select name="item_status" onchange="this.form.submit()" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-700">
                                                <option value="Dipublikasikan" <?= $rep['status'] === 'Dipublikasikan' ? 'selected' : '' ?>>Dipublikasikan</option>
                                                <option value="Menunggu Verifikasi" <?= $rep['status'] === 'Menunggu Verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                                                <option value="Selesai" <?= $rep['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                                <option value="Dibatalkan" <?= $rep['status'] === 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                                            </select>
                                        </form>
                                        <form action="" method="POST" onsubmit="return confirm('Hapus laporan ini secara permanen?');" class="inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="item_id" value="<?= $rep['id'] ?>">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-bold transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

