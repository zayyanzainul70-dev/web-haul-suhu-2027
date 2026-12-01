<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

// Hanya Super Admin dan Petugas Check-in yang boleh memproses tiket.
requireAdminRole([
    'super_admin',
    'petugas_checkin'
]);

// Hanya menerima permintaan POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

// Memeriksa token CSRF.
$csrfToken = $_POST['csrf_token'] ?? '';
$sessionCsrfToken = $_SESSION['csrf_token'] ?? null;

if (
    !is_string($csrfToken) ||
    !is_string($sessionCsrfToken) ||
    $sessionCsrfToken === '' ||
    !hash_equals($sessionCsrfToken, $csrfToken)
) {
    http_response_code(403);
    exit('Permintaan tidak valid.');
}
// Memastikan data QR tersedia.
$qrPayload = $_POST['qr_payload'] ?? '';

if (!is_string($qrPayload) || $qrPayload === '') {
    http_response_code(400);
    exit('Data QR tidak ditemukan.');
}

// Validasi format QR: TH27| diikuti 64 karakter hexadecimal.
if (!preg_match('/^TH27\|([a-fA-F0-9]{64})$/', $qrPayload, $matches)) {
    http_response_code(400);
    exit('Format tiket QR tidak valid.');
}

// Token asli tidak disimpan ke database.
$tokenHash = hash('sha256', $matches[1]);

try {
    $pdo->beginTransaction();

    // Mengunci data tiket agar tidak diproses bersamaan.
    $stmt = $pdo->prepare("
        SELECT
            q.id AS ticket_id,
            q.status AS ticket_status,
            r.status AS registration_status
        FROM qr_tickets q
        INNER JOIN registrations r
            ON r.id = q.registration_id
        WHERE q.token_hash = :token_hash
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([
        ':token_hash' => $tokenHash
    ]);

    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    // Tiket tidak ditemukan atau pendaftaran tidak disetujui.
    if (
        !$ticket ||
        $ticket['registration_status'] !== 'approved'
    ) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Tiket tidak valid atau tidak ditemukan.');
    }

    // Tiket sudah digunakan atau dicabut.
    if ($ticket['ticket_status'] !== 'active') {
        $pdo->rollBack();
        http_response_code(409);
        exit('Tiket sudah digunakan atau tidak aktif.');
    }

    // Mencatat kehadiran peserta.
    $insert = $pdo->prepare("
        INSERT INTO check_ins (
            qr_ticket_id,
            checked_by,
            checkpoint
        ) VALUES (
            :ticket_id,
            :checked_by,
            :checkpoint
        )
    ");

    $insert->execute([
        ':ticket_id' => $ticket['ticket_id'],
        ':checked_by' => (int) $adminId,
        ':checkpoint' => 'Pintu masuk'
    ]);

    // Mengubah status tiket menjadi sudah digunakan.
    $update = $pdo->prepare("
        UPDATE qr_tickets
        SET status = 'used'
        WHERE id = :ticket_id
          AND status = 'active'
    ");

    $update->execute([
        ':ticket_id' => $ticket['ticket_id']
    ]);

    if ($update->rowCount() !== 1) {
        throw new RuntimeException('Gagal memperbarui status tiket.');
    }

    $pdo->commit();

    http_response_code(200);
    exit('Check-in berhasil.');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);
    exit('Terjadi kesalahan saat memproses check-in.');
}

// Proses validasi tiket akan kita tambahkan berikutnya.
