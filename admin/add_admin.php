<?php
require_once __DIR__ . '/navbar.php';

$errors = [];
$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $errors[] = 'Username and password are required.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $check = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE username = :username');
        $check->execute([':username' => $username]);
        if ($check->fetchColumn()) {
            $errors[] = 'That username already exists.';
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO admins (username, password_hash, email) VALUES (:username, :password, :email)'
            );
            $insert->execute([
                ':username' => $username,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':email' => $email !== '' ? $email : null,
            ]);
            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<main class="container section" style="max-width:620px;">
    <p class="section-label">ADMIN MANAGEMENT</p>
    <h1 style="font-size:44px;letter-spacing:-2px;">Add admin</h1>
    <?php foreach ($errors as $error): ?>
        <p style="padding:12px;background:#fff0ec;color:#a8442d;border-radius:6px;"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
    <?php endforeach; ?>
    <form method="post" style="padding:30px;background:#fff;border:1px solid var(--line);border-radius:8px;">
        <label for="username">Username</label>
        <input id="username" name="username" required maxlength="100" style="width:100%;padding:12px;margin:7px 0 18px;border:1px solid #d7dbd4;border-radius:5px;">
        <label for="email">Email (optional)</label>
        <input id="email" name="email" type="email" maxlength="255" style="width:100%;padding:12px;margin:7px 0 18px;border:1px solid #d7dbd4;border-radius:5px;">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required minlength="8" style="width:100%;padding:12px;margin:7px 0 24px;border:1px solid #d7dbd4;border-radius:5px;">
        <button class="button button-dark" type="submit">Create admin</button>
    </form>
</main>
</body>
</html>
