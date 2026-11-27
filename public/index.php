<?php

declare(strict_types=1);

use App\Auth\AuthService;
use App\Bootstrap;
use App\Clients\ClientRepository;
use App\Controllers\AuthController;
use App\Controllers\ClientController;
use App\Controllers\DashboardController;
use App\Controllers\InvoiceController;
use App\Controllers\NotificationController;
use App\Controllers\SettingsController;
use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Invoices\InvoiceRepository;
use App\Mail\MailService;
use App\Notifications\NotificationService;
use App\Router;
use App\Settings\SettingsRepository;
use App\View;

require_once dirname(__DIR__) . '/src/Bootstrap.php';

$config = Bootstrap::init(dirname(__DIR__));

/** @var array{host: string, port: int, database: string, username: string, password: string} $dbConfig */
$dbConfig = $config['db'];
/** @var array{base: string, templates: string, invoices: string, logs: string} $paths */
$paths = $config['paths'];
/** @var array<string, mixed> $mailConfig */
$mailConfig = is_array($config['mail'] ?? null) ? $config['mail'] : [];

$appName = is_string($config['name'] ?? null) ? $config['name'] : 'Faktursy';
$appUrl = is_string($config['url'] ?? null) ? $config['url'] : 'http://localhost:8000';

$db = new Database($dbConfig);
$view = new View($paths['templates']);
$auth = new AuthService(
    $db,
    is_int($config['remember_me_days'] ?? null) ? $config['remember_me_days'] : 90,
    ($config['session_cookie_secure'] ?? false) === true,
);
$settingsRepo = new SettingsRepository($db, $mailConfig);
$mailer = new MailService($settingsRepo);
$clientsRepo = new ClientRepository($db);
$invoicesRepo = new InvoiceRepository($db, $clientsRepo, $paths['invoices']);
$notificationService = new NotificationService($db, $mailer, $appUrl, $appName);

$authCtrl = new AuthController($auth, $view, $notificationService, $appName, $appUrl, $mailer);
$dashboardCtrl = new DashboardController($auth, $view, $notificationService, $appName, $appUrl, $invoicesRepo);
$clientCtrl = new ClientController($auth, $view, $notificationService, $appName, $appUrl, $clientsRepo, $invoicesRepo);
$invoiceCtrl = new InvoiceController($auth, $view, $notificationService, $appName, $appUrl, $clientsRepo, $invoicesRepo);
$notifCtrl = new NotificationController($auth, $view, $notificationService, $appName, $appUrl);
$settingsCtrl = new SettingsController($auth, $view, $notificationService, $appName, $appUrl, $settingsRepo, $mailer);

$router = new Router();

// Autoryzacja (bez rejestracji)
$router->get('/login', static fn (Request $req): Response => $authCtrl->showLogin($req));
$router->post('/login', static fn (Request $req): Response => $authCtrl->login($req));
$router->post('/logout', static fn (Request $req): Response => $authCtrl->logout($req));
$router->get('/forgot-password', static fn (): Response => $authCtrl->showForgotPassword());
$router->post('/forgot-password', static fn (Request $req): Response => $authCtrl->sendPasswordReset($req));
$router->get('/reset-password', static fn (Request $req): Response => $authCtrl->showResetPassword($req));
$router->post('/reset-password', static fn (Request $req): Response => $authCtrl->resetPassword($req));

// Pulpit
$router->get('/', static fn (Request $req): Response => $dashboardCtrl->index($req));

// Klienci i Usługi
$router->get('/clients', static fn (Request $req): Response => $clientCtrl->index($req));
$router->post('/clients', static fn (Request $req): Response => $clientCtrl->storeClient($req));
$router->get('/clients/{id}', static fn (Request $req, array $p): Response => $clientCtrl->show($req, (int) $p['id']));
$router->post('/clients/{id}/update', static fn (Request $req, array $p): Response => $clientCtrl->updateClient($req, (int) $p['id']));
$router->post('/clients/{id}/toggle', static fn (Request $req, array $p): Response => $clientCtrl->toggleClient($req, (int) $p['id']));
$router->post('/clients/{id}/services', static fn (Request $req, array $p): Response => $clientCtrl->storeService($req, (int) $p['id']));
$router->post('/services/{id}/update', static fn (Request $req, array $p): Response => $clientCtrl->updateService($req, (int) $p['id']));
$router->post('/services/{id}/toggle', static fn (Request $req, array $p): Response => $clientCtrl->toggleService($req, (int) $p['id']));
$router->get('/api/clients/{id}/services', static fn (Request $req, array $p): Response => $clientCtrl->apiServices($req, (int) $p['id']));

// Faktury i PDF
$router->get('/invoices', static fn (Request $req): Response => $invoiceCtrl->index($req));
$router->get('/invoices/new', static fn (Request $req): Response => $invoiceCtrl->createForm($req));
$router->post('/invoices', static fn (Request $req): Response => $invoiceCtrl->store($req));
$router->post('/invoices/{id}/toggle-status', static fn (Request $req, array $p): Response => $invoiceCtrl->toggleStatus($req, (int) $p['id']));
$router->post('/invoices/{id}/pdf', static fn (Request $req, array $p): Response => $invoiceCtrl->uploadPdf($req, (int) $p['id']));
$router->get('/invoices/{id}/pdf', static fn (Request $req, array $p): Response => $invoiceCtrl->servePdf($req, (int) $p['id']));
$router->post('/invoices/{id}/delete', static fn (Request $req, array $p): Response => $invoiceCtrl->delete($req, (int) $p['id']));

// Powiadomienia (in-app jak YT/Teams)
$router->get('/notifications', static fn (Request $req): Response => $notifCtrl->index($req));
$router->get('/notifications/dropdown', static fn (Request $req): Response => $notifCtrl->dropdown($req));
$router->get('/api/notifications/unread', static fn (Request $req): Response => $notifCtrl->unreadPoll($req));
$router->get('/notifications/{id}/open', static fn (Request $req, array $p): Response => $notifCtrl->open($req, (int) $p['id']));
$router->post('/notifications/{id}/read', static fn (Request $req, array $p): Response => $notifCtrl->markRead($req, (int) $p['id']));
$router->post('/notifications/read-all', static fn (Request $req): Response => $notifCtrl->markAllRead($req));
$router->post('/notifications/refresh', static fn (Request $req): Response => $notifCtrl->refreshNow($req));

// Ustawienia
$router->get('/settings', static fn (Request $req): Response => $settingsCtrl->index($req));
$router->post('/settings/profile', static fn (Request $req): Response => $settingsCtrl->saveProfile($req));
$router->post('/settings/password', static fn (Request $req): Response => $settingsCtrl->changePassword($req));
$router->post('/settings/smtp', static fn (Request $req): Response => $settingsCtrl->saveSmtp($req));
$router->post('/settings/test-email', static fn (Request $req): Response => $settingsCtrl->sendTestEmail($req));

$request = Request::capture();

try {
    $response = $router->dispatch($request);
    $response->send();
} catch (Throwable $e) {
    $debug = ($config['debug'] ?? false) === true;
    $body = $debug
        ? '<pre>' . View::e($e->getMessage() . "\n\n" . $e->getTraceAsString()) . '</pre>'
        : '<h1>Wystąpił błąd aplikacji</h1><p>Sprawdź konfigurację połączenia z bazą danych w pliku <code>.env</code>.</p>';

    Response::html($body, 500)->send();
}
