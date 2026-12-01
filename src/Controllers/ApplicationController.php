<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Application;
use App\Models\SharedTable;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\TableService;

final class ApplicationController
{
    /** POST /api/tables/{id}/apply */
    public function apply(Request $request): void
    {
        $user = Auth::requireUser();
        RateLimiter::guard('apply', (string) $user['id'], 20, 60, 'Trop de candidatures en peu de temps. Réessaie plus tard.');
        $table = TableController::findVisible($request->param('id'), $user);
        ApplicationService::apply($table, $user, $request->str('message'));
        Session::flash('Candidature envoyée. L\'hôte te répondra par e-mail.', 'success');
        Response::json(['message' => 'Candidature envoyée.', 'redirect' => '/tables/' . (int) $table['id']], 201);
    }

    /** POST /api/tables/{id}/withdraw */
    public function withdraw(Request $request): void
    {
        $user = Auth::requireUser();
        $table = SharedTable::find($request->param('id')) ?? throw new HttpException(404, 'Table introuvable.');
        ApplicationService::withdraw($table, $user);
        Session::flash('Ta candidature est retirée.');
        Response::json(['message' => 'Candidature retirée.', 'redirect' => '/mes-tables']);
    }

    /** GET /api/tables/{id}/applications — réservé à l'hôte. */
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $table = TableController::findVisible($request->param('id'), $user);
        TableService::assertHost($table, $user);
        $items = array_map(static fn (array $a): array => [
            'id' => (int) $a['id'],
            'status' => $a['status'],
            'message' => $a['message'],
            'created_at' => $a['created_at'],
            'applicant' => [
                'id' => (int) $a['applicant_id'],
                'first_name' => $a['first_name'],
                'age' => age_from($a['birth_date']),
                'verified' => $a['identity_status'] === 'verified',
                'languages' => User::languagesSummary((int) $a['applicant_id']),
            ],
        ], Application::forTable((int) $table['id']));
        Response::json(['items' => $items]);
    }

    /** POST /api/applications/{id}/accept */
    public function accept(Request $request): void
    {
        $user = Auth::requireUser();
        $app = Application::find($request->param('id')) ?? throw new HttpException(404, 'Candidature introuvable.');
        $result = ApplicationService::accept($app, $user);
        Response::json(['message' => 'Candidature acceptée.'] + $result);
    }

    /** POST /api/applications/{id}/refuse */
    public function refuse(Request $request): void
    {
        $user = Auth::requireUser();
        $app = Application::find($request->param('id')) ?? throw new HttpException(404, 'Candidature introuvable.');
        ApplicationService::refuse($app, $user);
        Response::json(['message' => 'Candidature déclinée.']);
    }
}
