<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'navbar.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'invoices.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'pricing_store.php';

$pdo = invoicePdo();
ensureInvoiceTables($pdo);
$pricing = loadPricing();
$errors = [];

if (!isset($_SESSION['invoice_csrf'])) {
    $_SESSION['invoice_csrf'] = bin2hex(random_bytes(32));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $clientName = trim((string) ($_POST['client_name'] ?? ''));
    $clientEmail = trim((string) ($_POST['client_email'] ?? ''));
    $clientAddress = trim((string) ($_POST['client_address'] ?? ''));
    $issueDate = trim((string) ($_POST['issue_date'] ?? ''));
    $dueDate = trim((string) ($_POST['due_date'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));
    $taxRate = filter_var($_POST['tax_rate'] ?? '0', FILTER_VALIDATE_FLOAT);
    $descriptions = $_POST['item_description'] ?? [];
    $quantities = $_POST['item_quantity'] ?? [];
    $unitPrices = $_POST['item_price'] ?? [];

    if (!hash_equals($_SESSION['invoice_csrf'], $token)) {
        $errors[] = 'Your session expired. Refresh the page and try again.';
    } elseif ($clientName === '') {
        $errors[] = 'Client name is required.';
    } elseif ($clientEmail !== '' && !filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid client email address.';
    } elseif (!DateTime::createFromFormat('Y-m-d', $issueDate) || !DateTime::createFromFormat('Y-m-d', $dueDate)) {
        $errors[] = 'Please enter valid issue and due dates.';
    } elseif ($dueDate < $issueDate) {
        $errors[] = 'The due date cannot be before the issue date.';
    } elseif ($taxRate === false || $taxRate < 0 || $taxRate > 100) {
        $errors[] = 'Tax must be between 0 and 100 percent.';
    }

    $items = [];
    if (!is_array($descriptions) || !is_array($quantities) || !is_array($unitPrices)) {
        $errors[] = 'The line items are invalid.';
    } elseif ($errors === []) {
        $itemCount = count($descriptions);
        for ($index = 0; $index < $itemCount; $index++) {
            $description = trim((string) ($descriptions[$index] ?? ''));
            $quantity = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_FLOAT);
            $unitPrice = filter_var($unitPrices[$index] ?? null, FILTER_VALIDATE_FLOAT);
            if ($description === '' && $quantity === false && $unitPrice === false) {
                continue;
            }
            if ($description === '' || $quantity === false || $unitPrice === false || $quantity <= 0 || $unitPrice < 0) {
                $errors[] = 'Each line item needs a description, a quantity above zero, and a valid price.';
                break;
            }
            $items[] = [
                'description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ];
        }
        if ($items === []) {
            $errors[] = 'Add at least one line item.';
        }
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();
            $invoiceNumber = nextInvoiceNumber($pdo);
            $insert = $pdo->prepare(
                'INSERT INTO invoices (
                    invoice_number, client_name, client_email, client_address,
                    issue_date, due_date, notes, tax_rate, status
                 ) VALUES (
                    :invoice_number, :client_name, :client_email, :client_address,
                    :issue_date, :due_date, :notes, :tax_rate, :status
                 )'
            );
            $insert->execute([
                ':invoice_number' => $invoiceNumber,
                ':client_name' => $clientName,
                ':client_email' => $clientEmail !== '' ? $clientEmail : null,
                ':client_address' => $clientAddress !== '' ? $clientAddress : null,
                ':issue_date' => $issueDate,
                ':due_date' => $dueDate,
                ':notes' => $notes !== '' ? $notes : null,
                ':tax_rate' => $taxRate,
                ':status' => 'Draft',
            ]);
            $invoiceId = (int) $pdo->lastInsertId();
            $itemInsert = $pdo->prepare(
                'INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, sort_order)
                 VALUES (:invoice_id, :description, :quantity, :unit_price, :sort_order)'
            );
            foreach ($items as $index => $item) {
                $itemInsert->execute([
                    ':invoice_id' => $invoiceId,
                    ':description' => $item['description'],
                    ':quantity' => $item['quantity'],
                    ':unit_price' => $item['unit_price'],
                    ':sort_order' => $index,
                ]);
            }
            $pdo->commit();
            $_SESSION['invoice_csrf'] = bin2hex(random_bytes(32));
            header('Location: view_invoice.php?id=' . $invoiceId);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Invoice creation error: ' . $exception->getMessage());
            $errors[] = 'The invoice could not be saved. Please try again.';
        }
    }
}

