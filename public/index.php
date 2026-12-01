
<?php

session_start();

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

    <title>Touring Haul Sunanul Huda 2027</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">

            <a class="navbar-brand" href="#">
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
                        <a class="nav-link" href="#home">Beranda</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#tentang">Tentang</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#jadwal">Jadwal</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#rute">Rute</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="daftar.php">Pendaftaran</a>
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

    <!-- HERO -->
    <header id="home" class="hero-section">

        <div class="container">
            <div class="hero-content">

                <p class="hero-label">
                    TRADITION • BROTHERHOOD • JOURNEY
                </p>

                <h1>
                    Satu Perjalanan,<br>
                    Sejuta Kenangan.
                </h1>

                <p class="hero-description">
                    Merajut silaturahmi, mengenang perjuangan,
                    dan melanjutkan tradisi dalam kebersamaan.
                </p>

                <a href="daftar.php" class="btn btn-gold">
                    Daftar Sekarang
                </a>
                
                <a href="cari-tiket.php" class="btn btn-outline-light">
                        <i class="bi bi-ticket-perforated me-2"></i>
                        Cari Tiket Saya
                </a>

            </div>
        </div>

    </header>

    

   
<!-- SCHEDULE -->
<section id="jadwal" class="schedule-section section-padding">
    <div class="container">

        <div class="schedule-heading">
            <p class="section-label">AGENDA KEGIATAN</p>
            <h2>Rangkaian Perjalanan</h2>
            <p>
                Setiap perjalanan memiliki cerita.
                Nantikan rangkaian kegiatan Touring Haul
                Sunanul Huda 2027.
            </p>
        </div>

        <div class="schedule-timeline">

            <div class="schedule-item">
                <div class="schedule-number">01</div>
                <div class="schedule-content">
                    <span class="schedule-status">AGENDA 01</span>
                    <h3>Persiapan dan Registrasi</h3>
                    <p>
                        Proses persiapan peserta sebelum
                        memulai rangkaian perjalanan.
                    </p>
                </div>
            </div>

            <div class="schedule-item">
                <div class="schedule-number">02</div>
                <div class="schedule-content">
                    <span class="schedule-status">AGENDA 02</span>
                    <h3>Keberangkatan</h3>
                    <p>
                        Memulai perjalanan bersama keluarga
                        besar Sunanul Huda.
                    </p>
                </div>
            </div>

            <div class="schedule-item">
                <div class="schedule-number">03</div>
                <div class="schedule-content">
                    <span class="schedule-status">AGENDA 03</span>
                    <h3>Rangkaian Acara Haul</h3>
                    <p>
                        Mengikuti rangkaian kegiatan utama
                        dalam momentum haul.
                    </p>
                </div>
            </div>

            <div class="schedule-item">
                <div class="schedule-number">04</div>
                <div class="schedule-content">
                    <span class="schedule-status">AGENDA 04</span>
                    <h3>Penutup dan Perjalanan Pulang</h3>
                    <p>
                        Mengakhiri kegiatan dan melanjutkan
                        perjalanan dengan penuh kenangan.
                    </p>
                </div>
            </div>

        </div>

        <p class="schedule-note">
            *Susunan dan waktu kegiatan akan diperbarui
            sesuai ketetapan panitia.
        </p>

    </div>
</section>

   
<!-- ROUTE -->
<section id="rute" class="route-section section-padding">
    <div class="container">

        <div class="route-heading">
            <p class="section-label">PERJALANAN KITA</p>
            <h2>Jelajahi Setiap Perjalanan</h2>
            <p>
                Dari Sunanul Huda menuju Pondok Pesantren
                Al-Aman. Satu perjalanan untuk mempererat
                ukhuwah dan kebersamaan.
            </p>
        </div>

        <div class="route-card">
            
            <div class="route-map">
                <iframe
                    src="https://maps.google.com/maps?q=-7.07707115,106.76882195&z=10&output=embed"
                    width="100%"
                    height="400"
                    style="border:0;"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>


            <div class="route-card-content">

                <span class="route-label">TOURING HAUL 2027</span>

                <h3>Rute Perjalanan</h3>

                <div class="route-info">

                    <div>
                        <span class="route-info-label">
                            TITIK KEBERANGKATAN
                        </span>
                        <strong>
                            Ponpes Sunanul Huda, Cikaroya
                        </strong>
                    </div>

                    <div>
                        <span class="route-info-label">
                            LOKASI TUJUAN
                        </span>
                        <strong>
                            Ponpes Al-Aman, Cimanggu
                        </strong>
                    </div>

                </div>

                <a
                    href="https://www.google.com/maps/dir/?api=1&origin=-6.9034328%2C106.8681064&destination=-7.2507095%2C106.6695371&travelmode=driving"
                    class="btn btn-gold route-map-button"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <i class="bi bi-geo-alt-fill"></i>
                    Buka Rute di Google Maps
                </a>

            </div>

            <div class="route-visual">

                <div class="route-icon">
                    <span>✦</span>
                </div>

                <p>ONE JOURNEY</p>
                <h3>ONE BROTHERHOOD</h3>
                <span>TOGETHER WE RIDE</span>

            </div>

        </div>

    </div>
</section>



    <!-- FOOTER -->
    <footer class="footer-section">
        <div class="container">

            <h3>TOURING HAUL SUNANUL HUDA 2027</h3>

            <p>
                Merajut Ukhuwah dalam Satu Perjalanan.
            </p>

            <p class="copyright">
                &copy; 2027 Sunanul Huda. All Rights Reserved.
            </p>

        </div>
    </footer>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JavaScript -->
    <script src="assets/js/main.js"></script>

</body>
</html>
