<?php
/**
 * Local Dark-Theme SQL Console (Hanya untuk localhost / 127.0.0.1)
 */
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddr, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('403 Forbidden - SQL Console hanya dapat diakses dari localhost.');
}

require_once __DIR__ . '/config/database.php';

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbUser = getenv('DB_USERNAME') ?: 'root';
$dbPass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
$selectedDb = trim($_REQUEST['db'] ?? 'akademik');
if (!preg_match('/^[a-zA-Z0-9_]+$/', $selectedDb)) {
    $selectedDb = 'akademik';
}

$presets = [
    1 => [
        'title' => 'Informasi 1: Menampilkan Seluruh Data Tabel Dosen & Mahasiswa',
        'sql'   => "SELECT * FROM dosen;\nSELECT * FROM mahasiswa;"
    ],
    2 => [
        'title' => 'Informasi 2: Menampilkan Kolom Tertentu Mahasiswa & Filter WHERE',
        'sql'   => "SELECT nim, nama, alamat, IPK FROM mahasiswa WHERE id_dosen = '1201';"
    ],
    3 => [
        'title' => 'Informasi 3: Seleksi Mahasiswa dengan Rentang IPK (BETWEEN)',
        'sql'   => "SELECT nim, nama, IPK FROM mahasiswa WHERE IPK BETWEEN 3.00 AND 3.50;"
    ],
    4 => [
        'title' => 'Informasi 4: Pencarian Alamat Kota Surabaya (LIKE)',
        'sql'   => "SELECT nim, nama, alamat, IPK FROM mahasiswa WHERE alamat LIKE '%surabaya%';"
    ],
    5 => [
        'title' => 'Informasi 5: Mengurutkan Mahasiswa Berdasarkan IPK Tertinggi (ORDER BY DESC)',
        'sql'   => "SELECT nim, nama, IPK FROM mahasiswa ORDER BY IPK DESC;"
    ],
    6 => [
        'title' => 'Informasi 6: Fungsi Agregasi & Pengelompokan (COUNT, MAX, MIN, GROUP BY)',
        'sql'   => "SELECT id_dosen, COUNT(*) AS jumlah_mhs, MAX(IPK) AS ipk_max, MIN(IPK) AS ipk_min FROM mahasiswa GROUP BY id_dosen;"
    ],
    7 => [
        'title' => 'Informasi 7: Equi Join Mahasiswa & Dosen',
        'sql'   => "SELECT m.nim, m.nama, d.id_dosen, d.nama AS nama_dosen\nFROM mahasiswa m, dosen d\nWHERE m.id_dosen = d.id_dosen;"
    ],
    8 => [
        'title' => 'Informasi 8: INNER JOIN Mahasiswa dan Dosen',
        'sql'   => "SELECT m.nama AS nama_mahasiswa, m.id_dosen, d.id_dosen AS kode_dosen, d.nama AS nama_dosen\nFROM mahasiswa m\nINNER JOIN dosen d ON m.id_dosen = d.id_dosen;"
    ],
    9 => [
        'title' => 'Informasi 9: LEFT OUTER JOIN & RIGHT OUTER JOIN',
        'sql'   => "SELECT m.nama AS nama_mahasiswa, m.id_dosen, d.nama AS nama_dosen\nFROM mahasiswa m LEFT JOIN dosen d ON m.id_dosen = d.id_dosen;\n\nSELECT m.nama AS nama_mahasiswa, d.id_dosen, d.nama AS nama_dosen\nFROM mahasiswa m RIGHT JOIN dosen d ON m.id_dosen = d.id_dosen;"
    ],
];

$activePreset = isset($_GET['preset']) ? (int)$_GET['preset'] : (isset($_POST['preset']) ? (int)$_POST['preset'] : 1);
if (!isset($presets[$activePreset])) {
    $activePreset = 1;
}

$sqlInput = $_POST['sql'] ?? $presets[$activePreset]['sql'];
$connError = '';
$queryResults = [];
$tablesList = [];
$dbList = [];
$seedMessage = '';

$printAll = isset($_GET['print_all']);
$allReportResults = [];

