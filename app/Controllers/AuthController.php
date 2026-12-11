<?php
// app/Controllers/AuthController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Core\Auth;
use App\Core\Session;
use App\Services\AuditService;

class AuthController extends Controller
{
    private function getAppUrl(): string
    {
        $config = require __DIR__ . '/../../config/app.php';
        return $config['app_url'];
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect($this->getAppUrl() . '/dashboard');
        }
        $this->render('auth/login', ['title' => 'Login - CTP Faisalabad'], '');
    }

    public function login(): void
    {
        $this->validateCsrf();

        $username = trim((string)$this->request->post('username'));
        $password = (string)$this->request->post('password');

        if (empty($username) || empty($password)) {
            Session::flash('error', 'Please fill in both Username and Password.');
            $this->redirect($this->getAppUrl() . '/login');
        }

        $user = User::findByUsername($username);

        $passwordValid = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $passwordValid = true;
            } elseif ($user['password'] === $password) {
                // If legacy plain-text password matches, authenticate and upgrade to secure bcrypt hash
                $passwordValid = true;
                User::updatePassword((int)$user['id'], $password);
            }
        }

        if ($user && $passwordValid) {
            if (strtoupper((string)($user['status'] ?? '')) !== 'ACTIVE') {
                Session::flash('error', 'Your account is deactivated. Please contact CTO Office.');
                $this->redirect($this->getAppUrl() . '/login');
            }

            Auth::login($user);
            AuditService::log('USER_LOGIN', 'User', (string)$user['id'], ['username' => $username]);

            $name = $user['full_name'] ?? $user['name'] ?? $username;
            Session::flash('success', "Welcome back, {$name}!");
            $this->redirect($this->getAppUrl() . '/dashboard');
        } else {
            AuditService::log('LOGIN_FAILED', 'User', null, ['username' => $username]);
            Session::flash('error', 'Invalid username or password.');
            $this->redirect($this->getAppUrl() . '/login');
        }
    }

    public function logout(): void
    {
        $userId = Auth::id();
        if ($userId) {
            AuditService::log('USER_LOGOUT', 'User', (string)$userId);
        }
        Auth::logout();
        Session::flash('info', 'You have been logged out successfully.');
        $this->redirect($this->getAppUrl() . '/login');
    }
}
