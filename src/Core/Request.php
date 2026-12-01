<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    /** Paramètres de route ({id}…), remplis par le routeur. */
    public array $params = [];

    /** Vrai si le corps JSON envoyé est illisible (Kernel répond 400). */
    public bool $malformed = false;

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query,
        private readonly array $body,
        private readonly array $files,
        private readonly array $server,
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = '/' . trim(rawurldecode(is_string($path) ? $path : '/'), '/');

        $body = $_POST;
        $malformed = false;
        if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            $raw = (string) file_get_contents('php://input');
            $data = json_decode($raw, true);
            $body = is_array($data) ? $data : [];
            $malformed = trim($raw) !== '' && !is_array($data);
        }

        $request = new self($method, $path, $_GET, $body, $_FILES, $_SERVER);
        $request->malformed = $malformed;
        return $request;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    /** Chaîne nettoyée (espaces retirés), '' si absente ou non scalaire. */
    public function str(string $key): string
    {
        $value = $this->body[$key] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    public function int(string $key): ?int
    {
        $value = $this->body[$key] ?? null;
        return is_numeric($value) ? (int) $value : null;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->body[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /** Tableau de chaînes (cases à cocher multiples). */
    public function list(string $key): array
    {
        $value = $this->body[$key] ?? [];
        return is_array($value) ? array_values(array_filter($value, 'is_scalar')) : [];
    }

    public function all(): array
    {
        return $this->body;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body);
    }

    public function query(string $key, ?string $default = null): ?string
    {
        $value = $this->query[$key] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        return is_array($file) && isset($file['error']) && !is_array($file['error']) ? $file : null;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function isApi(): bool
    {
        return str_starts_with($this->path, '/api/');
    }

    public function param(string $name): int
    {
        return (int) ($this->params[$name] ?? 0);
    }
}
