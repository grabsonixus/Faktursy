<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthService;
use App\Http\Request;
use App\Http\Response;
use App\Mail\MailService;
use App\Notifications\NotificationService;
use App\Settings\SettingsRepository;
use App\Support\Flash;
use App\View;

final class SettingsController extends BaseController
{
    public function __construct(
        AuthService $auth,
        View $view,
        NotificationService $notifications,
        string $appName,
        string $appUrl,
        private readonly SettingsRepository $settings,
        private readonly MailService $mailer,
    ) {
        parent::__construct($auth, $view, $notifications, $appName, $appUrl);
    }

    public function index(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        return $this->renderPage('settings/index', 'Ustawienia', 'settings', $user, [
            'mailConfig' => $this->settings->getMailConfig(),
        ]);
    }

    public function saveProfile(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/settings');
        }

        $ok = $this->auth->updateProfileAndNotifications(
            (int) $user['id'],
            $request->inputString('name'),
            $request->inputString('email'),
            $request->inputBool('notify_email_enabled'),
            $request->inputBool('notify_inapp_enabled'),
            $request->inputInt('notify_hour', 10),
            $request->inputInt('notify_days_before', 3),
            $request->inputBool('notify_overdue_enabled'),
        );

        if ($ok) {
            Flash::success('Zapisano ustawienia konta i powiadomień.');
        } else {
            Flash::error('Sprawdź poprawność imienia i adresu e-mail.');
        }

        return Response::redirect('/settings');
    }

    public function changePassword(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/settings');
        }

        $current = $request->inputRaw('current_password');
        $new = $request->inputRaw('new_password');
        $confirm = $request->inputRaw('new_password_confirm');

        if (mb_strlen($new) < 8) {
            Flash::error('Nowe hasło musi mieć co najmniej 8 znaków.');
            return Response::redirect('/settings');
        }

        if ($new !== $confirm) {
            Flash::error('Nowe hasła nie są identyczne.');
            return Response::redirect('/settings');
        }

        if (!$this->auth->changePassword((int) $user['id'], $current, $new)) {
            Flash::error('Obecne hasło jest nieprawidłowe.');
            return Response::redirect('/settings');
        }

        Flash::success('Hasło zostało zmienione.');
        return Response::redirect('/settings');
    }

    public function saveSmtp(Request $request): Response
    {
        if ($this->userOrNull($request) === null) {
            return Response::redirect('/login');
        }

        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/settings');
        }

        $this->settings->saveMailConfig([
            'host' => $request->inputString('mail_host'),
            'port' => $request->inputInt('mail_port', 587),
            'username' => $request->inputString('mail_username'),
            'password' => $request->inputRaw('mail_password'),
            'encryption' => $request->inputString('mail_encryption', 'tls'),
            'from_address' => $request->inputString('mail_from_address'),
            'from_name' => $request->inputString('mail_from_name', $this->appName),
        ]);

        Flash::success('Zapisano konfigurację SMTP.');
        return Response::redirect('/settings');
    }

    public function sendTestEmail(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        if (!$this->checkCsrf($request)) {
            Flash::error('Nieprawidłowy token formularza.');
            return Response::redirect('/settings');
        }

        try {
            $this->mailer->send(
                (string) $user['email'],
                (string) $user['name'],
                '[' . $this->appName . '] Testowa wiadomość e-mail',
                '<p>Konfiguracja SMTP w <strong>' . View::e($this->appName) . '</strong> działa prawidłowo.</p>',
                'Konfiguracja SMTP w ' . $this->appName . ' działa prawidłowo.'
            );
            Flash::success('Wysłano testowy e-mail na adres ' . (string) $user['email'] . '.');
        } catch (\Throwable $e) {
            Flash::error('Błąd wysyłki testowego e-maila: ' . $e->getMessage());
        }

        return Response::redirect('/settings');
    }
}
