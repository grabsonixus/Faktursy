<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthService;
use App\Http\Request;
use App\Http\Response;
use App\Mail\MailService;
use App\Notifications\NotificationService;
use App\Support\Flash;
use App\View;

final class AuthController extends BaseController
{
    public function __construct(
        AuthService $auth,
        View $view,
        NotificationService $notifications,
        string $appName,
        string $appUrl,
        private readonly MailService $mailer,
    ) {
        parent::__construct($auth, $view, $notifications, $appName, $appUrl);
    }

    public function showLogin(Request $request): Response
    {
        if ($this->userOrNull($request) !== null) {
            return Response::redirect('/');
        }

        return Response::html($this->view->render('auth/login', [
            'appName' => $this->appName,
            'error' => null,
            'email' => '',
            'flashes' => Flash::pull(),
        ], null));
    }

    public function login(Request $request): Response
    {
        $email = $request->inputString('email');
        $password = $request->inputRaw('password');

        if (!$this->checkCsrf($request)) {
            return Response::html($this->view->render('auth/login', [
                'appName' => $this->appName,
                'error' => 'Sesja formularza wygasła. Spróbuj ponownie.',
                'email' => $email,
                'flashes' => [],
            ], null), 400);
        }

        if ($this->auth->attemptLogin($email, $password, $request->userAgent, true)) {
            return Response::redirect('/');
        }

        return Response::html($this->view->render('auth/login', [
            'appName' => $this->appName,
            'error' => 'Nieprawidłowy adres e-mail lub hasło.',
            'email' => $email,
            'flashes' => [],
        ], null), 401);
    }

    public function logout(Request $request): Response
    {
        if ($this->checkCsrf($request)) {
            $this->auth->logout($request);
        }

        return Response::redirect('/login');
    }

    public function showForgotPassword(): Response
    {
        return Response::html($this->view->render('auth/forgot-password', [
            'appName' => $this->appName,
            'sent' => false,
            'error' => null,
        ], null));
    }

    public function sendPasswordReset(Request $request): Response
    {
        if (!$this->checkCsrf($request)) {
            return Response::html($this->view->render('auth/forgot-password', [
                'appName' => $this->appName,
                'sent' => false,
                'error' => 'Sesja formularza wygasła. Spróbuj ponownie.',
            ], null), 400);
        }

        $email = $request->inputString('email');
        $resetData = $this->auth->createPasswordResetToken($email);

        if ($resetData !== null) {
            $resetLink = $this->appUrl . '/reset-password?token=' . urlencode($resetData['token']);
            $subject = '[' . $this->appName . '] Resetowanie hasła';
            $html = '<div style="font-family:Inter,Arial,sans-serif;color:#0f172a;max-width:520px;">'
                . '<h2>Resetowanie hasła</h2>'
                . '<p>Otrzymaliśmy prośbę o ustawienie nowego hasła dla Twojego konta w ' . View::e($this->appName) . '.</p>'
                . '<p style="margin:24px 0;"><a href="' . View::e($resetLink) . '" style="background:#2563eb;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;">Ustaw nowe hasło</a></p>'
                . '<p style="font-size:13px;color:#64748b;">Link jest ważny przez 60 minut. Jeśli to nie Ty wysłałeś prośbę, zignoruj tę wiadomość.</p>'
                . '</div>';
            $text = "Resetowanie hasła w {$this->appName}\n\nOtwórz link (ważny 60 minut):\n{$resetLink}\n";

            try {
                $this->mailer->send($resetData['email'], $resetData['name'], $subject, $html, $text);
            } catch (\Throwable $e) {
                return Response::html($this->view->render('auth/forgot-password', [
                    'appName' => $this->appName,
                    'sent' => false,
                    'error' => 'Nie udało się wysłać wiadomości e-mail (sprawdź konfigurację SMTP): ' . $e->getMessage(),
                ], null), 500);
            }
        }

        return Response::html($this->view->render('auth/forgot-password', [
            'appName' => $this->appName,
            'sent' => true,
            'error' => null,
        ], null));
    }

    public function showResetPassword(Request $request): Response
    {
        $token = $request->queryString('token');
        $valid = $this->auth->findValidResetToken($token);

        return Response::html($this->view->render('auth/reset-password', [
            'appName' => $this->appName,
            'token' => $token,
            'tokenValid' => $valid !== null,
            'error' => null,
        ], null));
    }

    public function resetPassword(Request $request): Response
    {
        $token = $request->inputString('token');
        $password = $request->inputRaw('password');
        $confirm = $request->inputRaw('password_confirm');

        if (!$this->checkCsrf($request)) {
            return Response::html($this->view->render('auth/reset-password', [
                'appName' => $this->appName,
                'token' => $token,
                'tokenValid' => $this->auth->findValidResetToken($token) !== null,
                'error' => 'Sesja formularza wygasła. Spróbuj ponownie.',
            ], null), 400);
        }

        if (mb_strlen($password) < 8) {
            return Response::html($this->view->render('auth/reset-password', [
                'appName' => $this->appName,
                'token' => $token,
                'tokenValid' => true,
                'error' => 'Nowe hasło musi mieć co najmniej 8 znaków.',
            ], null), 422);
        }

        if ($password !== $confirm) {
            return Response::html($this->view->render('auth/reset-password', [
                'appName' => $this->appName,
                'token' => $token,
                'tokenValid' => true,
                'error' => 'Podane hasła nie są identyczne.',
            ], null), 422);
        }

        if (!$this->auth->resetPasswordWithToken($token, $password)) {
            return Response::html($this->view->render('auth/reset-password', [
                'appName' => $this->appName,
                'token' => $token,
                'tokenValid' => false,
                'error' => 'Link resetujący wygasł lub został już użyty.',
            ], null), 400);
        }

        Flash::success('Hasło zostało zmienione. Możesz się teraz zalogować.');
        return Response::redirect('/login');
    }
}