function executeSqlBatch(PDO $pdo, string $sqlText): array {
    $out = [];
    $statements = array_filter(array_map('trim', explode(';', $sqlText)), fn($s) => $s !== '');
    foreach ($statements as $stmtSql) {
        $t0 = microtime(true);
        try {
            $stmt = $pdo->query($stmtSql);
            $elapsed = number_format(microtime(true) - $t0, 4);
            $cols = [];
            $rows = [];
            if ($stmt && $stmt->columnCount() > 0) {
                $rows = $stmt->fetchAll();
                if (!empty($rows)) {
                    $cols = array_keys($rows[0]);
                } else {
                    for ($i = 0; $i < $stmt->columnCount(); $i++) {
                        $meta = $stmt->getColumnMeta($i);
                        $cols[] = $meta['name'] ?? ('col_' . $i);
                    }
                }
            }
            $out[] = [
                'sql' => $stmtSql . ';',
                'cols' => $cols,
                'rows' => $rows,
                'affected' => $stmt ? $stmt->rowCount() : 0,
                'time' => $elapsed,
                'error' => '',
            ];
        } catch (Throwable $qe) {
            $elapsed = number_format(microtime(true) - $t0, 4);
            $out[] = [
                'sql' => $stmtSql . ';',
                'cols' => [],
                'rows' => [],
                'affected' => 0,
                'time' => $elapsed,
                'error' => $qe->getMessage(),
            ];
        }
    }
    return $out;
}

