<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Router
{
    /** @var array<string, array<int, array{path: string, handler: callable|array}>> */
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function dispatch(string $requestUri, string $requestMethod): void
    {
        $method = strtoupper($requestMethod) === 'HEAD' ? 'GET' : strtoupper($requestMethod);
        $path = $this->requestPath($requestUri);

        foreach ($this->routes[$method] ?? [] as $route) {
            $parameters = $this->match($route['path'], $path);

            if ($parameters === null) {
                continue;
            }

            $this->invoke($route['handler'], $parameters);
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'Sayfa bulunamadı']);
    }

    private function add(string $method, string $path, callable|array $handler): void
    {
        $path = '/' . trim($path, '/');
        $this->routes[$method][] = [
            'path' => $path === '/' ? '/' : rtrim($path, '/'),
            'handler' => $handler,
        ];
    }

    private function requestPath(string $requestUri): string
    {
        $path = rawurldecode((string) (parse_url($requestUri, PHP_URL_PATH) ?? '/'));
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $basePath = rtrim(str_replace('/index.php', '', $scriptName), '/');

        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }

        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    /** @return array<string, string>|null */
    private function match(string $routePath, string $requestPath): ?array
    {
        $pattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static fn (array $matches): string => '(?P<' . $matches[1] . '>[^/]+)',
            $routePath
        );

        if ($pattern === null || preg_match('#^' . $pattern . '$#', $requestPath, $matches) !== 1) {
            return null;
        }

        return array_filter($matches, static fn (string|int $key): bool => is_string($key), ARRAY_FILTER_USE_KEY);
    }

    /** @param array<string, string> $parameters */
    private function invoke(callable|array $handler, array $parameters): void
    {
        if (is_array($handler) && is_string($handler[0] ?? null)) {
            $controller = new $handler[0]();
            $method = $handler[1] ?? null;

            if (! is_string($method) || ! method_exists($controller, $method)) {
                throw new RuntimeException('Route controller action is not callable.');
            }

            $result = $controller->{$method}(...array_values($parameters));
        } else {
            $result = $handler(...array_values($parameters));
        }

        if (is_string($result)) {
            echo $result;
        }
    }
}
