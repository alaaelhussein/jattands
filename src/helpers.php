<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;

/** Échappe toute sortie HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function app_url(string $path = ''): string
{
    return rtrim((string) Config::get('app.url'), '/') . $path;
}

function now(): DateTimeImmutable
{
    return new DateTimeImmutable('now');
}

function db_now(): string
{
    return now()->format('Y-m-d H:i:s');
}

/** « Jeu. 6 nov. · 19 h 30 » */
function format_table_date(string $datetime): string
{
    $days = ['Dim.', 'Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.'];
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $d = new DateTimeImmutable($datetime);
    return sprintf(
        '%s %d %s · %d h %s',
        $days[(int) $d->format('w')],
        (int) $d->format('j'),
        $months[(int) $d->format('n') - 1],
        (int) $d->format('G'),
        $d->format('i')
    );
}

/** « 18 h 05 » ou « 6 nov. · 18 h 05 » si ce n'est pas aujourd'hui. */
function format_time(string $datetime): string
{
    $d = new DateTimeImmutable($datetime);
    $time = sprintf('%d h %s', (int) $d->format('G'), $d->format('i'));
    if ($d->format('Y-m-d') === now()->format('Y-m-d')) {
        return $time;
    }
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return sprintf('%d %s · %s', (int) $d->format('j'), $months[(int) $d->format('n') - 1], $time);
}

function format_day(string $datetime): string
{
    return (new DateTimeImmutable($datetime))->format('d/m/Y');
}

/** L'âge se calcule à partir de la date de naissance, il n'est jamais stocké. */
function age_from(string $birthDate): int
{
    return (new DateTimeImmutable($birthDate))->diff(now())->y;
}

function plural(int $n, string $singular, string $plural): string
{
    return $n . ' ' . ($n > 1 ? $plural : $singular);
}

function intention_label(string $intention): string
{
    return match ($intention) {
        'eat' => 'Juste manger',
        'language_exchange' => 'Échange de langues',
        default => 'Table',
    };
}

function intention_badge(string $intention): string
{
    $class = $intention === 'language_exchange' ? 'jt-badge--lang' : 'jt-badge--eat';
    return '<span class="jt-badge ' . $class . '">' . e(intention_label($intention)) . '</span>';
}

function table_status_badge(string $status): string
{
    [$class, $label] = match ($status) {
        'open' => ['jt-badge--open', 'Ouverte'],
        'full' => ['jt-badge--full', 'Complète'],
        'cancelled' => ['jt-badge--error', 'Annulée'],
        'completed' => ['jt-badge--verified', 'Tenue'],
        default => ['jt-badge--full', 'Terminée'],
    };
    return '<span class="jt-badge ' . $class . '">' . $label . '</span>';
}

function application_status_label(string $status): string
{
    return match ($status) {
        'pending' => 'En attente',
        'accepted' => 'Acceptée',
        'refused' => 'Candidature déclinée',
        'withdrawn' => 'Retirée',
        'removed' => 'Retirée par l\'hôte',
        default => $status,
    };
}

function level_label(string $level): string
{
    return match ($level) {
        'native' => 'langue maternelle',
        'fluent' => 'courant',
        'intermediate' => 'intermédiaire',
        'beginner' => 'débutant',
        default => $level,
    };
}

function initial(string $name): string
{
    return mb_strtoupper(mb_substr($name, 0, 1));
}

/** Couleur d'avatar stable selon l'identifiant (aucun lien avec la personne). */
function avatar_variant(int $id): string
{
    return ['', ' jt-avatar--forest', ' jt-avatar--honey'][$id % 3];
}

function avatar(array $user, string $size = '', string $extraStyle = ''): string
{
    $id = (int) ($user['id'] ?? $user['user_id'] ?? 0);
    $name = (string) ($user['first_name'] ?? '');
    $class = 'jt-avatar' . avatar_variant($id) . ($size !== '' ? ' jt-avatar--' . $size : '');
    $style = $extraStyle !== '' ? ' style="' . e($extraStyle) . '"' : '';
    $inner = !empty($user['photo_path'])
        ? '<img src="/uploads/avatars/' . e(basename((string) $user['photo_path'])) . '" alt="">'
        : e(initial($name));
    return '<span class="' . $class . '"' . $style . ' role="img" aria-label="' . e($name) . '">' . $inner . '</span>';
}

function check_icon(int $i = 0): string
{
    $style = $i > 0 ? ' style="--i:' . $i . '"' : '';
    return '<svg class="jt-check" viewBox="0 0 24 24" aria-hidden="true"' . $style . '><path pathLength="24" d="M4 12.5l5 5L20 6.5"/></svg>';
}

function verified_badge(): string
{
    // « Identité vérifiée » : accord neutre, on ne devine jamais le genre à partir du prénom.
    return '<span class="jt-badge jt-badge--verified">' . check_icon() . ' Identité vérifiée</span>';
}

function host_badge(int $hostedCount): string
{
    if ($hostedCount < 1) {
        return '';
    }
    return '<span class="jt-badge jt-badge--host">Hôte · ' . e(plural($hostedCount, 'table', 'tables')) . '</span>';
}

function icon(string $name, string $class = ''): string
{
    $paths = [
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'shield' => '<path d="M12 3l7 3v5c0 4.6-3 8.3-7 10-4-1.7-7-5.4-7-10V6z"/><path d="M9 12l2 2 4-4"/>',
        'flag' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
        'chat' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'lang' => '<path d="M4 5h9M8.5 3v2M6 5c0 4 3 7 6 8M11 5c0 4-3 8-7 9"/><path d="M13 21l4-9 4 9M14.5 18h5"/>',
    ];
    $classes = trim($class . ' jt-icon');
    return '<svg class="' . $classes . '" viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** Décompte des places : « 2 places restantes » / « Table complète ». */
function seats_label(int $left): string
{
    return $left <= 0 ? 'Table complète' : plural($left, 'place restante', 'places restantes');
}

/** Composant SeatMeter : un cercle par place, hôte compris. */
function seat_meter(int $totalSeats, int $openSeats, int $accepted, string $id = ''): string
{
    $left = max(0, $openSeats - $accepted);
    $html = '<div class="jt-seats-wrap"><span class="jt-seats"' . ($id !== '' ? ' id="' . e($id) . '"' : '')
        . ' role="img" aria-label="Table de ' . $totalSeats . ' — ' . ($left === 0 ? 'complète' : $left . ' libre(s)') . '">';
    $html .= '<span class="jt-seat jt-seat--host" style="--i:0"></span>';
    $taken = $totalSeats - 1 - $openSeats + $accepted; // places déjà réservées par l'hôte pour ses proches + acceptés
    for ($i = 1; $i < $totalSeats; $i++) {
        $html .= $i <= $taken
            ? '<span class="jt-seat jt-seat--taken" style="--i:' . $i . '"></span>'
            : '<span class="jt-seat"></span>';
    }
    return $html . '</span><span class="jt-seats-label">' . e(seats_label($left)) . '</span></div>';
}

/** Texte tronqué proprement (aperçus). */
function excerpt(string $text, int $max = 140): string
{
    return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
}

function selected(bool $condition): string
{
    return $condition ? ' selected' : '';
}

function checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}
