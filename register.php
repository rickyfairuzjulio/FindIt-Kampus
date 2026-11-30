<?php
$pageTitle = 'Daftar Akun Baru';
require_once __DIR__ . '/config/app.php';

if (isLoggedIn()) {
    header('Location: ' . baseUrl('index.php'));
    exit;
}

$error = '';
$formData = [
    'name' => '',
    'nim_nip' => '',
    'role' => 'Mahasiswa',
    'campus' => 'UIN Walisongo Semarang',
    'email' => '',
    'phone' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name'] = trim($_POST['name'] ?? '');
    $formData['nim_nip'] = trim($_POST['nim_nip'] ?? '');
    $formData['role'] = trim($_POST['role'] ?? 'Mahasiswa');
    $formData['campus'] = trim($_POST['campus'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $terms = isset($_POST['terms']);

    if (empty($formData['name']) || empty($formData['email']) || empty($password)) {
        $error = 'Silakan lengkapi semua kolom yang wajib diisi (*).';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } elseif (!$terms) {
        $error = 'Anda harus menyetujui Syarat & Ketentuan serta Kebijakan Privasi.';
    } else {
        $pdo = getDbConnection();
        // Check if email already registered
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $checkStmt->execute([$formData['email']]);
        if ($checkStmt->fetch()) {
            $error = 'Email ini sudah terdaftar. Silakan login atau gunakan email lain.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $insert = $pdo->prepare("INSERT INTO users (name, nim_nip, role, campus, email, phone, password, is_admin) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
            $insert->execute([
                $formData['name'],
                $formData['nim_nip'],
                $formData['role'],
                $formData['campus'],
                $formData['email'],
                $formData['phone'],
                $hash
            ]);

            $newUserId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$newUserId]);
            $newUser = $stmt->fetch();

            $_SESSION['user_id'] = $newUser['id'];
            $_SESSION['user'] = $newUser;

            setFlash('success', 'Akun berhasil dibuat! Selamat bergabung di FindIt, ' . htmlspecialchars($newUser['name']) . '.');
            header('Location: ' . baseUrl('index.php'));
            exit;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="py-12 px-4 sm:px-6 lg:px-8 bg-slate-50 flex items-center justify-center">
    <div class="max-w-4xl w-full bg-white rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-200/80 overflow-hidden grid grid-cols-1 md:grid-cols-12">
        
        <!-- Left Side: Brand Banner (5 cols on md) -->
        <div class="md:col-span-5 bg-navy-900 text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-16 -right-16 w-56 h-56 rounded-full bg-orange-600/20 blur-3xl pointer-events-none"></div>

            <div class="space-y-6 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-orange-600 to-amber-500 flex items-center justify-center text-white shadow-md shadow-orange-500/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <span class="text-2xl font-extrabold tracking-tight text-white">Find<span class="text-orange-500">It</span></span>
                </div>

                <div class="space-y-2 pt-2">
                    <span class="px-3 py-1 rounded-full bg-white/10 text-orange-400 text-xs font-semibold uppercase tracking-wider">
                        Registrasi Akun
                    </span>
                    <h2 class="text-2xl font-extrabold text-white leading-tight">
                        Bergabung dengan Komunitas Peduli Kampus.
                    </h2>
                </div>

                <div class="space-y-4 pt-4 text-xs sm:text-sm text-slate-300">
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-orange-500/20 text-orange-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <strong class="text-white block font-semibold">Aman</strong>
                            Verifikasi kepemilikan ketat melindungi barangmu.
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-orange-500/20 text-orange-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <strong class="text-white block font-semibold">Privat</strong>
                            Data pribadi dan ciri khusus terlindungi dari publik.
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-6 h-6 rounded-full bg-orange-500/20 text-orange-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <strong class="text-white block font-semibold">Terintegrasi</strong>
                            Notifikasi langsung saat barang ditemukan atau klaim disetujui.
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 text-xs text-slate-400 border-t border-slate-800/80 mt-6 relative z-10">
                &copy; 2026 FindIt Platform. Seluruh hak cipta dilindungi.
            </div>
        </div>

        <!-- Right Side: Registration Form (7 cols on md) -->
        <div class="md:col-span-7 p-8 sm:p-10">
            <div class="space-y-1 mb-6">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Buat Akun Baru</h1>
                <p class="text-xs text-slate-500">Lengkapi data diri di bawah untuk mengakses seluruh fitur FindIt.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2.5">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-4">
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Nama Lengkap -->
                    <div>
                        <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Nama Lengkap <span class="text-orange-600">*</span>
                        </label>
                        <input type="text" id="name" name="name" required
                               value="<?= htmlspecialchars($formData['name']) ?>"
                               placeholder="cth. Rian Pratama"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>

                    <!-- NIM / NIP -->
                    <div>
                        <label for="nim_nip" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            NIM / NIP
                        </label>
                        <input type="text" id="nim_nip" name="nim_nip"
                               value="<?= htmlspecialchars($formData['nim_nip']) ?>"
                               placeholder="cth. 21010120140001"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Peran di Kampus -->
                    <div>
                        <label for="role" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Peran di Kampus <span class="text-orange-600">*</span>
                        </label>
                        <select id="role" name="role" required
                                class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                            <option value="Mahasiswa" <?= $formData['role'] === 'Mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                            <option value="Dosen" <?= $formData['role'] === 'Dosen' ? 'selected' : '' ?>>Dosen</option>
                            <option value="Tenaga Kependidikan / Staf" <?= $formData['role'] === 'Tenaga Kependidikan / Staf' ? 'selected' : '' ?>>Tenaga Kependidikan / Staf</option>
                            <option value="Umum / Pengunjung" <?= $formData['role'] === 'Umum / Pengunjung' ? 'selected' : '' ?>>Umum / Pengunjung</option>
                        </select>
                    </div>

                    <!-- Kampus / Institusi -->
                    <div>
                        <label for="campus" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Kampus / Institusi
                        </label>
                        <input type="text" id="campus" name="campus"
                               value="<?= htmlspecialchars($formData['campus']) ?>"
                               placeholder="cth. UIN Walisongo Semarang"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Email Kampus -->
                    <div>
                        <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Email Kampus <span class="text-orange-600">*</span>
                        </label>
                        <input type="email" id="email" name="email" required
                               value="<?= htmlspecialchars($formData['email']) ?>"
                               placeholder="cth. rian@students.uinws.ac.id"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>

                    <!-- Nomor WhatsApp -->
                    <div>
                        <label for="phone" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Nomor WhatsApp <span class="text-orange-600">*</span>
                        </label>
                        <input type="tel" id="phone" name="phone" required
                               value="<?= htmlspecialchars($formData['phone']) ?>"
                               placeholder="cth. 081234567890"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Kata Sandi -->
                    <div>
                        <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Kata Sandi <span class="text-orange-600">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" id="password" name="password" required
                                   placeholder="Minimal 6 karakter"
                                   class="w-full pl-3.5 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                            <button type="button" class="toggle-password absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600" data-target="password">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Konfirmasi Kata Sandi -->
                    <div>
                        <label for="password_confirm" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Ulangi Kata Sandi <span class="text-orange-600">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" id="password_confirm" name="password_confirm" required
                                   placeholder="Ulangi kata sandi"
                                   class="w-full pl-3.5 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                            <button type="button" class="toggle-password absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600" data-target="password_confirm">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Terms Checkbox -->
                <div class="flex items-start pt-1">
                    <input type="checkbox" id="terms" name="terms" required class="w-4 h-4 mt-0.5 rounded text-orange-600 border-slate-300 focus:ring-orange-500">
                    <label for="terms" class="ml-2 text-xs text-slate-600 leading-normal cursor-pointer">
                        Saya menyetujui <a href="<?= baseUrl('bantuan.php#syarat') ?>" class="text-orange-600 hover:underline">Syarat &amp; Ketentuan</a> serta <a href="<?= baseUrl('bantuan.php#privasi') ?>" class="text-orange-600 hover:underline">Kebijakan Privasi</a> FindIt.
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full py-2.5 px-4 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-orange-600/30 transition hover:shadow-lg mt-2">
                    Daftar Akun
                </button>
            </form>

            <p class="mt-4 text-center text-xs text-slate-500">
                Sudah punya akun? 
                <a href="<?= baseUrl('login.php') ?>" class="font-bold text-orange-600 hover:underline">
                    Masuk di sini
                </a>
            </p>

        </div>

    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

