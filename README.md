# Touring Haul Sunanul Huda 2027 — Tahap 1

Starter project untuk fondasi database dan koneksi PHP-MySQL.

## Asumsi desain awal
- Satu baris `participants` mewakili satu orang.
- Satu peserta memiliki satu registrasi utama (constraint UNIQUE pada `registrations.participant_id`).
- Tiket QR diterbitkan setelah registrasi disetujui; QR menyimpan token acak, bukan identitas pribadi.
- Rombongan disimpan pada tabel `groups`; peserta dapat dikaitkan ke satu rombongan.
- Kendaraan terkait registrasi. Aturan satu kendaraan atau beberapa kendaraan per peserta/registrasi dapat disesuaikan setelah kebijakan panitia dipastikan.
- Jadwal dan rute belum diisi karena tanggal, lokasi, dan titik perjalanan belum ditetapkan.

## Kebutuhan
- XAMPP dengan PHP 8.x dan MySQL/MariaDB.
- Browser.
- Visual Studio Code (atau editor lain).

## Instalasi lokal
1. Jalankan Apache dan MySQL dari XAMPP.
2. Salin folder proyek ke `C:\xampp\htdocs\touring-haul-2027`.
3. Buka `http://localhost/phpmyadmin`.
4. Pilih tab Import, lalu impor `database/touring_haul_2027.sql`.
5. Pastikan database `touring_haul_2027` dan 10 tabel terbentuk.
6. Periksa `config/database.php`. Default XAMPP biasanya user `root` tanpa password. Sesuaikan jika instalasi Anda berbeda.
7. Buka `http://localhost/touring-haul-2027/public/test-koneksi.php`.
8. Jika muncul “Koneksi database berhasil”, koneksi PHP-MySQL berjalan.

## Catatan struktur
Untuk tahap belajar, file `public/test-koneksi.php` menjadi tes koneksi. Saat deployment nanti, document root sebaiknya diarahkan ke folder `public` agar folder `config`, `database`, dan `actions` tidak dapat diakses langsung dari web.

## Endpoint pendaftaran contoh
`actions/register.php` adalah contoh pemrosesan POST, belum menjadi formulir siap pakai. Form pendaftaran, CSRF token, validasi lebih lengkap, proteksi spam, dan verifikasi admin harus dibuat sebelum dibuka untuk publik.

## Keamanan penting
- Jangan gunakan akun database root pada hosting produksi.
- Buat akun MySQL khusus dengan hak minimum.
- Gunakan HTTPS.
- Aktifkan CSRF protection, rate limiting, dan validasi server-side.
- Jangan menampilkan detail exception/database kepada pengunjung.
- Buat backup database berkala.
- QR harus memakai token acak yang disimpan dalam bentuk hash dan diverifikasi di server.
- Pastikan check-in menggunakan transaksi/constraint agar tidak dapat dipakai dua kali.

## Belum termasuk
- Login dan dashboard admin lengkap.
- Form HTML pendaftaran.
- Verifikasi/approval peserta.
- Penerbitan QR dan pemindaian QR.
- Integrasi WhatsApp dan Google Maps.
- Pengujian beban dan deployment produksi.
