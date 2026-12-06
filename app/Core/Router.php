<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string, path:string, handler:string, mw:array}> */
    private array $routes = [];

    public function get(string $path, string $handler, array $mw = []): void
    {
        $this->add('GET', $path, $handler, $mw);
    }

    public function post(string $path, string $handler, array $mw = []): void
    {
        $this->add('POST', $path, $handler, $mw);
    }

    private function add(string $method, string $path, string $handler, array $mw): void
    {
        $this->routes[] = ['method' => $method, 'path' => $path, 'handler' => $handler, 'mw' => $mw];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = $path === '/' ? '/' : rtrim($path, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method || $route['path'] !== $path) {
                continue;
            }
            if ($method === 'POST' && !in_array('webhook', $route['mw'], true)) {
                Middleware::handle('csrf');
            }
            foreach ($route['mw'] as $name) {
                Middleware::handle($name);
            }
            [$class, $action] = explode('@', $route['handler'], 2);
            $fqcn = 'App\\Controllers\\' . $class;
            (new $fqcn())->$action();
            return;
        }

        View::render('errors/404', [], 404);
    }
}
