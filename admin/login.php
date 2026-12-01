<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

require_once __DIR__ . '/../config/database.php';

// Jika admin sudah login, arahkan ke dashboard.
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Membuat token CSRF.
if (
    !isset($_SESSION['login_csrf']) ||
    !is_string($_SESSION['login_csrf']) ||
    strlen($_SESSION['login_csrf']) !== 64
) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

// Membuat kunci berdasarkan IP dan email admin.
function getLoginAttemptKey(string $email): string
{
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    return hash(
        'sha256',
        strtolower(trim($email)) . '|' . $ipAddress
    );
}

// Memeriksa apakah percobaan login sedang diblokir.

function isLoginBlocked(PDO $pdo, string $key): bool
{
    $stmt = $pdo->prepare(
        'SELECT attempts, window_started_at, blocked_until
         FROM login_attempts
         WHERE attempt_key = :key'
    );

    $stmt->execute([':key' => $key]);
    $attempt = $stmt->fetch();

    if (!$attempt) {
        return false;
    }

    // Periksa masa blokir terlebih dahulu.
    if (!empty($attempt['blocked_until'])) {
        if (strtotime($attempt['blocked_until']) > time()) {
            return true;
        }
    }

    // Reset jika periode 10 menit sudah berakhir.
    if (strtotime($attempt['window_started_at']) <= time() - 600) {
        $stmt = $pdo->prepare(
            'DELETE FROM login_attempts
             WHERE attempt_key = :key'
        );

        $stmt->execute([':key' => $key]);

        return false;
    }

    return false;
}

// Mencatat percobaan login yang gagal.
function recordFailedLogin(PDO $pdo, string $key): void
{
    $pdo->beginTransaction();

    try {
        // Pastikan data percobaan sudah tersedia.
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO login_attempts
             (attempt_key, attempts, window_started_at)
             VALUES (:key, 0, NOW())'
        );

        $stmt->execute([':key' => $key]);

        // Kunci data agar tidak bentrok dengan percobaan bersamaan.
        $stmt = $pdo->prepare(
            'SELECT attempts, window_started_at
             FROM login_attempts
             WHERE attempt_key = :key
             FOR UPDATE'
        );

        $stmt->execute([':key' => $key]);
        $attempt = $stmt->fetch();

        if (!$attempt) {
            throw new RuntimeException('Data percobaan login tidak ditemukan.');
        }

        // Jika periode 10 menit sudah lewat, mulai hitungan baru.
        if (strtotime($attempt['window_started_at']) <= time() - 600) {
            $attempts = 1;

            $stmt = $pdo->prepare(
                'UPDATE login_attempts
                 SET attempts = 1,
                     window_started_at = NOW(),
                     blocked_until = NULL
                 WHERE attempt_key = :key'
            );

            $stmt->execute([':key' => $key]);
        } else {
            $attempts = (int) $attempt['attempts'] + 1;

            $stmt = $pdo->prepare(
                'UPDATE login_attempts
                 SET attempts = :attempts,
                     blocked_until = CASE
                         WHEN :count_attempts >= 5
                         THEN DATE_ADD(NOW(), INTERVAL 10 MINUTE)
                         ELSE blocked_until
                     END
                 WHERE attempt_key = :key'
            );

            $stmt->execute([
                ':attempts' => $attempts,
                ':count_attempts' => $attempts,
                ':key' => $key
            ]);
        }

        $pdo->commit();

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

// Proses login.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['login_csrf'], $csrfToken)
    ) {
        $error = 'Sesi tidak valid. Silakan muat ulang halaman.';
    } else {

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (
            !is_string($email) ||
            !is_string($password) ||
            $email === '' ||
            $password === ''
        ) {
            $error = 'Email dan password wajib diisi.';
        } else {

            try {
                // Buat kunci berdasarkan email dan IP.
                $attemptKey = getLoginAttemptKey($email);

                // Periksa apakah login sedang diblokir.
                if (isLoginBlocked($pdo, $attemptKey)) {
                    $error = 'Terlalu banyak percobaan login. Silakan coba lagi dalam 10 menit.';
                } else {
                    $stmt = $pdo->prepare(
                        'SELECT id, name, email, password_hash, role, is_active
                        FROM users
                        WHERE email = :email
                        LIMIT 1'
                    );

                    $stmt->execute([
                        ':email' => trim($email)
                    ]);

                    $user = $stmt->fetch();

                    if (
                        $user &&
                        (int) $user['is_active'] === 1 &&
                        password_verify($password, $user['password_hash'])
                    ) {
                        // Hapus catatan percobaan setelah login berhasil.
                        $stmt = $pdo->prepare(
                            'DELETE FROM login_attempts
                            WHERE attempt_key = :key'
                        );

                        $stmt->execute([':key' => $attemptKey]);

                        session_regenerate_id(true);

                        $_SESSION['admin_id'] = (int) $user['id'];
                        $_SESSION['admin_name'] = $user['name'];
                        $_SESSION['admin_role'] = $user['role'];
                        // Catat aktivitas login berhasil.
                        try {
                            $stmt = $pdo->prepare(
                                'INSERT INTO activity_logs
                                (user_id, action, description, ip_address)
                                VALUES (:user_id, :action, :description, :ip_address)'
                            );

                            $stmt->execute([
                                ':user_id' => (int) $user['id'],
                                ':action' => 'LOGIN',
                                ':description' => 'Admin berhasil masuk ke dashboard.',
                                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
                            ]);

                        } catch (Throwable $e) {
                            error_log('Admin Login Log Error: ' . $e->getMessage());
                        }                        
                        unset($_SESSION['login_csrf']);

                        header('Location: dashboard.php');
                        exit;
                    } else {
                        recordFailedLogin($pdo, $attemptKey);

                        $error = 'Email atau password salah, atau akun tidak aktif.';
                    }
                }

            } catch (Throwable $e) {
                error_log('Admin Login Error: ' . $e->getMessage());
                $error = 'Terjadi kesalahan sistem. Silakan coba kembali.';
            }

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Admin | Touring Haul 2027</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container min-vh-100 d-flex align-items-center justify-content-center">

    <div class="card border-0 shadow-sm p-4" style="max-width: 430px; width: 100%; border-radius: 16px;">

        <div class="text-center mb-4">

            <div class="text-success mb-3">
                <i class="bi bi-shield-lock-fill" style="font-size: 55px;"></i>
            </div>

            <h3 class="fw-bold">Admin Login</h3>

            <p class="text-muted mb-0">
                Touring Haul Sunanul Huda 2027
            </p>

        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8'); ?>"
            >

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Email Admin
                </label>

                <input
                    type="email"
                    name="email"
                    class="form-control form-control-lg"
                    placeholder="Masukkan email admin"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="mb-4">

                <label class="form-label fw-semibold">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control form-control-lg"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button type="submit" class="btn btn-success btn-lg w-100">
                <i class="bi bi-box-arrow-in-right me-2"></i>
                Masuk ke Dashboard
            </button>

        </form>

        <div class="text-center mt-4">
            <a href="../public/index.php" class="text-decoration-none text-muted">
                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Website
            </a>
        </div>

    </div>

</div>

</body>
</html>
