<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';

/*
|--------------------------------------------------------------------------
| Fungsi bantuan
|--------------------------------------------------------------------------
*/

function stopRegistration(int $statusCode, string $message): void
{
    http_response_code($statusCode);

    echo '<!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Informasi Pendaftaran</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f4f7f5;
                display: grid;
                place-items: center;
                min-height: 100vh;
                margin: 0;
                padding: 20px;
            }
            .container {
                background: white;
                padding: 30px;
                border-radius: 14px;
                max-width: 480px;
                width: 100%;
                box-sizing: border-box;
                box-shadow: 0 5px 25px rgba(0,0,0,.07);
            }
            h2 { color: #176b45; }
            a { color: #176b45; }
        </style>
    </head>
    <body>
        <div class="container">
            <h2>Informasi Pendaftaran</h2>
            <p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>
            <a href="../daftar.php">Kembali ke formulir pendaftaran</a>
        </div>
    </body>
    </html>';

    exit;
}

function getPostValue(string $key): string
{
    $value = $_POST[$key] ?? '';

    if (!is_string($value)) {
        stopRegistration(422, 'Format data yang dikirim tidak valid.');
    }

    return trim($value);
}

/*
|--------------------------------------------------------------------------
| 1. Periksa metode request
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stopRegistration(405, 'Metode permintaan tidak diizinkan.');
}

/*
|--------------------------------------------------------------------------
| 2. Validasi CSRF
|--------------------------------------------------------------------------
*/

$csrfToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    !is_string($sessionToken) ||
    $csrfToken === '' ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $csrfToken)
) {
    stopRegistration(
        419,
        'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman.'
    );
}

/*
|--------------------------------------------------------------------------
| 3. Ambil data formulir
|--------------------------------------------------------------------------
*/

$fullName = getPostValue('full_name');
$phoneInput = getPostValue('phone');
$address = getPostValue('address');

$smokingPreference = getPostValue('smoking_preference');

$brandModel = getPostValue('brand_model');
$plateNumber = strtoupper(getPostValue('plate_number'));

/*
|--------------------------------------------------------------------------
| 4. Validasi nama peserta
|--------------------------------------------------------------------------
*/

if ($fullName === '' || mb_strlen($fullName) > 150) {
    stopRegistration(422, 'Nama lengkap wajib diisi dan maksimal 150 karakter.');
}

/*
|--------------------------------------------------------------------------
| 5. Normalisasi dan validasi WhatsApp
|--------------------------------------------------------------------------
*/

// Hilangkan spasi, tanda kurung, tanda tambah, dan karakter nonangka.
$phoneDigits = preg_replace('/\D/', '', $phoneInput);

if (
    $phoneDigits === null ||
    $phoneDigits === '' ||
    !preg_match('/^[0-9+\-\s().]+$/', $phoneInput)
) {
    stopRegistration(422, 'Format nomor WhatsApp tidak valid.');
}

// Ubah nomor Indonesia menjadi format 62.
if (str_starts_with($phoneDigits, '62')) {
    $localPhone = substr($phoneDigits, 2);
} elseif (str_starts_with($phoneDigits, '0')) {
    $localPhone = substr($phoneDigits, 1);
} else {
    $localPhone = $phoneDigits;
}

// Nomor seluler Indonesia harus diawali angka 8.
if (
    !preg_match('/^8[0-9]{8,11}$/', $localPhone)
) {
    stopRegistration(422, 'Nomor WhatsApp tidak valid. Gunakan nomor WhatsApp Indonesia.');
}

$phone = '62' . $localPhone;

/*
|--------------------------------------------------------------------------
| 6. Validasi alamat
|--------------------------------------------------------------------------
*/

if ($address === '' || mb_strlen($address) > 255) {
    stopRegistration(422, 'Alamat lengkap wajib diisi dan maksimal 255 karakter.');
}

/*
|--------------------------------------------------------------------------
| 7. Validasi pilihan rokok
|--------------------------------------------------------------------------
*/

if (!in_array($smokingPreference, ['kretek', 'filter'], true)) {
    stopRegistration(422, 'Silakan pilih preferensi rokok Kretek atau Filter.');
}

/*
|--------------------------------------------------------------------------
| 8. Validasi kendaraan
|--------------------------------------------------------------------------
*/

if ($brandModel === '' || mb_strlen($brandModel) > 100) {
    stopRegistration(422, 'Merek atau model kendaraan wajib diisi.');
}

if (
    $plateNumber === '' ||
    mb_strlen($plateNumber) > 20 ||
    !preg_match('/^[A-Z0-9\s-]+$/', $plateNumber) ||
    !preg_match('/[A-Z]/', $plateNumber) ||
    !preg_match('/[0-9]/', $plateNumber)
) {
    stopRegistration(422, 'Format nomor polisi kendaraan tidak valid.');
}

