<?php

declare(strict_types=1);

namespace App\Invoices;

use App\Clients\ClientRepository;
use App\Database;
use App\Domain\InvoiceStatus;
use DateTimeImmutable;
use PDO;
use RuntimeException;

final class InvoiceRepository
{
    private const int MAX_PDF_BYTES = 15 * 1024 * 1024;

    public function __construct(
        private readonly Database $db,
        private readonly ClientRepository $clients,
        private readonly string $storageDir,
    ) {
    }

    /**
     * @return array{
     *     due_to_issue_count: int,
     *     overdue_count: int,
     *     overdue_amount: float,
     *     pending_count: int,
     *     pending_amount: float,
     *     paid_month_count: int,
     *     paid_month_amount: float
     * }
     */
    public function getDashboardStats(int $daysBefore = 3): array
    {
        $pdo = $this->db->pdo();
        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        $horizon = (new DateTimeImmutable(sprintf('+%d days', max(0, $daysBefore))))->format('Y-m-d');
        $monthStart = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');

        $dueStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM client_services cs
             INNER JOIN clients c ON c.id = cs.client_id
             WHERE cs.is_active = 1 AND c.is_active = 1
               AND cs.next_invoice_date IS NOT NULL
               AND cs.next_invoice_date <= :horizon'
        );
        $dueStmt->execute(['horizon' => $horizon]);
        $dueCount = (int) $dueStmt->fetchColumn();

