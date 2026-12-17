<?php
session_start();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');

$configPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cyfairstudio_config.php';
require_once $configPath;

$errors = [];
$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        email VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = $pdo->prepare('SELECT username, password_hash FROM admins WHERE username = :username');
    $stmt->execute([':username' => $username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $admin['username'];
        header('Location: dashboard.php');
        exit;
    }

    $errors[] = 'Invalid username or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login - CyFair Studio</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" href="../assets/images/favicon-admin.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?=filemtime(dirname(__DIR__) . '/assets/css/style.css')?>">
</head>
<body style="min-height:100vh;display:grid;place-items:center;padding:20px;background:var(--color-background);">
<main style="width:min(420px,100%);padding:38px;background:#fff;border-radius:14px;box-shadow:0 20px 55px rgba(38,59,54,.16);">
    <img src="../assets/images/cyfairstudio-logo-web.png" alt="CyFair Web Studio logo" width="900" height="300" style="display:block;width:100%;max-width:190px;height:auto;margin:-12px auto 16px;">
    <h1 style="margin:8px 0 28px;font-size:35px;letter-spacing:-1.5px;">Admin login</h1>
    <?php foreach ($errors as $error): ?>
        <p style="padding:12px;background:#fff0ec;color:#a8442d;border-radius:6px;"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
    <?php endforeach; ?>
    <form method="post">
        <label for="username">Username</label>
        <input id="username" name="username" required autofocus style="width:100%;padding:13px;margin:7px 0 18px;border:1px solid #d7dbd4;border-radius:5px;">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required style="width:100%;padding:13px;margin:7px 0 24px;border:1px solid #d7dbd4;border-radius:5px;">
        <button class="button button-dark" type="submit" style="width:100%;">Log in</button>
    </form>
    <p style="margin:24px 0 0;text-align:center;"><a class="text-link" href="../index.php">Back to website</a></p>
</main>
</body>
</html>
