<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Standard Laravel: `public` lives inside the project (.. = app root).
// Hostinger-style: only `public` contents are in public_html; app is a sibling folder.
$basePath = dirname(__DIR__);
$candidates = [
    $basePath.'/eduplatform',
    $basePath.'/elearn',
    $basePath,
];

$appRoot = $basePath;
foreach ($candidates as $candidate) {
    if (file_exists($candidate.'/vendor/autoload.php')) {
        $appRoot = $candidate;
        break;
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $appRoot.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $appRoot.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $appRoot.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
