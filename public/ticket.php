<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Pastikan peserta sudah berhasil mendaftar.
if (
    empty($_SESSION['registration_success']) ||
    !is_array($_SESSION['registration_success'])
) {
    header('Location: index.php');
    exit;
}

// Ambil data tiket dari session.
$ticket = $_SESSION['registration_success'];

$registrationCode = $ticket['registration_code'] ?? '';
$qrToken = $ticket['qr_token'] ?? '';
$fullName = $ticket['full_name'] ?? '';

// Pastikan semua data penting tersedia.
if (
    !is_string($registrationCode) ||
    !is_string($qrToken) ||
    !is_string($fullName) ||
    $registrationCode === '' ||
    $qrToken === '' ||
    $fullName === ''
) {
    http_response_code(403);
    exit('Data tiket tidak valid.');
}
// Memastikan tiket masih aktif di database.
$stmt = $pdo->prepare("
    SELECT
        r.status AS registration_status,
        q.status AS ticket_status
    FROM registrations r
    INNER JOIN qr_tickets q
        ON q.registration_id = r.id
    WHERE r.registration_code = :registration_code
      AND q.token_hash = :token_hash
    LIMIT 1
");

$stmt->execute([
    'registration_code' => $registrationCode,
    'token_hash' => hash('sha256', $qrToken)
]);

$ticketStatus = $stmt->fetch();

// Tiket hanya boleh ditampilkan jika pendaftaran disetujui
// dan status tiket masih aktif.
if (
    !$ticketStatus ||
    $ticketStatus['registration_status'] !== 'approved' ||
    $ticketStatus['ticket_status'] !== 'active'
) {
    unset($_SESSION['registration_success']);

    http_response_code(403);
    exit('Tiket tidak valid, sudah digunakan, atau telah dicabut.');
}
// Amankan data sebelum ditampilkan.
$safeName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
$safeCode = htmlspecialchars($registrationCode, ENT_QUOTES, 'UTF-8');

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tiket Digital - Touring Haul 2027</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: Arial, sans-serif;
            background: #f0f5f1;
        }

        .ticket {
            width: 100%;
            max-width: 430px;
            padding: 30px;
            background: white;
            border-radius: 18px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
            text-align: center;
        }

        .ticket h1 {
            color: #176b45;
            font-size: 23px;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #777;
            font-size: 13px;
        }

        .divider {
            border: 0;
            border-top: 1px dashed #ccc;
            margin: 25px 0;
        }

        .participant-name {
            font-size: 20px;
            font-weight: bold;
            color: #222;
        }

        .registration-code {
            background: #edf7f0;
            color: #176b45;
            padding: 14px;
            border-radius: 10px;
            font-weight: bold;
            font-size: 20px;
            margin-top: 15px;
            letter-spacing: 1px;
        }

        .ticket-status {
            display: inline-block;
            margin-top: 20px;
            padding: 8px 16px;
            background: #e4f5e9;
            color: #16834c;
            border-radius: 30px;
            font-size: 13px;
            font-weight: bold;
        }

        .note {
            color: #777;
            font-size: 12px;
            margin-top: 25px;
            line-height: 1.6;
        }

        .back-button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 20px;
            background: #176b45;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .qr-container {
            margin-top: 25px;
            padding: 20px;
            background: #ffffff;
            border: 1px solid #e5e5e5;
            border-radius: 12px;
        }

        #qrcode {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #qrcode img,
        #qrcode canvas {
            max-width: 100%;
            height: auto;
        }

    </style>
</head>

<body>

    <div class="ticket">

        <h1>TOURING HAUL</h1>
        <p class="subtitle">SUNANUL HUDA 2027</p>

        <hr class="divider">

        <p class="subtitle">TIKET PESERTA</p>

        <div class="participant-name">
            <?= $safeName; ?>
        </div>

        <p class="subtitle">Nomor Registrasi</p>

        <div class="registration-code">
            <?= $safeCode; ?>
        </div>
        
        <div class="qr-container">
            <div id="qrcode"></div>
            <p class="subtitle">SCAN QR CODE SAAT CHECK-IN</p>
        </div>

        <div class="ticket-status">
            PENDAFTARAN DISETUJUI
        </div>

        <p class="note">
            Simpan tiket digital ini dan tunjukkan kepada
            petugas saat proses registrasi ulang.
        </p>

        <a href="index.php" class="back-button">
            Kembali ke Beranda
        </a>

    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <script>
        const qrPayload = <?= json_encode(
            'TH27|' . $qrToken,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ); ?>;

        new QRCode(document.getElementById("qrcode"), {
            text: qrPayload,
            width: 220,
            height: 220,
            colorDark: "#176b45",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
    </script>
</body>
</html>
