<?php

declare(strict_types=1);

function invoicePdo(): PDO
{
    return new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}

function ensureInvoiceTables(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS invoices (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            invoice_number VARCHAR(40) NOT NULL,
            client_name VARCHAR(255) NOT NULL,
            client_email VARCHAR(255) NULL,
            client_address TEXT NULL,
            issue_date DATE NOT NULL,
            due_date DATE NOT NULL,
            notes TEXT NULL,
            tax_rate DECIMAL(6,2) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT "Draft",
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY invoice_number_unique (invoice_number)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS invoice_items (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            invoice_id BIGINT UNSIGNED NOT NULL,
            description VARCHAR(255) NOT NULL,
            quantity DECIMAL(10,2) NOT NULL,
            unit_price DECIMAL(12,2) NOT NULL,
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            CONSTRAINT invoice_items_invoice_fk
                FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function nextInvoiceNumber(PDO $pdo): string
{
    $prefix = 'CFS-' . date('Y') . '-';
    $statement = $pdo->prepare(
        'SELECT invoice_number FROM invoices
         WHERE invoice_number LIKE :prefix
         ORDER BY invoice_number DESC
         LIMIT 1'
    );
    $statement->execute([':prefix' => $prefix . '%']);
    $lastNumber = (string) $statement->fetchColumn();
    $sequence = $lastNumber !== '' ? ((int) substr($lastNumber, strlen($prefix))) + 1 : 1;

    return $prefix . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
}

function invoiceTotals(array $items, float $taxRate = 0): array
{
    $subtotal = 0.0;
    foreach ($items as $item) {
        $subtotal += (float) $item['quantity'] * (float) $item['unit_price'];
    }
    $tax = $subtotal * ($taxRate / 100);

    return [
        'subtotal' => $subtotal,
        'tax' => $tax,
        'total' => $subtotal + $tax,
    ];
}

function formatMoney(float $amount): string
{
    return '$' . number_format($amount, 2);
}

