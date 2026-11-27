<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthService;
use App\Clients\ClientRepository;
use App\Domain\BillingCycle;
use App\Http\Request;
use App\Http\Response;
use App\Invoices\InvoiceRepository;
use App\Notifications\NotificationService;
use App\Support\Flash;
use App\View;

final class ClientController extends BaseController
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

        return $this->renderPage('clients/index', 'Klienci i Usługi', 'clients', $user, [
            'clients' => $this->clients->listAll(false),
            'servicesByClient' => $this->clients->listAllServicesGroupedByClient(),
        ]);
    }

    public function show(Request $request, int $clientId): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        $client = $this->clients->findClient($clientId);
        if ($client === null) {
            Flash::error('Nie znaleziono klienta.');
            return Response::redirect('/clients');
        }

        return $this->renderPage(
            'clients/show',
            'Klient: ' . (string) $client['name'],
            'clients',
            $user,
            [
                'client' => $client,
                'services' => $this->clients->listServicesForClient($clientId, false),
                'recentInvoices' => $this->invoices->filterInvoices($clientId, null, 'all', ''),
            ]
        );
    }

    public function storeClient(Request $request): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }
        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/clients');
        }

        $name = $request->inputString('name');
        if ($name === '') {
            Flash::error('Nazwa klienta jest wymagana.');
            return Response::redirect('/clients');
        }

        $id = $this->clients->createClient(
            $name,
            $request->inputString('tax_id'),
            $request->inputString('email'),
            $request->inputInt('default_payment_days', 14),
            $request->inputString('notes'),
        );

        Flash::success('Dodano klienta: ' . $name);
        return Response::redirect('/clients/' . $id);
    }

    public function updateClient(Request $request, int $clientId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }
        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/clients/' . $clientId);
        }

        $name = $request->inputString('name');
        if ($name === '') {
            Flash::error('Nazwa klienta nie może być pusta.');
            return Response::redirect('/clients/' . $clientId);
        }

        $this->clients->updateClient(
            $clientId,
            $name,
            $request->inputString('tax_id'),
            $request->inputString('email'),
            $request->inputInt('default_payment_days', 14),
            $request->inputString('notes'),
        );

        Flash::success('Zaktualizowano dane klienta.');
        return Response::redirect('/clients/' . $clientId);
    }

    public function toggleClient(Request $request, int $clientId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }
        if ($this->checkCsrf($request)) {
            $this->clients->toggleClientActive($clientId);
            Flash::success('Zmieniono status aktywności klienta.');
        }

        return $this->redirectBack($request, '/clients');
    }

    public function storeService(Request $request, int $clientId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }
        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/clients/' . $clientId);
        }

        $name = $request->inputString('name');
        if ($name === '') {
            Flash::error('Nazwa usługi jest wymagana.');
            return Response::redirect('/clients/' . $clientId);
        }

        $cycle = BillingCycle::tryFrom($request->inputString('billing_cycle', 'monthly')) ?? BillingCycle::Monthly;
        $this->clients->createService(
            $clientId,
            $name,
            $request->inputFloat('gross_amount', 0.0),
            $cycle,
            $request->inputString('last_invoiced_at'),
            $request->inputString('next_invoice_date'),
            $request->inputString('notes'),
        );

        Flash::success('Dodano usługę: ' . $name);
        return Response::redirect('/clients/' . $clientId);
    }

    public function updateService(Request $request, int $serviceId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }

        $service = $this->clients->findService($serviceId);
        if ($service === null) {
            Flash::error('Nie znaleziono usługi.');
            return Response::redirect('/clients');
        }

        $clientId = (int) $service['client_id'];
        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/clients/' . $clientId);
        }

        $name = $request->inputString('name');
        if ($name === '') {
            Flash::error('Nazwa usługi nie może być pusta.');
            return Response::redirect('/clients/' . $clientId);
        }

        $cycle = BillingCycle::tryFrom($request->inputString('billing_cycle', 'monthly')) ?? BillingCycle::Monthly;
        $this->clients->updateService(
            $serviceId,
            $name,
            $request->inputFloat('gross_amount', 0.0),
            $cycle,
            $request->inputString('last_invoiced_at'),
            $request->inputString('next_invoice_date'),
            $request->inputString('notes'),
        );

        Flash::success('Zaktualizowano usługę.');
        return Response::redirect('/clients/' . $clientId);
    }

    public function toggleService(Request $request, int $serviceId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }

        $service = $this->clients->findService($serviceId);
        if ($service !== null && $this->checkCsrf($request)) {
            $this->clients->toggleServiceActive($serviceId);
            Flash::success('Zmieniono status usługi.');
        }

        return $this->redirectBack($request, '/clients');
    }

    public function apiServices(Request $request, int $clientId): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::json(['error' => 'Unauthorized'], 401);
        }

        $client = $this->clients->findClient($clientId);
        $services = $this->clients->listServicesForClient($clientId, false);

        return Response::json([
            'client' => $client !== null ? [
                'id' => (int) $client['id'],
                'name' => (string) $client['name'],
                'default_payment_days' => (int) $client['default_payment_days'],
            ] : null,
            'services' => array_map(static fn (array $s): array => [
                'id' => (int) $s['id'],
                'name' => (string) $s['name'],
                'gross_amount' => (float) $s['gross_amount'],
                'billing_cycle' => (string) $s['billing_cycle'],
                'last_invoiced_at' => $s['last_invoiced_at'],
                'next_invoice_date' => $s['next_invoice_date'],
                'is_active' => (int) $s['is_active'] === 1,
            ], $services),
        ]);
    }
}
