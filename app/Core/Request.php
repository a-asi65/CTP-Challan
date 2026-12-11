<?php
// app/Core/Request.php

namespace App\Core;

class Request
{
    private array $get;
    private array $post;
    private array $files;
    private array $server;
    private ?array $json = null;

    public function __construct()
    {
        $this->get = $_GET;
        $this->post = $_POST;
        $this->files = $_FILES;
        $this->server = $_SERVER;

        $input = file_get_contents('php://input');
        if (!empty($input) && $this->isJsonPayload()) {
            $this->json = json_decode($input, true) ?? [];
        }
    }

    public function getMethod(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    public function getBaseDir(): string
    {
        $scriptName = str_replace('\\', '/', $this->server['SCRIPT_NAME'] ?? '');
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        return $dir === '/' ? '' : $dir;
    }

    public function getUri(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';

        // Strip query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        $scriptName = str_replace('\\', '/', $this->server['SCRIPT_NAME'] ?? '');
        $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/'); // e.g. /CTP-Challan/public
        $parentDir = str_ends_with($scriptDir, '/public') ? rtrim(substr($scriptDir, 0, -7), '/') : '';

        // Strip scriptDir or parentDir from request URI
        if ($scriptDir !== '' && $scriptDir !== '/' && strpos($uri, $scriptDir) === 0) {
            $uri = substr($uri, strlen($scriptDir));
        } elseif ($parentDir !== '' && strpos($uri, $parentDir) === 0) {
            $uri = substr($uri, strlen($parentDir));
        }

        // Strip extra leading /public if present
        if (strpos($uri, '/public/') === 0) {
            $uri = substr($uri, 7);
        } elseif ($uri === '/public') {
            $uri = '/';
        }

        $uri = rtrim($uri, '/');
        return $uri === '' ? '/' : $uri;
    }

    public function get(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->get;
        }
        return $this->get[$key] ?? $default;
    }

    public function post(string $key = null, $default = null)
    {
        if ($key === null) {
            return array_merge($this->post, $this->json ?? []);
        }
        if ($this->json !== null && isset($this->json[$key])) {
            return $this->json[$key];
        }
        return $this->post[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function isPost(): bool
    {
        return $this->getMethod() === 'POST';
    }

    public function isAjax(): bool
    {
        if (isset($this->server['HTTP_X_REQUESTED_WITH']) && strtolower($this->server['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        }
        if (isset($this->server['HTTP_ACCEPT']) && strpos($this->server['HTTP_ACCEPT'], 'application/json') !== false) {
            return true;
        }
        return false;
    }

    private function isJsonPayload(): bool
    {
        $contentType = $this->server['CONTENT_TYPE'] ?? '';
        return strpos($contentType, 'application/json') !== false;
    }

    public function getIp(): string
    {
        return $this->server['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public function getUserAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? 'Unknown';
    }
}
