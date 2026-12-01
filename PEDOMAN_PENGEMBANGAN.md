# Pedoman Pengembangan — Touring Haul Sunanul Huda 2027

## 1. Tujuan
Membangun aplikasi web responsif untuk informasi kegiatan, pendaftaran peserta, pengelolaan peserta oleh panitia, tiket QR, check-in, dan koordinasi rombongan.

## 2. Ruang lingkup tahap 1
1. Menyiapkan lingkungan lokal XAMPP.
2. Membuat database MySQL dan 10 tabel inti.
3. Menghubungkan PHP ke MySQL menggunakan PDO.
4. Menjalankan halaman tes koneksi.
5. Menyiapkan contoh endpoint pendaftaran dasar.

## 3. Arsitektur
Browser → halaman PHP/HTML → backend PHP → MySQL. Integrasi Google Maps dan WhatsApp dilakukan pada tahap berikutnya; Google Sheets dipakai sebagai media ekspor/laporan, bukan database utama.

## 4. Entitas database
- users: akun panitia dan peran.
- groups: rombongan/komunitas.
- participants: satu orang per baris.
- registrations: status pendaftaran dan kode unik.
- vehicles: kendaraan yang terkait registrasi.
- qr_tickets: token QR.
- check_ins: riwayat kehadiran.
- schedules: rundown.
- route_points: titik rute.
- activity_logs: audit aktivitas.

## 5. Alur data pendaftaran
Peserta mengisi form → server memvalidasi input → transaksi database membuat participant dan registration → admin memverifikasi → sistem menerbitkan tiket QR → petugas memindai token → server memeriksa status dan mencatat check-in satu kali.

## 6. Keputusan yang perlu dikonfirmasi panitia
- Apakah pendaftaran per individu atau per rombongan?
- Apakah satu peserta dapat membawa penumpang?
- Apakah kendaraan didaftarkan per peserta atau per rombongan?
- Apakah registrasi memerlukan persetujuan admin?
- Apakah ada biaya pendaftaran?
- Apakah check-in dilakukan hanya di titik awal atau juga di pos perjalanan?
- Siapa saja yang boleh melihat nomor telepon dan kontak darurat?

## 7. Tahapan setelah fondasi
Tahap 2: desain UI dan formulir pendaftaran.
Tahap 3: autentikasi dan dashboard admin.
Tahap 4: verifikasi registrasi dan tiket QR.
Tahap 5: scanner QR dan check-in.
Tahap 6: integrasi peta, WhatsApp, laporan.
Tahap 7: pengujian, keamanan, deployment.

## 8. Kriteria selesai tahap 1
- Database dapat diimpor tanpa error.
- Sepuluh tabel terbentuk.
- PHP dapat terhubung ke MySQL menggunakan PDO.
- Halaman tes koneksi menampilkan nama database dan waktu server.
- Struktur proyek dipahami dan dapat dijalankan secara lokal.
