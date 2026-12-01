<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\Block;
use App\Models\Language;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ImageService;
use App\Services\ReliabilityService;

final class ProfileController
{
    private const LEVELS = ['native', 'fluent', 'intermediate', 'beginner'];

    /** GET /profil */
    public function editPage(Request $request): void
    {
        $user = Auth::requireUser();
        View::render('profile/edit', [
            'title' => 'Mon profil',
            'user' => $user,
            'languages' => Language::all(),
            'mine' => User::languages((int) $user['id']),
            'badge' => ReliabilityService::badge((int) $user['hosted_count']),
            'nextBadge' => ReliabilityService::nextBadge((int) $user['hosted_count']),
            'blocked' => Block::listFor((int) $user['id']),
            'scripts' => ['profile.js'],
        ]);
    }

    /** GET /membres/{id} — profil visible des membres connectés, seulement s'il est vérifié. */
    public function show(Request $request): void
    {
        $viewer = Auth::requireUser();
        $member = User::find($request->param('id'));
        $isSelf = $member !== null && (int) $member['id'] === (int) $viewer['id'];
        if ($member === null || $member['status'] !== 'active'
            || (!$isSelf && ($member['identity_status'] !== 'verified' || Block::between((int) $viewer['id'], (int) $member['id'])))) {
            throw new HttpException(404, 'Ce profil n\'est pas disponible.');
        }
        View::render('profile/show', [
            'title' => $member['first_name'],
            'member' => $member,
            'profile' => User::publicProfile($member),
            'isSelf' => $isSelf,
            'iBlocked' => Block::exists((int) $viewer['id'], (int) $member['id']),
            'badge' => ReliabilityService::badge((int) $member['hosted_count']),
            'reasons' => \App\Models\Report::REASONS,
        ]);
    }

    /** GET /api/me */
    public function me(Request $request): void
    {
        $user = Auth::requireUser();
        Response::json(['user' => self::privateProfile($user)]);
    }

    /** PUT /api/me */
    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $firstName = $request->str('first_name');
        $city = $request->str('city');
        $bio = $request->str('bio');
        $origin = $request->str('origin_label');
        $originConsent = $request->bool('origin_consent');

        $v = new Validator();
        $v->required('first_name', $firstName, 'Indique ton prénom.')->maxLength('first_name', $firstName, 50);
        $v->required('city', $city, 'Indique ta ville.')->maxLength('city', $city, 80);
        $v->maxLength('bio', $bio, 500);
        $v->maxLength('origin_label', $origin, 80);
        // L'origine est facultative et ne s'affiche qu'avec un consentement explicite.
        $v->check($origin === '' || $originConsent, 'origin_consent', 'Coche la case pour afficher ton origine, ou laisse le champ vide.');
        $v->throwIfFails();

        User::update((int) $user['id'], [
            'first_name' => $firstName,
            'city' => $city,
            'bio' => $bio !== '' ? $bio : null,
            'origin_label' => $origin !== '' ? $origin : null,
            'origin_consent_at' => $origin !== '' ? ($user['origin_consent_at'] ?? db_now()) : null,
        ]);
        Response::json(['message' => 'Profil enregistré.']);
    }

    /** POST /api/me/photo */
    public function photo(Request $request): void
    {
        $user = Auth::requireUser();
        $file = $request->file('photo') ?? throw new HttpException(422, 'Choisis une photo.', ['photo' => 'Choisis une photo.']);
        $name = ImageService::avatar($file);
        ImageService::deleteAvatar($user['photo_path']);
        User::update((int) $user['id'], ['photo_path' => $name]);
        Response::json(['message' => 'Photo enregistrée.', 'photo_url' => '/uploads/avatars/' . $name]);
    }

    /** PUT /api/me/languages — { spoken: {fr: "native"}, learning: ["de"] } */
    public function languages(Request $request): void
    {
        $user = Auth::requireUser();
        $spokenInput = is_array($request->input('spoken')) ? $request->input('spoken') : [];
        $spoken = [];
        foreach ($spokenInput as $code => $level) {
            if (is_string($level) && in_array($level, self::LEVELS, true)) {
                $spoken[(string) $code] = $level;
            }
        }
        $valid = Language::filterValid(array_keys($spoken));
        $spoken = array_intersect_key($spoken, array_flip($valid));
        $learning = array_values(array_diff(Language::filterValid($request->list('learning')), array_keys($spoken)));

        if ($spoken === []) {
            throw new HttpException(422, 'Indique au moins une langue que tu parles.', ['spoken' => 'Indique au moins une langue que tu parles.']);
        }
        if (count($spoken) > 8 || count($learning) > 5) {
            throw new HttpException(422, 'Huit langues parlées et cinq langues à pratiquer au maximum.');
        }
        Database::transaction(static fn () => User::setLanguages((int) $user['id'], $spoken, $learning));
        Response::json(['message' => 'Langues enregistrées.']);
    }

    /** GET /api/me/export — droit d'accès (RGPD). */
    public function export(Request $request): void
    {
        $user = Auth::requireUser();
        $id = (int) $user['id'];
        header('Content-Disposition: attachment; filename="jttends-mes-donnees.json"');
        Response::json([
            'profile' => self::privateProfile($user),
            'languages' => User::languages($id),
            'hosted_tables' => Database::all('SELECT id, restaurant_id, starts_at, intention, status, description FROM shared_tables WHERE host_id = ?', [$id]),
            'applications' => Database::all('SELECT table_id, message, status, created_at FROM applications WHERE applicant_id = ?', [$id]),
            'messages' => Database::all('SELECT table_id, content, created_at FROM table_messages WHERE sender_id = ?', [$id]),
            'blocks' => Database::all('SELECT blocked_id, created_at FROM blocks WHERE blocker_id = ?', [$id]),
            'reports_sent' => Database::all('SELECT reason, details, status, created_at FROM reports WHERE reporter_id = ?', [$id]),
            'notifications' => Database::all('SELECT type, payload, created_at FROM notifications WHERE user_id = ?', [$id]),
        ]);
    }

    /** DELETE /api/me — suppression du compte (mot de passe demandé). */
    public function destroy(Request $request): void
    {
        $user = Auth::requireUser();
        if (!password_verify((string) $request->input('password', ''), $user['password_hash'])) {
            throw new HttpException(422, 'Mot de passe incorrect.', ['password' => 'Mot de passe incorrect.']);
        }
        AccountService::delete($user);
        Auth::logout();
        Session::flash('Ton compte et tes données ont été supprimés.');
        Response::json(['message' => 'Compte supprimé.', 'redirect' => '/']);
    }

    private static function privateProfile(array $user): array
    {
        return User::publicProfile($user) + [
            'email' => $user['email'],
            'birth_date' => $user['birth_date'],
            'email_verified' => $user['email_verified_at'] !== null,
            'identity_status' => $user['identity_status'],
            'host_points' => (int) $user['host_points'],
            'attended_count' => (int) $user['attended_count'],
            'late_cancel_count' => (int) $user['late_cancel_count'],
            'no_show_count' => (int) $user['no_show_count'],
            'created_at' => $user['created_at'],
        ];
    }
}
