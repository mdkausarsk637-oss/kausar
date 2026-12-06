<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, list<array{pattern:string,regex:string,handler:callable}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    /** Paths use {name} placeholders, e.g. /admin/orders/{id}. */
    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, callable $handler): void
    {
        $regex = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $path);
        $this->routes[$method][] = [
            'pattern' => $path,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim($path, '/');
        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                ($route['handler'])(...array_map('rawurldecode', $params));
                return;
            }
        }
        http_response_code(404);
        echo 'Not found';
    }
}
