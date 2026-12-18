<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        self::sendCorsHeaders();
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(mixed $data = null, string $message = 'OK', int $status = 200, array $meta = []): never
    {
        $body = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];
        if ($meta !== []) {
            $body['meta'] = $meta;
        }
        self::json($body, $status);
    }

    public static function error(string $message, int $status = 400, array $errors = []): never
    {
        $body = [
            'success' => false,
            'message' => $message,
        ];
        if ($errors !== []) {
            $body['errors'] = $errors;
        }
        self::json($body, $status);
    }

    public static function html(string $content, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $content;
        exit;
    }

    public static function redirect(string $url): never
    {
        header('Location: ' . $url, true, 302);
        exit;
    }

    public static function sendCorsHeaders(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    }
}
