<?php

$directory = getenv('RENTNEST_E2E_DIRECTORY');
$database = getenv('DB_DATABASE');
if (getenv('APP_ENV') !== 'testing'
    || getenv('DB_CONNECTION') !== 'sqlite'
    || ! $directory
    || ! $database
    || ! is_file($database)
    || realpath(dirname($database)) !== realpath($directory)) {
    throw new RuntimeException('E2E requires an isolated SQLite test database.');
}

$backend = dirname(__DIR__, 2);
require_once $backend.'/vendor/autoload.php';
$app = require $backend.'/bootstrap/app.php';
$app->useEnvironmentPath($directory);
$app->useStoragePath($directory.'/storage');
$app->useBootstrapPath($directory.'/bootstrap');

return $app;
