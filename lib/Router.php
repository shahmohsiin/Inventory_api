<?php
declare(strict_types=1);

final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        $method = strtoupper($method);
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }
        $this->routes[$method][$path] = $handler;
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method;
        $path = $request->path;

        if (isset($this->routes[$method][$path])) {
            ($this->routes[$method][$path])($request);
            Response::error('Handler did not return a response.', 500);
        }

        $allowed = [];
        foreach ($this->routes as $m => $paths) {
            if (isset($paths[$path])) {
                $allowed[] = $m;
            }
        }
        if ($allowed !== []) {
            header('Allow: ' . implode(', ', $allowed));
            Response::error('Method Not Allowed', 405);
        }

        Response::error('Not Found', 404);
    }
}

