<?php

use Illuminate\Http\Request;

$app = require __DIR__.'/bootstrap.php';
// Serve only generated PNG fixtures from the isolated public disk.
if (preg_match('#^/storage/(properties/[0-9]+/[a-zA-Z0-9]+\.png)$#D', $_SERVER['REQUEST_URI'], $matches)) {
    $file = $app->storagePath('app/public/'.$matches[1]);
    if (is_file($file)) {
        header('Content-Type: image/png');
        readfile($file);

        return;
    }
}
$app->handleRequest(Request::capture());
