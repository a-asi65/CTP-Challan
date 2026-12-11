<?php
// config/database.php (Template - Copy to config/database.php and configure credentials)

return [
    'host' => 'localhost',
    'port' => 3306,
    'dbname' => 'ctp_challan',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
];
