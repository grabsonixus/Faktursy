<?php

declare(strict_types=1);

use App\Auth\AuthService;
use App\Bootstrap;
use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Router;
use App\View;

require_once dirname(__DIR__) . '/src/Bootstrap.php';

$config = Bootstrap::init(dirname(__DIR__));

/** @var array{host: string, port: int, database: string, username: string, password: string} $dbConfig */
$dbConfig = $config['db'];
/** @var array{base: string, templates: string, invoices: string, logs: string} $paths */
$paths = $config['paths'];

$db = new Database($dbConfig);
$view = new View($paths['templates']);
$auth = new AuthService(
    $db,
    is_int($config['remember_me_days'] ?? null) ? $config['remember_me_days'] : 90,
    ($config['session_cookie_secure'] ?? false) === true,
);

$router = new Router();

$router->get('/login', static function (Request $request) use ($auth, $view, $config): Response {
    if ($auth->currentUser($request) !== null) {
        return Response::redirect('/');
    }

    return Response::html($view->render('auth/login', [
        'appName' => (string) ($config['name'] ?? 'Faktursy'),
        'error' => null,
        'email' => '',
    ], null));
});

$router->post('/login', static function (Request $request) use ($auth, $view, $config): Response {
    $csrf = $request->inputString('_csrf');
    $email = $request->inputString('email');
    $password = $request->inputString('password');

    if (!View::verifyCsrf($csrf)) {
        return Response::html($view->render('auth/login', [
            'appName' => (string) ($config['name'] ?? 'Faktursy'),
            'error' => 'Sesja formularza wygasła. Spróbuj ponownie.',
            'email' => $email,
        ], null), 400);
    }

    if ($auth->attemptLogin($email, $password, $request->userAgent, true)) {
        return Response::redirect('/');
    }

    return Response::html($view->render('auth/login', [
        'appName' => (string) ($config['name'] ?? 'Faktursy'),
        'error' => 'Nieprawidłowy adres e-mail lub hasło.',
        'email' => $email,
    ], null), 401);
});

$router->post('/logout', static function (Request $request) use ($auth): Response {
    if (View::verifyCsrf($request->inputString('_csrf'))) {
        $auth->logout($request);
    }

    return Response::redirect('/login');
});

$router->get('/forgot-password', static function () use ($view, $config): Response {
    return Response::html($view->render('auth/forgot-password', [
        'appName' => (string) ($config['name'] ?? 'Faktursy'),
        'sent' => false,
    ], null));
});

$router->get('/', static function (Request $request) use ($auth, $view, $config): Response {
    $user = $auth->currentUser($request);
    if ($user === null) {
        return Response::redirect('/login');
    }

    return Response::html($view->render('dashboard/index', [
        'appName' => (string) ($config['name'] ?? 'Faktursy'),
        'pageTitle' => 'Pulpit',
        'activeNav' => 'dashboard',
        'user' => $user,
        'unreadNotificationsCount' => 0,
    ]));
});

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
