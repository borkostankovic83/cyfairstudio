<?php session_start(); require_once __DIR__ . '/navbar.php'; 

try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    
    // Pagination variables
    $page = (int)($_GET['page'] ?? 1);
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    // Get total count
    $stmt = $pdo->query("SELECT COUNT(*) FROM contacts");
    $totalRows = (int)$stmt->fetchColumn();
    $totalPages = ceil($totalRows / $limit);
    $currentPage = max(1, min($page, $totalPages));
    
    // Get paginated records using inline LIMIT/OFFSET
    $stmt = $pdo->prepare("SELECT id, name, email, LEFT(message, 120) AS message_preview, created_at FROM contacts ORDER BY created_at DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset);
    $stmt->execute();
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get latest messages for dashboard widget
    $latestMsgs = [];
    try {
        $stmt = $pdo->prepare("SELECT id, name, email, LEFT(message, 120) as message_preview FROM contacts ORDER BY created_at DESC LIMIT 5 OFFSET 0");
        $stmt->execute();
        $latestMsgs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {}
} catch (PDOException $e) {
    error_log('Contacts page database error: ' . $e->getMessage());
    die('Unable to load contact messages. Please refresh the page.');
}

$currentUsername = $_SESSION['admin'] ?? ''; 
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Messages - CyFair Studio Admin</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" href="../assets/images/favicon-admin.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?=filemtime(dirname(__DIR__) . '/assets/css/style.css')?>">
    <script src="../assets/js/script.js?v=<?=filemtime(dirname(__DIR__) . '/assets/js/script.js')?>" defer></script>
</head>
<body class="background-canvas">
<main class="container section" style="padding:90px 0;background:var(--color-background);">
    <h1>Contact Messages</h1>

    <?php if ($totalRows > 0): ?>
    <div style="display:block;position:relative;">
        <style>
            @media (min-width: 768px) {
                .contacts-container { display: block !important; overflow-x: auto !important; }
            }
            @media (max-width: 767px) {
                .contacts-container { display: grid !important; grid-template-columns: 1fr; gap: 20px !important; padding: 0 12px !important; overflow-x: auto !important;}
            }
            .desktop-table, .mobile-cards { display: none !important; }
            @media (min-width: 768px) {
                .desktop-table { display: block !important; }
                .mobile-cards { display: none !important; }
            }
            @media (max-width: 767px) {
                .desktop-table { display: none !important; }
                .mobile-cards { display: grid !important; grid-template-columns: 1fr; gap: 20px !important; padding: 0 12px !important;}
            }
        </style>
        
        <!-- Desktop Table -->
        <div class="desktop-table" style="display:none;">
            <table class="data-table" style="width:100%;border-collapse:collapse;background:#fff;border-radius:4px;overflow:hidden;font-size:13px;">
                <thead>
                    <tr style="background:#f8fafc;color:var(--muted);font-size:11px;letter-spacing:0.5px;text-transform:uppercase;">
                        <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;font-weight:700;">#</th>
                        <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;font-weight:700;">Name</th>
                        <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;font-weight:700;">Email</th>
                        <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;font-weight:700;">Message Preview</th>
                        <th style="padding:16px 12px;text-align:left;border-bottom:1px solid #ddd;font-weight:700;">Created At</th>
                    </tr>
                </thead>
                <tbody style="background:#fff;">
                    <?php foreach ($contacts as $c): ?>
                    <tr style="border-bottom:1px solid #eee;background:#fff;transition:background .2s;">
                        <td style="padding:16px 12px;text-align:left;color:var(--muted);font-weight:700;background:#fff;border-bottom:1px solid #ddd;font-size:12px;"><?=htmlspecialchars($c['id'] ?? '—')?></td>
                        <td style="padding:16px 12px;text-align:left;font-family:var(--heading);color:var(--ink);background:#fff;font-weight:600;border-bottom:1px solid #ddd;"><?=htmlspecialchars($c['name'] ?? '—')?></td>
                        <td style="padding:16px 12px;text-align:left;color:var(--muted);background:#fff;border-bottom:1px solid #ddd;"><?=htmlspecialchars($c['email'] ?? '—')?></td>
                        <td style="padding:16px 12px;text-align:left;color:var(--ink);font-size:12px;background:#fff;border-bottom:1px solid #ddd;word-wrap:break-word;max-width:40%;"><?=htmlspecialchars($c['message_preview'] ?? '—')?></td>
                        <td style="padding:16px 12px;text-align:left;color:var(--muted);font-size:11px;background:#fff;border-bottom:1px solid #ddd;"><?=htmlspecialchars($c['created_at'])?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Mobile Cards -->
        <div class="mobile-cards" style="display:grid;grid-template-columns:1fr;gap:20px;width:100%;padding:0 12px;">
            <?php foreach ($contacts as $c): ?>
                <div style="background:#fff;border-radius:8px;padding:16px;box-shadow:0 1px 3px rgba(0,0,0,.1);position:relative;overflow:hidden;word-wrap:break-word;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;border-bottom:1px solid #eee;padding-bottom:8px;">
                    <div style="flex:1">
                        <span style="background:#f0f4ff;color:var(--color-blue);font-size:10px;font-weight:700;padding:3px 6px;border-radius:999px;display:inline-block;margin-bottom:6px;">New</span>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <h3 style="margin:0;font-size:15px;line-height:1.25;color:var(--ink);font-family:var(--heading);"><?=htmlspecialchars($c['name'] ?? 'Unknown')?></h3>
                            <span style="color:var(--muted);font-size:11px;white-space:nowrap;" title="<?=htmlspecialchars($c['created_at'])?>">Just now</span>
                        </div>
                        <p style="margin:4px 0 0;color:var(--muted);font-size:12px;display:flex;align-items:center;gap:6px;">
                            <span style="display:inline-block;width:14px;height:14px;border-radius:50%;background:#e1e7eb;font-size:9px;line-height:12px;text-align:center;color:var(--muted);">📧</span>
                            <?=htmlspecialchars($c['email'])?>
                        </p>
                    </div>
                </div>
                <div style="font-size:12px;line-height:1.5;max-height:60px;overflow:hidden;position:relative;">
                    <p style="margin:0;color:var(--ink);white-space:pre-wrap;"><?=htmlspecialchars($c['message_preview'])?></p>
                    <?php if (strlen($c['message_preview']) > 120): ?>
                        <span style="color:var(--muted);font-size:11px;font-style:italic;display:block;margin-top:6px;">... and more</span>
                    <?php endif; ?>
                </div>
                <?php if (strlen($c['message_preview']) > 120 && strlen($c['message']) > 120): ?>
                    <div style="margin-top:10px;padding-top:10px;border-top:1px solid #eee;font-size:11px;color:#888;cursor:pointer;">
                        <a href="#" style="color:var(--color-blue);text-decoration:none;font-size:11px;">View full message &rarr;</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Pagination -->
    <div style="display:flex;justify-content:center;align-items:center;gap:10px;padding-top:24px;margin-top:30px;border-top:1px solid var(--line);">
        <span style="font-size:13px;color:var(--muted);">Page <?=htmlspecialchars($currentPage)?> of <?=htmlspecialchars($totalPages)?></span>
        <?php if ($totalPages > 1): ?>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?=htmlspecialchars($i)?>" 
                   style="display:inline-flex;padding:8px 14px;border-radius:6px;text-decoration:none;font-size:13px;background:#f8fafc;color:var(--ink);border:1px solid #ddd;"
                   class="<?=($i == $currentPage) ? 'text-link' : ''?>">
                    <?=htmlspecialchars($i)?>
                </a>
            <?php endfor; ?>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <p style="padding:40px;background:#fff;border:1px solid #eee;border-radius:8px;text-align:center;color:var(--muted);font-size:13px;">No contact messages yet.</p>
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
