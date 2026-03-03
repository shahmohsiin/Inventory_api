<?php
declare(strict_types=1);

final class Request
{
    public string $method;
    public string $path;
    public array $query;
    private ?array $jsonBody = null;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $this->path = is_string($path) ? rtrim($path, '/') : '/';
        if ($this->path === '') {
            $this->path = '/';
        }

        $this->query = $_GET ?? [];
    }

    public function json(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }

        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            $this->jsonBody = [];
            return $this->jsonBody;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $this->jsonBody = [];
            return $this->jsonBody;
        }

        $this->jsonBody = $decoded;
        return $this->jsonBody;
    }

    public function queryInt(string $key, int $default): int
    {
        $val = $this->query[$key] ?? null;
        if ($val === null || $val === '') {
            return $default;
        }
        if (is_numeric($val)) {
            return (int)$val;
        }
        return $default;
    }
}

