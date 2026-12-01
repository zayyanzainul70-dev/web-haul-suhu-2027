<?php
// config/database.php
// Mengatur koneksi PHP ke MySQL menggunakan PDO.

$host = '127.0.0.1';
$dbname = 'touring_haul_2027';
$username = 'root';       // Default XAMPP lokal
$password = '';           // Default XAMPP lokal; ubah jika MySQL Anda memakai password
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Detail error tidak ditampilkan kepada pengunjung website.
    error_log($e->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Periksa konfigurasi database.');
}