/*
|--------------------------------------------------------------------------
| 9. Proses pendaftaran menggunakan transaksi
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();

    /*
    |----------------------------------------------------------------------
    | A. Kunci pengaturan kuota
    |----------------------------------------------------------------------
    */

    $stmt = $pdo->query(
        'SELECT registration_limit
         FROM event_settings
         WHERE id = 1
         FOR UPDATE'
    );

    $eventSettings = $stmt->fetch();

    if (!$eventSettings) {
        throw new RuntimeException('Pengaturan kuota tidak ditemukan.');
    }

    $registrationLimit = (int) $eventSettings['registration_limit'];

    /*
    |----------------------------------------------------------------------
    | B. Hitung peserta yang sudah disetujui
    |----------------------------------------------------------------------
    */

    $stmt = $pdo->query(
        "SELECT COUNT(*)
         FROM registrations
         WHERE status = 'approved'"
    );

    $totalParticipants = (int) $stmt->fetchColumn();

    if ($totalParticipants >= $registrationLimit) {

        $pdo->rollBack();

        stopRegistration(
            409,
            'Mohon maaf, kuota pendaftaran Touring Haul Sunanul Huda 2027 sudah penuh.'
        );
    }

    /*
    |----------------------------------------------------------------------
    | C. Periksa nomor WhatsApp duplikat
    |----------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        'SELECT id
         FROM participants
         WHERE phone = :phone
         LIMIT 1'
    );

    $stmt->execute([
        ':phone' => $phone,
    ]);

    if ($stmt->fetch()) {

        $pdo->rollBack();

        stopRegistration(
            409,
            'Nomor WhatsApp ini sudah terdaftar. Satu nomor WhatsApp hanya dapat digunakan untuk satu peserta.'
        );
    }

    /*
    |----------------------------------------------------------------------
    | D. Buat kode registrasi dan token QR
    |----------------------------------------------------------------------
    */

    $registrationCode = 'TH27-' . strtoupper(bin2hex(random_bytes(6)));

    $qrToken = bin2hex(random_bytes(32));

    $qrTokenHash = hash('sha256', $qrToken);

    /*
    |----------------------------------------------------------------------
    | E. Simpan data peserta
    |----------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        'INSERT INTO participants (
            full_name,
            phone,
            smoking_preference,
            address
        ) VALUES (
            :full_name,
            :phone,
            :smoking_preference,
            :address
        )'
    );

    $stmt->execute([
        ':full_name' => $fullName,
        ':phone' => $phone,
        ':smoking_preference' => $smokingPreference,
        ':address' => $address,
    ]);

    $participantId = (int) $pdo->lastInsertId();

    /*
    |----------------------------------------------------------------------
    | F. Simpan registrasi
    |----------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        'INSERT INTO registrations (
            participant_id,
            registration_code,
            status,
            verified_by,
            verified_at
        ) VALUES (
            :participant_id,
            :registration_code,
            :status,
            NULL,
            NULL
        )'
    );

    $stmt->execute([
        ':participant_id' => $participantId,
        ':registration_code' => $registrationCode,
        ':status' => 'approved',
    ]);

    $registrationId = (int) $pdo->lastInsertId();

    /*
    |----------------------------------------------------------------------
    | G. Simpan kendaraan
    |----------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        'INSERT INTO vehicles (
            registration_id,
            brand_model,
            plate_number
        ) VALUES (
            :registration_id,
            :brand_model,
            :plate_number
        )'
    );

    $stmt->execute([
        ':registration_id' => $registrationId,
        ':brand_model' => $brandModel,
        ':plate_number' => $plateNumber,
    ]);

    /*
    |----------------------------------------------------------------------
    | H. Buat tiket QR
    |----------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        'INSERT INTO qr_tickets (
            registration_id,
            token_hash,
            status,
            issued_at
        ) VALUES (
            :registration_id,
            :token_hash,
            :status,
            NOW()
        )'
    );

    $stmt->execute([
        ':registration_id' => $registrationId,
        ':token_hash' => $qrTokenHash,
        ':status' => 'active',
    ]);

    /*
    |----------------------------------------------------------------------
    | I. Simpan seluruh perubahan
    |----------------------------------------------------------------------
    */

    $pdo->commit();

    /*
    |----------------------------------------------------------------------
    | 10. Simpan tiket ke session
    |----------------------------------------------------------------------
    */

    session_regenerate_id(true);

    $_SESSION['registration_success'] = [
        'registration_code' => $registrationCode,
        'qr_token' => $qrToken,
        'full_name' => $fullName,
    ];

    unset($_SESSION['csrf_token']);

/*
|--------------------------------------------------------------------------
| 11. Arahkan peserta ke tiket digital
|--------------------------------------------------------------------------
*/

header('Location: ../ticket.php');
exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Tangani duplikasi khusus pada nomor WhatsApp.
    if (
        $e->getCode() === '23000' &&
        (int) ($e->errorInfo[1] ?? 0) === 1062 &&
        str_contains($e->getMessage(), 'uq_participants_phone')
    ) {
        stopRegistration(
            409,
            'Nomor WhatsApp ini sudah terdaftar. Satu nomor WhatsApp hanya dapat digunakan untuk satu peserta.'
        );
    }

    error_log('Touring Haul Registration Database Error: ' . $e->getMessage());

    stopRegistration(
        500,
        'Pendaftaran belum berhasil diproses. Silakan coba kembali atau hubungi panitia.'
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Touring Haul Registration Error: ' . $e->getMessage());

    stopRegistration(
        500,
        'Pendaftaran belum berhasil diproses. Silakan coba kembali atau hubungi panitia.'
    );
}
