<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Database;
use App\Mail\MailService;
use App\Support\Format;
use DateTimeImmutable;
use PDO;

final class NotificationService
{
    public function __construct(
        private readonly Database $db,
        private readonly MailService $mailer,
        private readonly string $appUrl,
        private readonly string $appName = 'Faktursy',
    ) {
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND read_at IS NULL'
        );
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForUser(int $userId, int $limit = 30): array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT * FROM notifications
             WHERE user_id = :user_id
             ORDER BY read_at IS NOT NULL ASC, created_at DESC, id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markRead(int $userId, int $notificationId): void
    {
        $stmt = $this->db->pdo()->prepare(
            'UPDATE notifications SET read_at = NOW() WHERE id = :id AND user_id = :user_id AND read_at IS NULL'
        );
        $stmt->execute(['id' => $notificationId, 'user_id' => $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $stmt = $this->db->pdo()->prepare(
            'UPDATE notifications SET read_at = NOW() WHERE user_id = :user_id AND read_at IS NULL'
        );
        $stmt->execute(['user_id' => $userId]);
    }

    /**
     * Generuje powiadomienia in-app i (opcjonalnie) wysyła podsumowanie e-mail dla jednego konta.
     *
     * @param array<string, mixed> $user
     * @return array{due_services: int, overdue_invoices: int, email_sent: bool, email_error: ?string}
     */
    public function processForUser(array $user, bool $sendEmailIfEnabled, bool $forceEmail = false): array
    {
        $pdo = $this->db->pdo();
        $userId = (int) $user['id'];
        $daysBefore = max(0, (int) ($user['notify_days_before'] ?? 3));
        $overdueEnabled = (int) ($user['notify_overdue_enabled'] ?? 1) === 1;
        $inappEnabled = (int) ($user['notify_inapp_enabled'] ?? 1) === 1;
        $emailEnabled = (int) ($user['notify_email_enabled'] ?? 1) === 1;

        $now = new DateTimeImmutable('now');
        $today = $now->format('Y-m-d');
        $horizon = $now->modify(sprintf('+%d days', $daysBefore))->format('Y-m-d');

        $servicesStmt = $pdo->prepare(
            'SELECT cs.id, cs.client_id, cs.name AS service_name, cs.gross_amount, cs.next_invoice_date, c.name AS client_name
             FROM client_services cs
             INNER JOIN clients c ON c.id = cs.client_id
             WHERE cs.is_active = 1
               AND c.is_active = 1
               AND cs.next_invoice_date IS NOT NULL
               AND cs.next_invoice_date <= :horizon
             ORDER BY cs.next_invoice_date ASC'
        );
        $servicesStmt->execute(['horizon' => $horizon]);
        $dueServices = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);

        $overdueInvoices = [];
        if ($overdueEnabled) {
            $invStmt = $pdo->prepare(
                "SELECT i.id, i.client_id, i.client_service_id, i.invoice_number, i.due_date, i.gross_amount, c.name AS client_name, cs.name AS service_name
                 FROM invoices i
                 INNER JOIN clients c ON c.id = i.client_id
                 LEFT JOIN client_services cs ON cs.id = i.client_service_id
                 WHERE i.status = 'unpaid' AND i.due_date < :today
                 ORDER BY i.due_date ASC"
            );
            $invStmt->execute(['today' => $today]);
            $overdueInvoices = $invStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($inappEnabled) {
            $insertNotif = $pdo->prepare(
                'INSERT IGNORE INTO notifications (user_id, type, title, message, link_url, dedupe_key)
                 VALUES (:user_id, :type, :title, :message, :link_url, :dedupe_key)'
            );

            foreach ($dueServices as $srv) {
                $nextDate = (string) $srv['next_invoice_date'];
                $isOverdue = $nextDate < $today;
                $link = sprintf('/invoices/new?client_id=%d&service_id=%d', (int) $srv['client_id'], (int) $srv['id']);

                $insertNotif->execute([
                    'user_id' => $userId,
                    'type' => $isOverdue ? 'invoice_overdue_to_issue' : 'invoice_due_to_issue',
                    'title' => $isOverdue ? 'Zaległe wystawienie faktury' : 'Zbliża się termin wystawienia faktury',
                    'message' => sprintf(
                        '%s — %s (termin: %s, %s)',
                        (string) $srv['client_name'],
                        (string) $srv['service_name'],
                        Format::date($nextDate),
                        Format::money((float) $srv['gross_amount'])
                    ),
                    'link_url' => $link,
                    'dedupe_key' => sprintf('service:%d:%s', (int) $srv['id'], $nextDate),
                ]);
            }

            foreach ($overdueInvoices as $inv) {
                $link = sprintf('/invoices?client_id=%d&status=overdue', (int) $inv['client_id']);
                $insertNotif->execute([
                    'user_id' => $userId,
                    'type' => 'payment_overdue',
                    'title' => 'Faktura po terminie płatności',
                    'message' => sprintf(
                        '%s — %s (termin płatności: %s, %s)',
                        (string) $inv['client_name'],
                        (string) $inv['invoice_number'],
                        Format::date((string) $inv['due_date']),
                        Format::money((float) $inv['gross_amount'])
                    ),
                    'link_url' => $link,
                    'dedupe_key' => sprintf('invoice_overdue:%d:%s', (int) $inv['id'], $today),
                ]);
            }
        }

        $emailSent = false;
        $emailError = null;
        $totalItems = count($dueServices) + count($overdueInvoices);

        if ($sendEmailIfEnabled && $emailEnabled && $totalItems > 0) {
            if ($forceEmail || !$this->wasEmailSentToday($userId, $today)) {
                try {
                    $this->sendDigestEmail($user, $dueServices, $overdueInvoices);
                    $this->recordEmailLog($userId, $today, $totalItems, 'sent', null);
                    $emailSent = true;
                } catch (\Throwable $e) {
                    $emailError = $e->getMessage();
                    $this->recordEmailLog($userId, $today, $totalItems, 'failed', $emailError);
                }
            }
        }

        return [
            'due_services' => count($dueServices),
            'overdue_invoices' => count($overdueInvoices),
            'email_sent' => $emailSent,
            'email_error' => $emailError,
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @param list<array<string, mixed>> $dueServices
     * @param list<array<string, mixed>> $overdueInvoices
     */
    private function sendDigestEmail(array $user, array $dueServices, array $overdueInvoices): void
    {
        $subject = sprintf(
            '[%s] Podsumowanie: %d do wystawienia, %d po terminie',
            $this->appName,
            count($dueServices),
            count($overdueInvoices)
        );

        $htmlLines = [
            '<div style="font-family:Inter,Arial,sans-serif;color:#0f172a;max-width:600px;margin:0 auto;">',
            '<h2 style="margin-bottom:8px;">Podsumowanie faktur (' . date('d.m.Y') . ')</h2>',
        ];
        $textLines = ['Podsumowanie faktur (' . date('d.m.Y') . ')', ''];

        if ($dueServices !== []) {
            $htmlLines[] = '<h3 style="color:#92400e;margin-top:20px;">Komu trzeba wystawić fakturę (' . count($dueServices) . ')</h3><ul>';
            $textLines[] = 'Komu trzeba wystawić fakturę:';
            foreach ($dueServices as $srv) {
                $item = sprintf(
                    '%s — %s | termin: %s | %s',
                    (string) $srv['client_name'],
                    (string) $srv['service_name'],
                    Format::date((string) $srv['next_invoice_date']),
                    Format::money((float) $srv['gross_amount'])
                );
                $htmlLines[] = '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
                $textLines[] = '- ' . $item;
            }
            $htmlLines[] = '</ul>';
            $textLines[] = '';
        }

        if ($overdueInvoices !== []) {
            $htmlLines[] = '<h3 style="color:#991b1b;margin-top:20px;">Faktury po terminie płatności (' . count($overdueInvoices) . ')</h3><ul>';
            $textLines[] = 'Faktury po terminie płatności:';
            foreach ($overdueInvoices as $inv) {
                $item = sprintf(
                    '%s — %s | termin: %s | %s',
                    (string) $inv['client_name'],
                    (string) $inv['invoice_number'],
                    Format::date((string) $inv['due_date']),
                    Format::money((float) $inv['gross_amount'])
                );
                $htmlLines[] = '<li>' . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . '</li>';
                $textLines[] = '- ' . $item;
            }
            $htmlLines[] = '</ul>';
            $textLines[] = '';
        }

        $htmlLines[] = '<p style="margin-top:24px;"><a href="' . htmlspecialchars($this->appUrl, ENT_QUOTES, 'UTF-8') . '" style="background:#2563eb;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none;display:inline-block;">Otwórz panel ' . htmlspecialchars($this->appName, ENT_QUOTES, 'UTF-8') . '</a></p>';
        $htmlLines[] = '</div>';
        $textLines[] = 'Panel: ' . $this->appUrl;

        $this->mailer->send(
            (string) $user['email'],
            (string) ($user['name'] ?? ''),
            $subject,
            implode("\n", $htmlLines),
            implode("\n", $textLines)
        );
    }

    private function wasEmailSentToday(int $userId, string $today): bool
    {
        $stmt = $this->db->pdo()->prepare(
            "SELECT COUNT(*) FROM notification_email_logs
             WHERE user_id = :user_id AND sent_date = :sent_date AND status = 'sent'"
        );
        $stmt->execute(['user_id' => $userId, 'sent_date' => $today]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function recordEmailLog(int $userId, string $today, int $itemsCount, string $status, ?string $error): void
    {
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO notification_email_logs (user_id, sent_date, items_count, status, error_message)
             VALUES (:user_id, :sent_date, :items_count, :status, :error)
             ON DUPLICATE KEY UPDATE
                items_count = VALUES(items_count),
                status = VALUES(status),
                error_message = VALUES(error_message),
                created_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            'user_id' => $userId,
            'sent_date' => $today,
            'items_count' => $itemsCount,
            'status' => $status,
            'error' => $error,
        ]);
    }
}
