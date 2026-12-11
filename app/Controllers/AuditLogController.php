<?php
// app/Controllers/AuditLogController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE']);
        $logs = AuditLog::recent(100);

        $this->render('audit/index', [
            'title' => 'System Audit Logs - CTP Faisalabad',
            'logs' => $logs,
        ]);
    }
}
