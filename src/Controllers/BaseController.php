<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthService;
use App\Http\Request;
use App\Http\Response;
use App\Notifications\NotificationService;
use App\Support\Flash;
use App\View;

abstract class BaseController
{
    public function __construct(
        protected readonly AuthService $auth,
        protected readonly View $view,
        protected readonly NotificationService $notifications,
        protected readonly string $appName,
        protected readonly string $appUrl,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function userOrNull(Request $request): ?array
    {
        return $this->auth->currentUser($request);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $data
     */
    protected function renderPage(
        string $template,
        string $pageTitle,
        string $activeNav,
        array $user,
        array $data = [],
        int $status = 200,
    ): Response {
        $userId = (int) $user['id'];

        $html = $this->view->render($template, array_merge($data, [
            'appName' => $this->appName,
            'pageTitle' => $pageTitle,
            'activeNav' => $activeNav,
            'user' => $user,
            'unreadNotificationsCount' => $this->notifications->countUnread($userId),
            'flashes' => Flash::pull(),
        ]));

        return Response::html($html, $status);
    }

    protected function checkCsrf(Request $request): bool
    {
        return View::verifyCsrf($request->inputString('_csrf'));
    }

    protected function redirectBack(Request $request, string $fallback = '/'): Response
    {
        $referer = is_string($_SERVER['HTTP_REFERER'] ?? null) ? $_SERVER['HTTP_REFERER'] : '';
        if ($referer !== '') {
            $parsed = parse_url($referer);
            if (is_array($parsed) && is_string($parsed['path'] ?? null)) {
                $target = $parsed['path'];
                if (is_string($parsed['query'] ?? null) && $parsed['query'] !== '') {
                    $target .= '?' . $parsed['query'];
                }
                return Response::redirect($target);
            }
        }

        return Response::redirect($fallback);
    }
}
