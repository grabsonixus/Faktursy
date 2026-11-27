#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Bootstrap;
use App\Database;
use App\Mail\MailService;
use App\Notifications\NotificationService;
use App\Settings\SettingsRepository;

require_once dirname(__DIR__) . '/src/Bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit("Ten skrypt można uruchomić wyłącznie z linii poleceń (Cron).\n");
}

$config = Bootstrap::init(dirname(__DIR__));

/** @var array{host: string, port: int, database: string, username: string, password: string} $dbConfig */
$dbConfig = $config['db'];
/** @var array<string, mixed> $mailConfig */
$mailConfig = is_array($config['mail'] ?? null) ? $config['mail'] : [];

$appName = is_string($config['name'] ?? null) ? $config['name'] : 'Faktursy';
$appUrl = is_string($config['url'] ?? null) ? $config['url'] : 'http://localhost:8000';

$db = new Database($dbConfig);
$settings = new SettingsRepository($db, $mailConfig);
$mailer = new MailService($settings);
$notificationService = new NotificationService($db, $mailer, $appUrl, $appName);

$forceAll = in_array('--force', $argv, true);
$now = new DateTimeImmutable('now');
$currentHour = (int) $now->format('G');

if ($forceAll) {
    $users = $db->pdo()->query(
        'SELECT id, name, email, notify_email_enabled, notify_inapp_enabled, notify_hour, notify_days_before, notify_overdue_enabled
         FROM users
         WHERE is_active = 1'
    )->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $db->pdo()->prepare(
        'SELECT id, name, email, notify_email_enabled, notify_inapp_enabled, notify_hour, notify_days_before, notify_overdue_enabled
         FROM users
         WHERE is_active = 1 AND notify_hour = :hour'
    );
    $stmt->execute(['hour' => $currentHour]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($users === []) {
    fwrite(STDOUT, sprintf("[%s] Brak kont z ustawioną godziną powiadomień %02d:00.\n", $now->format('Y-m-d H:i:s'), $currentHour));
    exit(0);
}

foreach ($users as $user) {
    $result = $notificationService->processForUser($user, true, $forceAll);

    $emailStatus = $result['email_sent']
        ? 'e-mail wysłany'
        : ($result['email_error'] !== null ? 'BŁĄD SMTP: ' . $result['email_error'] : 'bez wysyłki e-mail');

    fwrite(
        STDOUT,
        sprintf(
            "[%s] %s: %d do wystawienia, %d po terminie (%s).\n",
            $now->format('Y-m-d H:i:s'),
            (string) $user['email'],
            $result['due_services'],
            $result['overdue_invoices'],
            $emailStatus
        )
    );
}
