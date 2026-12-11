<?php
// public/index.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Request;
use App\Core\Router;

// Load Route Definitions
require_once __DIR__ . '/../routes/web.php';

// Dispatch Request
$request = new Request();
Router::dispatch($request);
