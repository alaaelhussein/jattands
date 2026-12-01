<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Cycle d'une requête : en-têtes de sécurité, session, routage, CSRF, middlewares, contrôleur, erreurs.
 */
final class Kernel
{
    public static function handle(Router $router): void
    {
        self::securityHeaders();
        Session::start();
        $request = Request::capture();

        try {
            [$handler, $middleware, $params] = $router->match($request);
            $request->params = $params;

            if ($request->method !== 'GET') {
                Csrf::verify($request);
            }
            if ($request->malformed) {
                throw new HttpException(400, 'Requête invalide (JSON illisible ou mal encodé).');
            }
            foreach ($middleware as $name) {
                Middleware::run($name, $request);
            }

            [$class, $method] = $handler;
            (new $class())->$method($request);
        } catch (HttpException $e) {
            if ($request->isApi()) {
                Response::json(['error' => $e->getMessage(), 'errors' => (object) $e->errors], $e->status());
            }
            if ($e->status() === 401) {
                Response::redirect('/connexion?next=' . rawurlencode($request->path));
            }
            View::error($e->status(), $e->getMessage());
        } catch (\Throwable $e) {
            error_log((string) $e);
            $message = Config::get('app.env') === 'dev' ? $e->getMessage() : 'Une erreur est survenue. Réessaie dans un instant.';
            if ($request->isApi()) {
                Response::json(['error' => $message, 'errors' => (object) []], 500);
            }
            View::error(500, $message);
        }
    }

    private static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' https://cdnjs.cloudflare.com; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data: blob:; connect-src 'self'; "
            . "frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'");
        if (Config::get('app.secure_cookies')) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
