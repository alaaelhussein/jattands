<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Restaurant;

final class RestaurantController
{
    /** GET /api/restaurants?city= */
    public function index(Request $request): void
    {
        $items = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => $r['name'],
            'address' => $r['address'],
            'postal_code' => $r['postal_code'],
            'city' => $r['city'],
            'is_partner' => (bool) $r['is_partner'],
        ], Restaurant::approved($request->query('city')));
        Response::json(['items' => $items]);
    }

    /** POST /api/restaurants — proposé par un membre vérifié, validé ensuite par l'admin. */
    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        RateLimiter::guard('restaurant', (string) $user['id'], 5, 1440, 'Tu as proposé plusieurs restaurants aujourd\'hui. Réessaie demain.');

        $name = $request->str('name');
        $address = $request->str('address');
        $postal = $request->str('postal_code');
        $city = $request->str('city') ?: 'Mulhouse';
        $website = $request->str('website');

        $v = new Validator();
        $v->required('name', $name, 'Indique le nom du restaurant.')->maxLength('name', $name, 120);
        $v->required('address', $address, 'Indique l\'adresse.')->maxLength('address', $address, 190);
        $v->check((bool) preg_match('/^\d{5}$/', $postal), 'postal_code', 'Code postal à 5 chiffres.');
        $v->maxLength('city', $city, 80);
        $v->check($website === '' || (filter_var($website, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $website)), 'website', 'Adresse web invalide.');
        $v->throwIfFails();

        Restaurant::create([
            'name' => $name,
            'address' => $address,
            'postal_code' => $postal,
            'city' => $city,
            'website' => $website !== '' ? $website : null,
            'status' => 'pending',
            'created_by' => (int) $user['id'],
        ]);
        Response::json(['message' => 'Merci ! Le restaurant sera visible dès sa validation par l\'équipe.'], 201);
    }
}
