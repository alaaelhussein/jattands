<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Message;
use App\Models\Report;
use App\Models\SharedTable;

/**
 * Chat de groupe de la table : hôte et personnes acceptées seulement, fermé 24 h après la table.
 * Mise à jour par polling (GET ?after=id toutes les 10 s).
 */
final class ChatController
{
    public const CLOSE_AFTER_HOURS = 24;
    public const MAX_LENGTH = 1000;

    /** GET /tables/{id}/chat */
    public function page(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::authorize($request->param('id'), $user);
        View::render('chat/show', [
            'title' => 'Chat · ' . $table['restaurant_name'],
            'table' => $table,
            'messages' => Message::after((int) $table['id'], 0, 200),
            'open' => self::isOpen($table),
            'userId' => (int) $user['id'],
            'reasons' => Report::REASONS,
            'scripts' => ['chat.js'],
        ]);
    }

    /** GET /api/tables/{id}/messages?after= */
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::authorize($request->param('id'), $user);
        $after = max(0, (int) $request->query('after', '0'));
        $messages = array_map(static fn (array $m): array => [
            'id' => (int) $m['id'],
            'sender_id' => (int) $m['sender_id'],
            'first_name' => $m['first_name'],
            'is_host' => (bool) $m['is_host'],
            'is_me' => (int) $m['sender_id'] === (int) $user['id'],
            'content' => $m['content'],
            'time' => format_time($m['created_at']),
        ], Message::after((int) $table['id'], $after));
        Response::json(['messages' => $messages, 'open' => self::isOpen($table)]);
    }

    /** POST /api/tables/{id}/messages */
    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::authorize($request->param('id'), $user);
        if (!self::isOpen($table)) {
            throw new HttpException(409, 'Le chat de cette table est fermé.');
        }
        $content = $request->str('content');
        if ($content === '' || mb_strlen($content) > self::MAX_LENGTH) {
            throw new HttpException(422, 'Ton message doit faire entre 1 et ' . self::MAX_LENGTH . ' caractères.', ['content' => 'Message vide ou trop long.']);
        }
        RateLimiter::guard('chat', (string) $user['id'], 30, 1, 'Tu envoies beaucoup de messages. Attends un instant.');
        $id = Message::create((int) $table['id'], (int) $user['id'], $content);
        Response::json(['id' => $id], 201);
    }

    private static function authorize(int $tableId, array $user): array
    {
        $table = SharedTable::find($tableId) ?? throw new HttpException(404, 'Table introuvable.');
        if (!SharedTable::isParticipant($table, (int) $user['id'])) {
            throw new HttpException(403, 'Le chat est réservé à l\'hôte et aux personnes acceptées.');
        }
        return $table;
    }

    private static function isOpen(array $table): bool
    {
        return $table['status'] !== 'cancelled'
            && new \DateTimeImmutable($table['starts_at']) > now()->modify('-' . self::CLOSE_AFTER_HOURS . ' hours');
    }
}
