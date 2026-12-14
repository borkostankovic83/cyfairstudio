<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'navbar.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'invoices.php';

$pdo = invoicePdo();
ensureInvoiceTables($pdo);
$invoices = $pdo->query(
    'SELECT i.*, COALESCE(SUM(ii.quantity * ii.unit_price), 0) AS subtotal
     FROM invoices i
     LEFT JOIN invoice_items ii ON ii.invoice_id = i.id
     GROUP BY i.id
     ORDER BY i.issue_date DESC, i.id DESC'
)->fetchAll();

function invoiceStatusClass(string $status): string
{
    return strtolower($status) === 'paid' ? 'invoice-status-paid' : 'invoice-status-draft';
}
?>
<main class="container section invoice-page">
    <div class="invoice-toolbar">
        <div>
            <p class="section-label">BILLING</p>
            <h1>Invoices</h1>
            <p class="admin-pricing-intro">Create, review, and print invoices for your projects.</p>
        </div>
        <a class="button button-dark" href="create_invoice.php">Create invoice <span aria-hidden="true">+</span></a>
    </div>

    <?php if ($invoices === []): ?>
        <div class="invoice-empty">
            <span aria-hidden="true">$</span>
            <h2>No invoices yet</h2>
            <p>Create your first invoice and it will appear here.</p>
            <a class="button button-dark" href="create_invoice.php">Create invoice</a>
        </div>
    <?php else: ?>
        <div class="invoice-table-wrap">
            <table class="invoice-table">
                <thead>
                    <tr><th>Invoice</th><th>Client</th><th>Issued</th><th>Due</th><th>Status</th><th class="align-right">Total</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $invoice):
                        $totals = invoiceTotals([
                            ['quantity' => 1, 'unit_price' => (float) $invoice['subtotal']],
                        ], (float) $invoice['tax_rate']);
                    ?>
                        <tr>
                            <td><strong><?=htmlspecialchars($invoice['invoice_number'], ENT_QUOTES, 'UTF-8')?></strong></td>
                            <td><?=htmlspecialchars($invoice['client_name'], ENT_QUOTES, 'UTF-8')?></td>
                            <td><?=htmlspecialchars(date('M j, Y', strtotime($invoice['issue_date'])), ENT_QUOTES, 'UTF-8')?></td>
                            <td><?=htmlspecialchars(date('M j, Y', strtotime($invoice['due_date'])), ENT_QUOTES, 'UTF-8')?></td>
                            <td><span class="invoice-status <?=invoiceStatusClass((string) $invoice['status'])?>"><?=htmlspecialchars($invoice['status'], ENT_QUOTES, 'UTF-8')?></span></td>
                            <td class="align-right"><strong><?=formatMoney($totals['total'])?></strong></td>
                            <td class="align-right"><a href="view_invoice.php?id=<?=urlencode((string) $invoice['id'])?>">View ↗</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