$today = date('Y-m-d');
$dueDefault = date('Y-m-d', strtotime('+14 days'));
?>
<main class="container section invoice-page">
    <div class="invoice-toolbar">
        <div><p class="section-label">BILLING</p><h1>Create invoice</h1></div>
        <a class="text-link" href="invoices.php">← Back to invoices</a>
    </div>

    <?php foreach ($errors as $error): ?>
        <p class="admin-message admin-message-error"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
    <?php endforeach; ?>

    <form method="post" class="invoice-form">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['invoice_csrf'], ENT_QUOTES, 'UTF-8')?>">
        <section class="invoice-form-section">
            <h2>Client</h2>
            <div class="invoice-form-grid">
                <div><label for="client-name">Client or business name</label><input id="client-name" name="client_name" maxlength="255" value="<?=htmlspecialchars((string) ($_POST['client_name'] ?? ''), ENT_QUOTES, 'UTF-8')?>" required></div>
                <div><label for="client-email">Client email (optional)</label><input id="client-email" name="client_email" type="email" maxlength="255" value="<?=htmlspecialchars((string) ($_POST['client_email'] ?? ''), ENT_QUOTES, 'UTF-8')?>"></div>
                <div class="span-two"><label for="client-address">Billing address (optional)</label><textarea id="client-address" name="client_address" rows="3"><?=htmlspecialchars((string) ($_POST['client_address'] ?? ''), ENT_QUOTES, 'UTF-8')?></textarea></div>
            </div>
        </section>

        <section class="invoice-form-section">
            <h2>Details</h2>
            <div class="invoice-form-grid">
                <div><label for="issue-date">Issue date</label><input id="issue-date" name="issue_date" type="date" value="<?=htmlspecialchars((string) ($_POST['issue_date'] ?? $today), ENT_QUOTES, 'UTF-8')?>" required></div>
                <div><label for="due-date">Due date</label><input id="due-date" name="due_date" type="date" value="<?=htmlspecialchars((string) ($_POST['due_date'] ?? $dueDefault), ENT_QUOTES, 'UTF-8')?>" required></div>
            </div>
        </section>

        <section class="invoice-form-section">
            <div class="invoice-section-heading">
                <div><h2>Line items</h2><p class="invoice-plan-help">Choose a package to fill its description and starting price, or create a custom item. <a href="manage_pricing.php">Update plans</a></p></div>
                <button class="button invoice-add-item" type="button" id="add-item">Add line item</button>
            </div>
            <div id="invoice-items" class="invoice-item-list">
                <?php for ($index = 0; $index < max(1, count((array) ($_POST['item_description'] ?? []))); $index++): ?>
                    <div class="invoice-item-row">
                        <select name="item_plan[]" class="invoice-plan-select" aria-label="Item package">
                            <option value="">Custom item</option>
                            <?php foreach ($pricing['plans'] as $planIndex => $plan): ?>
                                <option
                                    value="<?=$planIndex?>"
                                    data-description="<?=htmlspecialchars((string) $plan['name'], ENT_QUOTES, 'UTF-8')?>"
                                    data-price="<?=htmlspecialchars((string) $plan['price'], ENT_QUOTES, 'UTF-8')?>"
                                    <?=((string) (($_POST['item_plan'] ?? [])[$index] ?? '') === (string) $planIndex ? 'selected' : '')?>
                                ><?=htmlspecialchars((string) $plan['name'] . ' — ' . (string) $plan['price'], ENT_QUOTES, 'UTF-8')?></option>
                            <?php endforeach; ?>
                        </select>
                        <input name="item_description[]" aria-label="Item description" placeholder="Website design and development" maxlength="255" value="<?=htmlspecialchars((string) (($_POST['item_description'] ?? [])[$index] ?? ''), ENT_QUOTES, 'UTF-8')?>" required>
                        <input name="item_quantity[]" aria-label="Quantity" type="number" min="0.01" step="0.01" value="<?=htmlspecialchars((string) (($_POST['item_quantity'] ?? [])[$index] ?? '1'), ENT_QUOTES, 'UTF-8')?>" required>
                        <input name="item_price[]" aria-label="Unit price" type="number" min="0" step="0.01" placeholder="0.00" value="<?=htmlspecialchars((string) (($_POST['item_price'] ?? [])[$index] ?? ''), ENT_QUOTES, 'UTF-8')?>" required>
                        <button type="button" class="invoice-remove-item" aria-label="Remove line item">×</button>
                    </div>
                <?php endfor; ?>
            </div>
            <div class="invoice-tax"><label for="tax-rate">Tax rate (%)</label><input id="tax-rate" name="tax_rate" type="number" min="0" max="100" step="0.01" value="<?=htmlspecialchars((string) ($_POST['tax_rate'] ?? '0'), ENT_QUOTES, 'UTF-8')?>"></div>
        </section>

        <section class="invoice-form-section">
            <h2>Notes</h2>
            <label for="notes">Payment instructions or project notes (optional)</label>
            <textarea id="notes" name="notes" rows="4" placeholder="Thank you for your business. Payment is due within 14 days."><?=htmlspecialchars((string) ($_POST['notes'] ?? ''), ENT_QUOTES, 'UTF-8')?></textarea>
        </section>

        <button class="button button-dark" type="submit">Create and preview invoice <span aria-hidden="true">↗</span></button>
    </form>
