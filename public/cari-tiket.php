<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/session.php';

// Membuat CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cari Tiket - Touring Haul 2027</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">

                <div class="card shadow-sm border-0 rounded-4">
                    
                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">

                            <div class="mb-3">
                                <i class="bi bi-ticket-perforated-fill"
                                style="font-size: 48px; color: #176b45;"></i>
                            </div>

                            <h2 class="fw-bold mb-2" style="color: #176b45;">
                                Cari Tiket Digital
                            </h2>

                            <p class="text-muted mb-0">
                                Touring Haul Sunanul Huda 2027
                            </p>

                        </div>

                        <hr class="my-4">

                        <form action="actions/recover-ticket.php" method="POST">

                            <input type="hidden" name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                            <div class="mb-4">
                                <label for="phone" class="form-label fw-semibold">
                                    Nomor WhatsApp
                                </label>

                                <input
                                    type="tel"
                                    class="form-control form-control-lg"
                                    id="phone"
                                    name="phone"
                                    placeholder="Contoh: 081234567890"
                                    maxlength="25"
                                    autocomplete="tel"
                                    required
                                >
                            </div>

                            <button type="submit"
                                    class="btn btn-success btn-lg w-100">
                                <i class="bi bi-search me-2"></i>
                                Cari Tiket Saya
                            </button>

                        </form>

                        <div class="alert alert-light border rounded-3">
                            <i class="bi bi-info-circle me-2"></i>
                            Tiket digital dapat ditemukan kembali
                            hanya menggunakan nomor WhatsApp yang digunakan saat pendaftaran.
                        </div>

                        <div class="text-center mt-4">
                            <a href="index.php"
                            class="text-decoration-none"
                            style="color: #176b45;">
                                <i class="bi bi-arrow-left me-1"></i>
                                Kembali ke Beranda
                            </a>
                        </div>

                    </div>

                </div>

            </div>
        </div>
    </main>

</body>
</html>
