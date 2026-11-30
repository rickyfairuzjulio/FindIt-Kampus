<?php
$pageTitle = 'Bantuan & FAQ';
require_once __DIR__ . '/config/app.php';
$pdo = getDbConnection();

$currentUser = authUser();
$messageSent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $agree = isset($_POST['agree']);

    if (!empty($name) && !empty($email) && !empty($message) && $agree) {
        $stmt = $pdo->prepare("INSERT INTO inquiries (name, email, topic, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $topic, $message]);
        setFlash('success', 'Pesan berhasil terkirim! Tim FindIt akan merespons melalui email dalam 1-2 hari kerja.');
        $messageSent = true;
    } else {
        setFlash('error', 'Harap lengkapi semua kolom wajib dan centang persetujuan data.');
    }
}

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="bg-navy-900 text-white pt-16 pb-20 relative overflow-hidden">
    <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-orange-600/20 blur-3xl pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center space-y-6">
        
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 text-orange-400 text-xs font-bold uppercase tracking-widest">
            <span class="w-2 h-2 rounded-full bg-orange-500 animate-pulse"></span>
            FINDIT / LOST &amp; FOUND KAMPUS
        </div>

        <h1 class="text-3xl sm:text-4xl md:text-5xl font-extrabold tracking-tight">
            KAMI SIAP MEMBANTU.
        </h1>

        <p class="text-sm sm:text-base text-slate-300 max-w-xl mx-auto leading-relaxed">
            Temukan panduan, jawaban, dan dukungan untuk setiap langkahmu di FindIt.
        </p>

        <!-- Search Bar -->
        <div class="pt-4 max-w-xl mx-auto">
            <div class="relative flex items-center bg-white rounded-2xl p-2 shadow-xl text-slate-800">
                <input type="text" id="help-search" placeholder="Cari panduan atau pertanyaan…" 
                       class="w-full pl-4 pr-24 py-2.5 text-sm bg-transparent focus:outline-none">
                <button type="button" onclick="searchFaq()" class="px-6 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs sm:text-sm rounded-xl transition shadow-md shadow-orange-600/30">
                    Cari
                </button>
            </div>
        </div>

    </div>
</section>

<!-- Panduan FindIt / Mulai Dari Sini -->
<section class="py-16 bg-white border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        
        <div class="space-y-1">
            <span class="text-xs font-bold text-orange-600 uppercase tracking-widest">Panduan FindIt</span>
            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Mulai Dari Sini</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            
            <!-- Card 1 -->
            <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200/80 space-y-4 card-hover flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Lapor Barang</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Panduan membuat laporan hilang atau temuan yang jelas dan lengkap.
                    </p>
                </div>
                <div>
                    <a href="<?= baseUrl('lapor.php') ?>" class="text-xs font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1">
                        <span>Baca panduan</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Card 2 -->
            <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200/80 space-y-4 card-hover flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Cari Barang</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Temukan laporan yang sesuai melalui pencarian dan filter lokasi kampus.
                    </p>
                </div>
                <div>
                    <a href="<?= baseUrl('jelajah.php') ?>" class="text-xs font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1">
                        <span>Baca panduan</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Card 3 -->
            <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200/80 space-y-4 card-hover flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Ajukan Klaim</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Siapkan bukti kepemilikan dan ikuti proses verifikasi satpam.
                    </p>
                </div>
                <div>
                    <a href="<?= baseUrl('klaim.php') ?>" class="text-xs font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1">
                        <span>Baca panduan</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Card 4 -->
            <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200/80 space-y-4 card-hover flex flex-col justify-between">
                <div class="space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Privasi &amp; Keamanan</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Pelajari cara FindIt melindungi data dan ciri khusus barang berharga.
                    </p>
                </div>
                <div>
                    <a href="#faq" class="text-xs font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1">
                        <span>Baca panduan</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

        </div>

    </div>
</section>

