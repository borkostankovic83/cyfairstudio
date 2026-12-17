<?php session_start(); require_once __DIR__ . '/navbar.php'; 

$contacts = [];
try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $stmt = $pdo->query('SELECT * FROM contacts ORDER BY created_at DESC LIMIT 20');
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE IF NOT EXISTS admins (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, email VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$admins = $pdo->query('SELECT id, username, email, created_at FROM admins ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

$currentUserId = null;
if (isset($_SESSION['admin'])) {
    $stmt = $pdo->prepare('SELECT id FROM admins WHERE username = :username');
    $stmt->execute([':username' => $_SESSION['admin']]);
    $currentUserId = $stmt->fetchColumn();
}

$currentUsername = $_SESSION['admin']; ?>

<main class="container section" style="padding:90px 0;background:var(--color-background);">
    <h1>Admin Dashboard</h1>

    <div class="admin-quick-actions">
        <a class="button button-dark" href="create_invoice.php">Create invoice <span aria-hidden="true">↗</span></a>
        <a class="button invoice-secondary-action" href="invoices.php">View invoices</a>
        <a class="button invoice-secondary-action" href="contacts.php">View contacts</a>
        <a class="button invoice-secondary-action" href="manage_pricing.php">Edit pricing</a>
        <a class="button invoice-secondary-action" href="seo.php">Manage SEO</a>
    </div>
    
    <?php if ($currentUserId !== null): ?>
    <a href="edit_profile.php?id=<?=htmlspecialchars($currentUserId)?>" style="padding:12px 18px;border:1px solid #d0d6db;background:#fff;border-radius:4px;text-decoration:none;font-size:13px;font-weight:700;color:var(--ink);display:flex;align-items:center;gap:8px;">✏️ Edit Profile</a>
    <?php endif; ?>
    
    <h2 style="font-size:clamp(18px,4vw,28px);line-height:1.2;letter-spacing:-.9px;margin-top:30px;margin-bottom:15px;">Admin Users</h2>
    
    <div style="width:100%;overflow-x:auto;">
    <table class="data-table" style="width:100%;border-collapse:collapse;background:#fff;border-radius:4px;overflow:hidden;">
        <thead>
            <tr style="background:var(--color-background);color:var(--color-text);font-size:12px;font-weight:700;">
                <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;">#</th>
                <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;">Username</th>
                <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;">Email</th>
                <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;">Created At</th>
                <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;">Actions</th>
            </tr>
        </thead>
        <tbody style="background:#fff;">
            <?php foreach ($admins as $a): ?>
            <tr style="border-bottom:1px solid #eee;font-size:13px;transition:background .2s;">
                <td style="padding:16px 12px;text-align:left;color:var(--ink);font-weight:700;background:#fff;border-bottom:1px solid #ddd;"><?=htmlspecialchars($a['id'])?></td>
                <td style="padding:16px 12px;text-align:left;font-family:var(--heading);color:var(--ink);background:#fff;font-weight:600;border-bottom:1px solid #ddd;"><?=htmlspecialchars($a['username'])?></td>
                <td style="padding:16px 12px;text-align:left;color:var(--muted);background:#fff;border-bottom:1px solid #ddd;"><?=htmlspecialchars($a['email'] ?? 'No email')?></td>
                <td style="padding:16px 12px;text-align:left;color:var(--muted);font-size:11px;background:#fff;border-bottom:1px solid #ddd;"><?=htmlspecialchars($a['created_at'])?></td>
                <td style="padding:16px 12px;text-align:left;display:flex;gap:8px;background:#fff;border-bottom:1px solid #ddd;">
                    <?php if ($a['id'] == $currentUserId): ?>
                        <span style="display:inline-block;width:36px;height:36px;border-radius:50%;background:#e8e9e3;color:var(--muted);font-size:12px;text-align:center;line-height:36px;">✏️</span>
                    <?php else: ?>
                        <a href="edit_profile.php?id=<?=htmlspecialchars($a['id'])?>" style="color:var(--color-blue);font-weight:700;font-size:12px;text-decoration:none;display:flex;align-items:center;gap:6px;">✏️ Edit</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php if (empty($admins)): ?>
    <div style="text-align:center;padding:40px;background:var(--color-background);border:1px solid var(--line);border-radius:8px;margin-top:2rem;">
        <p style="color:var(--muted);margin-bottom:1rem;font-size:13px;">No admin users found.</p>
        <a href="add_admin.php" class="button button-dark" style="font-size:13px;">➕ Add your first admin</a>
    </div>
    <?php else: ?>

    <h2 style="font-size:clamp(18px,4vw,28px);line-height:1.2;letter-spacing:-.9px;margin-top:60px;margin-bottom:15px;">Recent Contact Submissions</h2>

    <div class="contacts-section" style="margin-top:2rem;background:#EFF6FF;padding:1.5rem;border:1px solid var(--line);border-radius:8px;">
        <h3 style="margin-top:0;color:var(--ink);margin-bottom:1rem;font-size:14px;font-weight:700;letter-spacing:-.4px;">Recent Contact Form Submissions</h3>
        <?php if (empty($contacts)): ?>
            <p style="color:var(--muted);text-align:center;padding:1rem;font-size:13px;line-height:1.6;">No contact submissions yet.</p>
        <?php else: ?>
            <?php 
            $perPage = 5;
            $totalContacts = count($contacts);
            $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
            $totalPages = ceil($totalContacts / $perPage);
            $offset = ($currentPage - 1) * $perPage;
            $paginatedContacts = array_slice($contacts, $offset, $perPage);
            ?>
            <div style="width:100%;overflow-x:auto;">
                <table class="contacts-table" style="width:100%;border-collapse:collapse;min-width:700px;font-size:12px;">
                    <thead>
                        <tr style="background:#fff;color:var(--ink);font-weight:600;">
                            <th style="padding:14px 12px;text-align:left;border-bottom:1px solid #eee;min-width:80px;">Time</th>
                            <th style="padding:14px 12px;text-align:left;border-bottom:1px solid #eee;min-width:150px;">Name</th>
                            <th style="padding:14px 12px;text-align:left;border-bottom:1px solid #eee;min-width:200px;">Email</th>
                            <th style="padding:14px 12px;text-align:left;border-bottom:1px solid #eee;min-width:120px;">Status</th>
                        </tr>
                    </thead>
                    <tbody style="background:#fff;">
                        <?php foreach ($paginatedContacts as $c): ?>
                        <tr style="border-bottom:1px solid #eee;">
                            <td style="padding:12px 1rem;text-align:left;color:var(--muted);font-size:11px;min-width:80px;"><?=htmlspecialchars($c['created_at'])?></td>
                            <td style="padding:12px 1rem;text-align:left;font-family:var(--heading);color:var(--ink);font-weight:500;min-width:150px;"><?=htmlspecialchars($c['name'])?></td>
                            <td style="padding:12px 1rem;text-align:left;color:var(--muted);min-width:200px;"><?=htmlspecialchars($c['email'])?></td>
                            <td style="padding:12px 1rem;text-align:left;font-size:11px;">
                                <span class="status-icon status-new" style="display:inline-block;width:12px;height:12px;border-radius:50%;background:var(--color-blue);box-shadow:0 0 0 3px #DBEAFE;margin-right:6px;" title="Sent"></span>
                                Email sent
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="display:flex;justify-content:center;gap:10px;margin-top:2rem;padding-top:1.5rem;border-top:1px solid #ddd;">
                <?php if ($currentPage > 1): ?>
                    <a href="?page=<?=max(1, $currentPage-1)?>" style="padding:10px 20px;background:var(--color-white);border:1px solid var(--line);border-radius:6px;text-decoration:none;color:var(--color-text);font-size:13px;font-weight:700;">Previous</a>
                <?php endif; ?>
                
                <span style="padding:10px 20px;background:#e8e9e3;border-radius:4px;font-size:13px;font-weight:600;color:var(--ink);"><?=number_format($currentPage)?> / <?=max(1, $totalPages)?></span>
                
                <?php if ($currentPage < $totalPages): ?>
                    <a href="?page=<?=min($totalPages, $currentPage+1)?>" style="padding:10px 20px;background:var(--color-white);border:1px solid var(--line);border-radius:6px;text-decoration:none;color:var(--color-text);font-size:13px;font-weight:700;">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</main>

<footer style="background:var(--color-navy);color:var(--color-white);padding:40px 0;">
    <div class="container footer-inner" style="min-height:125px;display:flex;align-items:center;justify-content:space-between;gap:25px;">
        <div>
            <p style="margin:0;color:#c2cec1;font-size:13px;max-width:400px;">&copy; <?=date('Y')?> CyFair Studio. All rights reserved.</p>
        </div>
        <div style="display:flex;gap:15px;">
            <a href="../index.php" style="color:#c2cec1;font-size:12px;text-decoration:none;">Back to Site</a>
        </div>
    </div>
    <div class="footer-bottom" style="display:flex;justify-content:center;padding:20px 0;border-top:1px solid #52645c;color:#a5b4a8;font-size:9px;font-weight:700;letter-spacing:1px;">
        DESIGNED & BUILT BY CYFAIR STUDIO
    </div>
</footer>

</body></html>
