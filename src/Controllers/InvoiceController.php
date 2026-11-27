<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthService;
use App\Clients\ClientRepository;
use App\Domain\InvoiceStatus;
use App\Http\Request;
use App\Http\Response;
use App\Invoices\InvoiceRepository;
use App\Notifications\NotificationService;
use App\Support\Flash;
use App\View;
use DateTimeImmutable;

final class InvoiceController extends BaseController
{
    public function __construct(
        AuthService $auth,
        View $view,
        NotificationService $notifications,
        string $appName,
        string $appUrl,
        private readonly ClientRepository $clients,
        private readonly InvoiceRepository $invoices,
    ) {
        parent::__construct($auth, $view, $notifications, $appName, $appUrl);
    }

    public function index(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        $clientId = $request->queryInt('client_id', 0);
        $serviceId = $request->queryInt('service_id', 0);
        $statusFilter = $request->queryString('status', 'all');
        $search = $request->queryString('q', '');

        $allClients = $this->clients->listAll(false);
        $clientServices = $clientId > 0 ? $this->clients->listServicesForClient($clientId, false) : [];
        $selectedClient = $clientId > 0 ? $this->clients->findClient($clientId) : null;
        $selectedService = $serviceId > 0 ? $this->clients->findService($serviceId) : null;

        if ($selectedService !== null && $clientId > 0 && (int) $selectedService['client_id'] !== $clientId) {
            $selectedService = null;
            $serviceId = 0;
        }

        $invoiceRows = $this->invoices->filterInvoices(
            $clientId > 0 ? $clientId : null,
            $serviceId > 0 ? $serviceId : null,
            $statusFilter,
            $search
        );

        $summary = [
            'total_count' => count($invoiceRows),
            'unpaid_count' => 0,
            'unpaid_amount' => 0.0,
            'overdue_count' => 0,
            'paid_amount' => 0.0,
        ];
        $today = date('Y-m-d');
        foreach ($invoiceRows as $row) {
            $amount = (float) $row['gross_amount'];
            if ((string) $row['status'] === 'paid') {
                $summary['paid_amount'] += $amount;
            } else {
                $summary['unpaid_count']++;
                $summary['unpaid_amount'] += $amount;
                if ((string) $row['due_date'] < $today) {
                    $summary['overdue_count']++;
                }
            }
        }

        return $this->renderPage('invoices/index', 'Faktury', 'invoices', $user, [
            'clients' => $allClients,
            'clientServices' => $clientServices,
            'selectedClientId' => $clientId,
            'selectedServiceId' => $serviceId,
            'selectedClient' => $selectedClient,
            'selectedService' => $selectedService,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'invoices' => $invoiceRows,
            'summary' => $summary,
        ]);
    }

    public function createForm(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        $clientId = $request->queryInt('client_id', 0);
        $serviceId = $request->queryInt('service_id', 0);

        $allClients = $this->clients->listAll(true);
        $selectedClient = $clientId > 0 ? $this->clients->findClient($clientId) : null;
        $selectedService = $serviceId > 0 ? $this->clients->findService($serviceId) : null;

        if ($selectedService !== null && $selectedClient === null) {
            $clientId = (int) $selectedService['client_id'];
            $selectedClient = $this->clients->findClient($clientId);
        }

        $services = $clientId > 0 ? $this->clients->listServicesForClient($clientId, false) : [];
        $paymentDays = $selectedClient !== null ? (int) $selectedClient['default_payment_days'] : 14;
        $today = new DateTimeImmutable('today');

        return $this->renderPage('invoices/create', 'Nowa faktura', 'invoices', $user, [
            'clients' => $allClients,
            'services' => $services,
            'selectedClientId' => $clientId,
            'selectedServiceId' => $serviceId,
            'defaultGrossAmount' => $selectedService !== null ? number_format((float) $selectedService['gross_amount'], 2, '.', '') : '',
            'defaultIssueDate' => $today->format('Y-m-d'),
            'defaultDueDate' => $today->modify(sprintf('+%d days', max(0, $paymentDays)))->format('Y-m-d'),
            'defaultInvoiceNumber' => sprintf('FV/%s/', $today->format('Y/m')),
        ]);
    }

