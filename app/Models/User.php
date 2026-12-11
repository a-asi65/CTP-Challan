<?php
// app/Models/User.php

namespace App\Models;

use App\Core\Database;

class User
{
    public static function findById(int $id): ?array
    {
        $sql = "SELECT u.*, r.role_name, r.description as role_description 
                FROM `users` u 
                JOIN `roles` r ON u.role_id = r.id 
                WHERE u.id = :id";
        return Database::fetchOne($sql, [':id' => $id]);
    }

    public static function findByUsername(string $username): ?array
    {
        $sql = "SELECT u.*, r.role_name, r.description as role_description 
                FROM `users` u 
                JOIN `roles` r ON u.role_id = r.id 
                WHERE u.username = :username";
        return Database::fetchOne($sql, [':username' => trim($username)]);
    }

    public static function findByEmail(string $email): ?array
    {
        $sql = "SELECT u.*, r.role_name 
                FROM `users` u 
                JOIN `roles` r ON u.role_id = r.id 
                WHERE u.email = :email";
        return Database::fetchOne($sql, [':email' => trim($email)]);
    }

    public static function all(): array
    {
        $sql = "SELECT u.id, u.username, u.email, u.full_name, u.status, u.created_at, u.role_id, r.role_name, r.description as role_description 
                FROM `users` u 
                JOIN `roles` r ON u.role_id = r.id 
                ORDER BY u.id ASC";
        return Database::query($sql);
    }

    public static function allRoles(): array
    {
        $sql = "SELECT * FROM `roles` ORDER BY id ASC";
        return Database::query($sql);
    }

    public static function create(array $data): int
    {
        $sql = "INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `role_id`, `status`) 
                VALUES (:username, :email, :password, :full_name, :role_id, :status)";
        Database::execute($sql, [
            ':username'  => trim($data['username']),
            ':email'     => trim($data['email']),
            ':password'  => password_hash($data['password'], PASSWORD_BCRYPT),
            ':full_name' => trim($data['full_name']),
            ':role_id'   => (int)$data['role_id'],
            ':status'    => $data['status'] ?? 'ACTIVE',
        ]);
        return (int)Database::lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $sql = "UPDATE `users` 
                SET `full_name` = :full_name, 
                    `email` = :email, 
                    `role_id` = :role_id, 
                    `status` = :status 
                WHERE `id` = :id";
        return Database::execute($sql, [
            ':full_name' => trim($data['full_name']),
            ':email'     => trim($data['email']),
            ':role_id'   => (int)$data['role_id'],
            ':status'    => $data['status'] ?? 'ACTIVE',
            ':id'        => $id,
        ]);
    }

    public static function updatePassword(int $id, string $newPassword): bool
    {
        $sql = "UPDATE `users` SET `password` = :password WHERE `id` = :id";
        return Database::execute($sql, [
            ':password' => password_hash($newPassword, PASSWORD_BCRYPT),
            ':id'       => $id,
        ]);
    }

    public static function toggleStatus(int $id): bool
    {
        $sql = "UPDATE `users` 
                SET `status` = CASE WHEN `status` = 'ACTIVE' THEN 'INACTIVE' ELSE 'ACTIVE' END 
                WHERE `id` = :id";
        return Database::execute($sql, [':id' => $id]);
    }
}
