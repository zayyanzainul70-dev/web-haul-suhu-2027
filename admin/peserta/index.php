<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

// Halaman peserta hanya untuk Super Admin dan Admin Registrasi.
requireAdminRole([
    'admin_registrasi'
]);
// Mengambil jumlah seluruh peserta.
$totalParticipants = (int) $pdo
    ->query('SELECT COUNT(*) FROM participants')
    ->fetchColumn();
// Mengambil kata kunci pencarian.
$search = $_GET['search'] ?? '';

if (!is_string($search)) {
    $search = '';
}

$search = trim($search);
// Pengaturan pagination.
$limit = 10;

$currentPage = filter_input(
    INPUT_GET,
    'page',
    FILTER_VALIDATE_INT
);

if ($currentPage === false || $currentPage === null || $currentPage < 1) {
    $currentPage = 1;
}

// Menghitung jumlah halaman berdasarkan hasil pencarian.
$countSql = "SELECT COUNT(*)
             FROM participants p
             LEFT JOIN registrations r
                ON r.participant_id = p.id";

if ($search !== '') {
    $countSql .= " WHERE
                    p.full_name LIKE :search_name
                    OR p.phone LIKE :search_phone
                    OR r.registration_code LIKE :search_code";
}

$countStmt = $pdo->prepare($countSql);

if ($search !== '') {
    $keyword = '%' . $search . '%';

    $countStmt->bindValue(':search_name', $keyword);
    $countStmt->bindValue(':search_phone', $keyword);
    $countStmt->bindValue(':search_code', $keyword);
}

$countStmt->execute();

$totalFilteredParticipants = (int) $countStmt->fetchColumn();

$totalPages = max(
    1,
    (int) ceil($totalFilteredParticipants / $limit)
);

// Pastikan halaman tidak melebihi jumlah halaman.
$currentPage = min($currentPage, $totalPages);

$offset = ($currentPage - 1) * $limit;
// Query dasar untuk mengambil data peserta.
$sql = "SELECT
            p.id,
            p.full_name,
            p.phone,
            p.address,
            p.created_at,
            r.registration_code,
            r.status AS registration_status,
            v.brand_model,
            v.plate_number
        FROM participants p
        LEFT JOIN registrations r
            ON r.participant_id = p.id
        LEFT JOIN vehicles v
            ON v.registration_id = r.id";

// Tambahkan pencarian jika kata kunci diisi.
if ($search !== '') {
    $sql .= " WHERE
                p.full_name LIKE :search_name
                OR p.phone LIKE :search_phone
                OR r.registration_code LIKE :search_code";
}

// Urutkan dan batasi hasil berdasarkan halaman.
$sql .= " ORDER BY p.id DESC LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

