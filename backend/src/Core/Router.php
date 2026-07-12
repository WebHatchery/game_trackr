<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];
    private string $basePath = '';

    public function setBasePath(string $basePath): void
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, array|callable $handler, array $middleware): void
    {
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function handle(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = explode('?', $uri)[0];

        if ($this->basePath !== '' && strpos($path, $this->basePath) === 0) {
            $path = substr($path, strlen($this->basePath));
        }

        if ($path === '') {
            $path = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            $routeParams = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $request = new Request($routeParams);
            $response = new Response();

            // Middleware may enrich the Request (auth attributes) or emit a
            // response itself (401), in which case the handler never runs.
            foreach ($route['middleware'] as $middleware) {
                $result = $middleware($request, $response);
                if (!$result instanceof Request) {
                    return;
                }
                $request = $result;
            }

            if (is_callable($route['handler'])) {
                ($route['handler'])($request, $response);
                return;
            }

            $factory = new ServiceFactory();
            $controller = $factory->create($route['handler'][0]);
            $methodName = $route['handler'][1];
            $controller->$methodName($request, $response);
            return;
        }

        (new Response())->withStatus(404)->json([
            'success' => false,
            'message' => 'Route not found: ' . $path,
        ]);
    }
}
