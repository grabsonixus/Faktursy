<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthService;
use App\Http\Request;
use App\Http\Response;
use App\Invoices\InvoiceRepository;
use App\Notifications\NotificationService;
use App\View;

final class DashboardController extends BaseController
{
    public function __construct(
        AuthService $auth,
        View $view,
        NotificationService $notifications,
        string $appName,
        string $appUrl,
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

        $daysBefore = max(0, (int) ($user['notify_days_before'] ?? 3));
        $stats = $this->invoices->getDashboardStats($daysBefore);
        $dueServices = $this->invoices->listServicesDueToIssue(max(14, $daysBefore));
        $unpaidInvoices = $this->invoices->listUnpaidInvoices(30);

        return $this->renderPage('dashboard/index', 'Pulpit', 'dashboard', $user, [
            'stats' => $stats,
            'daysBefore' => $daysBefore,
            'dueServices' => $dueServices,
            'unpaidInvoices' => $unpaidInvoices,
        ]);
    }
}
