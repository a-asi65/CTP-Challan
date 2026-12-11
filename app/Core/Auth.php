<?php
// app/Core/Auth.php

namespace App\Core;

class Auth
{
    public static function check(): bool
    {
        return Session::has('user_id');
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        return [
            'id' => Session::get('user_id'),
            'name' => Session::get('user_name') ?? Session::get('user_username') ?? 'User',
            'username' => Session::get('user_username') ?? '',
            'email' => Session::get('user_email') ?? '',
            'role' => Session::get('user_role') ?? 'user',
        ];
    }

    public static function id(): ?int
    {
        return Session::get('user_id');
    }

    public static function role(): ?string
    {
        return Session::get('user_role');
    }

    public static function hasRole(array|string $roles): bool
    {
        $currentRole = self::role();
        if (!$currentRole) {
            return false;
        }

        if (is_string($roles)) {
            $roles = [$roles];
        }

        $currentUpper = strtoupper(trim($currentRole));

        // SUPER_ADMIN or ADMIN has full system permissions
        if ($currentUpper === 'SUPER_ADMIN' || $currentUpper === 'ADMIN') {
            return true;
        }

        $roleAliases = [
            'ADMIN'       => ['ADMIN', 'SUPER_ADMIN'],
            'SUPER_ADMIN' => ['ADMIN', 'SUPER_ADMIN'],
            'EXECUTIVE'   => ['EXECUTIVE', 'READER'],
            'CTO'         => ['CTO'],
            'DATA_ENTRY'  => ['DATA_ENTRY', 'OPERATOR'],
            'OPERATOR'    => ['DATA_ENTRY', 'OPERATOR'],
            'READER'      => ['READER', 'EXECUTIVE'],
        ];

        foreach ($roles as $role) {
            $roleUpper = strtoupper(trim($role));
            if ($currentUpper === $roleUpper) {
                return true;
            }
            if (isset($roleAliases[$roleUpper]) && in_array($currentUpper, $roleAliases[$roleUpper], true)) {
                return true;
            }
        }

        return false;
    }

    public static function login(array $user): void
    {
        $name = $user['full_name'] ?? $user['name'] ?? $user['username'] ?? 'User';
        $role = $user['role_name'] ?? $user['role'] ?? 'user';
        $email = $user['email'] ?? '';

        Session::set('user_id', (int)$user['id']);
        Session::set('user_name', $name);
        Session::set('user_username', $user['username']);
        Session::set('user_email', $email);
        Session::set('user_role', $role);
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}
