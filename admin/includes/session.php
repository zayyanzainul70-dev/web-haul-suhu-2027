<?php
declare(strict_types=1);

// Deteksi apakah website menggunakan HTTPS.
$isHttps = (
    isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
);

// Pengaturan keamanan session.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

// Pengaturan cookie session.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/touring_haul_2027/',
    'domain' => '',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Mulai session jika belum aktif.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
