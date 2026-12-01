<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

require_once __DIR__ . '/../config/database.php';

// Logout hanya boleh melalui POST.
// Logout hanya boleh melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

// Periksa token CSRF.
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    empty($_SESSION['logout_csrf']) ||
    !hash_equals($_SESSION['logout_csrf'], $csrfToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid.');
}
// Catat aktivitas logout.
try {
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs
         (user_id, action, description, ip_address)
         VALUES (:user_id, :action, :description, :ip_address)'
    );

    $stmt->execute([
        ':user_id' => (int) $_SESSION['admin_id'],
        ':action' => 'LOGOUT',
        ':description' => 'Admin keluar dari dashboard.',
        ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
    ]);

} catch (Throwable $e) {
    error_log('Admin Logout Log Error: ' . $e->getMessage());
}
// Kosongkan seluruh data session.
$_SESSION = [];

// Hapus cookie session dari browser.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]
    );
}

// Hancurkan session.
session_destroy();

// Kembali ke halaman login.
header('Location: login.php');
exit;
