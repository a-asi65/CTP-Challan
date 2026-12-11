<?php
// app/Models/SystemSetting.php

namespace App\Models;

use App\Core\Database;

class SystemSetting
{
    public static function all(): array
    {
        return Database::query("SELECT * FROM `system_settings` ORDER BY `setting_key` ASC");
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $row = Database::fetchOne("SELECT `setting_value` FROM `system_settings` WHERE `setting_key` = :key", [':key' => $key]);
        return $row ? $row['setting_value'] : $default;
    }

    public static function set(string $key, ?string $value, ?string $description = null): bool
    {
        $sql = "INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) 
                VALUES (:key, :val, :desc) 
                ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`), `description` = COALESCE(VALUES(`description`), `description`)";
        return Database::execute($sql, [
            ':key' => trim($key),
            ':val' => $value,
            ':desc' => $description,
        ]);
    }
}
