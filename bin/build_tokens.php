<?php

declare(strict_types=1);

/*
 * Génère public/css/tokens.css à partir de design/tokens.json (Design System jttends).
 * Usage : php bin/build_tokens.php
 */

$base = dirname(__DIR__);
$source = $base . '/design/tokens.json';
$target = $base . '/public/css/tokens.css';

$tokens = json_decode((string) file_get_contents($source), true, 512, JSON_THROW_ON_ERROR);

$themes = array_column($tokens['color']['themes'], 'id');
$primary = $themes[0];

/** Valeur d'un token pour un thème (un token sans valeur pour ce thème hérite du premier thème). */
$valueFor = static function (mixed $value, string $theme) use ($primary): string {
    if (is_array($value)) {
        return (string) ($value[$theme] ?? $value[$primary]);
    }
    return (string) $value;
};

/** Résout un alias "{autre-token}" en var(--autre-token). */
$resolve = static function (string $value): string {
    return preg_replace('/^\{([A-Za-z0-9_.-]+)\}$/', 'var(--$1)', $value) ?? $value;
};

$themed = static function (string $theme) use ($tokens, $valueFor, $resolve): array {
    $lines = [];
    foreach ($tokens['color']['tokens'] as $t) {
        $lines[] = sprintf('  --%s: %s;', $t['name'], $resolve($valueFor($t['value'], $theme)));
    }
    foreach ($tokens['shadow']['tokens'] ?? [] as $t) {
        $lines[] = sprintf('  --%s: %s;', $t['name'], $valueFor($t['value'], $theme));
    }
    return $lines;
};

$static = [];
foreach ($tokens['type']['families'] as $name => $stack) {
    $static[] = sprintf('  --font-%s: %s;', $name, $stack);
}
foreach ($tokens['type']['groups'] as $group) {
    $family = $group['family'];
    foreach ($group['styles'] as $s) {
        $static[] = sprintf(
            '  --text-%s: %s %s/%s var(--font-%s);',
            $s['name'],
            $s['fontWeight'],
            $s['fontSize'],
            $s['lineHeight'],
            $family
        );
        if (isset($s['letterSpacing'])) {
            $static[] = sprintf('  --tracking-%s: %s;', $s['name'], $s['letterSpacing']);
        }
    }
}
foreach (['spacing', 'radius', 'duration', 'easing'] as $family) {
    foreach ($tokens[$family]['tokens'] ?? [] as $t) {
        $static[] = sprintf('  --%s: %s;', $t['name'], $t['value']);
    }
}

$dark = $themes[1] ?? null;

$css = "/* jttends — généré depuis design/tokens.json par bin/build_tokens.php. Ne pas modifier à la main. */\n\n";
$css .= ":root {\n  color-scheme: light dark;\n" . implode("\n", $static) . "\n" . implode("\n", $themed($primary)) . "\n}\n";

if ($dark !== null) {
    $darkLines = implode("\n", $themed($dark));
    // Thème sombre automatique, sauf si l'utilisateur force le clair.
    $css .= "\n@media (prefers-color-scheme: dark) {\n  :root:not([data-theme=\"light\"]) {\n"
        . preg_replace('/^/m', '  ', $darkLines) . "\n  }\n}\n";
    // Thème sombre forcé.
    $css .= "\n:root[data-theme=\"dark\"] {\n" . $darkLines . "\n}\n";
    $css .= "\n:root[data-theme=\"light\"] {\n  color-scheme: light;\n}\n";
}

file_put_contents($target, $css);
echo "tokens.css généré : {$target}\n";
