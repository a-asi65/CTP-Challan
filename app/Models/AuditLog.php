<?php
// app/Models/AuditLog.php

namespace App\Models;

use App\Core\Database;
use App\Core\Auth;

class AuditLog
{
    public static function log(string $action, string $module, ?string $recordId = null, string|array|null $description = null): void
    {
        $userId = Auth::id();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        if (is_array($description)) {
            $description = json_encode($description, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $sql = "INSERT INTO `audit_logs` (`user_id`, `action`, `module`, `record_id`, `description`, `ip_address`) 
                VALUES (:user_id, :action, :module, :record_id, :description, :ip)";

        Database::execute($sql, [
            ':user_id' => $userId,
            ':action' => $action,
            ':module' => $module,
            ':record_id' => $recordId,
            ':description' => $description,
            ':ip' => $ip,
        ]);
    }

    public static function recent(int $limit = 100): array
    {
        $sql = "SELECT a.*, 
                       a.module as entity_type, 
                       a.record_id as entity_id, 
                       a.description as details, 
                       u.full_name as user_name, 
                       r.role_name as user_role 
                FROM `audit_logs` a 
                LEFT JOIN `users` u ON a.user_id = u.id 
                LEFT JOIN `roles` r ON u.role_id = r.id 
                ORDER BY a.created_at DESC LIMIT " . (int)$limit;
        return Database::query($sql);
    }
}
