<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        session_save_path((string) config('app.session.path', base_path('storage/sessions')));
        session_name((string) config('app.session.name', 'applyflow_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => self::requestIsSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        self::ageFlashData();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, mixed $value): void
    {
        self::put($key, $value);
        $newKeys = $_SESSION['_flash']['new'] ?? [];

        if (! in_array($key, $newKeys, true)) {
            $newKeys[] = $key;
        }

        $_SESSION['_flash']['new'] = $newKeys;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    private static function ageFlashData(): void
    {
        foreach ($_SESSION['_flash']['old'] ?? [] as $key) {
            unset($_SESSION[$key]);
        }

        $_SESSION['_flash']['old'] = $_SESSION['_flash']['new'] ?? [];
        $_SESSION['_flash']['new'] = [];
    }

    private static function requestIsSecure(): bool
    {
        return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }
}
