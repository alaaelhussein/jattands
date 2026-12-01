<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Services\NotificationService;

/**
 * Pages publiques : accueil et pages légales.
 */
final class PageController
{
    public function home(Request $request): void
    {
        View::render('home', ['title' => 'Ensemble on peut aller plus loin', 'safety' => NotificationService::safetyLines(), 'bodyClass' => 'is-home']);
    }

    public function terms(Request $request): void
    {
        View::render('legal/cgu', ['title' => 'Conditions générales d\'utilisation']);
    }

    public function privacy(Request $request): void
    {
        View::render('legal/confidentialite', ['title' => 'Politique de confidentialité']);
    }

    public function legal(Request $request): void
    {
        View::render('legal/mentions', ['title' => 'Mentions légales']);
    }

    public function safety(Request $request): void
    {
        View::render('legal/securite', ['title' => 'Règles de sécurité', 'safety' => NotificationService::safetyLines()]);
    }
}
