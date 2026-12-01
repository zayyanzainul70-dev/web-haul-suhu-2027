<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';

// Membuat token CSRF.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pendaftaran Touring Haul Sunanul Huda 2027</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container">

        <a class="navbar-brand" href="index.php">
            SUNANUL HUDA
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Beranda</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="daftar.php">Pendaftaran</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="cari-tiket.php">
                        <i class="bi bi-ticket-perforated me-1"></i>
                        Cari Tiket
                    </a>
                </li>

            </ul>
        </div>
    </div>
</nav>

<!-- FORM PENDAFTARAN -->
<section class="registration-section section-padding">
    <div class="container">

        <div class="registration-heading">
            <p class="section-label">GABUNG BERSAMA KAMI</p>

            <h2>Formulir Pendaftaran</h2>

            <p>
                Daftarkan dirimu dan jadilah bagian dari
                perjalanan Touring Haul Sunanul Huda 2027.
            </p>
        </div>

        <div class="registration-card">

            <form action="actions/register.php" method="POST">

                <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <h3>Data Peserta</h3>

                <div class="row g-3">

                    <div class="col-12">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text"
                            name="full_name"
                            class="form-control"
                            maxlength="150"
                            required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Nomor WhatsApp</label>
                        <input type="tel"
                            name="phone"
                            class="form-control"
                            placeholder="Contoh: 081234567890"
                            required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="address"
                            class="form-control"
                            rows="3"
                            maxlength="255"
                            required></textarea>
                    </div>

                </div>

                <hr>

                <h3>Preferensi Rokok</h3>

                <div class="row g-3">

                    <div class="col-12">
                        <label class="form-label">Pilihan Rokok</label>

                        <select name="smoking_preference"
                            class="form-select"
                            required>

                            <option value="kretek">Kretek</option>
                            <option value="filter">Filter</option>

                        </select>
                    </div>

                </div>

                <hr>

                <h3>Data Kendaraan</h3>

                <div class="row g-3">

                    <div class="col-12">
                        <label class="form-label">Merek / Tipe Kendaraan</label>

                        <input type="text"
                            name="brand_model"
                            class="form-control"
                            placeholder="Contoh: Honda Vario 150"
                            maxlength="100"
                            required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Nomor Polisi</label>

                        <input type="text"
                            name="plate_number"
                            class="form-control"
                            placeholder="Contoh: F 1234 ABC"
                            maxlength="20"
                            required>
                    </div>

                </div>

                <button type="submit"
                    class="btn btn-gold registration-submit">
                    Daftar Sekarang
                </button>

            </form>

        </div>

    </div>
</section>

<!-- FOOTER -->
<footer class="footer-section">
    <div class="container">

        <h3>TOURING HAUL SUNANUL HUDA 2027</h3>

        <p>Merajut Ukhuwah dalam Satu Perjalanan.</p>

        <p class="copyright">
            &copy; 2027 Sunanul Huda. All Rights Reserved.
        </p>

    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="assets/js/main.js"></script>

</body>
</html>
