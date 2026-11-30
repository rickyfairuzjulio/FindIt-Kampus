# FindIt - Platform Lost & Found Kampus UIN Walisongo Semarang

**FindIt** adalah aplikasi web *Lost & Found* untuk lingkungan kampus **UIN Walisongo Semarang** (Kampus 1, Kampus 2, dan Kampus 3) yang memfasilitasi pelaporan barang hilang, pelaporan barang temuan, pencarian terfilter, pengajuan klaim kepemilikan, serta verifikasi terpusat oleh Petugas Satpam dengan perlindungan privasi ciri khusus barang.

---

## Fitur Utama & Alur Kerja

1. **Beranda (`index.php`)**:
   - Hero banner dengan pencarian cepat, tombol aksi lapor hilang/temuan, metrik statistik dinamis dari database, daftar laporan terbaru, serta panduan 3 langkah alur sistem.
2. **Jelajah Barang (`jelajah.php`)**:
   - Pencarian kata kunci (judul, kode barang, lokasi, deskripsi), filter **Kategori**, filter **Lokasi Kampus** (dikelompokkan Kampus 1, Kampus 2, Kampus 3), filter **Waktu Kejadian**, **Urutan**, filter tipe (*Semua / Temuan / Hilang*), dan paginasi (6 item per halaman).
3. **Detail Barang (`detail.php?id=...`)**:
   - Galeri foto & thumbnail interaktif, informasi lengkap laporan, serta penyembunyian **Ciri Khusus Rahasia** dari publik.
   - Tombol **Ajukan Klaim Barang Ini** (`temuan`), **Saya Menemukan Barang Ini!** (`hilang` -> otomatis mengisi form `lapor.php?ref=...`), dan tombol **Hapus Barang** (khusus petugas `isAdmin()`).
4. **Lapor Barang (`lapor.php`)**:
   - Tab **Barang Hilang** dan **Barang Temuan**, pengisian otomatis dari parameter `?ref=KODE`, upload foto hingga 3 file (validasi MIME `jpg/jpeg/png/webp`, maks. 5MB), serta kode laporan unik (`#HLG-...` / `#FND-...`).
5. **Pusat Klaim (`klaim.php`)**:
   - Split layout: **Klaim Saya** (filter status) dan form **Ajukan Klaim Baru** dengan *custom searchable dropdown* (`#claim-item-picker`), upload bukti kepemilikan (maks. 2 file JPG/PNG/PDF), dan penyimpanan ID klaim sesi untuk pengaju tamu.
6. **Detail Klaim & Tracker (`detail-klaim.php?id=...`)**:
   - *Stepped vertical timeline* 4 tahap (*Pengajuan Dikirim -> Verifikasi Administrator -> Klaim Disetujui -> Barang Diambil*), cetak bukti pengajuan, dan pembatalan klaim (dilindungi CSRF & pengecekan kepemilikan/petugas).
7. **Panel Petugas Satpam (`admin.php`)**:
   - Terproteksi penuh oleh `requireAdmin()` dan token CSRF.
   - Perbandingan berdampingan antara **Ciri Rahasia Barang** vs **Ciri Rahasia Pemohon**, tombol ubah status klaim & catatan petugas, serta tabel moderasi & hapus laporan barang (`#laporan-barang`).
8. **Bantuan & FAQ (`bantuan.php`)**:
   - Pencarian FAQ langsung (*live search*), accordion FAQ, panduan cepat, dan form kirim pertanyaan ke tabel `inquiries`.
9. **Autentikasi (`login.php`, `register.php`, `logout.php`)**:
   - Registrasi akun civitas akademika, login dengan `password_hash` (Bcrypt) / `password_verify`, manajemen sesi aman, dan penghancuran cookie sesi saat logout.

---

## Arsitektur, Database & Keamanan

- **Backend**: Native PHP 8.x + PDO (`config/app.php`, `config/database.php`).
- **Database**: MySQL (konfigurasi via `.env` / `.env.example`, skema di `database/schema.sql`, seeder di `database/seed.php`) dengan dukungan fallback SQLite (`database/findit.sqlite`) jika `DB_DRIVER=auto`.
  - Terdiri dari 6 tabel: `users`, `categories`, `locations` (19 area Kampus 1, 2, 3 UIN Walisongo Semarang), `items`, `claims`, `inquiries`.
- **Frontend**: Tailwind CSS, Google Fonts (*Plus Jakarta Sans*), favicon custom (`assets/favicon.svg`), tata letak responsif mobile hingga desktop.
- **Keamanan & Hak Akses**:
  - Kontrol akses peran (*RBAC*): Tamu, Mahasiswa/Pelapor (`is_admin = 0`), dan Petugas Satpam (`is_admin = 1`).
  - Proteksi CSRF (`csrfToken()`, `csrfField()`, `verifyCsrf()`) pada seluruh form aksi penting.
  - Proteksi IDOR pada `detail-klaim.php` (hanya petugas atau pemilik klaim yang dapat melihat ciri rahasia dan membatalkan klaim).
  - Proteksi file sensitif via `.htaccess` dan pemblokiran eksekusi script PHP di `uploads/.htaccess`.

---

## Kredensial Uji Coba (Seeder)

| Peran | Email | Kata Sandi | Keterangan |
| :--- | :--- | :--- | :--- |
| **Petugas Satpam (Admin)** | `admin@findit.id` | `password123` | Akses penuh ke `admin.php` (verifikasi klaim & hapus laporan) |
| **Mahasiswa** | `rian@students.uinws.ac.id` | `password123` | Akun pelapor & pengaju klaim |
| **Mahasiswa** | `siti@students.uinws.ac.id` | `password123` | Akun pelapor barang temuan |

*(Segera ubah kata sandi bawaan atau hapus `database/seed.php` setelah inisialisasi di lingkungan produksi).*
