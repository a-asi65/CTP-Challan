<?php
// app/Core/Response.php

namespace App\Core;

class Response
{
    public static function json(array $data, int $statusCode = 200): void
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $url): void
    {
        header("Location: " . $url);
        exit;
    }

    public static function setStatusCode(int $code): void
    {
        http_response_code($code);
    }
}
