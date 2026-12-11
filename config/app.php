<?php
// config/app.php

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

if ($baseDir === '/') {
    $baseDir = '';
}

$appUrl = $scheme . '://' . $host . $baseDir;

return [
    'name' => 'City Traffic Police Faisalabad',
    'subtitle' => 'Challan Performance Reporting System',
    'app_url' => $appUrl,
    'timezone' => 'Asia/Karachi',
    'session_name' => 'CTP_CHALLAN_SESS',
    'upload_max_size' => 10 * 1024 * 1024, // 10MB
    'allowed_extensions' => ['xlsx', 'xls', 'csv'],
    'roles' => [
        'admin' => 'Administrator',
        'executive' => 'Executive / Officer',
        'operator' => 'Data Operator',
        'viewer' => 'Viewer',
    ]
];
