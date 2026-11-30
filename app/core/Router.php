<?php

class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        $basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
        $basePath = rtrim($basePath, '/');

        if (
            $basePath !== '' &&
            ($path === $basePath || str_starts_with($path, $basePath . '/'))
        ) {
            $path = substr($path, strlen($basePath));
        }

        $path = '/' . trim($path, '/');

        if ($path === '') {
            $path = '/';
        }

        $handler = $this->routes[$method][$path] ?? null;

        if (!$handler) {
            http_response_code(404);
            echo '404 - Không tìm thấy trang';
            return;
        }

        [$controller, $action] = $handler;

        require_once __DIR__ . '/../controllers/' . $controller . '.php';

        $instance = new $controller();
        $instance->$action();
    }
}