</main>
<template id="invoice-item-template">
    <div class="invoice-item-row">
        <select name="item_plan[]" class="invoice-plan-select" aria-label="Item package">
            <option value="">Custom item</option>
            <?php foreach ($pricing['plans'] as $planIndex => $plan): ?>
                <option value="<?=$planIndex?>" data-description="<?=htmlspecialchars((string) $plan['name'], ENT_QUOTES, 'UTF-8')?>" data-price="<?=htmlspecialchars((string) $plan['price'], ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars((string) $plan['name'] . ' — ' . (string) $plan['price'], ENT_QUOTES, 'UTF-8')?></option>
            <?php endforeach; ?>
        </select>
        <input name="item_description[]" aria-label="Item description" placeholder="Service or project item" maxlength="255" required>
        <input name="item_quantity[]" aria-label="Quantity" type="number" min="0.01" step="0.01" value="1" required>
        <input name="item_price[]" aria-label="Unit price" type="number" min="0" step="0.01" placeholder="0.00" required>
        <button type="button" class="invoice-remove-item" aria-label="Remove line item">×</button>
    </div>
</template>
<script>
    const itemList = document.getElementById('invoice-items');
    const itemTemplate = document.getElementById('invoice-item-template');
    document.getElementById('add-item').addEventListener('click', () => {
        itemList.appendChild(itemTemplate.content.cloneNode(true));
    });
    itemList.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.invoice-remove-item');
        if (removeButton && itemList.children.length > 1) {
            removeButton.closest('.invoice-item-row').remove();
        }
    });
    itemList.addEventListener('change', (event) => {
        const planSelect = event.target.closest('.invoice-plan-select');
        if (!planSelect || !planSelect.value) {
            return;
        }
        const option = planSelect.selectedOptions[0];
        const row = planSelect.closest('.invoice-item-row');
        const numericPrice = option.dataset.price.replace(/[^0-9.]/g, '');
        row.querySelector('input[name="item_description[]"]').value = option.dataset.description;
        row.querySelector('input[name="item_price[]"]').value = numericPrice;
    });
</script>
</body>
</html>
