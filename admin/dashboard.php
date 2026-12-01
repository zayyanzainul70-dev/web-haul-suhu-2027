<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminRole = $_SESSION['admin_role'];
$adminName = $_SESSION['admin_name'];

// Identitas dashboard berdasarkan role.
$roleTitles = [
    'super_admin' => 'Super Administrator',
    'admin_registrasi' => 'Administrator Registrasi',
    'petugas_checkin' => 'Petugas Check-in'
];

$roleTitle = $roleTitles[$adminRole] ?? 'Administrator';

// Judul halaman.
$pageTitle = 'Dashboard';

// Panggil header.
require_once __DIR__ . '/includes/header.php';

// Buat token CSRF untuk logout.
if (
    !isset($_SESSION['logout_csrf']) ||
    !is_string($_SESSION['logout_csrf'])
) {
    $_SESSION['logout_csrf'] = bin2hex(random_bytes(32));
}
// Mengambil statistik dari database.
$totalParticipants = (int) $pdo
    ->query('SELECT COUNT(*) FROM participants')
    ->fetchColumn();

$totalGroups = (int) $pdo
    ->query('SELECT COUNT(*) FROM `groups`')
    ->fetchColumn();

$totalRegistrations = (int) $pdo
    ->query("SELECT COUNT(*) FROM registrations WHERE status = 'approved'")
    ->fetchColumn();

$totalCheckIns = (int) $pdo
    ->query('SELECT COUNT(*) FROM check_ins')
    ->fetchColumn();

// Mengambil 5 aktivitas terbaru.
$stmtActivities = $pdo->query(
    "SELECT
        activity_logs.action,
        activity_logs.description,
        activity_logs.created_at,
        users.name AS admin_name
    FROM activity_logs
    LEFT JOIN users ON activity_logs.user_id = users.id
    ORDER BY activity_logs.created_at DESC
    LIMIT 5"
);

$recentActivities = $stmtActivities->fetchAll();
?>

<div class="d-flex">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="flex-grow-1 p-4">
        <div class="container-fluid">

            <div class="mb-4">
                <h2 class="fw-bold">Dashboard</h2>

                <p class="text-muted">
                    Panel <?= htmlspecialchars($roleTitle, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>

            <div class="alert alert-success">
                <i class="bi bi-person-circle me-2"></i>

                Selamat datang,
                <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?></strong>!
            </div>
            <!-- Statistik Dashboard -->
            <div class="row g-3 mt-2">

                <?php if (in_array($adminRole, ['super_admin', 'admin_registrasi'], true)): ?>

                <!-- Total Peserta -->
                <div class="col-md-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Peserta</p>
                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($totalParticipants); ?>
                                    </h3>
                                </div>
                                <i class="bi bi-people fs-1 text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pendaftaran Disetujui -->
                <div class="col-md-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Pendaftaran Disetujui</p>
                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($totalRegistrations); ?>
                                    </h3>
                                </div>
                                <i class="bi bi-check-circle fs-1 text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Grup -->
                <div class="col-md-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Grup</p>
                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($totalGroups); ?>
                                    </h3>
                                </div>
                                <i class="bi bi-diagram-3 fs-1 text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <?php endif; ?>

                <?php if (in_array($adminRole, ['super_admin', 'petugas_checkin'], true)): ?>
                <!-- Total Check-in -->
                <div class="col-md-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted mb-1">Total Check-in</p>
                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($totalCheckIns); ?>
                                    </h3>
                                </div>
                                <i class="bi bi-qr-code-scan fs-1 text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>
            <!-- Aktivitas Terbaru -->
            <div class="card border-0 shadow-sm mt-4">

                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-clock-history me-2 text-success"></i>
                        Aktivitas Terbaru
                    </h5>
                </div>

                <div class="card-body">

                    <?php if (!empty($recentActivities)): ?>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">

                                <thead>
                                    <tr>
                                        <th>Aktivitas</th>
                                        <th>Keterangan</th>
                                        <th>Admin</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($recentActivities as $activity): ?>

                                        <tr>
                                            <td>
                                                <?= htmlspecialchars(
                                                    $activity['action'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $activity['description'] ?? '-',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $activity['admin_name'] ?? 'Sistem',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $activity['created_at'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>
                                </tbody>

                            </table>
                        </div>

                    <?php else: ?>

                        <p class="text-muted text-center mb-0 py-3">
                            Belum ada aktivitas yang tercatat.
                        </p>

                    <?php endif; ?>

                </div>
            </div>
            <div class="mt-4">
                <form action="logout.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['logout_csrf'], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-box-arrow-right me-2"></i>
                        Logout
                    </button>

                </form>
            </div>

        </div>
    </main>

</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>