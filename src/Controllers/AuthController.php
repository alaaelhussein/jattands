<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\User;
use App\Services\NotificationService;

final class AuthController
{
    public function registerPage(Request $request): void
    {
        View::render('auth/register', ['title' => 'Créer mon compte']);
    }

    public function loginPage(Request $request): void
    {
        $next = (string) $request->query('next', '/tables');
        View::render('auth/login', ['title' => 'Connexion', 'next' => str_starts_with($next, '/') && !str_starts_with($next, '//') ? $next : '/tables']);
    }

    /** POST /api/auth/register — refus si moins de 18 ans. */
    public function register(Request $request): void
    {
        RateLimiter::guard('register', $request->ip(), 10, 60, 'Trop d\'inscriptions depuis cette connexion. Réessaie dans une heure.');

        $email = mb_strtolower($request->str('email'));
        $password = (string) $request->input('password', '');
        $firstName = $request->str('first_name');
        $birthDate = $request->str('birth_date');

        $v = new Validator();
        $v->check(filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 190, 'email', 'Indique une adresse e-mail valide.');
        $v->check(mb_strlen($password) >= 10 && mb_strlen($password) <= 200, 'password', '10 caractères au minimum.');
        $v->required('first_name', $firstName, 'Indique ton prénom.')->maxLength('first_name', $firstName, 50);
        $birth = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
        if ($birth === false || $birth > now() || $birth < now()->modify('-110 years')) {
            $v->add('birth_date', 'Indique ta date de naissance.');
        } elseif (age_from($birthDate) < 18) {
            $v->add('birth_date', 'jttends est réservé aux personnes de 18 ans et plus.');
        }
        $v->check($request->bool('accept_terms'), 'accept_terms', 'Accepte les conditions d\'utilisation pour continuer.');
        $v->throwIfFails();

        if (User::findByEmail($email) !== null) {
            throw new HttpException(422, 'Un compte existe déjà avec cette adresse.', ['email' => 'Un compte existe déjà avec cette adresse. Connecte-toi.']);
        }

        $token = bin2hex(random_bytes(32));
        $id = User::create([
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'first_name' => $firstName,
            'birth_date' => $birth->format('Y-m-d'),
            'email_token_hash' => hash('sha256', $token),
            'email_token_expires_at' => now()->modify('+48 hours')->format('Y-m-d H:i:s'),
        ]);
        self::sendConfirmation($email, $firstName, $token);

        $user = User::find($id);
        Auth::login($user);
        Session::flash('Bienvenue ! Confirme ton adresse e-mail grâce au lien que nous venons de t\'envoyer.', 'success');
        Response::json(['message' => 'Compte créé.', 'redirect' => '/profil'], 201);
    }

    /** POST /api/auth/login — limité par IP et par e-mail. */
    public function login(Request $request): void
    {
        $email = mb_strtolower($request->str('email'));
        $password = (string) $request->input('password', '');
        $ip = $request->ip();

        if (RateLimiter::tooMany('login_ip', $ip, 20, 15) || RateLimiter::tooMany('login_email', $email, 5, 15)) {
            throw new HttpException(429, 'Trop de tentatives. Réessaie dans 15 minutes.');
        }

        $user = User::findByEmail($email);
        // password_verify sur un hash factice : même temps de réponse si le compte n'existe pas.
        $hash = $user['password_hash'] ?? '$2y$12$gcfXzl3N/waW7U0WS0QNbepE4LKGiVB9JRIGUT0PMGAqg1V0VmaSG';
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid) {
            RateLimiter::hit('login_ip', $ip);
            RateLimiter::hit('login_email', $email);
            throw new HttpException(422, 'E-mail ou mot de passe incorrect.', ['password' => 'E-mail ou mot de passe incorrect.']);
        }
        if ($user['status'] !== 'active') {
            throw new HttpException(403, $user['status'] === 'banned' ? 'Ce compte a été fermé.' : 'Ce compte est suspendu. Écris-nous pour en parler.');
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::update((int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }

        RateLimiter::clear('login_email', $email);
        Auth::login($user);

        $next = $request->str('next');
        $redirect = str_starts_with($next, '/') && !str_starts_with($next, '//') ? $next : '/tables';
        if ($user['role'] === 'admin' && $redirect === '/tables') {
            $redirect = '/admin';
        }
        Response::json(['message' => 'Connecté.', 'redirect' => $redirect]);
    }

    /** POST /deconnexion (formulaire avec jeton CSRF). */
    public function logout(Request $request): void
    {
        Auth::logout();
        Session::flash('Tu es déconnecté·e. À bientôt autour d\'une table.');
        Response::redirect('/');
    }

    /** GET /confirmer-email?token=… */
    public function verifyEmail(Request $request): void
    {
        $token = (string) $request->query('token', '');
        $user = $token !== '' && ctype_xdigit($token)
            ? \App\Core\Database::one('SELECT * FROM users WHERE email_token_hash = ?', [hash('sha256', $token)])
            : null;

        if ($user === null || $user['email_token_expires_at'] < db_now()) {
            View::render('auth/verify_email', ['title' => 'Lien expiré', 'ok' => false]);
        }

        User::update((int) $user['id'], [
            'email_verified_at' => db_now(),
            'email_token_hash' => null,
            'email_token_expires_at' => null,
        ]);
        if (Auth::id() === (int) $user['id']) {
            Auth::refresh();
        }
        View::render('auth/verify_email', ['title' => 'Adresse confirmée', 'ok' => true]);
    }

    /** POST /api/auth/resend — renvoie le lien de confirmation. */
    public function resend(Request $request): void
    {
        $user = Auth::requireUser();
        if ($user['email_verified_at'] !== null) {
            Response::json(['message' => 'Ton adresse est déjà confirmée.']);
        }
        RateLimiter::guard('resend', (string) $user['id'], 3, 60, 'Tu as déjà demandé plusieurs liens. Réessaie dans une heure.');
        $token = bin2hex(random_bytes(32));
        User::update((int) $user['id'], [
            'email_token_hash' => hash('sha256', $token),
            'email_token_expires_at' => now()->modify('+48 hours')->format('Y-m-d H:i:s'),
        ]);
        self::sendConfirmation($user['email'], $user['first_name'], $token);
        Response::json(['message' => 'Nouveau lien envoyé. Pense à vérifier tes indésirables.']);
    }

    private static function sendConfirmation(string $email, string $firstName, string $token): void
    {
        $d = [
            'title' => 'Confirme ton adresse e-mail',
            'body' => 'Bienvenue sur jttends ! Confirme ton adresse pour compléter ton profil et faire vérifier ton identité. Ce lien est valable 48 h.',
            'link' => '/confirmer-email?token=' . $token,
        ];
        Mailer::send($email, $d['title'] . ' · jttends', NotificationService::html($firstName, $d), NotificationService::text($firstName, $d));
    }
}
