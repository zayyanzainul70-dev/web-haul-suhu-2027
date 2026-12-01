<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

// Halaman grup hanya untuk Super Admin dan Admin Registrasi.
requireAdminRole([
    'admin_registrasi'
]);
?>