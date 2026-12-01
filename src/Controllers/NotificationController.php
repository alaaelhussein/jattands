<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\NotificationService;

final class NotificationController
{
    /** GET /notifications — la consultation marque tout comme lu. */
    public function page(Request $request): void
    {
        $user = Auth::requireUser();
        $items = NotificationService::forUser((int) $user['id']);
        NotificationService::markAllRead((int) $user['id']);
        View::render('notifications/index', ['title' => 'Notifications', 'items' => $items]);
    }

    /** GET /api/notifications */
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $items = array_map(static function (array $n): array {
            $d = NotificationService::describe($n['type'], json_decode($n['payload'], true) ?: []);
            return ['id' => (int) $n['id'], 'type' => $n['type'], 'read' => $n['read_at'] !== null, 'created_at' => $n['created_at']] + $d;
        }, NotificationService::forUser((int) $user['id']));
        Response::json(['items' => $items, 'unread' => NotificationService::unreadCount((int) $user['id'])]);
    }

    /** POST /api/notifications/read */
    public function markRead(Request $request): void
    {
        $user = Auth::requireUser();
        NotificationService::markAllRead((int) $user['id']);
        Response::json(['message' => 'Notifications lues.']);
    }
}
