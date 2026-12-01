<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\IdentityVerification;
use App\Services\IdentityService;

final class IdentityController
{
    /** GET /profil/verification */
    public function page(Request $request): void
    {
        $user = Auth::requireUser();
        View::render('profile/identity', [
            'title' => 'Vérifier mon identité',
            'user' => $user,
            'latest' => IdentityVerification::latestForUser((int) $user['id']),
            'scripts' => ['profile.js'],
        ]);
    }

    /** POST /api/me/identity — pièce d'identité + selfie (multipart). */
    public function submit(Request $request): void
    {
        $user = Auth::requireUser();
        RateLimiter::guard('identity', (string) $user['id'], 5, 1440, 'Trop de demandes aujourd\'hui. Réessaie demain.');
        IdentityService::submit($user, $request->file('document'), $request->file('selfie'));
        Response::json(['message' => 'Demande envoyée. Tu recevras un e-mail après la relecture.', 'redirect' => '/profil/verification'], 201);
    }
}
