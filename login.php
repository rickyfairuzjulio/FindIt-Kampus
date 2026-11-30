<?php
$pageTitle = 'Masuk ke Akun';
require_once __DIR__ . '/config/app.php';

// If already logged in, redirect to home
if (isLoggedIn()) {
    header('Location: ' . baseUrl('index.php'));
    exit;
}

$error = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $emailInput = $email;

    if (empty($email) || empty($password)) {
        $error = 'Silakan isi email dan kata sandi.';
    } else {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user'] = $user;

            if (isset($_POST['remember']) && session_id()) {
                // Extend session cookie for 30 days
                setcookie(session_name(), session_id(), [
                    'expires' => time() + (60 * 60 * 24 * 30),
                    'path' => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            setFlash('success', 'Selamat datang kembali, ' . htmlspecialchars($user['name']) . '!');
            
            $redirect = $_GET['redirect'] ?? 'index.php';
            header('Location: ' . baseUrl($redirect));
            exit;
        } else {
            $error = 'Email atau kata sandi yang Anda masukkan salah.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="min-h-[calc(100vh-140px)] flex items-center justify-center py-10 px-4 sm:px-6 lg:px-8 bg-slate-50">
    <div class="max-w-4xl w-full bg-white rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-200/80 overflow-hidden grid grid-cols-1 md:grid-cols-2">
        
        <!-- Left Side: Brand Banner -->
        <div class="bg-navy-900 text-white p-8 sm:p-12 flex flex-col justify-between relative overflow-hidden">
            <!-- Decorative circle -->
            <div class="absolute -top-16 -right-16 w-56 h-56 rounded-full bg-orange-600/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-16 -left-16 w-56 h-56 rounded-full bg-amber-500/10 blur-3xl pointer-events-none"></div>

            <div class="space-y-6 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-orange-600 to-amber-500 flex items-center justify-center text-white shadow-md shadow-orange-500/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <span class="text-2xl font-extrabold tracking-tight text-white">Find<span class="text-orange-500">It</span></span>
                </div>

                <div class="space-y-2 pt-4">
                    <span class="px-3 py-1 rounded-full bg-white/10 text-orange-400 text-xs font-semibold uppercase tracking-wider">
                        Komunitas Kampus
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white leading-tight">
                        Kemudahan Menemukan dan Mengembalikan Barang.
                    </h2>
                </div>

                <ul class="space-y-4 pt-4 text-sm text-slate-300">
                    <li class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-orange-500/20 text-orange-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <strong class="text-white block font-semibold">Verifikasi Kepemilikan</strong>
                            Sistem pencocokan ciri khusus melindungi barang berharga dari pihak yang salah.
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-orange-500/20 text-orange-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <strong class="text-white block font-semibold">Jaringan Pos Kampus</strong>
                            Terhubung langsung dengan pos satpam dan sekretariat resmi fakultas.
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-orange-500/20 text-orange-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <strong class="text-white block font-semibold">Notifikasi &amp; Pantauan</strong>
                            Dapatkan kabar seketika saat status laporan atau klaimmu diperbarui.
                        </div>
                    </li>
                </ul>
            </div>

            <div class="pt-8 text-xs text-slate-400 border-t border-slate-800/80 mt-6 relative z-10">
                &copy; 2026 FindIt Platform. Aman dan Terpercaya.
            </div>
        </div>

        <!-- Right Side: Login Form -->
        <div class="p-8 sm:p-12 flex flex-col justify-center">
            <div class="space-y-2 mb-8">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Masuk ke Akun</h1>
                <p class="text-sm text-slate-500">Silakan masukkan kredensial kampusmu untuk melanjutkan.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm flex items-center gap-3">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-5">
                <!-- Email Input -->
                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Email Kampus <span class="text-orange-600">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                        </div>
                        <input type="email" id="email" name="email" required
                               value="<?= htmlspecialchars($emailInput) ?>"
                               placeholder="nama@kampus.ac.id" 
                               class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>
                </div>

                <!-- Password Input -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Kata Sandi <span class="text-orange-600">*</span>
                        </label>
                        <a href="<?= baseUrl('bantuan.php#faq') ?>" class="text-xs text-orange-600 hover:underline">
                            Lupa kata sandi?
                        </a>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <input type="password" id="password" name="password" required
                               placeholder="••••••••" 
                               class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        <button type="button" class="toggle-password absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600" data-target="password">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center">
                    <input type="checkbox" id="remember" name="remember" class="w-4 h-4 rounded text-orange-600 border-slate-300 focus:ring-orange-500">
                    <label for="remember" class="ml-2 text-xs text-slate-600 cursor-pointer">
                        Ingat saya di perangkat ini
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full py-3 px-4 bg-orange-600 hover:bg-orange-700 text-white font-bold text-sm rounded-xl shadow-md shadow-orange-600/30 transition hover:shadow-lg">
                    Masuk
                </button>
            </form>

            <!-- Footer Link -->
            <p class="mt-6 text-center text-xs text-slate-500">
                Belum punya akun? 
                <a href="<?= baseUrl('register.php') ?>" class="font-bold text-orange-600 hover:underline">
                    Daftar sekarang
                </a>
            </p>

        </div>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