        $overdueStmt = $pdo->prepare(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(gross_amount), 0) AS total
             FROM invoices WHERE status = 'unpaid' AND due_date < :today"
        );
        $overdueStmt->execute(['today' => $today]);
        $overdueRow = $overdueStmt->fetch(PDO::FETCH_ASSOC);

        $pendingStmt = $pdo->prepare(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(gross_amount), 0) AS total
             FROM invoices WHERE status = 'unpaid' AND due_date >= :today"
        );
        $pendingStmt->execute(['today' => $today]);
        $pendingRow = $pendingStmt->fetch(PDO::FETCH_ASSOC);

        $paidStmt = $pdo->prepare(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(gross_amount), 0) AS total
             FROM invoices WHERE status = 'paid' AND COALESCE(DATE(paid_at), issue_date) >= :month_start"
        );
        $paidStmt->execute(['month_start' => $monthStart]);
        $paidRow = $paidStmt->fetch(PDO::FETCH_ASSOC);

        return [
            'due_to_issue_count' => $dueCount,
            'overdue_count' => is_array($overdueRow) ? (int) $overdueRow['cnt'] : 0,
            'overdue_amount' => is_array($overdueRow) ? (float) $overdueRow['total'] : 0.0,
            'pending_count' => is_array($pendingRow) ? (int) $pendingRow['cnt'] : 0,
            'pending_amount' => is_array($pendingRow) ? (float) $pendingRow['total'] : 0.0,
            'paid_month_count' => is_array($paidRow) ? (int) $paidRow['cnt'] : 0,
            'paid_month_amount' => is_array($paidRow) ? (float) $paidRow['total'] : 0.0,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listServicesDueToIssue(int $daysBefore = 14): array
    {
        $horizon = (new DateTimeImmutable(sprintf('+%d days', max(0, $daysBefore))))->format('Y-m-d');
        $stmt = $this->db->pdo()->prepare(
            'SELECT cs.*, c.name AS client_name
             FROM client_services cs
             INNER JOIN clients c ON c.id = cs.client_id
             WHERE cs.is_active = 1
               AND c.is_active = 1
               AND cs.next_invoice_date IS NOT NULL
               AND cs.next_invoice_date <= :horizon
             ORDER BY cs.next_invoice_date ASC, c.name ASC'
        );
        $stmt->execute(['horizon' => $horizon]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUnpaidInvoices(int $limit = 30): array
    {
        $stmt = $this->db->pdo()->prepare(
            "SELECT i.*, c.name AS client_name, cs.name AS service_name
             FROM invoices i
             INNER JOIN clients c ON c.id = i.client_id
             LEFT JOIN client_services cs ON cs.id = i.client_service_id
             WHERE i.status = 'unpaid'
             ORDER BY i.due_date ASC, i.id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function filterInvoices(?int $clientId, ?int $serviceId, string $statusFilter, string $search): array
    {
        $conditions = [];
        $params = [];

        if ($clientId !== null && $clientId > 0) {
            $conditions[] = 'i.client_id = :client_id';
            $params['client_id'] = $clientId;
        }

        if ($serviceId !== null && $serviceId > 0) {
            $conditions[] = 'i.client_service_id = :service_id';
            $params['service_id'] = $serviceId;
        }

        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        if ($statusFilter === 'paid') {
            $conditions[] = "i.status = 'paid'";
        } elseif ($statusFilter === 'unpaid') {
            $conditions[] = "i.status = 'unpaid'";
        } elseif ($statusFilter === 'overdue') {
            $conditions[] = "i.status = 'unpaid' AND i.due_date < :today";
            $params['today'] = $today;
        } elseif ($statusFilter === 'pending') {
            $conditions[] = "i.status = 'unpaid' AND i.due_date >= :today";
            $params['today'] = $today;
        }

        if (trim($search) !== '') {
            $conditions[] = '(i.invoice_number LIKE :search OR c.name LIKE :search2 OR cs.name LIKE :search3)';
            $like = '%' . trim($search) . '%';
            $params['search'] = $like;
            $params['search2'] = $like;
            $params['search3'] = $like;
        }

        $where = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "
            SELECT i.*, c.name AS client_name, cs.name AS service_name
            FROM invoices i
            INNER JOIN clients c ON c.id = i.client_id
            LEFT JOIN client_services cs ON cs.id = i.client_service_id
            $where
            ORDER BY i.issue_date DESC, i.id DESC
            LIMIT 300
        ";

        $stmt = $this->db->pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findInvoice(int $id): ?array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT i.*, c.name AS client_name, cs.name AS service_name
             FROM invoices i
             INNER JOIN clients c ON c.id = i.client_id
             LEFT JOIN client_services cs ON cs.id = i.client_service_id
             WHERE i.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int}|null $pdfUpload
     */
    public function createInvoice(
        int $clientId,
        ?int $serviceId,
        string $invoiceNumber,
        string $issueDate,
        string $dueDate,
        float $grossAmount,
        InvoiceStatus $status,
        ?string $notes,
        int $createdBy,
        ?array $pdfUpload,
        bool $updateServiceDates,
    ): int {
        $pdfPath = null;
        $pdfOriginalName = null;

        if ($pdfUpload !== null && $pdfUpload['error'] !== UPLOAD_ERR_NO_FILE) {
            [$pdfPath, $pdfOriginalName] = $this->storeUploadedPdf($pdfUpload);
        }

        $paidAt = $status === InvoiceStatus::Paid ? (new DateTimeImmutable('now'))->format('Y-m-d H:i:s') : null;

        $stmt = $this->db->pdo()->prepare(
            'INSERT INTO invoices
                (client_id, client_service_id, invoice_number, issue_date, due_date, gross_amount, status, paid_at, pdf_path, pdf_original_name, notes, created_by)
             VALUES
                (:client_id, :service_id, :invoice_number, :issue_date, :due_date, :gross_amount, :status, :paid_at, :pdf_path, :pdf_original_name, :notes, :created_by)'
        );
        $stmt->execute([
            'client_id' => $clientId,
            'service_id' => $serviceId !== null && $serviceId > 0 ? $serviceId : null,
            'invoice_number' => trim($invoiceNumber),
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'gross_amount' => number_format(max(0.0, $grossAmount), 2, '.', ''),
            'status' => $status->value,
            'paid_at' => $paidAt,
            'pdf_path' => $pdfPath,
            'pdf_original_name' => $pdfOriginalName,
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            'created_by' => $createdBy,
        ]);

        $invoiceId = (int) $this->db->pdo()->lastInsertId();

        if ($updateServiceDates && $serviceId !== null && $serviceId > 0) {
            $this->clients->markServiceInvoiced($serviceId, $issueDate);
        }

        return $invoiceId;
    }

    public function togglePaidStatus(int $invoiceId): ?InvoiceStatus
    {
        $invoice = $this->findInvoice($invoiceId);
        if ($invoice === null) {
            return null;
        }

        $isPaid = (string) $invoice['status'] === InvoiceStatus::Paid->value;
        $newStatus = $isPaid ? InvoiceStatus::Unpaid : InvoiceStatus::Paid;
        $paidAt = $newStatus === InvoiceStatus::Paid ? (new DateTimeImmutable('now'))->format('Y-m-d H:i:s') : null;

        $stmt = $this->db->pdo()->prepare('UPDATE invoices SET status = :status, paid_at = :paid_at WHERE id = :id');
        $stmt->execute([
            'status' => $newStatus->value,
            'paid_at' => $paidAt,
            'id' => $invoiceId,
        ]);

        return $newStatus;
    }

    /**
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int} $pdfUpload
     */
    public function attachPdf(int $invoiceId, array $pdfUpload): void
    {
        $invoice = $this->findInvoice($invoiceId);
        if ($invoice === null) {
            throw new RuntimeException('Nie znaleziono faktury.');
        }

        [$newPath, $originalName] = $this->storeUploadedPdf($pdfUpload);

        $oldPath = is_string($invoice['pdf_path'] ?? null) ? $invoice['pdf_path'] : null;
        $stmt = $this->db->pdo()->prepare(
            'UPDATE invoices SET pdf_path = :path, pdf_original_name = :name WHERE id = :id'
        );
        $stmt->execute([
            'path' => $newPath,
            'name' => $originalName,
            'id' => $invoiceId,
        ]);

        if ($oldPath !== null && $oldPath !== '') {
            $oldFull = $this->resolvePdfPath($oldPath);
            if ($oldFull !== null && is_file($oldFull)) {
                @unlink($oldFull);
            }
        }
    }

    public function deleteInvoice(int $invoiceId): void
    {
        $invoice = $this->findInvoice($invoiceId);
        if ($invoice === null) {
            return;
        }

        $stmt = $this->db->pdo()->prepare('DELETE FROM invoices WHERE id = :id');
        $stmt->execute(['id' => $invoiceId]);

        $pdfPath = is_string($invoice['pdf_path'] ?? null) ? $invoice['pdf_path'] : null;
        if ($pdfPath !== null && $pdfPath !== '') {
            $full = $this->resolvePdfPath($pdfPath);
            if ($full !== null && is_file($full)) {
                @unlink($full);
            }
        }
    }

    public function resolvePdfPath(string $relativePath): ?string
    {
        $clean = basename($relativePath);
        if ($clean === '' || !str_ends_with(strtolower($clean), '.pdf')) {
            return null;
        }
        $full = rtrim($this->storageDir, '/') . '/' . $clean;
        return is_file($full) ? $full : null;
    }

    /**
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int} $file
     * @return array{0: string, 1: string}
     */
    private function storeUploadedPdf(array $file): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Błąd przesyłania pliku PDF (kod: ' . $file['error'] . ').');
        }

        if ($file['size'] <= 0 || $file['size'] > self::MAX_PDF_BYTES) {
            throw new RuntimeException('Plik PDF jest pusty lub przekracza limit 15 MB.');
        }

        $header = file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($header !== '%PDF-') {
            throw new RuntimeException('Przesłany plik nie jest prawidłowym dokumentem PDF.');
        }

        if (!is_dir($this->storageDir) && !mkdir($this->storageDir, 0775, true) && !is_dir($this->storageDir)) {
            throw new RuntimeException('Nie udało się utworzyć katalogu na pliki PDF.');
        }

        $storedFilename = sprintf('%s_%s.pdf', date('Ymd'), bin2hex(random_bytes(12)));
        $target = rtrim($this->storageDir, '/') . '/' . $storedFilename;

        $moved = is_uploaded_file($file['tmp_name'])
            ? move_uploaded_file($file['tmp_name'], $target)
            : rename($file['tmp_name'], $target);

        if (!$moved) {
            throw new RuntimeException('Nie udało się zapisać pliku PDF na dysku.');
        }

        $originalName = basename($file['name']);
        if ($originalName === '') {
            $originalName = 'faktura.pdf';
        }

        return [$storedFilename, mb_substr($originalName, 0, 250)];
    }
}
