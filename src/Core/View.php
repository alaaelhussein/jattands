<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Rendu des vues PHP de src/Views. Toute donnée affichée passe par e() (htmlspecialchars).
 */
final class View
{
    public static function render(string $view, array $data = [], int $status = 200, string $layout = 'layouts/main'): never
    {
        $content = self::partial($view, $data);
        Response::html(self::partial($layout, $data + ['content' => $content]), $status);
    }

    public static function partial(string $__view, array $__data = []): string
    {
        $__file = BASE_PATH . '/src/Views/' . $__view . '.php';
        if (!is_file($__file)) {
            throw new \LogicException("Vue introuvable : $__view");
        }
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            require $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public static function error(int $status, string $message): never
    {
        $titles = [401 => 'Connexion requise', 403 => 'Accès refusé', 404 => 'Page introuvable', 405 => 'Action impossible', 429 => 'Trop de tentatives'];
        self::render('errors/error', [
            'title' => $titles[$status] ?? 'Oups',
            'status' => $status,
            'message' => $message,
        ], $status);
    }
}
