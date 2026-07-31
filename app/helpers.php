<?php

declare(strict_types=1);

if (! function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        if ($value === false) {
            return $default;
        }

        $value = trim($value);

        if ($value === '') {
            return '';
        }

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];

            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        return match (strtolower($value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}

if (! function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $loaded = [];

        $segments = explode('.', $key);
        $file = array_shift($segments);

        if (! isset($loaded[$file])) {
            $path = BASE_PATH . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . $file . '.php';

            if (! is_file($path)) {
                return $default;
            }

            $loaded[$file] = require $path;
        }

        $value = $loaded[$file];

        foreach ($segments as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}

if (! function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        return BASE_PATH . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, '\\/') : '');
    }
}

if (! function_exists('url')) {
    function url(string $path = ''): string
    {
        $configuredUrl = rtrim((string) config('app.url', ''), '/');

        if ($configuredUrl !== '') {
            return $configuredUrl . ($path !== '' ? '/' . ltrim($path, '/') : '');
        }

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $base = rtrim(str_replace('/index.php', '', $scriptName), '/');

        return ($base !== '' ? $base : '') . ($path !== '' ? '/' . ltrim($path, '/') : '/');
    }
}

if (! function_exists('asset')) {
    function asset(string $path): string
    {
        return url($path);
    }
}

if (! function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (! function_exists('redirect')) {
    function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }
}

if (! function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        return \App\Core\Session::get($key, $default);
    }
}

if (! function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        $oldInput = \App\Core\Session::get('old_input', []);

        return is_array($oldInput) && array_key_exists($key, $oldInput)
            ? (string) $oldInput[$key]
            : $default;
    }
}

if (! function_exists('auth_user')) {
    /** @return array{id: int, name: string, email: string}|null */
    function auth_user(): ?array
    {
        $user = \App\Core\Session::get('user');

        return is_array($user) ? $user : null;
    }
}

if (! function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \App\Core\Csrf::token();
    }
}
