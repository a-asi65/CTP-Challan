<?php
// app/Services/AuditService.php

namespace App\Services;

use App\Models\AuditLog;

class AuditService
{
    public static function log(string $action, string $module, ?string $recordId = null, string|array|null $description = null): void
    {
        AuditLog::log($action, $module, $recordId, $description);
    }
}
