<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

// Hubungkan database.
require_once __DIR__ . '/../../config/database.php';

// Ambil identitas admin dari session.
$adminId = $_SESSION['admin_id'] ?? null;
$adminRole = $_SESSION['admin_role'] ?? null;

if (
    !is_scalar($adminId) ||
    !ctype_digit((string) $adminId) ||
    (int) $adminId < 1 ||
    !is_string($adminRole) ||
    $adminRole === ''
) {
    header('Location: /touring_haul_2027/admin/login.php');
    exit;
}

// Daftar role yang dikenal sistem.
$allowedRoles = [
    'super_admin',
    'admin_registrasi',
    'petugas_checkin',
];

if (!in_array($adminRole, $allowedRoles, true)) {
    http_response_code(403);
    exit('Anda tidak memiliki izin untuk mengakses halaman ini.');
}

// Periksa kembali akun admin di database.
$stmt = $pdo->prepare(
    'SELECT id, name, role, is_active
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute([
    ':id' => (int) $adminId
]);

$admin = $stmt->fetch();

// Pastikan akun masih aktif dan role masih sesuai.
if (
    !$admin ||
    (int) $admin['is_active'] !== 1 ||
    $admin['role'] !== $adminRole
) {
    $_SESSION = [];

    session_destroy();

    header('Location: /touring_haul_2027/admin/login.php');
    exit;
}

// Perbarui nama admin dari database.
$_SESSION['admin_name'] = $admin['name'];

// Periksa hak akses berdasarkan role.
function requireAdminRole(array $allowedRoles): void
{
    $currentRole = $_SESSION['admin_role'] ?? '';

    // Super Admin selalu memiliki akses penuh.
    if ($currentRole === 'super_admin') {
        return;
    }

    // Tolak akses jika role tidak diizinkan.
    if (!in_array($currentRole, $allowedRoles, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
}