<!-- FAQ Section -->
<section id="faq" class="py-16 bg-slate-50 border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
            
            <!-- Left Info (5 cols on lg) -->
            <div class="lg:col-span-5 space-y-5">
                <span class="text-xs font-bold text-orange-600 uppercase tracking-widest">FAQ</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">
                    Pertanyaan yang Sering Muncul.
                </h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Jawaban singkat untuk membantu kamu melangkah dengan yakin saat kehilangan atau menemukan barang.
                </p>
                <div class="pt-2">
                    <a href="#kontak" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-orange-500 hover:text-orange-600 transition shadow-sm">
                        <span>Hubungi Tim FindIt</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </a>
                </div>
            </div>

            <!-- Right Accordions (7 cols on lg) -->
            <div class="lg:col-span-7 space-y-3">
                
                <!-- FAQ Item 1 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm transition">
                    <button type="button" class="faq-toggle w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-slate-900 hover:text-orange-600 transition">
                        <span>Bagaimana cara melaporkan barang hilang?</span>
                        <svg class="faq-icon w-4 h-4 text-slate-400 transition-transform duration-200 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-50 pt-2">
                        Buka halaman Lapor Barang, pilih tab <strong>Barang Hilang</strong>, lalu isi detail barang dan ciri khusus untuk verifikasi. Laporan akan diperiksa administrator sebelum dipublikasikan di feed jelajah.
                    </div>
                </div>

                <!-- FAQ Item 2 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm transition">
                    <button type="button" class="faq-toggle w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-slate-900 hover:text-orange-600 transition">
                        <span>Apa yang harus saya lakukan jika menemukan barang?</span>
                        <svg class="faq-icon w-4 h-4 text-slate-400 transition-transform duration-200 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-50 pt-2">
                        Laporkan temuanmu melalui tab <strong>Barang Temuan</strong> di halaman Lapor Barang. Segera titipkan barang ke Pos Satpam terdekat atau kantor sekretariat fakultas untuk penyimpanan aman.
                    </div>
                </div>

                <!-- FAQ Item 3 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm transition">
                    <button type="button" class="faq-toggle w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-slate-900 hover:text-orange-600 transition">
                        <span>Berapa lama proses verifikasi klaim?</span>
                        <svg class="faq-icon w-4 h-4 text-slate-400 transition-transform duration-200 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-50 pt-2">
                        Petugas satpam biasanya memverifikasi klaim dalam 1x24 jam kerja setelah formulir dan bukti kepemilikan diunggah. Kamu dapat memantau status secara langsung di menu <strong>Pusat Klaim</strong>.
                    </div>
                </div>

                <!-- FAQ Item 4 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm transition">
                    <button type="button" class="faq-toggle w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-slate-900 hover:text-orange-600 transition">
                        <span>Apakah kontak dan ciri khusus saya terlihat publik?</span>
                        <svg class="faq-icon w-4 h-4 text-slate-400 transition-transform duration-200 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-50 pt-2">
                        <strong>Tidak.</strong> Ciri khusus dan nomor kontakmu disimpan secara privat dan hanya dapat diakses oleh petugas verifikasi resmi kampus untuk menjamin keamanan barang dari klaim palsu.
                    </div>
                </div>

                <!-- FAQ Item 5 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm transition">
                    <button type="button" class="faq-toggle w-full px-6 py-4 text-left flex items-center justify-between gap-4 font-bold text-sm text-slate-900 hover:text-orange-600 transition">
                        <span>Di mana saya mengambil barang yang sudah disetujui?</span>
                        <svg class="faq-icon w-4 h-4 text-slate-400 transition-transform duration-200 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-6 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-50 pt-2">
                        Barang dapat diambil di Pos Satpam yang tertera pada detail klaimmu (misal: Pos Satpam Utama Gerbang Depan) pada jam kerja dengan menunjukkan Kartu Tanda Mahasiswa (KTM) atau KTP asli.
                    </div>
                </div>

            </div>

        </div>
    </div>
</section>

