<?php
declare(strict_types=1);

final class Response
{
    public static function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(array $data = [], int $statusCode = 200): void
    {
        self::json(['success' => true, 'data' => $data], $statusCode);
    }

    public static function error(string $message, int $statusCode, array $details = []): void
    {
        $payload = ['success' => false, 'error' => ['message' => $message]];
        if ($details !== []) {
            $payload['error']['details'] = $details;
        }
        self::json($payload, $statusCode);
    }
}

