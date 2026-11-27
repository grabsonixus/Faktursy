#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Bootstrap;
use App\Database;

require_once dirname(__DIR__) . '/src/Bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit("Ten skrypt można uruchomić wyłącznie z linii poleceń (Cron).\n");
}

$config = Bootstrap::init(dirname(__DIR__));

/** @var array{host: string, port: int, database: string, username: string, password: string} $dbConfig */
$dbConfig = $config['db'];
$pdo = (new Database($dbConfig))->pdo();

$now = new DateTimeImmutable('now');
$currentHour = (int) $now->format('G');
$today = $now->format('Y-m-d');

$usersStmt = $pdo->prepare(
    'SELECT id, name, email, notify_email_enabled, notify_inapp_enabled, notify_hour, notify_days_before, notify_overdue_enabled
     FROM users
     WHERE is_active = 1 AND notify_hour = :hour'
);
$usersStmt->execute(['hour' => $currentHour]);
$users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

if ($users === []) {
    fwrite(STDOUT, sprintf("[%s] Brak użytkowników z ustawioną godziną powiadomień %02d:00.\n", $now->format('Y-m-d H:i:s'), $currentHour));
    exit(0);
}

foreach ($users as $user) {
    $userId = (int) $user['id'];
    $daysBefore = max(0, (int) $user['notify_days_before']);
    $horizonDate = $now->modify(sprintf('+%d days', $daysBefore))->format('Y-m-d');

    $servicesStmt = $pdo->prepare(
        'SELECT cs.id, cs.name AS service_name, cs.next_invoice_date, c.name AS client_name
         FROM client_services cs
         INNER JOIN clients c ON c.id = cs.client_id
         WHERE cs.is_active = 1
           AND c.is_active = 1
           AND cs.next_invoice_date IS NOT NULL
           AND cs.next_invoice_date <= :horizon
         ORDER BY cs.next_invoice_date ASC'
    );
    $servicesStmt->execute(['horizon' => $horizonDate]);
    $dueServices = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);

    $overdueInvoices = [];
    if ((int) $user['notify_overdue_enabled'] === 1) {
        $invoicesStmt = $pdo->prepare(
            'SELECT i.id, i.invoice_number, i.due_date, i.gross_amount, c.name AS client_name
             FROM invoices i
             INNER JOIN clients c ON c.id = i.client_id
             WHERE i.status = "unpaid" AND i.due_date < :today
             ORDER BY i.due_date ASC'
        );
        $invoicesStmt->execute(['today' => $today]);
        $overdueInvoices = $invoicesStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ((int) $user['notify_inapp_enabled'] === 1) {
        $insertNotif = $pdo->prepare(
            'INSERT IGNORE INTO notifications (user_id, type, title, message, link_url, dedupe_key)
             VALUES (:user_id, :type, :title, :message, :link_url, :dedupe_key)'
        );

        foreach ($dueServices as $srv) {
            $nextDate = (string) $srv['next_invoice_date'];
            $isOverdue = $nextDate < $today;
            $insertNotif->execute([
                'user_id' => $userId,
                'type' => $isOverdue ? 'invoice_overdue_to_issue' : 'invoice_due_to_issue',
                'title' => $isOverdue ? 'Zaległe wystawienie faktury' : 'Zbliża się termin wystawienia faktury',
                'message' => sprintf('%s — %s (termin: %s)', (string) $srv['client_name'], (string) $srv['service_name'], $nextDate),
                'link_url' => '/invoices',
                'dedupe_key' => sprintf('service:%d:%s', (int) $srv['id'], $nextDate),
            ]);
        }

        foreach ($overdueInvoices as $inv) {
            $insertNotif->execute([
                'user_id' => $userId,
                'type' => 'payment_overdue',
                'title' => 'Faktura po terminie płatności',
                'message' => sprintf(
                    '%s — %s (termin: %s, kwota: %s zł)',
                    (string) $inv['client_name'],
                    (string) $inv['invoice_number'],
                    (string) $inv['due_date'],
                    number_format((float) $inv['gross_amount'], 2, ',', ' ')
                ),
                'link_url' => '/invoices',
                'dedupe_key' => sprintf('invoice_overdue:%d:%s', (int) $inv['id'], $today),
            ]);
        }
    }

    fwrite(
        STDOUT,
        sprintf(
            "[%s] Użytkownik %s: %d usług do wystawienia, %d faktur po terminie.\n",
            $now->format('Y-m-d H:i:s'),
            (string) $user['email'],
            count($dueServices),
            count($overdueInvoices)
        )
    );
}
