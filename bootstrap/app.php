<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\Router;
use App\Core\Session;

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';

    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $path = BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

    if (is_file($path)) {
        require $path;
    }
});

require BASE_PATH . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'helpers.php';

Env::load(BASE_PATH . DIRECTORY_SEPARATOR . '.env');

date_default_timezone_set((string) config('app.timezone', 'Europe/Istanbul'));
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug', false) ? '1' : '0');
Session::start();

return new Router();
