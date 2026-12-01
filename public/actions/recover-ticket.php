<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';

// Fungsi menampilkan pesan
function stopRecovery(string $message, int $statusCode = 400): void
{
    http_response_code($statusCode);

    $safeMessage = htmlspecialchars(
        $message,
        ENT_QUOTES,
        'UTF-8'
    );

    echo '<!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pemulihan Tiket</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container py-5">
            <div class="card border-0 shadow-sm rounded-4 mx-auto" style="max-width: 500px;">
                <div class="card-body p-4 text-center">
                    <h4 class="mb-3">Pemulihan Tiket</h4>
                    <p>' . $safeMessage . '</p>
                    <a href="../cari-tiket.php" class="btn btn-success">
                        Kembali
                    </a>
                </div>
            </div>
        </div>
    </body>
    </html>';

    exit;
}

// Hanya menerima metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stopRecovery('Metode permintaan tidak diizinkan.', 405);
}

// Memeriksa CSRF token
$sessionToken = $_SESSION['csrf_token'] ?? '';
$postToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($sessionToken) ||
    !is_string($postToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $postToken)
) {
    stopRecovery('Permintaan tidak valid. Silakan muat ulang halaman.', 419);
}


// Pembatasan percobaan berdasarkan alamat IP
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';

if ($clientIp === '') {
    stopRecovery('Permintaan tidak dapat diproses.', 500);
}

// Mengubah IP menjadi hash
$ipHash = hash('sha256', $clientIp);

