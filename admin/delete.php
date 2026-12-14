<?php
require_once __DIR__ . '/navbar.php';

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$current = $pdo->prepare('SELECT id FROM admins WHERE username = :username');
$current->execute([':username' => $_SESSION['admin']]);
$currentId = (int) $current->fetchColumn();

$admins = $pdo->query('SELECT id, username, email FROM admins ORDER BY username')->fetchAll(PDO::FETCH_ASSOC);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        $error = 'Select an admin to delete.';
    } elseif ($id === $currentId) {
        $error = 'You cannot delete your active account.';
    } else {
        $delete = $pdo->prepare('DELETE FROM admins WHERE id = :id');
        $delete->execute([':id' => $id]);
        header('Location: dashboard.php');
        exit;
    }
}
?>
<main class="container section" style="max-width:620px;">
    <p class="section-label">ADMIN MANAGEMENT</p>
    <h1 style="font-size:44px;letter-spacing:-2px;">Delete admin</h1>
    <?php if ($error !== ''): ?>
        <p style="padding:12px;background:#fff0ec;color:#a8442d;border-radius:6px;"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
    <?php endif; ?>
    <form method="post" onsubmit="return confirm('Delete this admin account?');" style="padding:30px;background:#fff;border:1px solid var(--line);border-radius:8px;">
        <?php foreach ($admins as $admin): ?>
            <label style="display:block;padding:14px;margin-bottom:10px;border:1px solid var(--line);border-radius:6px;">
                <input type="radio" name="id" value="<?=$admin['id']?>" <?=($admin['id'] == $currentId ? 'disabled' : '')?>>
                <?=htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8')?>
                <?php if ($admin['id'] == $currentId): ?><small> (current account)</small><?php endif; ?>
            </label>
        <?php endforeach; ?>
        <button class="button button-dark" type="submit">Delete selected admin</button>
    </form>
</main>
</body>
</html>
