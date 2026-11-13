<?php
class Router {
    private array $routes = [];
    public function get(string $path, array $handler): void { $this->routes['GET'][$path] = $handler; }
    public function post(string $path, array $handler): void { $this->routes['POST'][$path] = $handler; }
    public function dispatch(string $method, string $uri): void {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = rtrim(BASE_URL, '/');
        if ($base && str_starts_with($path, $base)) $path = substr($path, strlen($base));
        $path = '/' . trim($path, '/');
        if ($path === '//') $path = '/';
        $handler = $this->routes[$method][$path] ?? null;
        if (!$handler) { http_response_code(404); echo '404 - Không tìm thấy trang'; return; }
        [$controller, $action] = $handler;
        require_once __DIR__ . '/../controllers/' . $controller . '.php';
        (new $controller())->$action();
    }
}
