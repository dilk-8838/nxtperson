<?php

// Starts the website with the farming-first look. It uses the same backend and database as the normal website
// and changes none of its files. Start it from the project folder:
//   php -S localhost:8001 -t public frontend-agritech/server.php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;

$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path !== '/' && is_file(dirname(__DIR__).'/public'.$path)) {
    return false;
}

define('LARAVEL_START', microtime(true));
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';

$app->booted(function () use ($app): void {
    $app['view']->getFinder()->prependLocation(__DIR__.'/views');
    $app['translation.loader']->addPath(__DIR__.'/lang');
    Vite::useBuildDirectory('build-agritech');
    config(require __DIR__.'/config.php');
});

$app->handleRequest(Request::capture());
