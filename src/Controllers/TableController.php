<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\Application;
use App\Models\Language;
use App\Models\Report;
use App\Models\Restaurant;
use App\Models\SharedTable;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\NotificationService;
use App\Services\ReliabilityService;
use App\Services\TableService;

final class TableController
{
    /** GET /tables — liste et recherche (ville, date, intention, langue). */
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $filters = self::filters($request);
        $page = max(1, (int) $request->query('page', '1'));
        View::render('tables/index', [
            'title' => 'Les tables',
            'filters' => $filters,
            'result' => SharedTable::search((int) $user['id'], $filters, $page),
            'cities' => Restaurant::cities(),
            'languages' => Language::all(),
            'user' => $user,
        ]);
    }

    /** GET /api/tables */
    public function apiIndex(Request $request): void
    {
        $user = Auth::requireUser();
        $result = SharedTable::search((int) $user['id'], self::filters($request), max(1, (int) $request->query('page', '1')));
        $result['items'] = array_map([SharedTable::class, 'toPublic'], $result['items']);
        Response::json($result);
    }

    /** GET /tables/nouvelle */
    public function createPage(Request $request): void
    {
        View::render('tables/form', [
            'title' => 'Publier ma table',
            'table' => null,
            'tableLanguages' => [],
            'restaurants' => Restaurant::approved(),
            'languages' => Language::all(),
            'scripts' => ['tables.js'],
        ]);
    }

    /** POST /api/tables */
    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $id = TableService::create($user, $request->all());
        Session::flash('Ta table est publiée. Tu recevras un e-mail à chaque candidature.', 'success');
        Response::json(['id' => $id, 'message' => 'Table publiée.', 'redirect' => '/tables/' . $id], 201);
    }

    /** GET /tables/{id} — fiche de table. */
    public function show(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::findVisible($request->param('id'), $user);
        $userId = (int) $user['id'];
        $isHost = (int) $table['host_id'] === $userId;
        $myApplication = Application::forUserAndTable((int) $table['id'], $userId);
        $isParticipant = $isHost || ($myApplication['status'] ?? null) === 'accepted';

        $applications = [];
        if ($isHost) {
            foreach (Application::forTable((int) $table['id']) as $app) {
                $app['languages_summary'] = User::languagesSummary((int) $app['applicant_id']);
                $applications[] = $app;
            }
        }

        $start = new \DateTimeImmutable($table['starts_at']);
        $attendance = null;
        if ($isParticipant && $start <= now() && $table['status'] !== 'cancelled') {
            $attendance = Database::all('SELECT * FROM attendance WHERE table_id = ?', [(int) $table['id']]);
        }

        View::render('tables/show', [
            'title' => $table['restaurant_name'],
            'table' => $table,
            'host' => User::find((int) $table['host_id']),
            'tableLanguages' => SharedTable::languages((int) $table['id']),
            'isHost' => $isHost,
            'isParticipant' => $isParticipant,
            'myApplication' => $myApplication,
            'eligibilityError' => $isHost ? null : ApplicationService::eligibilityError($table, $user),
            'applications' => $applications,
            'participants' => $isParticipant ? SharedTable::participants((int) $table['id']) : [],
            'attendance' => $attendance,
            'canEdit' => $isHost && in_array($table['status'], ['open', 'full'], true)
                && $start > now()->modify('+' . TableService::EDIT_LOCK_HOURS . ' hours'),
            'canCancel' => $isHost && in_array($table['status'], ['open', 'full'], true) && $start > now(),
            'reasons' => Report::REASONS,
            'safety' => NotificationService::safetyLines(),
            'requiredLanguageLabel' => $table['required_language'] ? self::languageLabel($table['required_language']) : null,
            'scripts' => ['tables.js'],
        ]);
    }

    /** GET /api/tables/{id} */
    public function apiShow(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::findVisible($request->param('id'), $user);
        $data = SharedTable::toPublic($table);
        $data['languages'] = SharedTable::languages((int) $table['id']);
        $data['my_application'] = Application::forUserAndTable((int) $table['id'], (int) $user['id'])['status'] ?? null;
        $data['can_apply'] = ApplicationService::eligibilityError($table, $user) === null && $data['my_application'] === null;
        Response::json(['table' => $data]);
    }

    /** GET /tables/{id}/modifier */
    public function editPage(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::findVisible($request->param('id'), $user);
        TableService::assertHost($table, $user);
        View::render('tables/form', [
            'title' => 'Modifier ma table',
            'table' => $table,
            'tableLanguages' => array_column(SharedTable::languages((int) $table['id']), 'code'),
            'restaurants' => Restaurant::approved(),
            'languages' => Language::all(),
            'scripts' => ['tables.js'],
        ]);
    }

    /** PUT /api/tables/{id} — règle des 3 h. */
    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::findVisible($request->param('id'), $user);
        TableService::update($table, $user, $request->all());
        Session::flash('Table modifiée. Les convives acceptés ont été prévenus.', 'success');
        Response::json(['message' => 'Table modifiée.', 'redirect' => '/tables/' . (int) $table['id']]);
    }

    /** POST /api/tables/{id}/cancel */
    public function cancel(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::findVisible($request->param('id'), $user);
        TableService::cancel($table, $user);
        Session::flash('Table annulée. Les convives ont été prévenus.');
        Response::json(['message' => 'Table annulée.', 'redirect' => '/mes-tables']);
    }

    /** POST /api/tables/{id}/attendance */
    public function attendance(Request $request): void
    {
        $user = Auth::requireUser();
        $table = self::findVisible($request->param('id'), $user);
        $result = ReliabilityService::confirmAttendance($table, $user, $request->all());
        Session::flash($result['completed'] ? 'Merci ! La table est confirmée comme tenue.' : 'Merci, ta confirmation est enregistrée.', 'success');
        Response::json(['message' => 'Présence enregistrée.', 'completed' => $result['completed'], 'redirect' => '/tables/' . (int) $table['id']]);
    }

    /** GET /mes-tables */
    public function mine(Request $request): void
    {
        $user = Auth::requireUser();
        View::render('tables/mine', [
            'title' => 'Mes tables',
            'hosted' => SharedTable::hostedBy((int) $user['id']),
            'applications' => Application::forApplicant((int) $user['id']),
            'user' => $user,
        ]);
    }

    public static function findVisible(int $id, array $user): array
    {
        $table = SharedTable::find($id) ?? throw new HttpException(404, 'Table introuvable.');
        TableService::assertVisible($table, $user);
        return $table;
    }

    private static function filters(Request $request): array
    {
        $date = (string) $request->query('date', '');
        $intention = (string) $request->query('intention', '');
        return [
            'city' => mb_substr((string) $request->query('city', ''), 0, 80),
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '',
            'intention' => in_array($intention, TableService::ENABLED_INTENTIONS, true) ? $intention : '',
            'language' => mb_substr((string) $request->query('language', ''), 0, 5),
        ];
    }

    private static function languageLabel(string $code): string
    {
        foreach (Language::all() as $lang) {
            if ($lang['code'] === $code) {
                return $lang['label'];
            }
        }
        return $code;
    }
}