<!-- Hubungi Kami Section -->
<section id="kontak" class="py-16 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="bg-gradient-to-br from-orange-50/60 to-amber-50/40 rounded-3xl border border-orange-100 p-8 sm:p-12 grid grid-cols-1 lg:grid-cols-12 gap-10">
            
            <!-- Left Info (5 cols on lg) -->
            <div class="lg:col-span-5 space-y-6">
                <span class="text-xs font-bold text-orange-600 uppercase tracking-widest">Hubungi Kami</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">
                    Belum Menemukan Jawaban?
                </h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Ceritakan kendalamu. Tim FindIt akan membantu melalui email dalam 1–2 hari kerja.
                </p>

                <div class="space-y-3 pt-2 text-xs text-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <a href="mailto:halo@findit.id" class="font-bold hover:text-orange-600">halo@findit.id</a>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        </div>
                        <span>+62 24 5000 1234</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span>Senin–Jumat, 08.00–17.00 WIB</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <span>Jl. Pemuda No. 21, Semarang</span>
                    </div>
                </div>
            </div>

            <!-- Right Form (7 cols on lg) -->
            <div class="lg:col-span-7 bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm space-y-4">
                <h3 class="text-base font-bold text-slate-900 pb-2 border-b border-slate-100">Kirim Pesan</h3>

                <form action="#kontak" method="POST" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Nama Lengkap <span class="text-orange-600">*</span>
                            </label>
                            <input type="text" id="name" name="name" required
                                   value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>"
                                   placeholder="Nama kamu"
                                   class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        </div>
                        <div>
                            <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Email <span class="text-orange-600">*</span>
                            </label>
                            <input type="email" id="email" name="email" required
                                   value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>"
                                   placeholder="nama@kampus.ac.id"
                                   class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                        </div>
                    </div>

                    <div>
                        <label for="topic" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Topik <span class="text-orange-600">*</span>
                        </label>
                        <select id="topic" name="topic" required
                                class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
                            <option value="Kendala klaim barang">Kendala klaim barang</option>
                            <option value="Masalah akun dan login">Masalah akun dan login</option>
                            <option value="Koreksi data laporan">Koreksi data laporan</option>
                            <option value="Kerja sama pos satpam kampus">Kerja sama pos satpam kampus</option>
                            <option value="Saran dan masukan">Saran dan masukan</option>
                        </select>
                    </div>

                    <div>
                        <label for="message" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Pesan <span class="text-orange-600">*</span>
                        </label>
                        <textarea id="message" name="message" rows="3" required
                                  placeholder="Ceritakan kendala dan sertakan ID laporan atau klaim jika ada…"
                                  class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition"></textarea>
                    </div>

                    <div class="flex items-start">
                        <input type="checkbox" id="agree" name="agree" required class="w-4 h-4 mt-0.5 rounded text-orange-600 border-slate-300 focus:ring-orange-500">
                        <label for="agree" class="ml-2 text-xs text-slate-600 leading-normal cursor-pointer">
                            Saya menyetujui penggunaan data untuk menanggapi pesan ini.
                        </label>
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-orange-600/30 transition hover:shadow-lg">
                        Kirim Pesan
                    </button>
                </form>

            </div>

        </div>

    </div>
</section>

<!-- Kebijakan Privasi & Syarat Ketentuan -->
<section class="py-12 bg-slate-50 border-t border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-2 gap-8">
        <div id="privasi" class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 space-y-3 scroll-mt-24">
            <span class="text-xs font-bold text-orange-600 uppercase tracking-widest">Keamanan Data</span>
            <h3 class="text-lg font-extrabold text-slate-900">Kebijakan Privasi FindIt</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                FindIt hanya menampilkan informasi umum barang (foto, kategori, dan area penemuan) kepada publik. Data sensitif seperti <strong>ciri khusus rahasia</strong>, bukti kepemilikan (nota/KTP), email, dan nomor WhatsApp disimpan secara privat dan hanya dapat diakses oleh petugas keamanan kampus yang berwenang untuk keperluan verifikasi serah terima barang.
            </p>
        </div>

        <div id="syarat" class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 space-y-3 scroll-mt-24">
            <span class="text-xs font-bold text-orange-600 uppercase tracking-widest">Aturan Layanan</span>
            <h3 class="text-lg font-extrabold text-slate-900">Syarat &amp; Ketentuan</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Pengguna wajib memberikan informasi yang jujur dan akurat saat melaporkan barang hilang/temuan maupun mengajukan klaim. Pengambilan barang yang disetujui wajib dilakukan secara langsung di pos keamanan kampus dengan menunjukkan identitas resmi (KTM/KTP asli). Penyalahgunaan sistem atau klaim palsu akan diproses sesuai tata tertib universitas.
            </p>
        </div>
    </div>
</section>

<script>
function searchFaq(shouldScroll = true) {
    const input = document.getElementById('help-search');
    const val = (input ? input.value : '').trim().toLowerCase();
    const items = document.querySelectorAll('.faq-item');
    items.forEach((item, idx) => {
        const text = item.innerText.toLowerCase();
        const content = item.querySelector('.faq-content');
        if (!val) {
            item.style.display = '';
            if (content) {
                if (idx === 0) content.classList.remove('hidden');
                else content.classList.add('hidden');
            }
        } else if (text.includes(val)) {
            item.style.display = '';
            if (content) content.classList.remove('hidden');
        } else {
            item.style.display = 'none';
        }
    });
    if (shouldScroll && val) {
        document.getElementById('faq')?.scrollIntoView({ behavior: 'smooth' });
    }
}

document.getElementById('help-search')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        searchFaq(true);
    }
});
document.getElementById('help-search')?.addEventListener('input', function () {
    searchFaq(false);
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

