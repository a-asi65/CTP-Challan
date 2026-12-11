<?php
// app/Core/Controller.php

namespace App\Core;

abstract class Controller
{
    protected Request $request;

    public function __construct()
    {
        $this->request = new Request();
    }

    protected function render(string $viewPath, array $data = [], ?string $layout = 'layouts/main'): void
    {
        View::render($viewPath, $data, $layout);
    }

    protected function json(array $data, int $statusCode = 200): void
    {
        Response::json($data, $statusCode);
    }

    protected function redirect(string $url): void
    {
        Response::redirect($url);
    }

    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            if ($this->request->isAjax()) {
                Response::json(['status' => 'error', 'message' => 'Unauthenticated session. Please log in again.'], 401);
            }
            Session::flash('error', 'Please log in to access this page.');
            $config = require __DIR__ . '/../../config/app.php';
            $this->redirect($config['app_url'] . '/login');
        }
    }

    protected function requireRole(array|string $roles): void
    {
        $this->requireAuth();
        if (!Auth::hasRole($roles)) {
            Session::flash('error', 'Unauthorized access: You do not have permission for this section.');
            $appUrl = (require __DIR__ . '/../../config/app.php')['app_url'];
            $this->redirect($appUrl . '/dashboard');
        }
    }

    protected function validateCsrf(): void
    {
        if ($this->request->isPost()) {
            $token = $this->request->post('_csrf_token') ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!Csrf::verify($token)) {
                if ($this->request->isAjax()) {
                    $this->json(['status' => 'error', 'message' => 'CSRF token mismatch'], 403);
                }
                Session::flash('error', 'Invalid security token (CSRF). Please try again.');
                $appUrl = (require __DIR__ . '/../../config/app.php')['app_url'];
                $this->redirect($_SERVER['HTTP_REFERER'] ?? ($appUrl . '/dashboard'));
            }
        }
    }
}
