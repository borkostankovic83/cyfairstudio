<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'navbar.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'invoices.php';

$pdo = invoicePdo();
ensureInvoiceTables($pdo);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Invalid invoice ID.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $allowedStatus = ['Draft', 'Sent', 'Paid'];
    $status = (string) ($_POST['status'] ?? '');
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!isset($_SESSION['invoice_status_csrf']) || !hash_equals($_SESSION['invoice_status_csrf'], $token)) {
        http_response_code(400);
        exit('Your session expired.');
    }
    if (in_array($status, $allowedStatus, true)) {
        $update = $pdo->prepare('UPDATE invoices SET status = :status WHERE id = :id');
        $update->execute([':status' => $status, ':id' => $id]);
    }
    header('Location: view_invoice.php?id=' . $id);
    exit;
}

$statement = $pdo->prepare('SELECT * FROM invoices WHERE id = :id');
$statement->execute([':id' => $id]);
$invoice = $statement->fetch();
if (!$invoice) {
    http_response_code(404);
    exit('Invoice not found.');
}
$itemStatement = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY sort_order, id');
$itemStatement->execute([':id' => $id]);
$items = $itemStatement->fetchAll();
$totals = invoiceTotals($items, (float) $invoice['tax_rate']);
$_SESSION['invoice_status_csrf'] = bin2hex(random_bytes(32));
?>
<main class="container section invoice-page">
    <div class="invoice-toolbar no-print">
        <a class="text-link" href="invoices.php">← All invoices</a>
        <div class="invoice-actions">
            <form method="post" class="invoice-status-form">
                <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['invoice_status_csrf'], ENT_QUOTES, 'UTF-8')?>">
                <select name="status" aria-label="Invoice status">
                    <?php foreach (['Draft', 'Sent', 'Paid'] as $status): ?>
                        <option value="<?=$status?>" <?=($invoice['status'] === $status ? 'selected' : '')?>><?=$status?></option>
                    <?php endforeach; ?>
                </select>
                <button class="button" type="submit">Update status</button>
            </form>
            <button class="button button-dark" type="button" onclick="window.print()">Print / Save PDF</button>
        </div>
    </div>

    <article class="invoice-document">
        <header class="invoice-document-header">
            <img src="../assets/images/cyfairstudio-logo-web.png" alt="CyFair Web Studio logo" width="900" height="300">
            <div><p>INVOICE</p><strong><?=htmlspecialchars($invoice['invoice_number'], ENT_QUOTES, 'UTF-8')?></strong></div>
        </header>

        <div class="invoice-meta">
            <div><span>Bill to</span><strong><?=htmlspecialchars($invoice['client_name'], ENT_QUOTES, 'UTF-8')?></strong>
                <?php if ($invoice['client_email']): ?><p><?=htmlspecialchars($invoice['client_email'], ENT_QUOTES, 'UTF-8')?></p><?php endif; ?>
                <?php if ($invoice['client_address']): ?><p><?=nl2br(htmlspecialchars($invoice['client_address'], ENT_QUOTES, 'UTF-8'))?></p><?php endif; ?>
            </div>
            <div><span>Issued</span><p><?=date('F j, Y', strtotime($invoice['issue_date']))?></p><span>Due</span><p><?=date('F j, Y', strtotime($invoice['due_date']))?></p><span>Status</span><p><?=htmlspecialchars($invoice['status'], ENT_QUOTES, 'UTF-8')?></p></div>
        </div>

        <table class="invoice-document-table">
            <thead><tr><th>Description</th><th>Qty</th><th>Rate</th><th class="align-right">Amount</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?=htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8')?></td>
                        <td><?=number_format((float) $item['quantity'], 2)?></td>
                        <td><?=formatMoney((float) $item['unit_price'])?></td>
                        <td class="align-right"><?=formatMoney((float) $item['quantity'] * (float) $item['unit_price'])?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="invoice-document-totals">
            <div><span>Subtotal</span><strong><?=formatMoney($totals['subtotal'])?></strong></div>
            <div><span>Tax (<?=number_format((float) $invoice['tax_rate'], 2)?>%)</span><strong><?=formatMoney($totals['tax'])?></strong></div>
            <div class="invoice-grand-total"><span>Total</span><strong><?=formatMoney($totals['total'])?></strong></div>
        </div>

        <?php if ($invoice['notes']): ?>
            <div class="invoice-notes"><span>Notes</span><p><?=nl2br(htmlspecialchars($invoice['notes'], ENT_QUOTES, 'UTF-8'))?></p></div>
        <?php endif; ?>
        <footer class="invoice-document-footer">
            <p><strong>CyFair Web Studio</strong><br>Thank you for your business.</p>
        </footer>
    </article>
</main>
</body>
</html>
