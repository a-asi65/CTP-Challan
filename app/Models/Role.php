<?php
// app/Models/Role.php

namespace App\Models;

use App\Core\Database;

class Role
{
    public static function all(): array
    {
        return Database::query("SELECT * FROM `roles` ORDER BY `id` ASC");
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne("SELECT * FROM `roles` WHERE `id` = :id", [':id' => $id]);
    }

    public static function findByName(string $name): ?array
    {
        return Database::fetchOne("SELECT * FROM `roles` WHERE `role_name` = :name", [':name' => strtoupper(trim($name))]);
    }
}
