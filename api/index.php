<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Ensure writable /tmp storage directories exist on Vercel serverless
foreach ([
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

require __DIR__ . '/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath('/tmp/storage');

// Auto-initialize ephemeral SQLite DB on cold start when using default /tmp/database.sqlite
$dbConn = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'sqlite';
$dbPath = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: '/tmp/database.sqlite';

if ($dbConn === 'sqlite' && $dbPath === '/tmp/database.sqlite' && (! file_exists($dbPath) || filesize($dbPath) === 0)) {
    @touch($dbPath);
    $console = $app->make(Kernel::class);
    $console->call('migrate', ['--force' => true]);
    $console->call('db:seed', ['--force' => true]);
}

$app->handleRequest(Request::capture());
