<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Models\AdminLog;
use App\Models\Application;
use App\Models\IdentityVerification;
use App\Models\Report;
use App\Models\Restaurant;
use App\Models\SharedTable;
use App\Models\User;
use App\Services\AccountService;
use App\Services\IdentityService;
use App\Services\NotificationService;
use App\Services\TableService;

/**
 * Espace admin (/admin). Toutes les routes passent par le middleware 'admin' ;
 * chaque action est enregistrée dans admin_logs avec l'admin, la cible, la date et l'IP.
 */
final class AdminController
{
    private const USERS_PER_PAGE = 25;

    // ---------- Tableau de bord ----------

    public function dashboard(Request $request): void
    {
        View::render('admin/dashboard', ['title' => 'Administration', 'stats' => self::computeStats(), 'section' => 'dashboard', 'scripts' => ['admin.js'], 'chart' => true]);
    }

    public function stats(Request $request): void
    {
        Response::json(self::computeStats());
    }

    private static function computeStats(): array
    {
        $count = static fn (string $sql, array $p = []): int => (int) Database::value($sql, $p);

        $series = [];
        $rows = Database::all('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM users WHERE created_at >= ? GROUP BY DATE(created_at)', [now()->modify('-29 days')->format('Y-m-d')]);
        $byDay = array_column($rows, 'n', 'd');
        for ($i = 29; $i >= 0; $i--) {
            $day = now()->modify("-$i days")->format('Y-m-d');
            $series[] = ['date' => $day, 'count' => (int) ($byDay[$day] ?? 0)];
        }

        $accepted = $count("SELECT COUNT(*) FROM applications WHERE status = 'accepted'");
        $refused = $count("SELECT COUNT(*) FROM applications WHERE status = 'refused'");
        $seats = Database::one("SELECT COALESCE(SUM(open_seats), 0) AS seats,
                (SELECT COUNT(*) FROM applications a JOIN shared_tables t2 ON t2.id = a.table_id WHERE a.status = 'accepted' AND t2.status <> 'cancelled') AS filled
                FROM shared_tables WHERE status <> 'cancelled'");
        $commitments = $accepted + $count("SELECT COUNT(*) FROM shared_tables");
        $lateCancels = $count('SELECT COALESCE(SUM(late_cancel_count), 0) FROM users');
        $noShows = $count('SELECT COALESCE(SUM(no_show_count), 0) FROM users');
        $attended = $count('SELECT COALESCE(SUM(attended_count), 0) FROM users');

        return [
            'users' => [
                'total' => $count('SELECT COUNT(*) FROM users'),
                'verified' => $count("SELECT COUNT(*) FROM users WHERE identity_status = 'verified'"),
                'pending' => $count("SELECT COUNT(*) FROM users WHERE identity_status = 'pending'"),
                'suspended' => $count("SELECT COUNT(*) FROM users WHERE status IN ('suspended', 'banned')"),
            ],
            'signups' => [
                'today' => $count('SELECT COUNT(*) FROM users WHERE created_at >= ?', [now()->format('Y-m-d')]),
                'week' => $count('SELECT COUNT(*) FROM users WHERE created_at >= ?', [now()->modify('-7 days')->format('Y-m-d H:i:s')]),
                'month' => $count('SELECT COUNT(*) FROM users WHERE created_at >= ?', [now()->modify('-30 days')->format('Y-m-d H:i:s')]),
                'series' => $series,
            ],
            'tables' => [
                'open' => $count("SELECT COUNT(*) FROM shared_tables WHERE status = 'open' AND starts_at > NOW()"),
                'full' => $count("SELECT COUNT(*) FROM shared_tables WHERE status = 'full' AND starts_at > NOW()"),
                'completed' => $count("SELECT COUNT(*) FROM shared_tables WHERE status = 'completed'"),
                'cancelled' => $count("SELECT COUNT(*) FROM shared_tables WHERE status = 'cancelled'"),
                'fill_rate' => (int) $seats['seats'] > 0 ? round(100 * (int) $seats['filled'] / (int) $seats['seats']) : 0,
            ],
            'applications' => [
                'pending' => $count("SELECT COUNT(*) FROM applications WHERE status = 'pending'"),
                'accepted' => $accepted,
                'refused' => $refused,
                'acceptance_rate' => ($accepted + $refused) > 0 ? round(100 * $accepted / ($accepted + $refused)) : 0,
            ],
            'reliability' => [
                'late_cancel_rate' => $commitments > 0 ? round(100 * $lateCancels / $commitments, 1) : 0,
                'no_show_rate' => ($attended + $noShows) > 0 ? round(100 * $noShows / ($attended + $noShows), 1) : 0,
            ],
            'moderation' => [
                'open_reports' => $count("SELECT COUNT(*) FROM reports WHERE status IN ('open', 'reviewing')"),
                'pending_identity' => $count("SELECT COUNT(*) FROM identity_verifications WHERE status = 'pending'"),
            ],
            'by_restaurant' => Database::all('SELECT r.name, COUNT(t.id) AS n FROM restaurants r JOIN shared_tables t ON t.restaurant_id = r.id GROUP BY r.id, r.name ORDER BY n DESC LIMIT 10'),
            'by_intention' => array_map(static fn (array $r): array => ['label' => intention_label($r['intention']), 'n' => (int) $r['n']],
                Database::all('SELECT intention, COUNT(*) AS n FROM shared_tables GROUP BY intention')),
            'latest_users' => Database::all('SELECT id, first_name, identity_status, created_at FROM users ORDER BY id DESC LIMIT 6'),
            'latest_tables' => Database::all('SELECT t.id, t.starts_at, t.status, r.name AS restaurant_name, u.first_name AS host_first_name
                FROM shared_tables t JOIN restaurants r ON r.id = t.restaurant_id JOIN users u ON u.id = t.host_id ORDER BY t.id DESC LIMIT 6'),
            'latest_logs' => AdminLog::latest(6),
        ];
    }

    // ---------- Vérifications d'identité ----------

    public function identity(Request $request): void
    {
        View::render('admin/identity', ['title' => 'Vérifications d\'identité', 'items' => IdentityVerification::pending(), 'section' => 'identity']);
    }

    public function identityApi(Request $request): void
    {
        $items = array_map(static fn (array $v): array => [
            'id' => (int) $v['id'],
            'user_id' => (int) $v['user_id'],
            'first_name' => $v['first_name'],
            'age' => age_from($v['birth_date']),
            'created_at' => $v['created_at'],
            'document_url' => '/admin/identity/' . (int) $v['id'] . '/document',
            'selfie_url' => '/admin/identity/' . (int) $v['id'] . '/selfie',
        ], IdentityVerification::pending());
        Response::json(['items' => $items]);
    }

    /** Sert la pièce ou le selfie après contrôle du rôle (jamais par URL directe). */
    public function identityDocument(Request $request): void
    {
        $this->streamIdentity($request, 'document');
    }

    public function identitySelfie(Request $request): void
    {
        $this->streamIdentity($request, 'selfie');
    }

    private function streamIdentity(Request $request, string $kind): void
    {
        $verification = IdentityVerification::find($request->param('id')) ?? throw new HttpException(404, 'Demande introuvable.');
        $path = IdentityService::filePath($verification, $kind) ?? throw new HttpException(404, 'Fichier supprimé.');
        AdminLog::record((int) Auth::id(), 'identity_view_' . $kind, 'user', (int) $verification['user_id'], $request->ip());
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store, private');
        header('Content-Disposition: inline');
        readfile($path);
        exit;
    }

    public function approveIdentity(Request $request): void
    {
        $verification = IdentityVerification::find($request->param('id')) ?? throw new HttpException(404, 'Demande introuvable.');
        IdentityService::approve($verification, Auth::requireUser(), $request->ip());
        Response::json(['message' => 'Identité validée, fichiers supprimés.']);
    }

    public function rejectIdentity(Request $request): void
    {
        $verification = IdentityVerification::find($request->param('id')) ?? throw new HttpException(404, 'Demande introuvable.');
        IdentityService::reject($verification, Auth::requireUser(), $request->str('reason'), $request->ip());
        Response::json(['message' => 'Demande refusée, fichiers supprimés.']);
    }

    // ---------- Utilisateurs ----------

    public function users(Request $request): void
    {
        $filters = self::userFilters($request);
        View::render('admin/users', ['title' => 'Utilisateurs', 'section' => 'users', 'filters' => $filters] + self::searchUsers($filters));
    }

    public function usersApi(Request $request): void
    {
        $result = self::searchUsers(self::userFilters($request));
        $result['items'] = array_map(static fn (array $u): array => array_diff_key($u, ['password_hash' => 1, 'email_token_hash' => 1, 'origin_label' => 1]), $result['items']);
        Response::json($result);
    }

    public function user(Request $request): void
    {
        $member = User::find($request->param('id')) ?? throw new HttpException(404, 'Utilisateur introuvable.');
        View::render('admin/user', [
            'title' => $member['first_name'],
            'section' => 'users',
            'member' => $member,
            'languages' => User::languagesSummary((int) $member['id']),
            'hosted' => SharedTable::hostedBy((int) $member['id']),
            'applications' => Application::forApplicant((int) $member['id']),
            'reports' => Report::forUser((int) $member['id']),
            'isSelf' => (int) $member['id'] === Auth::id(),
        ]);
    }

    /** POST /api/admin/users/{id}/suspend — body.action : suspend | reactivate | ban | warn */
    public function moderateUser(Request $request): void
    {
        $admin = Auth::requireUser();
        $member = User::find($request->param('id')) ?? throw new HttpException(404, 'Utilisateur introuvable.');
        $action = $request->str('action');

        if ($action === 'warn') {
            $message = $request->str('message') ?: 'Merci de respecter les règles de sécurité et de bienveillance de jttends.';
            NotificationService::notify((int) $member['id'], 'admin_warning', ['message' => mb_substr($message, 0, 500)]);
            AdminLog::record((int) $admin['id'], 'user_warn', 'user', (int) $member['id'], $request->ip(), $message);
            Response::json(['message' => 'Avertissement envoyé.']);
        }

        $status = match ($action) {
            'suspend' => 'suspended',
            'ban' => 'banned',
            'reactivate' => 'active',
            default => throw new HttpException(422, 'Action inconnue.'),
        };
        AccountService::setStatus($member, $status, $admin);
        AdminLog::record((int) $admin['id'], 'user_' . $action, 'user', (int) $member['id'], $request->ip(), $request->str('note') ?: null);
        Response::json(['message' => match ($action) { 'suspend' => 'Compte suspendu.', 'ban' => 'Compte banni.', default => 'Compte réactivé.' }]);
    }

    /** DELETE /api/admin/users/{id} — confirmation obligatoire (prénom recopié). */
    public function deleteUser(Request $request): void
    {
        $admin = Auth::requireUser();
        $member = User::find($request->param('id')) ?? throw new HttpException(404, 'Utilisateur introuvable.');
        if ($request->str('confirm') !== $member['first_name']) {
            throw new HttpException(422, 'Recopie le prénom du membre pour confirmer.', ['confirm' => 'Recopie le prénom exact.']);
        }
        AccountService::delete($member, $admin);
        AdminLog::record((int) $admin['id'], 'user_delete', 'user', (int) $member['id'], $request->ip(), 'Compte #' . $member['id'] . ' supprimé');
        Response::json(['message' => 'Compte supprimé.', 'redirect' => '/admin/users']);
    }

    /** GET /api/admin/users/export — CSV sans donnée sensible (ni origine, ni date de naissance). */
    public function exportUsers(Request $request): void
    {
        AdminLog::record((int) Auth::id(), 'users_export', 'user', null, $request->ip());
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="jttends-utilisateurs-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $columns = ['id', 'first_name', 'email', 'city', 'role', 'status', 'identity_status', 'hosted_count', 'attended_count', 'late_cancel_count', 'no_show_count', 'created_at', 'last_login_at'];
        fputcsv($out, $columns, ';', '"', '');
        foreach (Database::all('SELECT ' . implode(', ', $columns) . ' FROM users ORDER BY id') as $row) {
            // Neutralise l'injection de formules dans les tableurs.
            $row = array_map(static fn ($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v, $row);
            fputcsv($out, $row, ';', '"', '');
        }
        fclose($out);
        exit;
    }

    private static function userFilters(Request $request): array
    {
        $sort = (string) $request->query('sort', 'recent');
        return [
            'q' => mb_substr((string) $request->query('q', ''), 0, 100),
            'status' => in_array($request->query('status'), ['active', 'suspended', 'banned'], true) ? (string) $request->query('status') : '',
            'identity' => in_array($request->query('identity'), ['unverified', 'pending', 'verified', 'rejected'], true) ? (string) $request->query('identity') : '',
            'sort' => in_array($sort, ['recent', 'name', 'login', 'reliability'], true) ? $sort : 'recent',
            'page' => max(1, (int) $request->query('page', '1')),
        ];
    }

    private static function searchUsers(array $f): array
    {
        $where = [];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(email LIKE :q1 OR first_name LIKE :q2)';
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if ($f['status'] !== '') {
            $where[] = 'status = :status';
            $params['status'] = $f['status'];
        }
        if ($f['identity'] !== '') {
            $where[] = 'identity_status = :identity';
            $params['identity'] = $f['identity'];
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $order = match ($f['sort']) {
            'name' => 'first_name ASC',
            'login' => 'last_login_at DESC',
            'reliability' => '(late_cancel_count + no_show_count) DESC',
            default => 'id DESC',
        };
        $total = (int) Database::value('SELECT COUNT(*) FROM users' . $whereSql, $params);
        $params['limit'] = self::USERS_PER_PAGE;
        $params['offset'] = ($f['page'] - 1) * self::USERS_PER_PAGE;
        $items = Database::all("SELECT * FROM users$whereSql ORDER BY $order LIMIT :limit OFFSET :offset", $params);
        return ['items' => $items, 'total' => $total, 'page' => $f['page'], 'pages' => max(1, (int) ceil($total / self::USERS_PER_PAGE))];
    }

    // ---------- Tables ----------

    public function tables(Request $request): void
    {
        View::render('admin/tables', ['title' => 'Tables', 'section' => 'tables', 'items' => self::allTables((string) $request->query('status', ''))]);
    }

    public function tablesApi(Request $request): void
    {
        Response::json(['items' => array_map([SharedTable::class, 'toPublic'], self::allTables((string) $request->query('status', '')))]);
    }

    public function cancelTable(Request $request): void
    {
        $admin = Auth::requireUser();
        $table = SharedTable::find($request->param('id')) ?? throw new HttpException(404, 'Table introuvable.');
        TableService::cancel($table, $admin, true);
        AdminLog::record((int) $admin['id'], 'table_cancel', 'table', (int) $table['id'], $request->ip(), $request->str('note') ?: null);
        Response::json(['message' => 'Table annulée, participants prévenus.']);
    }

    private static function allTables(string $status): array
    {
        $sql = "SELECT t.*, r.name AS restaurant_name, r.address AS restaurant_address, r.city AS restaurant_city,
                       u.first_name AS host_first_name, u.photo_path AS host_photo_path, u.hosted_count AS host_hosted_count,
                       u.identity_status AS host_identity_status,
                       (SELECT COUNT(*) FROM applications a WHERE a.table_id = t.id AND a.status = 'accepted') AS accepted_count
                FROM shared_tables t JOIN restaurants r ON r.id = t.restaurant_id JOIN users u ON u.id = t.host_id";
        $params = [];
        if (in_array($status, ['open', 'full', 'closed', 'cancelled', 'completed'], true)) {
            $sql .= ' WHERE t.status = ?';
            $params[] = $status;
        }
        return Database::all($sql . ' ORDER BY t.starts_at DESC LIMIT 200', $params);
    }

    // ---------- Restaurants ----------

    public function restaurants(Request $request): void
    {
        View::render('admin/restaurants', ['title' => 'Restaurants', 'section' => 'restaurants', 'items' => Restaurant::allForAdmin((string) $request->query('status', ''))]);
    }

    public function restaurantsApi(Request $request): void
    {
        Response::json(['items' => Restaurant::allForAdmin((string) $request->query('status', ''))]);
    }

    /** POST /api/admin/restaurants — ajout direct par l'admin (approuvé). */
    public function createRestaurant(Request $request): void
    {
        $admin = Auth::requireUser();
        $v = new Validator();
        $name = $request->str('name');
        $address = $request->str('address');
        $postal = $request->str('postal_code');
        $city = $request->str('city') ?: 'Mulhouse';
        $v->required('name', $name, 'Nom obligatoire.')->maxLength('name', $name, 120);
        $v->required('address', $address, 'Adresse obligatoire.')->maxLength('address', $address, 190);
        $v->check((bool) preg_match('/^\d{5}$/', $postal), 'postal_code', 'Code postal à 5 chiffres.');
        $v->throwIfFails();
        $id = Restaurant::create(['name' => $name, 'address' => $address, 'postal_code' => $postal, 'city' => $city, 'status' => 'approved', 'created_by' => (int) $admin['id']]);
        AdminLog::record((int) $admin['id'], 'restaurant_create', 'restaurant', $id, $request->ip(), $name);
        Response::json(['message' => 'Restaurant ajouté.'], 201);
    }

    /** POST /api/admin/restaurants/{id} — valider, masquer, marquer partenaire. */
    public function updateRestaurant(Request $request): void
    {
        $admin = Auth::requireUser();
        $restaurant = Restaurant::find($request->param('id')) ?? throw new HttpException(404, 'Restaurant introuvable.');
        $data = [];
        if ($request->has('status')) {
            $status = $request->str('status');
            if (!in_array($status, ['pending', 'approved', 'hidden'], true)) {
                throw new HttpException(422, 'Statut inconnu.');
            }
            $data['status'] = $status;
        }
        if ($request->has('is_partner')) {
            $data['is_partner'] = $request->bool('is_partner') ? 1 : 0;
            $offer = mb_substr($request->str('partner_offer'), 0, 255);
            $data['partner_offer'] = $data['is_partner'] && $offer !== '' ? $offer : null;
        }
        Restaurant::update((int) $restaurant['id'], $data);
        AdminLog::record((int) $admin['id'], 'restaurant_update', 'restaurant', (int) $restaurant['id'], $request->ip(), json_encode($data, JSON_UNESCAPED_UNICODE));
        Response::json(['message' => 'Restaurant mis à jour.']);
    }

    // ---------- Signalements ----------

    public function reports(Request $request): void
    {
        View::render('admin/reports', ['title' => 'Signalements', 'section' => 'reports', 'items' => Report::list((string) $request->query('status', '')), 'status' => (string) $request->query('status', '')]);
    }

    public function reportsApi(Request $request): void
    {
        Response::json(['items' => Report::list((string) $request->query('status', ''))]);
    }

    /** POST /api/admin/reports/{id} — statut + note de résolution. */
    public function updateReport(Request $request): void
    {
        $admin = Auth::requireUser();
        $report = Report::find($request->param('id')) ?? throw new HttpException(404, 'Signalement introuvable.');
        $status = $request->str('status');
        if (!isset(Report::STATUSES[$status])) {
            throw new HttpException(422, 'Statut inconnu.');
        }
        $note = mb_substr($request->str('resolution_note'), 0, 1000);
        Report::update((int) $report['id'], [
            'status' => $status,
            'handled_by' => (int) $admin['id'],
            'resolution_note' => $note !== '' ? $note : $report['resolution_note'],
            'resolved_at' => in_array($status, ['resolved', 'dismissed'], true) ? db_now() : null,
        ]);
        AdminLog::record((int) $admin['id'], 'report_' . $status, 'report', (int) $report['id'], $request->ip(), $note ?: null);
        Response::json(['message' => 'Signalement mis à jour.']);
    }

    // ---------- Journal d'audit ----------

    public function logs(Request $request): void
    {
        $page = max(1, (int) $request->query('page', '1'));
        View::render('admin/logs', [
            'title' => 'Journal d\'audit',
            'section' => 'logs',
            'items' => AdminLog::latest(50, ($page - 1) * 50),
            'page' => $page,
            'pages' => max(1, (int) ceil(AdminLog::count() / 50)),
        ]);
    }

    public function logsApi(Request $request): void
    {
        $page = max(1, (int) $request->query('page', '1'));
        Response::json(['items' => AdminLog::latest(50, ($page - 1) * 50), 'total' => AdminLog::count()]);
    }
}
