<?php
require_once __DIR__ . '/../config/app.php';
$currentUser = authUser();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - FindIt Kampus' : 'FindIt - Platform Lost & Found Kampus' ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= baseUrl('assets/favicon.svg') ?>">
    <link rel="shortcut icon" href="<?= baseUrl('assets/favicon.svg') ?>">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            200: '#fed7aa',
                            300: '#fdba74',
                            400: '#fb923c',
                            500: '#f97316',
                            600: '#ea580c',
                            700: '#c2410c',
                            800: '#9a3412',
                            900: '#7c2d12',
                        },
                        navy: {
                            800: '#1e293b',
                            900: '#0f172a',
                            950: '#090d16',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= baseUrl('assets/css/style.css') ?>">
</head>
<body class="bg-[#f8fafc] text-slate-800 min-h-screen flex flex-col font-sans antialiased selection:bg-orange-500 selection:text-white">

<?php include __DIR__ . '/alerts.php'; ?>

<!-- Top Navigation -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-100 shadow-[0_1px_3px_rgba(0,0,0,0.02)] transition-all">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-18 py-3.5">
            
            <!-- Brand Logo -->
            <a href="<?= baseUrl('index.php') ?>" class="flex items-center gap-2.5 group focus:outline-none">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-orange-600 to-amber-500 flex items-center justify-center text-white shadow-md shadow-orange-500/20 group-hover:scale-105 transition-transform duration-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <div class="flex flex-col">
                    <span class="text-xl font-extrabold tracking-tight text-slate-900 leading-none">Find<span class="text-orange-500">It</span></span>
                    <span class="text-[10px] font-semibold text-slate-400 tracking-wider uppercase mt-0.5">Lost & Found Kampus</span>
                </div>
            </a>

            <!-- Desktop Navigation Links -->
            <nav class="hidden md:flex items-center gap-1 lg:gap-2">
                <a href="<?= baseUrl('index.php') ?>" 
                   class="px-3.5 py-2 text-sm rounded-lg transition-colors <?= in_array($currentPage, ['index.php', '']) ? 'text-orange-600 font-bold bg-orange-50/80' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' ?>">
                    Beranda
                </a>
                <a href="<?= baseUrl('jelajah.php') ?>" 
                   class="px-3.5 py-2 text-sm rounded-lg transition-colors <?= $currentPage === 'jelajah.php' ? 'text-orange-600 font-bold bg-orange-50/80' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' ?>">
                    Jelajah Barang
                </a>
                <a href="<?= baseUrl('lapor.php') ?>" 
                   class="px-3.5 py-2 text-sm rounded-lg transition-colors <?= $currentPage === 'lapor.php' ? 'text-orange-600 font-bold bg-orange-50/80' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' ?>">
                    Lapor Barang
                </a>
                <a href="<?= baseUrl('klaim.php') ?>" 
                   class="px-3.5 py-2 text-sm rounded-lg transition-colors <?= in_array($currentPage, ['klaim.php', 'detail-klaim.php']) ? 'text-orange-600 font-bold bg-orange-50/80' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' ?>">
                    Pusat Klaim
                </a>
                <a href="<?= baseUrl('bantuan.php') ?>" 
                   class="px-3.5 py-2 text-sm rounded-lg transition-colors <?= $currentPage === 'bantuan.php' ? 'text-orange-600 font-bold bg-orange-50/80' : 'text-slate-600 hover:text-orange-600 hover:bg-slate-50 font-medium' ?>">
                    Bantuan
                </a>
            </nav>

            <!-- User Auth Buttons -->
            <div class="hidden md:flex items-center gap-3">
                <?php if ($currentUser): ?>
                    <!-- Logged In Menu -->
                    <div class="relative" id="user-menu-container">
                        <button type="button" id="user-menu-btn" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full border border-slate-200 hover:border-slate-300 bg-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-orange-500/20">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-orange-500 to-amber-400 text-white font-bold text-xs flex items-center justify-center">
                                <?= strtoupper(substr($currentUser['name'], 0, 2)) ?>
                            </div>
                            <span class="text-sm font-semibold text-slate-800 max-w-[120px] truncate"><?= htmlspecialchars($currentUser['name']) ?></span>
                            <svg id="user-menu-chevron" class="w-4 h-4 text-slate-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        
                        <!-- Dropdown Menu (With top-full pt-2 wrapper so there is NO gap) -->
                        <div id="user-menu-dropdown" class="hidden absolute right-0 top-full pt-1.5 w-60 z-50">
                            <div class="bg-white rounded-2xl shadow-xl border border-slate-100 py-2">
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <p class="text-xs text-slate-400">Masuk sebagai</p>
                                    <p class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($currentUser['email']) ?></p>
                                    <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold bg-orange-100 text-orange-700 rounded-md">
                                        <?= htmlspecialchars($currentUser['role'] ?? 'Mahasiswa') ?>
                                    </span>
                                </div>
                                
                                <a href="<?= baseUrl('klaim.php') ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 hover:text-orange-600 transition">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    Klaim Saya
                                </a>
                                <a href="<?= baseUrl('lapor.php') ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 hover:text-orange-600 transition">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    Buat Laporan Baru
                                </a>
                                
                                <?php if (isAdmin()): ?>
                                <a href="<?= baseUrl('admin.php') ?>" class="flex items-center justify-between px-4 py-2.5 text-sm text-orange-600 font-semibold bg-orange-50/60 hover:bg-orange-100/80 transition">
                                    <div class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                        <span>Panel Petugas Satpam</span>
                                    </div>
                                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-orange-200/80 text-orange-800 font-bold">Verifikasi</span>
                                </a>
                                <?php endif; ?>

                                <div class="border-t border-slate-100 my-1"></div>
                                <a href="<?= baseUrl('logout.php') ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-rose-600 hover:bg-rose-50 transition">
                                    <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                    Keluar
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= baseUrl('login.php') ?>" class="px-4 py-2 text-sm font-semibold text-slate-700 hover:text-orange-600 transition">
                        Login
                    </a>
                    <a href="<?= baseUrl('register.php') ?>" class="px-5 py-2 text-sm font-semibold text-white bg-orange-600 hover:bg-orange-700 rounded-full shadow-sm shadow-orange-600/30 transition hover:shadow-md">
                        Daftar
                    </a>
                <?php endif; ?>
            </div>

            <!-- Mobile Menu Button -->
            <div class="flex md:hidden items-center">
                <button type="button" id="mobile-menu-btn" class="p-2 text-slate-600 hover:text-slate-900 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>

        </div>
    </div>

    <!-- Mobile Dropdown Menu -->
    <div id="mobile-menu" class="hidden md:hidden border-t border-slate-100 bg-white px-4 pt-3 pb-5 space-y-2 shadow-lg">
        <a href="<?= baseUrl('index.php') ?>" class="block px-3 py-2 rounded-lg text-base font-semibold <?= in_array($currentPage, ['index.php', '']) ? 'text-orange-600 bg-orange-50' : 'text-slate-700' ?>">Beranda</a>
        <a href="<?= baseUrl('jelajah.php') ?>" class="block px-3 py-2 rounded-lg text-base font-semibold <?= $currentPage === 'jelajah.php' ? 'text-orange-600 bg-orange-50' : 'text-slate-700' ?>">Jelajah Barang</a>
        <a href="<?= baseUrl('lapor.php') ?>" class="block px-3 py-2 rounded-lg text-base font-semibold <?= $currentPage === 'lapor.php' ? 'text-orange-600 bg-orange-50' : 'text-slate-700' ?>">Lapor Barang</a>
        <a href="<?= baseUrl('klaim.php') ?>" class="block px-3 py-2 rounded-lg text-base font-semibold <?= in_array($currentPage, ['klaim.php', 'detail-klaim.php']) ? 'text-orange-600 bg-orange-50' : 'text-slate-700' ?>">Pusat Klaim</a>
        <a href="<?= baseUrl('bantuan.php') ?>" class="block px-3 py-2 rounded-lg text-base font-semibold <?= $currentPage === 'bantuan.php' ? 'text-orange-600 bg-orange-50' : 'text-slate-700' ?>">Bantuan</a>
        
        <div class="pt-3 border-t border-slate-100">
            <?php if ($currentUser): ?>
                <div class="px-3 py-2 mb-2 bg-slate-50 rounded-lg">
                    <p class="text-sm font-bold text-slate-800"><?= htmlspecialchars($currentUser['name']) ?></p>
                    <p class="text-xs text-slate-500"><?= htmlspecialchars($currentUser['email']) ?></p>
                </div>
                <?php if (isAdmin()): ?>
                <a href="<?= baseUrl('admin.php') ?>" class="block px-3 py-2 rounded-lg text-base font-semibold text-orange-600 bg-orange-50">Panel Petugas Satpam</a>
                <?php endif; ?>
                <a href="<?= baseUrl('logout.php') ?>" class="block px-3 py-2 rounded-lg text-base font-semibold text-rose-600">Keluar</a>
            <?php else: ?>
                <div class="grid grid-cols-2 gap-2 mt-2">
                    <a href="<?= baseUrl('login.php') ?>" class="text-center px-4 py-2.5 text-sm font-semibold text-slate-700 border border-slate-200 rounded-xl">Login</a>
                    <a href="<?= baseUrl('register.php') ?>" class="text-center px-4 py-2.5 text-sm font-semibold text-white bg-orange-600 rounded-xl">Daftar</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="flex-grow">

