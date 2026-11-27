<?php

declare(strict_types=1);

namespace App\Clients;

use App\Database;
use App\Domain\BillingCycle;
use DateTimeImmutable;
use PDO;

final class ClientRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAll(bool $onlyActive = false): array
    {
        $where = $onlyActive ? 'WHERE c.is_active = 1' : '';
        $sql = "
            SELECT
                c.*,
                (SELECT COUNT(*) FROM client_services cs WHERE cs.client_id = c.id AND cs.is_active = 1) AS active_services_count,
                (SELECT COUNT(*) FROM invoices i WHERE i.client_id = c.id AND i.status = 'unpaid') AS unpaid_invoices_count,
                (SELECT COALESCE(SUM(i.gross_amount), 0) FROM invoices i WHERE i.client_id = c.id AND i.status = 'unpaid') AS unpaid_amount
            FROM clients c
            $where
            ORDER BY c.is_active DESC, c.name ASC
        ";

        return $this->db->pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findClient(int $id): ?array
    {
        $stmt = $this->db->pdo()->prepare('SELECT * FROM clients WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function createClient(string $name, ?string $taxId, ?string $email, int $defaultPaymentDays, ?string $notes): int
    {
        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO clients (name, tax_id, email, default_payment_days, notes)
             VALUES (:name, :tax_id, :email, :payment_days, :notes)'
        );
        $stmt->execute([
            'name' => trim($name),
            'tax_id' => $this->nullIfEmpty($taxId),
            'email' => $this->nullIfEmpty($email),
            'payment_days' => max(0, min(365, $defaultPaymentDays)),
            'notes' => $this->nullIfEmpty($notes),
        ]);

        return (int) $this->db->pdo()->lastInsertId();
    }

    public function updateClient(int $id, string $name, ?string $taxId, ?string $email, int $defaultPaymentDays, ?string $notes): void
    {
        $stmt = $this->db->pdo()->prepare(
            'UPDATE clients
             SET name = :name,
                 tax_id = :tax_id,
                 email = :email,
                 default_payment_days = :payment_days,
                 notes = :notes
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'name' => trim($name),
            'tax_id' => $this->nullIfEmpty($taxId),
            'email' => $this->nullIfEmpty($email),
            'payment_days' => max(0, min(365, $defaultPaymentDays)),
            'notes' => $this->nullIfEmpty($notes),
        ]);
    }

    public function toggleClientActive(int $id): void
    {
        $stmt = $this->db->pdo()->prepare('UPDATE clients SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listServicesForClient(int $clientId, bool $onlyActive = false): array
    {
        $activeFilter = $onlyActive ? 'AND cs.is_active = 1' : '';
        $stmt = $this->db->pdo()->prepare(
            "SELECT
                cs.*,
                (SELECT COUNT(*) FROM invoices i WHERE i.client_service_id = cs.id) AS invoices_count,
                (SELECT COUNT(*) FROM invoices i WHERE i.client_service_id = cs.id AND i.status = 'unpaid') AS unpaid_count
             FROM client_services cs
             WHERE cs.client_id = :client_id $activeFilter
             ORDER BY cs.is_active DESC, cs.name ASC"
        );
        $stmt->execute(['client_id' => $clientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, list<array<string, mixed>>>
     */
    public function listAllServicesGroupedByClient(): array
    {
        $rows = $this->db->pdo()->query(
            'SELECT * FROM client_services ORDER BY is_active DESC, name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        /** @var array<int, list<array<string, mixed>>> $grouped */
        $grouped = [];
        foreach ($rows as $row) {
            $cid = (int) $row['client_id'];
            $grouped[$cid][] = $row;
        }

        return $grouped;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findService(int $serviceId): ?array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT cs.*, c.name AS client_name, c.default_payment_days
             FROM client_services cs
             INNER JOIN clients c ON c.id = cs.client_id
             WHERE cs.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $serviceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function createService(
        int $clientId,
        string $name,
        float $grossAmount,
        BillingCycle $cycle,
        ?string $lastInvoicedAt,
        ?string $nextInvoiceDate,
        ?string $notes,
    ): int {
        $lastDate = $this->normalizeDate($lastInvoicedAt);
        $nextDate = $this->normalizeDate($nextInvoiceDate);

        if ($nextDate === null && $lastDate !== null) {
            $computed = $cycle->nextInvoiceDate(new DateTimeImmutable($lastDate));
            $nextDate = $computed?->format('Y-m-d');
        }

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO client_services (client_id, name, gross_amount, billing_cycle, last_invoiced_at, next_invoice_date, notes)
             VALUES (:client_id, :name, :gross_amount, :billing_cycle, :last_invoiced_at, :next_invoice_date, :notes)'
        );
        $stmt->execute([
            'client_id' => $clientId,
            'name' => trim($name),
            'gross_amount' => number_format(max(0.0, $grossAmount), 2, '.', ''),
            'billing_cycle' => $cycle->value,
            'last_invoiced_at' => $lastDate,
            'next_invoice_date' => $nextDate,
            'notes' => $this->nullIfEmpty($notes),
        ]);

        return (int) $this->db->pdo()->lastInsertId();
    }

    public function updateService(
        int $serviceId,
        string $name,
        float $grossAmount,
        BillingCycle $cycle,
        ?string $lastInvoicedAt,
        ?string $nextInvoiceDate,
        ?string $notes,
    ): void {
        $stmt = $this->db->pdo()->prepare(
            'UPDATE client_services
             SET name = :name,
                 gross_amount = :gross_amount,
                 billing_cycle = :billing_cycle,
                 last_invoiced_at = :last_invoiced_at,
                 next_invoice_date = :next_invoice_date,
                 notes = :notes
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $serviceId,
            'name' => trim($name),
            'gross_amount' => number_format(max(0.0, $grossAmount), 2, '.', ''),
            'billing_cycle' => $cycle->value,
            'last_invoiced_at' => $this->normalizeDate($lastInvoicedAt),
            'next_invoice_date' => $this->normalizeDate($nextInvoiceDate),
            'notes' => $this->nullIfEmpty($notes),
        ]);
    }

    public function toggleServiceActive(int $serviceId): void
    {
        $stmt = $this->db->pdo()->prepare('UPDATE client_services SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id');
        $stmt->execute(['id' => $serviceId]);
    }

    public function markServiceInvoiced(int $serviceId, string $issueDate): void
    {
        $service = $this->findService($serviceId);
        if ($service === null) {
            return;
        }

        $cycle = BillingCycle::tryFrom((string) $service['billing_cycle']) ?? BillingCycle::Monthly;
        $issueDt = new DateTimeImmutable($issueDate);
        $nextDt = $cycle->nextInvoiceDate($issueDt);

        $stmt = $this->db->pdo()->prepare(
            'UPDATE client_services
             SET last_invoiced_at = :last_date,
                 next_invoice_date = :next_date
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $serviceId,
            'last_date' => $issueDt->format('Y-m-d'),
            'next_date' => $nextDt?->format('Y-m-d'),
        ]);
    }

    private function nullIfEmpty(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        return $trimmed === '' ? null : $trimmed;
    }

    private function normalizeDate(?string $value): ?string
    {
        $clean = $this->nullIfEmpty($value);
        if ($clean === null) {
            return null;
        }
        $ts = strtotime($clean);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }
}
