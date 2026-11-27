<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Support\Flash;

final class NotificationController extends BaseController
{
    public function index(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        return $this->renderPage('notifications/index', 'Powiadomienia', 'notifications', $user, [
            'notifications' => $this->notifications->listForUser((int) $user['id'], 100),
        ]);
    }

    public function dropdown(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::html('', 401);
        }

        $userId = (int) $user['id'];
        $items = $this->notifications->listForUser($userId, 12);

        return Response::html($this->view->renderPartial('notifications/_dropdown', [
            'notifications' => $items,
            'unreadCount' => $this->notifications->countUnread($userId),
        ]));
    }

    public function unreadPoll(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::json(['error' => 'Unauthorized'], 401);
        }

        $userId = (int) $user['id'];
        $unreadCount = $this->notifications->countUnread($userId);
        $latest = $this->notifications->listForUser($userId, 1);
        $first = $latest[0] ?? null;

        return Response::json([
            'unread_count' => $unreadCount,
            'inapp_enabled' => (int) ($user['notify_inapp_enabled'] ?? 1) === 1,
            'latest_unread' => ($first !== null && $first['read_at'] === null) ? [
                'id' => (int) $first['id'],
                'title' => (string) $first['title'],
                'message' => (string) $first['message'],
                'link_url' => (string) ($first['link_url'] ?? '/notifications'),
            ] : null,
        ]);
    }

    public function open(Request $request, int $notificationId): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        $userId = (int) $user['id'];
        $items = $this->notifications->listForUser($userId, 100);
        $target = '/notifications';
        foreach ($items as $item) {
            if ((int) $item['id'] === $notificationId) {
                if (is_string($item['link_url'] ?? null) && str_starts_with($item['link_url'], '/')) {
                    $target = $item['link_url'];
                }
                break;
            }
        }

        $this->notifications->markRead($userId, $notificationId);
        return Response::redirect($target);
    }

    public function markRead(Request $request, int $notificationId): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        if ($this->checkCsrf($request)) {
            $this->notifications->markRead((int) $user['id'], $notificationId);
        }

        return $this->redirectBack($request, '/notifications');
    }

    public function markAllRead(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        if ($this->checkCsrf($request)) {
            $this->notifications->markAllRead((int) $user['id']);
            Flash::success('Wszystkie powiadomienia oznaczono jako przeczytane.');
        }

        return $this->redirectBack($request, '/notifications');
    }

    public function refreshNow(Request $request): Response
    {
        $user = $this->userOrNull($request);
        if ($user === null) {
            return Response::redirect('/login');
        }

        if ($this->checkCsrf($request)) {
            $res = $this->notifications->processForUser($user, false);
            Flash::success(sprintf(
                'Sprawdzono terminy: %d usług do wystawienia, %d faktur po terminie.',
                $res['due_services'],
                $res['overdue_invoices']
            ));
        }

        return $this->redirectBack($request, '/notifications');
    }
}
