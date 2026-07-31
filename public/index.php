<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $requestPath = rawurldecode((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/'));
    $publicRoot = realpath(__DIR__);
    $requestedFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $requestPath), DIRECTORY_SEPARATOR));

    if (
        $publicRoot !== false
        && $requestedFile !== false
        && str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($requestedFile)
    ) {
        return false;
    }
}

use App\Core\View;

/** @var App\Core\Router $router */
$router = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'app.php';

require base_path('routes' . DIRECTORY_SEPARATOR . 'web.php');

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

try {
    $router->dispatch(
        (string) ($_SERVER['REQUEST_URI'] ?? '/'),
        (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')
    );
} catch (Throwable $exception) {
    http_response_code(500);
    error_log($exception->__toString());

    View::render('errors/500', [
        'pageTitle' => 'Uygulama hatası',
        'errorMessage' => config('app.debug', false) ? $exception->getMessage() : '',
    ]);
}