function seedAkademikTables(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS dosen (
        id_dosen CHAR(4) PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        alamat VARCHAR(150) NULL,
        jabatan VARCHAR(50) NULL,
        no_telp VARCHAR(20) NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS mahasiswa (
        nim CHAR(4) PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        alamat VARCHAR(150) NULL,
        IPK DECIMAL(4,2) NULL,
        id_dosen CHAR(4) NULL
    )");
    $pdo->exec("INSERT IGNORE INTO dosen (id_dosen, nama, alamat, jabatan) VALUES
        ('1201', 'sofian, M.Kom', 'jl. elang no.11', 'lektor'),
        ('1202', 'heru abadi, MT', 'jl. ringroad no 70B', 'asisten ahli'),
        ('1203', 'paulus,PhD', 'jl. adisucipto', 'lektor'),
        ('1204', 'novidro, M.Kom', 'jl. adisucipto no. 7', 'lektor'),
        ('1205', 'agus wayan, M.Kom', 'jl. merapi no.1', 'lektor'),
        ('1206', 'budi wijaya, MT', 'jl. salak no. 1', 'asisten ahli'),
        ('1207', 'dwimei, M.Kom', 'jl. durian no.1', 'lektor'),
        ('1208', 'indah puspita, M.Kom', 'jl. duku no.20', 'asisten ahli'),
        ('1209', 'Dina, M.Kom', 'Jl. Anggrek no.21', 'lektor')");
    $pdo->exec("INSERT IGNORE INTO mahasiswa (nim, nama, alamat, IPK, id_dosen) VALUES
        ('2001', 'Lalu Yadi', 'jl. Semanggi no. 21 B, Semarang Barat', 3.01, '1201'),
        ('2002', 'Kurniawan', 'Jl. Jeruk no.50B Surabaya Utara, Surabaya, Jawa Timur', 2.75, '1202'),
        ('2003', 'indra kusuma', 'Jl. Demangan no. 50 A Demak', 2.83, '1201'),
        ('2004', 'Karman', 'Jl. Babarsari no.60 Yogyakarta', 2.91, '1203'),
        ('2005', 'Rizal aditya', 'Jl. Kapas no80A surabya selatan', 2.50, '1204'),
        ('2006', 'Wawan adi', 'jl. kledokan no. 3C gunung anyar surabaya', 3.21, '1205'),
        ('2007', 'taufik hidayat', 'jl. melati no.8 yogyakarta', 3.11, '1206'),
        ('2008', 'fitriana', 'jl. merpati no. 34 magelang', 3.41, '1207'),
        ('2009', 'ida kusumawati', 'jl. ledok no.78B karanganyar', 3.32, '1207'),
        ('2010', 'hidayat nugraha', 'jl. kedungbaruk raya no.101 surabaya', 2.85, '1208'),
        ('2011', 'Ika', 'Jl. Waru no.7', 3.00, NULL)");
}

try {
    $rootPdo = new PDO("mysql:host={$dbHost};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3,
    ]);
    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$selectedDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $dbList = $rootPdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);

    $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$selectedDb};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $tablesList = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (isset($_POST['seed_akademik']) || ($printAll && $selectedDb === 'akademik' && (!in_array('dosen', $tablesList) || !in_array('mahasiswa', $tablesList)))) {
        seedAkademikTables($pdo);
        $tablesList = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $seedMessage = 'Tabel dosen (9 baris) & mahasiswa (11 baris) berhasil disiapkan di database ' . $selectedDb . '.';
    }

    if ($printAll && !empty($tablesList)) {
        foreach ($presets as $pNum => $pData) {
            $allReportResults[$pNum] = [
                'title' => $pData['title'],
                'sql' => $pData['sql'],
                'results' => executeSqlBatch($pdo, $pData['sql']),
            ];
        }
    } else {
        // Execute SQL statements (either submitted via POST or auto-run when preset is clicked)
        $shouldRun = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_sql'])) || isset($_GET['preset']);
        if ($shouldRun && trim($sqlInput) !== '' && !empty($tablesList)) {
            $queryResults = executeSqlBatch($pdo, $sqlInput);
        }
    }
} catch (Throwable $e) {
    $connError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MySQL Console - <?= htmlspecialchars($selectedDb) ?> (Dark Theme)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #181a1f; color: #e2e8f0; }
        code, pre, textarea, .font-mono { font-family: 'JetBrains Mono', Consolas, monospace; }
        @media print {
            @page { size: A4; margin: 4cm 3cm 3cm 4cm; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background-color: #181a1f !important; font-family: "Times New Roman", Times, serif; }
            .break-inside-avoid { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <!-- Top IDE-like Header -->
    <header class="print:hidden bg-[#1e222a] border-b border-slate-700/80 px-5 py-2.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-rose-500"></span>
                <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
            </div>
            <div class="h-4 w-px bg-slate-700"></div>
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-200">
                <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                <span class="font-mono">127.0.0.1:3306 / <?= htmlspecialchars($selectedDb) ?></span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 text-xs">
            <span class="text-slate-400">Ricky Fairuz Julio (<span class="font-mono text-amber-300">25080960041</span>)</span>
            <form method="POST" action="?db=<?= urlencode($selectedDb) ?>&preset=<?= $activePreset ?>">
                <button type="submit" name="seed_akademik" value="1" class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-200 font-medium border border-slate-600 transition">
                    Buat &amp; Isi Tabel akademik
                </button>
            </form>
            <?php if ($printAll): ?>
                <a href="?db=<?= urlencode($selectedDb) ?>&preset=1" class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-200 font-medium border border-slate-600 transition">
                    Kembali ke Console
                </a>
                <button type="button" onclick="window.print()" class="px-3.5 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-500 text-white font-bold transition shadow-md">
                    Simpan / Cetak PDF (Tema Gelap)
                </button>
            <?php else: ?>
                <a href="?db=<?= urlencode($selectedDb) ?>&print_all=1" class="px-3.5 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-500 text-white font-bold transition shadow-md">
                    Mode Cetak PDF (Semua 1-9)
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($printAll): ?>
        <div class="max-w-5xl mx-auto w-full p-6 space-y-6">
            <?php if ($connError): ?>
                <div class="p-4 rounded-xl bg-rose-950/60 border border-rose-700 text-rose-200 text-xs font-mono">
                    Koneksi MySQL gagal: <?= htmlspecialchars($connError) ?>
                </div>
            <?php endif; ?>

            <div class="bg-[#1e222a] rounded-2xl border border-slate-700 p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-orange-400">Laporan Tugas Seleksi Data (MySQL)</p>
                    <h1 class="text-xl font-bold text-white mt-0.5">Nama: Ricky Fairuz Julio</h1>
                    <p class="text-sm text-slate-300 font-mono mt-0.5">NIM: 25080960041 &bull; Database: 127.0.0.1:3306 / <?= htmlspecialchars($selectedDb) ?></p>
                </div>
                <button type="button" onclick="window.print()" class="print:hidden px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-bold shadow-lg">
                    Simpan sebagai PDF (Ctrl+P)
                </button>
            </div>

            <?php foreach ($allReportResults as $pNum => $block): ?>
                <div class="break-inside-avoid bg-[#1e222a] rounded-2xl border border-slate-700/90 p-5 space-y-4">
                    <h2 class="text-sm font-bold text-sky-300 border-b border-slate-700 pb-2">
                        <?= $pNum ?>. <?= htmlspecialchars($block['title']) ?>
                    </h2>

                    <div class="space-y-1.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Perintah SQL (MySQL Console)</p>
                        <pre class="p-3.5 rounded-xl bg-[#14171c] border border-slate-700/80 text-amber-200 text-xs font-mono overflow-x-auto"><?= htmlspecialchars($block['sql']) ?></pre>
                    </div>

                    <div class="space-y-2">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Hasil Running</p>
                        <?php foreach ($block['results'] as $res): ?>
                            <div class="rounded-xl border border-slate-700/80 overflow-hidden bg-[#14171c]">
                                <div class="px-3 py-1.5 bg-[#242933] border-b border-slate-700/80 flex items-center justify-between text-[11px] font-mono">
                                    <span class="text-sky-300 truncate"><?= htmlspecialchars($res['sql']) ?></span>
                                    <span class="text-emerald-400 flex-shrink-0 ml-2"><?= count($res['rows']) ?> rows (<?= $res['time'] ?>s)</span>
                                </div>
                                <?php if ($res['error']): ?>
                                    <div class="p-3 text-rose-300 text-xs font-mono"><?= htmlspecialchars($res['error']) ?></div>
                                <?php else: ?>
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-left border-collapse text-[11px] font-mono">
                                            <thead>
                                                <tr class="bg-[#161920] border-b border-slate-700 text-sky-300">
                                                    <?php foreach ($res['cols'] as $col): ?>
                                                        <th class="px-3 py-2 font-semibold border-r border-slate-800 last:border-r-0 whitespace-nowrap"><?= htmlspecialchars($col) ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-800">
                                                <?php foreach ($res['rows'] as $row): ?>
                                                    <tr>
                                                        <?php foreach ($res['cols'] as $col): ?>
                                                            <td class="px-3 py-1.5 border-r border-slate-800/70 last:border-r-0 text-slate-200 whitespace-nowrap">
                                                                <?= $row[$col] === null ? '<span class="text-slate-500 italic">NULL</span>' : htmlspecialchars((string)$row[$col]) ?>
                                                            </td>
                                                        <?php endforeach; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>

    <div class="flex-1 grid grid-cols-1 lg:grid-cols-12">
        <!-- Left Sidebar: Database Tree & Presets -->
        <aside class="lg:col-span-3 bg-[#1b1e24] border-b lg:border-b-0 lg:border-r border-slate-700/80 p-4 space-y-5">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Database &amp; Tabel</p>
                <div class="bg-[#14171c] rounded-xl border border-slate-700/70 p-3 space-y-1.5 text-xs font-mono">
                    <div class="flex items-center gap-2 text-sky-400 font-semibold">
                        <span>&#9662;</span>
                        <span><?= htmlspecialchars($selectedDb) ?></span>
                    </div>
                    <?php if (empty($tablesList)): ?>
                        <div class="pl-5 text-slate-500 italic">Belum ada tabel</div>
                    <?php else: ?>
                        <?php foreach ($tablesList as $tbl): ?>
                            <div class="pl-5 flex items-center gap-2 text-emerald-300">
                                <span class="text-slate-500">&#9638;</span>
                                <span><?= htmlspecialchars($tbl) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Daftar Informasi (BAB 14)</p>
                <div class="space-y-1.5">
                    <?php foreach ($presets as $pNum => $pData): ?>
                        <a href="?db=<?= urlencode($selectedDb) ?>&preset=<?= $pNum ?>"
                           class="block px-3 py-2 rounded-lg text-xs transition border <?= $activePreset === $pNum ? 'bg-sky-500/15 border-sky-500/50 text-sky-300 font-semibold' : 'bg-[#14171c]/60 border-slate-800 text-slate-300 hover:bg-slate-800' ?>">
                            <?= htmlspecialchars($pData['title']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>

        <!-- Main Workspace: SQL Editor + Running Result -->
        <main class="lg:col-span-9 p-5 space-y-5">
            <?php if ($connError): ?>
                <div class="p-4 rounded-xl bg-rose-950/60 border border-rose-700 text-rose-200 text-xs font-mono">
                    Koneksi MySQL gagal: <?= htmlspecialchars($connError) ?>
                </div>
            <?php endif; ?>

            <?php if ($seedMessage): ?>
                <div class="p-3.5 rounded-xl bg-emerald-950/60 border border-emerald-700 text-emerald-200 text-xs">
                    <?= htmlspecialchars($seedMessage) ?>
                </div>
            <?php endif; ?>

            <!-- Active Info Title -->
            <div class="flex items-center justify-between">
                <h1 class="text-sm sm:text-base font-bold text-white tracking-tight">
                    <?= htmlspecialchars($presets[$activePreset]['title']) ?>
                </h1>
                <span class="px-2.5 py-1 rounded-md bg-slate-800 border border-slate-700 text-[11px] font-mono text-slate-300">
                    MySQL Dark Console
                </span>
            </div>

            <!-- SQL Query Editor Box -->
            <form method="POST" action="?db=<?= urlencode($selectedDb) ?>&preset=<?= $activePreset ?>" class="bg-[#1e222a] rounded-2xl border border-slate-700/90 overflow-hidden shadow-xl">
                <div class="px-4 py-2.5 bg-[#242933] border-b border-slate-700/80 flex items-center justify-between">
                    <span class="text-xs font-mono font-semibold text-slate-300">PERINTAH SQL (query.sql)</span>
                    <button type="submit" name="run_sql" value="1" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold flex items-center gap-1.5 transition shadow-md shadow-emerald-900/40">
                        <span>&#9654;</span>
                        <span>Run SQL</span>
                    </button>
                </div>
                <div class="p-4 bg-[#14171c]">
                    <textarea name="sql" rows="5" class="w-full bg-transparent text-amber-200 font-mono text-sm leading-relaxed focus:outline-none resize-y"><?= htmlspecialchars($sqlInput) ?></textarea>
                </div>
            </form>

            <!-- Results Section -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">HASIL RUNNING (Result Grid)</span>
                </div>

                <?php if (empty($queryResults)): ?>
                    <div class="p-6 rounded-2xl bg-[#1e222a] border border-slate-700/80 text-xs text-slate-400">
                        <?php if (empty($tablesList)): ?>
                            Database <span class="font-mono text-sky-300"><?= htmlspecialchars($selectedDb) ?></span> masih kosong. Klik tombol <strong>Buat &amp; Isi Tabel akademik</strong> di pojok kanan atas untuk membuat tabel <code>dosen</code> dan <code>mahasiswa</code>.
                        <?php else: ?>
                            Klik <strong>Run SQL</strong> atau pilih salah satu preset Informasi di sebelah kiri.
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($queryResults as $idx => $res): ?>
                        <div class="bg-[#1e222a] rounded-2xl border border-slate-700/90 overflow-hidden shadow-lg">
                            <div class="px-4 py-2 bg-[#242933] border-b border-slate-700/80 flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
                                <span class="text-sky-300 truncate max-w-2xl"><?= htmlspecialchars($res['sql']) ?></span>
                                <?php if (!$res['error']): ?>
                                    <span class="text-emerald-400"><?= count($res['rows']) ?> rows in set (<?= $res['time'] ?> sec)</span>
                                <?php endif; ?>
                            </div>

                            <?php if ($res['error']): ?>
                                <div class="p-4 bg-rose-950/50 text-rose-300 text-xs font-mono">
                                    ERROR: <?= htmlspecialchars($res['error']) ?>
                                </div>
                            <?php elseif (empty($res['cols'])): ?>
                                <div class="p-4 text-emerald-300 text-xs font-mono">
                                    Query OK, <?= (int)$res['affected'] ?> rows affected (<?= $res['time'] ?> sec)
                                </div>
                            <?php else: ?>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left border-collapse text-xs font-mono">
                                        <thead>
                                            <tr class="bg-[#161920] border-b border-slate-700 text-sky-300">
                                                <?php foreach ($res['cols'] as $col): ?>
                                                    <th class="px-4 py-2.5 font-semibold border-r border-slate-800 last:border-r-0 whitespace-nowrap"><?= htmlspecialchars($col) ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-800/90">
                                            <?php foreach ($res['rows'] as $row): ?>
                                                <tr class="hover:bg-slate-800/50 transition">
                                                    <?php foreach ($res['cols'] as $col): ?>
                                                        <td class="px-4 py-2 border-r border-slate-800/70 last:border-r-0 text-slate-200 whitespace-nowrap">
                                                            <?php if ($row[$col] === null): ?>
                                                                <span class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 italic">NULL</span>
                                                            <?php else: ?>
                                                                <?= htmlspecialchars((string)$row[$col]) ?>
                                                            <?php endif; ?>
                                                        </td>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <?php endif; ?>

</body>
</html>