    public function store(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/invoices/new');
        }

        $clientId = $request->inputInt('client_id', 0);
        $serviceId = $request->inputInt('client_service_id', 0);
        $invoiceNumber = $request->inputString('invoice_number');
        $issueDate = $request->inputString('issue_date');
        $dueDate = $request->inputString('due_date');
        $grossAmount = $request->inputFloat('gross_amount', 0.0);
        $status = InvoiceStatus::tryFrom($request->inputString('status', 'unpaid')) ?? InvoiceStatus::Unpaid;
        $notes = $request->inputString('notes');
        $updateServiceDates = $request->inputBool('update_service_dates');

        if ($clientId <= 0 || $invoiceNumber === '' || $issueDate === '' || $dueDate === '') {
            Flash::error('Uzupełnij wymagane pola: klient, numer faktury, data wystawienia i termin płatności.');
            return Response::redirect('/invoices/new?client_id=' . $clientId . '&service_id=' . $serviceId);
        }

        try {
            $this->invoices->createInvoice(
                $clientId,
                $serviceId > 0 ? $serviceId : null,
                $invoiceNumber,
                $issueDate,
                $dueDate,
                $grossAmount,
                $status,
                $notes,
                (int) $user['id'],
                $request->file('pdf_file'),
                $updateServiceDates,
            );
        } catch (\Throwable $e) {
            Flash::error($e->getMessage());
            return Response::redirect('/invoices/new?client_id=' . $clientId . '&service_id=' . $serviceId);
        }

        Flash::success('Dodano fakturę ' . $invoiceNumber . '.');
        $redirect = '/invoices?client_id=' . $clientId;
        if ($serviceId > 0) {
            $redirect .= '&service_id=' . $serviceId;
        }
        return Response::redirect($redirect);
    }

    public function toggleStatus(Request $request, int $invoiceId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }

        if ($this->checkCsrf($request)) {
            $newStatus = $this->invoices->togglePaidStatus($invoiceId);
            if ($newStatus !== null) {
                Flash::success(
                    $newStatus === InvoiceStatus::Paid
                        ? 'Oznaczono fakturę jako opłaconą.'
                        : 'Cofnięto status faktury na nieopłaconą.'
                );
            }
        }

        return $this->redirectBack($request, '/invoices');
    }

    public function uploadPdf(Request $request, int $invoiceId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }

        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return $this->redirectBack($request, '/invoices');
        }

        $file = $request->file('pdf_file');
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            Flash::error('Wybierz plik PDF do wgrania.');
            return $this->redirectBack($request, '/invoices');
        }

        try {
            $this->invoices->attachPdf($invoiceId, $file);
            Flash::success('Zapisano plik PDF dla faktury.');
        } catch (\Throwable $e) {
            Flash::error($e->getMessage());
        }

        return $this->redirectBack($request, '/invoices');
    }

    public function servePdf(Request $request, int $invoiceId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }

        $invoice = $this->invoices->findInvoice($invoiceId);
        $relative = is_array($invoice) && is_string($invoice['pdf_path'] ?? null) ? $invoice['pdf_path'] : '';
        $fullPath = $relative !== '' ? $this->invoices->resolvePdfPath($relative) : null;

        if ($invoice === null || $fullPath === null) {
            return Response::html('<h1>404 - Nie znaleziono pliku PDF</h1>', 404);
        }

        $filename = is_string($invoice['pdf_original_name'] ?? null) && $invoice['pdf_original_name'] !== ''
            ? $invoice['pdf_original_name']
            : ((string) $invoice['invoice_number'] . '.pdf');

        return Response::pdfFile($fullPath, $filename, $request->queryString('download') === '1');
    }

    public function delete(Request $request, int $invoiceId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }

        if ($this->checkCsrf($request)) {
            $this->invoices->deleteInvoice($invoiceId);
            Flash::success('Usunięto fakturę.');
        }

        return $this->redirectBack($request, '/invoices');
    }
}
