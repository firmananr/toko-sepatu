# Solehaus — Toko Sepatu (PHP + MySQL + Chart.js)

## Instalasi (XAMPP / Laragon)
1. Ekstrak folder `toko-sepatu` ke `C:\xampp\htdocs\` (XAMPP) atau `C:\laragon\www\` (Laragon).
2. Jalankan Apache + MySQL. Buka phpMyAdmin (`http://localhost/phpmyadmin`) → tab **Import** → pilih `database.sql` → **Go**.
   (File ini otomatis membuat database `toko_sepatu`, tabel, dan data contoh.)
3. Bila perlu, ubah kredensial di `config/db.php` (default: user `root`, password kosong).
4. Buka `http://localhost/toko-sepatu/` (Laragon: `http://toko-sepatu.test/`).
5. Akses admin tersembunyi: **klik 3x logo SOLEHAUS** (navbar/footer) atau tekan **Ctrl + Shift + L**.
   Login default: `admin` / `admin123` — segera ganti setelah dicoba.

## Struktur
config/ (db.php, init.php) · index.php · login.php · logout.php · admin/dashboard.php ·
api/ (chart_data.php, shoes_by_brand.php) · actions/ · assets/ (css, js, uploads) · database.sql

## Keamanan
Prepared statements (PDO), `htmlspecialchars` (fungsi `e()`), token CSRF di semua form POST,
`session_regenerate_id` saat login, pembatasan percobaan login, endpoint API & halaman admin
wajib login, validasi MIME + ukuran upload, eksekusi PHP dimatikan di `assets/uploads/`.

## Catatan
- Gambar contoh memakai URL Unsplash; bila ada yang tidak tampil, otomatis diganti placeholder. Ganti lewat Edit sepatu.
- Mengubah password admin: jalankan `php -r "echo password_hash('PasswordBaru', PASSWORD_DEFAULT);"` lalu
  `UPDATE users SET password_hash='...' WHERE username='admin';`
- Perlu PHP 8.1+ (memakai tipe `never`).
- Kategori sepatu diatur di Dashboard (Tambah/Edit sepatu). URL gambar kategori & banner promo ada di bagian atas index.php (diberi komentar).