// Isi parameter pencarian.
if ($search !== '') {
    $keyword = '%' . $search . '%';

    $stmt->bindValue(':search_name', $keyword);
    $stmt->bindValue(':search_phone', $keyword);
    $stmt->bindValue(':search_code', $keyword);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$participants = $stmt->fetchAll();
?>

<?php
$pageTitle = 'Data Peserta';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex">

    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-grow-1 p-4">
        <div class="container-fluid">

            <!-- Judul Halaman -->
            <div class="mb-4">
                <h2 class="fw-bold">Data Peserta</h2>
                <p class="text-muted">
                    Kelola dan pantau seluruh peserta Touring Haul 2027.
                </p>
            </div>

            <!-- Ringkasan Peserta -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Seluruh Peserta</p>
                    <h3 class="fw-bold text-success mb-0">
                        <?= number_format($totalParticipants); ?>
                    </h3>
                </div>
            </div>
            <!-- Form Pencarian -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">

                    <form method="GET" action="index.php">

                        <div class="row g-2">

                            <div class="col-md-9">
                                <input
                                    type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Cari nama, nomor HP, atau kode pendaftaran..."
                                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                                >
                            </div>

                            <div class="col-md-3 d-flex gap-2">

                                <button type="submit" class="btn btn-success flex-grow-1">
                                    <i class="bi bi-search me-1"></i>
                                    Cari
                                </button>

                                <a href="index.php" class="btn btn-outline-secondary">
                                    Reset
                                </a>

                            </div>

                        </div>

                    </form>

                </div>
            </div>
            <!-- Tabel Peserta -->
            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Daftar Peserta Terbaru</h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Kode Pendaftaran</th>
                                    <th>Nama Peserta</th>
                                    <th>Nomor HP</th>
                                    <th>Alamat</th>
                                    <th>Kendaraan</th>
                                    <th>Plat Nomor</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (!empty($participants)): ?>

                                    <?php foreach ($participants as $index => $participant): ?>

                                        <tr>
                                            <td><?= $offset + $index + 1; ?></td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $participant['registration_code'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $participant['full_name'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </strong>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $participant['phone'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                     $participant['address'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $participant['brand_model'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $participant['plate_number'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?php if ($participant['registration_status'] === 'approved'): ?>
                                                    <span class="badge bg-success">Disetujui</span>
                                                <?php elseif ($participant['registration_status'] === 'pending'): ?>
                                                    <span class="badge bg-warning text-dark">Menunggu</span>
                                                <?php elseif ($participant['registration_status'] === 'rejected'): ?>
                                                    <span class="badge bg-danger">Ditolak</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Tidak diketahui</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <a
                                                    href="detail.php?id=<?= (int) $participant['id']; ?>"
                                                    class="btn btn-sm btn-outline-success"
                                                >
                                                    <i class="bi bi-eye me-1"></i>
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">
                                            Belum ada data peserta.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>
                    <!-- Informasi Jumlah Data -->
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">

                        <small class="text-muted">
                            Menampilkan

                            <?php if ($totalFilteredParticipants > 0): ?>
                                <?= number_format($offset + 1); ?>
                                sampai
                                <?= number_format(min($offset + $limit, $totalFilteredParticipants)); ?>
                            <?php else: ?>
                                0
                            <?php endif; ?>

                            dari
                            <?= number_format($totalFilteredParticipants); ?>
                            peserta
                        </small>

                        <small class="text-muted">
                            Halaman <?= $currentPage; ?> dari <?= $totalPages; ?>
                        </small>

                    </div>
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>

                        <nav class="mt-4" aria-label="Navigasi halaman peserta">

                            <ul class="pagination justify-content-center flex-wrap">

                                <!-- Tombol Sebelumnya -->
                                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : ''; ?>">

                                    <a
                                        class="page-link"
                                        href="?<?= http_build_query([
                                            'search' => $search,
                                            'page' => max(1, $currentPage - 1)
                                        ]); ?>"
                                    >
                                        Sebelumnya
                                    </a>

                                </li>

                                <!-- Nomor Halaman -->
                                <?php
                                $startPage = max(1, $currentPage - 2);
                                $endPage = min($totalPages, $currentPage + 2);
                                ?>

                                <!-- Halaman Pertama -->
                                <?php if ($startPage > 1): ?>

                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query([
                                            'search' => $search,
                                            'page' => 1
                                        ]); ?>">
                                            1
                                        </a>
                                    </li>

                                    <?php if ($startPage > 2): ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    <?php endif; ?>

                                <?php endif; ?>

                                <!-- Halaman di Sekitar Halaman Aktif -->
                                <?php for ($page = $startPage; $page <= $endPage; $page++): ?>

                                    <li class="page-item <?= $page === $currentPage ? 'active' : ''; ?>">

                                        <a
                                            class="page-link"
                                            href="?<?= http_build_query([
                                                'search' => $search,
                                                'page' => $page
                                            ]); ?>"
                                        >
                                            <?= $page; ?>
                                        </a>

                                    </li>

                                <?php endfor; ?>

                                <!-- Halaman Terakhir -->
                                <?php if ($endPage < $totalPages): ?>

                                    <?php if ($endPage < $totalPages - 1): ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    <?php endif; ?>

                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query([
                                            'search' => $search,
                                            'page' => $totalPages
                                        ]); ?>">
                                            <?= $totalPages; ?>
                                        </a>
                                    </li>

                                <?php endif; ?>
                                <!-- Tombol Selanjutnya -->
                                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : ''; ?>">

                                    <a
                                        class="page-link"
                                        href="?<?= http_build_query([
                                            'search' => $search,
                                            'page' => min($totalPages, $currentPage + 1)
                                        ]); ?>"
                                    >
                                        Selanjutnya
                                    </a>

                                </li>

                            </ul>

                        </nav>

                    <?php endif; ?>

                </div>
            </div>

        </div>
    </main>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
