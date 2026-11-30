</main>

<!-- Footer -->
<footer class="bg-navy-900 text-slate-400 pt-16 pb-12 border-t border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 lg:gap-8 pb-12 border-b border-slate-800">
            
            <!-- Column 1: Brand Info (Spans 2 cols on lg) -->
            <div class="lg:col-span-2 space-y-4">
                <a href="<?= baseUrl('index.php') ?>" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-orange-600 to-amber-500 flex items-center justify-center text-white shadow-md shadow-orange-500/20">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <span class="text-2xl font-extrabold tracking-tight text-white leading-none">Find<span class="text-orange-500">It</span></span>
                </a>
                <p class="text-sm text-slate-400 leading-relaxed max-w-sm">
                    FindIt adalah platform digital Lost &amp; Found yang membantu menemukan barang hilang, melaporkan barang temuan, dan mengklaim barang dengan aman — privasi tetap terjaga.
                </p>
                <div class="flex items-center gap-3 pt-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-800/80 border border-slate-700/60 text-xs text-slate-300">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Terintegrasi Keamanan Kampus
                    </div>
                </div>
            </div>

            <!-- Column 2: Navigasi -->
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider mb-4">Navigasi</h3>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="<?= baseUrl('index.php') ?>" class="hover:text-orange-400 transition">Beranda</a></li>
                    <li><a href="<?= baseUrl('jelajah.php') ?>" class="hover:text-orange-400 transition">Jelajah Barang</a></li>
                    <li><a href="<?= baseUrl('lapor.php') ?>" class="hover:text-orange-400 transition">Lapor Barang</a></li>
                    <li><a href="<?= baseUrl('klaim.php') ?>" class="hover:text-orange-400 transition">Pusat Klaim</a></li>
                    <li><a href="<?= baseUrl('bantuan.php') ?>" class="hover:text-orange-400 transition">Bantuan</a></li>
                </ul>
            </div>

            <!-- Column 3: Layanan -->
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider mb-4">Layanan</h3>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="<?= baseUrl('lapor.php?type=hilang') ?>" class="hover:text-orange-400 transition">Lapor Barang Hilang</a></li>
                    <li><a href="<?= baseUrl('lapor.php?type=temuan') ?>" class="hover:text-orange-400 transition">Lapor Barang Temuan</a></li>
                    <li><a href="<?= baseUrl('klaim.php') ?>" class="hover:text-orange-400 transition">Ajukan Klaim</a></li>
                    <li><a href="<?= baseUrl('jelajah.php') ?>" class="hover:text-orange-400 transition">Verifikasi Barang</a></li>
                    <li><a href="<?= baseUrl('admin.php') ?>" class="hover:text-orange-400 transition">Portal Petugas Satpam</a></li>
                </ul>
            </div>

            <!-- Column 4: Kontak -->
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider mb-4">Kontak</h3>
                <ul class="space-y-2.5 text-sm text-slate-400">
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <a href="mailto:halo@findit.id" class="hover:text-orange-400 transition">halo@findit.id</a>
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        <span>+62 24 5000 1234</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <svg class="w-4 h-4 text-orange-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Jl. Pemuda No. 21, Semarang</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Senin–Jumat, 08.00–17.00</span>
                    </li>
                </ul>
            </div>

        </div>

        <!-- Bottom Copyright -->
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
            <p>&copy; 2026 FindIt. Seluruh hak cipta dilindungi.</p>
            <div class="flex items-center gap-6">
                <a href="<?= baseUrl('bantuan.php#privasi') ?>" class="hover:text-slate-400 transition">Kebijakan Privasi</a>
                <span>&bull;</span>
                <a href="<?= baseUrl('bantuan.php#syarat') ?>" class="hover:text-slate-400 transition">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </div>
</footer>

<script src="<?= baseUrl('assets/js/main.js') ?>"></script>
</body>
</html>

