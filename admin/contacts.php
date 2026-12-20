<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'navbar.php';

$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$readColumn = $pdo->prepare(
    'SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
);
$readColumn->execute([':table' => 'contacts', ':column' => 'read_at']);
if ((int) $readColumn->fetchColumn() === 0) {
    $pdo->exec('ALTER TABLE contacts ADD COLUMN read_at DATETIME NULL AFTER message');
}

if (!isset($_SESSION['contacts_csrf'])) {
    $_SESSION['contacts_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = (string) $_SESSION['contacts_csrf'];
$notice = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (!hash_equals($csrfToken, $token)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (!$id) {
        $error = 'Select a valid contact message.';
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $delete = $pdo->prepare('DELETE FROM contacts WHERE id = :id');
        $delete->execute([':id' => $id]);
        $_SESSION['contacts_notice'] = 'The contact message was deleted.';
        header('Location: contacts.php');
        exit;
    }
}

if (isset($_SESSION['contacts_notice'])) {
    $notice = (string) $_SESSION['contacts_notice'];
    unset($_SESSION['contacts_notice']);
}

$viewId = filter_input(INPUT_GET, 'view', FILTER_VALIDATE_INT);
$selected = null;
if ($viewId) {
    $statement = $pdo->prepare('SELECT id, name, email, message, created_at, read_at FROM contacts WHERE id = :id');
    $statement->execute([':id' => $viewId]);
    $selected = $statement->fetch() ?: null;

    if ($selected && $selected['read_at'] === null) {
        $markRead = $pdo->prepare('UPDATE contacts SET read_at = NOW() WHERE id = :id');
        $markRead->execute([':id' => $viewId]);
        $selected['read_at'] = date('Y-m-d H:i:s');
    }
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$totalRows = (int) $pdo->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $limit));
$currentPage = min($page, $totalPages);
$offset = ($currentPage - 1) * $limit;

$statement = $pdo->query(
    'SELECT id, name, email, message, created_at, read_at
     FROM contacts
     ORDER BY created_at DESC
     LIMIT ' . $limit . ' OFFSET ' . $offset
);
$contacts = $statement->fetchAll();
?>
<main class="container section" style="padding:70px 0;background:var(--color-background);">
    <div style="display:flex;align-items:end;justify-content:space-between;gap:20px;margin-bottom:25px;">
        <div>
            <p class="section-label">ADMIN INBOX</p>
            <h1 style="margin-bottom:8px;">Contact Messages</h1>
            <p style="margin:0;color:var(--muted);">View full inquiries, reply by email, or delete messages.</p>
        </div>
        <span style="padding:8px 12px;border-radius:999px;background:#DBEAFE;color:#1D4ED8;font-size:12px;font-weight:700;white-space:nowrap;"><?=$totalRows?> total</span>
    </div>

    <?php if ($notice !== ''): ?>
        <p style="margin:0 0 20px;padding:13px 16px;border-radius:6px;background:#ecfdf5;color:#166534;"><?=htmlspecialchars($notice, ENT_QUOTES, 'UTF-8')?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p style="margin:0 0 20px;padding:13px 16px;border-radius:6px;background:#fff0ec;color:#a8442d;"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
    <?php endif; ?>

    <?php if ($selected): ?>
        <section style="margin-bottom:24px;padding:24px;border:1px solid #bfdbfe;border-radius:10px;background:#fff;box-shadow:0 10px 30px rgba(10,31,68,.06);">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:20px;">
                <div>
                    <span style="display:inline-block;padding:4px 8px;border-radius:999px;background:#f1f5f9;color:#64748b;font-size:10px;font-weight:800;text-transform:uppercase;">Read</span>
                    <h2 style="margin:10px 0 4px;font-size:22px;"><?=htmlspecialchars($selected['name'], ENT_QUOTES, 'UTF-8')?></h2>
                    <a href="mailto:<?=rawurlencode($selected['email'])?>" style="color:var(--color-blue);font-size:13px;overflow-wrap:anywhere;"><?=htmlspecialchars($selected['email'], ENT_QUOTES, 'UTF-8')?></a>
                </div>
                <time datetime="<?=htmlspecialchars($selected['created_at'], ENT_QUOTES, 'UTF-8')?>" style="color:var(--muted);font-size:12px;white-space:nowrap;"><?=date('M j, Y \a\t g:i A', strtotime($selected['created_at']))?></time>
            </div>
            <div style="margin:22px 0;padding:20px;border-left:4px solid var(--color-blue);border-radius:6px;background:#f8fafc;color:var(--ink);font-size:14px;line-height:1.7;white-space:pre-wrap;overflow-wrap:anywhere;"><?=htmlspecialchars($selected['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?></div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
                <a class="button button-dark" href="mailto:<?=rawurlencode($selected['email'])?>?subject=<?=rawurlencode('Re: Your CyFair Studio inquiry')?>">Reply</a>
                <a class="button invoice-secondary-action" href="contacts.php?page=<?=$currentPage?>">Close</a>
                <form method="post" class="contact-delete-form">
                    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8')?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?=$selected['id']?>">
                    <button type="submit" style="padding:12px 18px;border:1px solid #fecaca;border-radius:5px;background:#fff;color:#b91c1c;cursor:pointer;font:inherit;font-weight:700;">Delete</button>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($totalRows === 0): ?>
        <div style="padding:45px;background:#fff;border:1px solid var(--line);border-radius:8px;text-align:center;">
            <h2 style="font-size:24px;">No contact messages yet</h2>
            <p style="margin:0;color:var(--muted);">New website inquiries will appear here.</p>
        </div>
    <?php else: ?>
        <div class="contacts-desktop-table" style="overflow-x:auto;border:1px solid var(--line);border-radius:9px;background:#fff;box-shadow:0 8px 24px rgba(10,31,68,.05);">
            <table style="width:100%;min-width:900px;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="background:#f8fafc;color:var(--muted);font-size:10px;letter-spacing:.5px;text-transform:uppercase;">
                        <th style="padding:14px 12px;border-bottom:1px solid var(--line);text-align:left;">Status</th>
                        <th style="padding:14px 12px;border-bottom:1px solid var(--line);text-align:left;">Name</th>
                        <th style="padding:14px 12px;border-bottom:1px solid var(--line);text-align:left;">Email</th>
                        <th style="padding:14px 12px;border-bottom:1px solid var(--line);text-align:left;">Message</th>
                        <th style="padding:14px 12px;border-bottom:1px solid var(--line);text-align:left;">Received</th>
                        <th style="padding:14px 12px;border-bottom:1px solid var(--line);text-align:left;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contacts as $contact):
                        $unread = $contact['read_at'] === null;
                        $preview = strlen($contact['message']) > 140
                            ? substr($contact['message'], 0, 140) . '…'
                            : $contact['message'];
                    ?>
                        <tr style="background:<?=$viewId === (int) $contact['id'] ? '#eff6ff' : '#fff'?>;">
                            <td style="padding:16px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">
                                <span style="display:inline-block;padding:4px 8px;border-radius:999px;background:<?=$unread ? '#DBEAFE' : '#f1f5f9'?>;color:<?=$unread ? '#1D4ED8' : '#64748b'?>;font-size:10px;font-weight:800;text-transform:uppercase;"><?=$unread ? 'New' : 'Read'?></span>
                            </td>
                            <td style="padding:16px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;font-weight:700;"><?=htmlspecialchars($contact['name'], ENT_QUOTES, 'UTF-8')?></td>
                            <td style="padding:16px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">
                                <a href="mailto:<?=rawurlencode($contact['email'])?>" style="color:var(--color-blue);overflow-wrap:anywhere;"><?=htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8')?></a>
                            </td>
                            <td style="max-width:360px;padding:16px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;color:var(--muted);line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere;"><?=htmlspecialchars($preview, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?></td>
                            <td style="padding:16px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;color:var(--muted);font-size:11px;white-space:nowrap;"><?=date('M j, Y g:i A', strtotime($contact['created_at']))?></td>
                            <td style="padding:16px 12px;border-bottom:1px solid #e5e7eb;vertical-align:top;">
                                <div style="display:flex;flex-wrap:wrap;gap:7px;min-width:170px;">
                                    <a href="contacts.php?view=<?=$contact['id']?>&amp;page=<?=$currentPage?>" style="padding:7px 9px;border:1px solid var(--line);border-radius:5px;background:#fff;color:var(--ink);font-size:11px;font-weight:700;text-decoration:none;">View</a>
                                    <a href="mailto:<?=rawurlencode($contact['email'])?>?subject=<?=rawurlencode('Re: Your CyFair Studio inquiry')?>" style="padding:7px 9px;border:1px solid #bfdbfe;border-radius:5px;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:700;text-decoration:none;">Reply</a>
                                    <form method="post" class="contact-delete-form">
                                        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8')?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?=$contact['id']?>">
                                        <button type="submit" style="padding:7px 9px;border:1px solid #fecaca;border-radius:5px;background:#fff;color:#b91c1c;cursor:pointer;font:inherit;font-size:11px;font-weight:700;">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="contacts-mobile-cards" style="display:grid;gap:16px;">
            <?php foreach ($contacts as $contact):
                $unread = $contact['read_at'] === null;
                $preview = strlen($contact['message']) > 220
                    ? substr($contact['message'], 0, 220) . '…'
                    : $contact['message'];
            ?>
                <article style="padding:20px;border:1px solid var(--line);border-left:4px solid <?=$unread ? 'var(--color-blue)' : '#e2e8f0'?>;border-radius:9px;background:#fff;box-shadow:0 8px 24px rgba(10,31,68,.05);">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:18px;">
                        <div style="min-width:0;">
                            <span style="display:inline-block;padding:4px 8px;border-radius:999px;background:<?=$unread ? '#DBEAFE' : '#f1f5f9'?>;color:<?=$unread ? '#1D4ED8' : '#64748b'?>;font-size:10px;font-weight:800;text-transform:uppercase;"><?=$unread ? 'New' : 'Read'?></span>
                            <h2 style="margin:9px 0 3px;font-size:19px;"><?=htmlspecialchars($contact['name'], ENT_QUOTES, 'UTF-8')?></h2>
                            <a href="mailto:<?=rawurlencode($contact['email'])?>" style="color:var(--color-blue);font-size:12px;overflow-wrap:anywhere;"><?=htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8')?></a>
                        </div>
                        <time datetime="<?=htmlspecialchars($contact['created_at'], ENT_QUOTES, 'UTF-8')?>" style="color:var(--muted);font-size:11px;white-space:nowrap;"><?=date('M j, Y', strtotime($contact['created_at']))?></time>
                    </div>
                    <p style="margin:17px 0;color:var(--ink);font-size:13px;line-height:1.65;white-space:pre-wrap;overflow-wrap:anywhere;"><?=htmlspecialchars($preview, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?></p>
                    <div class="contact-mobile-actions" style="display:flex;align-items:stretch;gap:8px;padding-top:14px;border-top:1px solid var(--line);">
                        <a href="contacts.php?view=<?=$contact['id']?>&amp;page=<?=$currentPage?>" style="padding:10px 8px;border:1px solid var(--line);border-radius:5px;background:#fff;color:var(--ink);font-size:12px;font-weight:700;text-align:center;text-decoration:none;">View</a>
                        <a href="mailto:<?=rawurlencode($contact['email'])?>?subject=<?=rawurlencode('Re: Your CyFair Studio inquiry')?>" style="padding:10px 8px;border:1px solid #bfdbfe;border-radius:5px;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:700;text-align:center;text-decoration:none;">Reply</a>
                        <form method="post" class="contact-delete-form">
                            <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8')?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?=$contact['id']?>">
                            <button type="submit" style="padding:10px 8px;border:1px solid #fecaca;border-radius:5px;background:#fff;color:#b91c1c;cursor:pointer;font:inherit;font-size:12px;font-weight:700;">Delete</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav style="display:flex;align-items:center;justify-content:center;gap:16px;margin-top:26px;" aria-label="Contact message pages">
                <?php if ($currentPage > 1): ?><a href="?page=<?=$currentPage - 1?>" style="color:var(--color-blue);font-weight:700;">Previous</a><?php endif; ?>
                <span style="color:var(--muted);font-size:13px;">Page <?=$currentPage?> of <?=$totalPages?></span>
                <?php if ($currentPage < $totalPages): ?><a href="?page=<?=$currentPage + 1?>" style="color:var(--color-blue);font-weight:700;">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</main>

<div class="contact-delete-modal" id="contact-delete-modal" role="dialog" aria-modal="true" aria-labelledby="contact-delete-title" hidden>
    <div class="contact-delete-backdrop" data-delete-cancel></div>
    <div class="contact-delete-dialog">
        <span class="contact-delete-icon" aria-hidden="true">!</span>
        <h2 id="contact-delete-title">Delete this message?</h2>
        <p id="contact-delete-description">This contact message will be permanently removed. This action cannot be undone.</p>
        <div class="contact-delete-actions">
            <button type="button" class="contact-delete-cancel" data-delete-cancel>Keep message</button>
            <button type="button" class="contact-delete-confirm" id="contact-delete-confirm">Delete message</button>
        </div>
    </div>
</div>

<style>
.contacts-mobile-cards { display: none !important; }
.contact-delete-modal[hidden] { display: none; }
.contact-delete-modal { position: fixed; inset: 0; z-index: 1000; display: grid; place-items: center; padding: 20px; }
.contact-delete-backdrop { position: absolute; inset: 0; background: rgba(10,31,68,.62); backdrop-filter: blur(3px); }
.contact-delete-dialog { position: relative; width: min(430px, 100%); padding: 30px; border: 1px solid var(--line); border-radius: 14px; background: #fff; box-shadow: 0 24px 70px rgba(10,31,68,.3); text-align: center; animation: contact-dialog-in .18s ease-out; }
.contact-delete-icon { display: grid; place-items: center; width: 54px; height: 54px; margin: 0 auto 16px; border-radius: 50%; background: #fef2f2; color: #dc2626; font-family: var(--heading); font-size: 28px; font-weight: 800; }
.contact-delete-dialog h2 { margin: 0 0 10px; font-size: 25px; letter-spacing: -.7px; }
.contact-delete-dialog p { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.6; }
.contact-delete-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 24px; }
.contact-delete-actions button { padding: 11px 14px; border-radius: 6px; cursor: pointer; font: inherit; font-size: 13px; font-weight: 700; }
.contact-delete-cancel { border: 1px solid var(--line); background: #fff; color: var(--ink); }
.contact-delete-confirm { border: 1px solid #dc2626; background: #dc2626; color: #fff; }
.contact-delete-confirm:hover { background: #b91c1c; }
@keyframes contact-dialog-in {
    from { opacity: 0; transform: translateY(10px) scale(.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
@media (max-width: 767px) {
    .contacts-desktop-table { display: none !important; }
    .contacts-mobile-cards { display: grid !important; }
    .contact-mobile-actions > a, .contact-mobile-actions > form { display: block; flex: 1 1 0; min-width: 0; }
    .contact-mobile-actions > form > button { width: 100%; height: 100%; }
}
@media (max-width: 560px) {
    main > div:first-child { align-items: flex-start !important; flex-direction: column; }
    article > div:first-child, section > div:first-child { flex-direction: column; }
    .contact-delete-actions { grid-template-columns: 1fr; }
}
@media (max-width: 340px) {
    .contact-mobile-actions { flex-wrap: wrap; }
    .contact-mobile-actions > a, .contact-mobile-actions > form { flex-basis: calc(50% - 4px); }
    .contact-mobile-actions > form { flex-basis: 100%; }
}
</style>
<script>
(() => {
    const modal = document.getElementById('contact-delete-modal');
    const confirmButton = document.getElementById('contact-delete-confirm');
    let pendingForm = null;
    let previousFocus = null;

    const closeModal = () => {
        modal.hidden = true;
        pendingForm = null;
        document.body.style.overflow = '';
        if (previousFocus) {
            previousFocus.focus();
        }
    };

    document.querySelectorAll('.contact-delete-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            pendingForm = form;
            previousFocus = form.querySelector('button[type="submit"]');
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            confirmButton.focus();
        });
    });

    modal.querySelectorAll('[data-delete-cancel]').forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    confirmButton.addEventListener('click', () => {
        if (pendingForm) {
            pendingForm.submit();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });
})();
</script>
</body>
</html>
