<?php
declare(strict_types=1);

// Memeriksa login dan koneksi database.
require_once __DIR__ . '/../includes/auth.php';

// Halaman check-in untuk Super Admin dan Petugas Check-in.
requireAdminRole([
    'super_admin',
    'petugas_checkin'
]);

// Membuat token CSRF untuk proses check-in.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Menghitung jumlah peserta yang sudah check-in.
$totalCheckedIn = (int) $pdo
    ->query('SELECT COUNT(*) FROM check_ins')
    ->fetchColumn();

// Menghitung jumlah tiket aktif.
$totalActiveTickets = (int) $pdo
    ->query("
        SELECT COUNT(*)
        FROM qr_tickets q
        INNER JOIN registrations r
            ON r.id = q.registration_id
        WHERE q.status = 'active'
          AND r.status = 'approved'
    ")
    ->fetchColumn();

// Menyiapkan judul halaman.
$pageTitle = 'Check-in QR';

// Memanggil header admin.
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-grow-1 p-3 p-md-4">
        <div class="container-fluid">

            
            <!-- Judul halaman -->
            <div class="mb-4">
                <h2 class="fw-bold">
                    <i class="bi bi-qr-code-scan text-success me-2"></i>
                    Check-in Peserta
                </h2>

                <p class="text-muted mb-0">
                    Pindai tiket QR peserta untuk mencatat kehadiran Touring Haul 2027.
                </p>
            </div>

            <!-- Statistik Check-in -->
            <div class="row g-3 mb-4">

                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3">

                                <div class="bg-success bg-opacity-10 text-success rounded-3 p-3">
                                    <i class="bi bi-person-check fs-3"></i>
                                </div>

                                <div>
                                    <p class="text-muted mb-1">
                                        Sudah Check-in
                                    </p>

                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($totalCheckedIn); ?>
                                    </h3>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3">

                                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3">
                                    <i class="bi bi-ticket-perforated fs-3"></i>
                                </div>

                                <div>
                                    <p class="text-muted mb-1">
                                        Tiket Aktif
                                    </p>

                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($totalActiveTickets); ?>
                                    </h3>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Area Pemindai QR -->
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-camera me-2 text-success"></i>
                        Pemindai Tiket Peserta
                    </h5>
                </div>

                <div class="card-body p-3 p-md-4">
                    <input
                        type="hidden"
                        id="checkin-csrf-token"
                        value="<?= htmlspecialchars(
                            $_SESSION['csrf_token'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                    >
                    <div class="text-center mb-3">
                        <p class="text-muted">
                            Arahkan kamera HP ke QR Code pada tiket digital peserta.
                        </p>
                    </div>

                    <!-- Tempat kamera pemindai QR -->
                    <div
                        id="qr-reader"
                        class="mx-auto"
                        style="max-width: 500px; width: 100%;"
                    ></div>
                    <div class="d-flex justify-content-center gap-2 mt-3">
                        <button
                            type="button"
                            id="start-scanner"
                            class="btn btn-success"
                        >
                            <i class="bi bi-camera-fill me-1"></i>
                            Mulai Scan
                        </button>

                        <button
                            type="button"
                            id="stop-scanner"
                            class="btn btn-outline-danger"
                            disabled
                        >
                            <i class="bi bi-camera-video-off me-1"></i>
                            Hentikan Kamera
                        </button>
                    </div>
                    <!-- Tempat menampilkan hasil check-in -->
                    <div
                        id="checkin-result"
                        class="alert alert-secondary mt-4 mb-0"
                        role="alert"
                        aria-live="polite"
                    >
                        Hasil pemindaian tiket akan ditampilkan di sini.
                    </div>

                </div>

            </div>

        </div>
    </main>

</div>
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const scanner = new Html5Qrcode('qr-reader');

    const startButton = document.getElementById('start-scanner');
    const stopButton = document.getElementById('stop-scanner');
    const resultBox = document.getElementById('checkin-result');
    const csrfToken = document.getElementById('checkin-csrf-token').value;

    let isScanning = false;
    let isProcessing = false;

    function showResult(message, type = 'secondary') {
        resultBox.className = `alert alert-${type} mt-4 mb-0`;
        resultBox.textContent = message;
    }

    async function processCheckin(qrPayload) {
        const formData = new FormData();

        formData.append('csrf_token', csrfToken);
        formData.append('qr_payload', qrPayload);

        try {
            const response = await fetch('../actions/checkin.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });

            const message = await response.text();

            if (response.ok) {
                showResult(message, 'success');
                // Perbarui statistik setelah check-in berhasil.
                setTimeout(function () {
                    window.location.reload();
                }, 1500);
            } else if (response.status === 409) {
                showResult(message, 'warning');
            } else {
                showResult(message, 'danger');
            }

        } catch (error) {
            showResult('Gagal menghubungi server. Periksa koneksi internet.', 'danger');
        }
    }

    startButton.addEventListener('click', async function () {
        if (isScanning || isProcessing) return;

        showResult('Sedang mengaktifkan kamera...', 'info');

        try {
            await scanner.start(
                { facingMode: 'environment' },
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 }
                },
                async function (decodedText) {
                    if (isProcessing) return;

                    isProcessing = true;

                    try {
                        await scanner.stop();
                        isScanning = false;

                        startButton.disabled = false;
                        stopButton.disabled = true;

                        showResult('QR berhasil dibaca. Memproses check-in...', 'info');

                        await processCheckin(decodedText);
                    } catch (error) {
                        showResult('Terjadi kesalahan saat menghentikan kamera.', 'danger');
                    } finally {
                        isProcessing = false;
                    }
                }
            );

            isScanning = true;
            startButton.disabled = true;
            stopButton.disabled = false;

            showResult('Kamera aktif. Arahkan ke QR Code peserta.', 'info');

        } catch (error) {
            showResult('Kamera tidak dapat diakses. Periksa izin kamera browser.', 'danger');
        }
    });

    stopButton.addEventListener('click', async function () {
        if (!isScanning) return;

        try {
            await scanner.stop();

            isScanning = false;
            startButton.disabled = false;
            stopButton.disabled = true;

            showResult('Pemindaian dihentikan.', 'secondary');
        } catch (error) {
            showResult('Kamera gagal dihentikan.', 'danger');
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
