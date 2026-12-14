<?php
require_once __DIR__ . '/navbar.php';

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$errors = [];

if (!$id) {
    http_response_code(400);
    exit('Invalid admin ID.');
}

$stmt = $pdo->prepare('SELECT id, username, email FROM admins WHERE id = :id');
$stmt->execute([':id' => $id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) {
    http_response_code(404);
    exit('Admin not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $errors[] = 'New password must contain at least 8 characters.';
    } else {
        if ($password !== '') {
            $update = $pdo->prepare(
                'UPDATE admins SET username = :username, email = :email, password_hash = :password WHERE id = :id'
            );
            $update->execute([
                ':username' => $username,
                ':email' => $email !== '' ? $email : null,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':id' => $id,
            ]);
        } else {
            $update = $pdo->prepare('UPDATE admins SET username = :username, email = :email WHERE id = :id');
            $update->execute([
                ':username' => $username,
                ':email' => $email !== '' ? $email : null,
                ':id' => $id,
            ]);
        }
        if ($profile['username'] === $_SESSION['admin']) {
            $_SESSION['admin'] = $username;
        }
        header('Location: dashboard.php');
        exit;
    }
}
?>
<main class="container section" style="max-width:620px;">
    <p class="section-label">ADMIN MANAGEMENT</p>
    <h1 style="font-size:44px;letter-spacing:-2px;">Edit profile</h1>
    <?php foreach ($errors as $error): ?>
        <p style="padding:12px;background:#fff0ec;color:#a8442d;border-radius:6px;"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
    <?php endforeach; ?>
    <form method="post" style="padding:30px;background:#fff;border:1px solid var(--line);border-radius:8px;">
        <label for="username">Username</label>
        <input id="username" name="username" required maxlength="100" value="<?=htmlspecialchars($profile['username'], ENT_QUOTES, 'UTF-8')?>" style="width:100%;padding:12px;margin:7px 0 18px;border:1px solid #d7dbd4;border-radius:5px;">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="255" value="<?=htmlspecialchars($profile['email'] ?? '', ENT_QUOTES, 'UTF-8')?>" style="width:100%;padding:12px;margin:7px 0 18px;border:1px solid #d7dbd4;border-radius:5px;">
        <label for="password">New password (leave blank to keep current)</label>
        <input id="password" name="password" type="password" minlength="8" style="width:100%;padding:12px;margin:7px 0 24px;border:1px solid #d7dbd4;border-radius:5px;">
        <button class="button button-dark" type="submit">Save profile</button>
    </form>
</main>
</body>
</html>
