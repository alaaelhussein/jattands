<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Mailer;
use App\Models\User;

/**
 * Une ligne dans `notifications` par événement, puis un e-mail.
 * Les e-mails ne contiennent ni pièce d'identité ni information inutile sur les autres participants.
 */
final class NotificationService
{
    /** Types liés à une table : l'e-mail rappelle les règles de sécurité. */
    private const TABLE_TYPES = ['application_accepted', 'table_updated', 'table_cancelled', 'reminder_24h', 'reminder_2h'];

    public static function notify(int $userId, string $type, array $payload = []): void
    {
        $id = Database::insert('notifications', [
            'user_id' => $userId,
            'type' => $type,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);

        $user = User::find($userId);
        if ($user === null || $user['status'] === 'banned') {
            return;
        }
        if (self::email($user, $type, $payload)) {
            Database::run('UPDATE notifications SET emailed_at = NOW() WHERE id = ?', [$id]);
        }
    }

    /** @param int[] $userIds */
    public static function notifyMany(array $userIds, string $type, array $payload = []): void
    {
        foreach (array_unique($userIds) as $userId) {
            self::notify((int) $userId, $type, $payload);
        }
    }

    /** @return array{title: string, body: string, link: ?string} */
    public static function describe(string $type, array $p): array
    {
        $where = isset($p['restaurant']) ? $p['restaurant'] . ', ' . format_table_date((string) $p['starts_at']) : '';
        $link = isset($p['table_id']) ? '/tables/' . (int) $p['table_id'] : null;

        return match ($type) {
            'application_new' => ['title' => 'Nouvelle candidature', 'body' => "Quelqu'un souhaite rejoindre ta table ($where). C'est toi qui décides.", 'link' => $link],
            'application_accepted' => ['title' => 'Tu as une place !', 'body' => "Ta candidature est acceptée ($where). Le chat de la table est ouvert.", 'link' => $link],
            'application_refused' => ['title' => 'Candidature déclinée', 'body' => "Ta candidature pour la table ($where) n'a pas été retenue. D'autres tables t'attendent.", 'link' => '/tables'],
            'application_withdrawn' => ['title' => 'Une place se libère', 'body' => "Une personne s'est retirée de ta table ($where).", 'link' => $link],
            'table_updated' => ['title' => 'Table modifiée', 'body' => "L'hôte a modifié la table ($where). Si ça ne te convient plus, tu peux te retirer sans pénalité.", 'link' => $link],
            'table_cancelled' => ['title' => 'Table annulée', 'body' => "La table ($where) est annulée. Désolé pour ce contretemps.", 'link' => '/tables'],
            'reminder_24h' => ['title' => 'C\'est demain', 'body' => "Rappel : ta table ($where) a lieu dans moins de 24 h.", 'link' => $link],
            'reminder_2h' => ['title' => 'C\'est bientôt', 'body' => "Rappel : ta table ($where) commence dans moins de 2 h. Bon repas !", 'link' => $link],
            'attendance_request' => ['title' => 'Comment s\'est passée ta table ?', 'body' => "Confirme ta présence à la table ($where).", 'link' => $link],
            'identity_approved' => ['title' => 'Identité vérifiée', 'body' => 'Ton identité est vérifiée. Tu peux publier une table et demander une place. Tes documents ont été supprimés.', 'link' => '/tables'],
            'identity_rejected' => ['title' => 'Vérification refusée', 'body' => 'Ta vérification n\'a pas pu être validée' . (!empty($p['reason']) ? ' : ' . $p['reason'] : '') . '. Tes documents ont été supprimés, tu peux refaire une demande.', 'link' => '/profil/verification'],
            'warning' => ['title' => 'Avertissement', 'body' => 'Plusieurs annulations tardives ou absences ont été enregistrées sur ton compte. Pense à prévenir le plus tôt possible : au-delà, ton compte peut être suspendu.', 'link' => '/profil'],
            'admin_warning' => ['title' => 'Message de la modération', 'body' => (string) ($p['message'] ?? 'Merci de respecter les règles de jttends.'), 'link' => '/securite'],
            'account_suspended' => ['title' => 'Compte suspendu', 'body' => 'Ton compte jttends est suspendu. Tes tables ouvertes ont été annulées. Réponds à cet e-mail pour en parler.', 'link' => null],
            default => ['title' => 'jttends', 'body' => '', 'link' => $link],
        };
    }

    private static function email(array $user, string $type, array $payload): bool
    {
        $d = self::describe($type, $payload);
        $safety = in_array($type, self::TABLE_TYPES, true);
        return Mailer::send(
            $user['email'],
            $d['title'] . ' · jttends',
            self::html($user['first_name'], $d, $safety),
            self::text($user['first_name'], $d, $safety)
        );
    }

    public static function safetyLines(): array
    {
        return [
            'Le repas a lieu dans un restaurant, un lieu public.',
            'Garde ton adresse pour toi et préviens un proche de ta sortie.',
            'Tu peux partir à tout moment, sans te justifier.',
            'Chacun paie sa part : rien ne passe par l\'application.',
        ];
    }

    public static function text(string $firstName, array $d, bool $safety = false): string
    {
        $text = "Bonjour $firstName,\n\n{$d['body']}\n";
        if ($d['link'] !== null) {
            $text .= "\n" . app_url($d['link']) . "\n";
        }
        if ($safety) {
            $text .= "\nRappel de sécurité :\n- " . implode("\n- ", self::safetyLines()) . "\n";
        }
        return $text . "\n— jttends · Ensemble on peut aller plus loin\n";
    }

    public static function html(string $firstName, array $d, bool $safety = false): string
    {
        $button = $d['link'] !== null
            ? '<p style="margin:24px 0"><a href="' . e(app_url($d['link'])) . '" style="display:inline-block;padding:14px 24px;border-radius:999px;background:#b4472a;color:#ffffff;text-decoration:none;font-weight:600">Ouvrir jttends</a></p>'
            : '';
        $note = '';
        if ($safety) {
            $items = implode('', array_map(static fn (string $l): string => '<li style="margin:4px 0">' . e($l) . '</li>', self::safetyLines()));
            $note = '<div style="margin-top:24px;padding:16px 20px;border-radius:16px;background:#dcebe4;color:#2a211b"><strong>Rappel de sécurité</strong><ul style="margin:8px 0 0;padding-left:20px">' . $items . '</ul></div>';
        }
        return '<!doctype html><html lang="fr"><body style="margin:0;background:#fbf6ee;font-family:Figtree,Segoe UI,Arial,sans-serif;color:#2a211b">'
            . '<div style="max-width:560px;margin:0 auto;padding:32px 20px">'
            . '<p style="font-family:Georgia,serif;font-size:26px;font-weight:600;margin:0 0 24px">jttends</p>'
            . '<div style="background:#fffdf9;border:1px solid #e6dac8;border-radius:24px;padding:24px">'
            . '<h1 style="font-family:Georgia,serif;font-size:22px;margin:0 0 12px">' . e($d['title']) . '</h1>'
            . '<p style="margin:0 0 8px">Bonjour ' . e($firstName) . ',</p>'
            . '<p style="margin:0;line-height:24px">' . e($d['body']) . '</p>' . $button . $note . '</div>'
            . '<p style="color:#6b5d52;font-size:14px;margin-top:24px">Ensemble on peut aller plus loin.</p>'
            . '</div></body></html>';
    }

    public static function forUser(int $userId, int $limit = 50): array
    {
        return Database::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ?', [$userId, $limit]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function markAllRead(int $userId): void
    {
        Database::run('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }
}
