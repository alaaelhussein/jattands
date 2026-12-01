<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Models\Block;
use App\Models\Message;
use App\Models\Report;
use App\Models\SharedTable;
use App\Models\User;

/**
 * Signalement d'un profil, d'une table ou d'un message, et blocage d'un membre.
 */
final class ReportController
{
    /** POST /api/reports */
    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        RateLimiter::guard('report', (string) $user['id'], 10, 60, 'Trop de signalements en peu de temps. Écris-nous si c\'est urgent.');

        $reason = $request->str('reason');
        $details = $request->str('details');
        if (!isset(Report::REASONS[$reason])) {
            throw new HttpException(422, 'Choisis un motif.', ['reason' => 'Choisis un motif.']);
        }
        if (mb_strlen($details) > 1000) {
            throw new HttpException(422, '1000 caractères au maximum.', ['details' => '1000 caractères au maximum.']);
        }

        $data = ['reporter_id' => (int) $user['id'], 'reason' => $reason, 'details' => $details];

        if ($messageId = $request->int('message_id')) {
            $message = Message::find($messageId) ?? throw new HttpException(404, 'Message introuvable.');
            $table = SharedTable::find((int) $message['table_id']);
            // On ne signale que ce qu'on a pu lire.
            if ($table === null || !SharedTable::isParticipant($table, (int) $user['id'])) {
                throw new HttpException(403, 'Action non autorisée.');
            }
            $data += ['message_id' => $messageId, 'table_id' => (int) $message['table_id'], 'reported_user_id' => (int) $message['sender_id']];
        } elseif ($tableId = $request->int('table_id')) {
            $table = SharedTable::find($tableId) ?? throw new HttpException(404, 'Table introuvable.');
            $data += ['table_id' => $tableId, 'reported_user_id' => (int) $table['host_id']];
        } elseif ($reportedId = $request->int('reported_user_id')) {
            User::find($reportedId) ?? throw new HttpException(404, 'Membre introuvable.');
            $data += ['reported_user_id' => $reportedId];
        } else {
            throw new HttpException(422, 'Précise ce que tu signales.');
        }

        if (($data['reported_user_id'] ?? null) === (int) $user['id']) {
            throw new HttpException(422, 'Tu ne peux pas te signaler toi-même.');
        }

        Report::create($data);
        Response::json(['message' => 'Merci. Ton signalement est transmis à l\'équipe de modération, qui le traitera rapidement.'], 201);
    }

    /** POST /api/blocks/{userId} — bascule bloquer / débloquer. */
    public function toggleBlock(Request $request): void
    {
        $user = Auth::requireUser();
        $targetId = $request->param('userId');
        if ($targetId === (int) $user['id']) {
            throw new HttpException(422, 'Tu ne peux pas te bloquer toi-même.');
        }
        User::find($targetId) ?? throw new HttpException(404, 'Membre introuvable.');

        if (Block::exists((int) $user['id'], $targetId)) {
            Block::remove((int) $user['id'], $targetId);
            Response::json(['blocked' => false, 'message' => 'Membre débloqué.']);
        }
        Block::add((int) $user['id'], $targetId);
        Response::json(['blocked' => true, 'message' => 'Membre bloqué. Vous ne verrez plus vos profils ni vos tables.', 'redirect' => '/tables']);
    }
}
