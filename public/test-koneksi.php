<?php
// public/test-koneksi.php
require_once __DIR__ . '/../config/database.php';

$stmt = $pdo->query('SELECT DATABASE() AS database_name, NOW() AS server_time');
$result = $stmt->fetch();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tes Koneksi - Touring Haul 2027</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-5">
    <div class="card shadow-sm border-0">
      <div class="card-body p-4">
        <h1 class="h3 text-success">Koneksi database berhasil</h1>
        <p>PHP berhasil terhubung ke MySQL melalui PDO.</p>
        <dl class="row mb-0">
          <dt class="col-sm-4">Database</dt>
          <dd class="col-sm-8"><?= htmlspecialchars($result['database_name'], ENT_QUOTES, 'UTF-8') ?></dd>
          <dt class="col-sm-4">Waktu server</dt>
          <dd class="col-sm-8"><?= htmlspecialchars($result['server_time'], ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
      </div>
    </div>
  </main>
</body>
</html>
