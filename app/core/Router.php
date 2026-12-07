<?php
declare(strict_types=1);

/**
 * Router
 * Maps request method + ?route=... query parameter to controller actions
 * and runs route-level middleware before dispatching.
 */
class Router
{
    private array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    public function get(string $route, array $handler, array $middleware = []): void
    {
        $this->routes['GET'][trim($route, '/')] = [
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function post(string $route, array $handler, array $middleware = []): void
    {
        $this->routes['POST'][trim($route, '/')] = [
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $route): void
    {
        $method = strtoupper($method);
        $route = trim($route, '/');
        if ($route === '') {
            $route = 'home';
        }

        if (!isset($this->routes[$method][$route])) {
            $this->handleNotFound($route);
            return;
        }

        $entry = $this->routes[$method][$route];

        // Enforce CSRF on every state-changing POST route unless JSON API handles header/body check
        if ($method === 'POST' && !str_starts_with($route, 'api/')) {
            verify_csrf();
        }

        foreach ($entry['middleware'] as $middlewareCallback) {
            call_user_func($middlewareCallback, $route);
        }

        [$controllerClass, $action] = $entry['handler'];
        $controller = new $controllerClass();
        $controller->$action();
    }

    private function handleNotFound(string $route): void
    {
        http_response_code(404);
        if (str_starts_with($route, 'api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Endpoint not found.']);
            return;
        }
        View::render('errors/error', [
            'pageTitle' => 'Page Not Found',
            'code'      => 404,
            'title'     => 'Page not found',
            'message'   => 'The page you requested does not exist or has been moved.',
        ], 'public');
    }
}
