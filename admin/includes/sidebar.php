<?php
// Alamat dasar folder admin.
$adminBaseUrl = '/touring_haul_2027/admin/';
// Daftar menu berdasarkan hak akses.
$sidebarMenus = [
    [
        'label' => 'Dashboard',
        'icon' => 'bi-speedometer2',
        'url' => 'dashboard.php',
        'roles' => ['super_admin', 'admin_registrasi', 'petugas_checkin']
    ],
    [
        'label' => 'Data Peserta',
        'icon' => 'bi-people',
        'url' => 'peserta/index.php',
        'roles' => ['super_admin', 'admin_registrasi']
    ],
    [
        'label' => 'Manajemen Grup',
        'icon' => 'bi-diagram-3',
        'url' => 'grup/index.php',
        'roles' => ['super_admin', 'admin_registrasi']
    ],
    [
        'label' => 'Check-in QR',
        'icon' => 'bi-qr-code-scan',
        'url' => 'checkin/index.php',
        'roles' => ['super_admin', 'petugas_checkin']
    ],
    [
        'label' => 'Pengaturan',
        'icon' => 'bi-gear',
        'url' => 'pengaturan/index.php',
        'roles' => ['super_admin']
    ]
];
$currentPath = str_replace(
    '\\',
    '/',
    $_SERVER['SCRIPT_NAME']
);

$currentPath = '/' . ltrim($currentPath, '/');
?>

<aside class="bg-white border-end p-3" style="min-height: 100vh;">

    <div class="mb-4">
        <h5 class="fw-bold text-success mb-1">
            <i class="bi bi-compass"></i>
            TOURING HAUL
        </h5>

        <small class="text-muted">Admin Panel 2027</small>
    </div>

    <hr>

    <div class="mb-3">
        <small class="text-muted">MENU UTAMA</small>
    </div>

    <nav class="nav flex-column gap-2">

        <?php foreach ($sidebarMenus as $menu): ?>

            <?php if (
                in_array($_SESSION['admin_role'], $menu['roles'], true)
            ): ?>

                <a
                    href="<?= htmlspecialchars($adminBaseUrl . $menu['url'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="nav-link text-dark rounded <?= $currentPath === $adminBaseUrl . $menu['url'] ? 'bg-success text-white' : ''; ?>"
                    >
                    <i class="bi <?= htmlspecialchars($menu['icon'], ENT_QUOTES, 'UTF-8'); ?> me-2"></i>
                </a>

            <?php endif; ?>

        <?php endforeach; ?>

    </nav>

</aside>