try {
    $pdo->beginTransaction();

    // Membuat catatan jika IP belum pernah mencoba
    $insertAttempt = $pdo->prepare("
        INSERT IGNORE INTO recovery_attempts
            (ip_hash, attempts, window_started_at, blocked_until)
        VALUES
            (:ip_hash, 0, NOW(), NULL)
    ");

    $insertAttempt->execute([
        'ip_hash' => $ipHash
    ]);

    // Mengunci catatan agar hitungan tidak bertabrakan
    $checkAttempt = $pdo->prepare("
        SELECT
            attempts,
            (blocked_until IS NOT NULL
                AND blocked_until > NOW()) AS is_blocked,
            (window_started_at <=
                DATE_SUB(NOW(), INTERVAL 10 MINUTE)) AS window_expired
        FROM recovery_attempts
        WHERE ip_hash = :ip_hash
        FOR UPDATE
    ");

    $checkAttempt->execute([
        'ip_hash' => $ipHash
    ]);

    $attemptData = $checkAttempt->fetch();

    if (!$attemptData) {
        throw new RuntimeException('Data pembatasan tidak ditemukan.');
    }

    // Jika IP masih dalam masa pemblokiran
    if ((int) $attemptData['is_blocked'] === 1) {
        $pdo->commit();

        stopRecovery(
            'Terlalu banyak percobaan. Silakan coba kembali dalam 10 menit.',
            429
        );
    }

    // Jika periode 10 menit sudah berakhir
    if ((int) $attemptData['window_expired'] === 1) {
        $newCount = 1;

        $updateAttempt = $pdo->prepare("
            UPDATE recovery_attempts
            SET attempts = 1,
                window_started_at = NOW(),
                blocked_until = NULL
            WHERE ip_hash = :ip_hash
        ");

        $updateAttempt->execute([
            'ip_hash' => $ipHash
        ]);

    } else {
        $newCount = (int) $attemptData['attempts'] + 1;

        // Percobaan keenam memicu pemblokiran
        if ($newCount > 5) {
            $updateAttempt = $pdo->prepare("
                UPDATE recovery_attempts
                SET attempts = :attempts,
                    window_started_at = NOW(),
                    blocked_until = DATE_ADD(NOW(), INTERVAL 10 MINUTE)
                WHERE ip_hash = :ip_hash
            ");

        } else {
            $updateAttempt = $pdo->prepare("
                UPDATE recovery_attempts
                SET attempts = :attempts
                WHERE ip_hash = :ip_hash
            ");
        }

        $updateAttempt->execute([
            'attempts' => $newCount,
            'ip_hash' => $ipHash
        ]);
    }

    $pdo->commit();

    // Memblokir jika sudah melebihi batas
    if ($newCount > 5) {
        stopRecovery(
            'Terlalu banyak percobaan. Silakan coba kembali dalam 10 menit.',
            429
        );
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Recovery rate limit error: ' . $e->getMessage());

    stopRecovery(
        'Terjadi gangguan pada sistem. Silakan coba kembali nanti.',
        500
    );
}

// Mengambil nomor WhatsApp dari formulir.
$phone = $_POST['phone'] ?? '';

if (!is_string($phone)) {
    stopRecovery('Nomor WhatsApp tidak valid.');
}

$phone = trim($phone);

// Validasi karakter nomor WhatsApp.
if (
    $phone === '' ||
    !preg_match('/^[0-9+\-\s().]+$/', $phone)
) {
    stopRecovery('Format nomor WhatsApp tidak valid.');
}

// Normalisasi nomor WhatsApp ke format 62.
$phoneDigits = preg_replace('/\D+/', '', $phone);

if (!is_string($phoneDigits) || $phoneDigits === '') {
    stopRecovery('Nomor WhatsApp tidak valid.');
}

if (str_starts_with($phoneDigits, '62')) {
    $localPhone = substr($phoneDigits, 2);
} elseif (str_starts_with($phoneDigits, '0')) {
    $localPhone = substr($phoneDigits, 1);
} else {
    $localPhone = $phoneDigits;
}

// Pastikan nomor merupakan nomor seluler Indonesia.
if (!preg_match('/^8[0-9]{8,11}$/', $localPhone)) {
    stopRecovery('Nomor WhatsApp tidak valid.');
}

$submittedPhone = '62' . $localPhone;
try {

    $pdo->beginTransaction();

    // Mencari data pendaftaran dan mengunci baris selama transaksi
    $stmt = $pdo->prepare("
        SELECT
            r.id AS registration_id,
            r.registration_code,
            r.status AS registration_status,
            p.full_name,
            p.phone,
            q.id AS qr_ticket_id,
            q.status AS ticket_status
        FROM registrations r
        INNER JOIN participants p
            ON p.id = r.participant_id
        INNER JOIN qr_tickets q
            ON q.registration_id = r.id
        WHERE p.phone = :phone
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([
        'phone' => $submittedPhone
    ]);

    $data = $stmt->fetch();

    // Memastikan data ditemukan, nomor cocok, dan tiket aktif
   if (
        !$data ||
        $data['registration_status'] !== 'approved' ||
        $data['ticket_status'] !== 'active' ||
        (string) $data['phone'] !== $submittedPhone
    ) {
        $pdo->rollBack();

        stopRecovery(
            'Tiket tidak ditemukan atau belum tersedia. Periksa kembali nomor WhatsApp Anda.'
        );
    }

    // Membuat QR token baru
    $newQrToken = bin2hex(random_bytes(32));
    $newQrTokenHash = hash('sha256', $newQrToken);

    // Mengganti hash token lama dengan hash token baru
    $update = $pdo->prepare("
        UPDATE qr_tickets
        SET token_hash = :token_hash,
            issued_at = NOW()
        WHERE id = :ticket_id
          AND status = 'active'
    ");

    $update->execute([
        'token_hash' => $newQrTokenHash,
        'ticket_id' => $data['qr_ticket_id']
    ]);

    if ($update->rowCount() !== 1) {
        throw new RuntimeException('Gagal memperbarui tiket.');
    }

    $pdo->commit();

    // Menyiapkan data tiket untuk ditampilkan
    $_SESSION['registration_success'] = [
        'registration_code' => $data['registration_code'],
        'qr_token' => $newQrToken,
        'full_name' => $data['full_name']
    ];

    // Memperbarui ID sesi
    session_regenerate_id(true);

    // Mengarahkan peserta ke tiket digital
    header('Location: ../ticket.php');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Ticket recovery error: ' . $e->getMessage());

    stopRecovery(
        'Terjadi gangguan pada sistem. Silakan coba kembali nanti.',
        500
    );
}
