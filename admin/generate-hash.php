<?php
declare(strict_types=1);

$hash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';

    if (is_string($password) && strlen($password) >= 12) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Generate Password Hash</title>
</head>
<body>

    <h2>Generate Password Admin</h2>

    <form method="POST">
        <label>Password baru (minimal 12 karakter):</label>
        <br><br>

        <input
            type="password"
            name="password"
            minlength="12"
            required
        >

        <button type="submit">Buat Hash</button>
    </form>

    <?php if ($hash !== ''): ?>
        <h3>Password Hash:</h3>
        <textarea rows="4" cols="70" readonly><?= htmlspecialchars($hash, ENT_QUOTES, 'UTF-8') ?></textarea>
    <?php endif; ?>

</body>
</html>
