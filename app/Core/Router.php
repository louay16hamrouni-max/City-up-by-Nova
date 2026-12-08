<?php
declare(strict_types=1);

final class Router
{
    private array $routes;

    public function __construct()
    {
        $this->routes = require __DIR__ . '/../routes.php';
    }

    public function has(string $page): bool
    {
        return isset($this->routes[$page]);
    }

    public function isReturnable(string $page): bool
    {
        return isset($this->routes[$page]) && $this->routes[$page][3] === ['GET'];
    }

    public function dispatch(string $page): void
    {
        if (!isset($this->routes[$page])) {
            abort(404, 'The page you are looking for does not exist.');
        }
        [$class, $method, $access, $httpMethods] = $this->routes[$page];

        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($requestMethod, $httpMethods, true)) {
            header('Allow: ' . implode(', ', $httpMethods));
            abort(405, 'This action must be sent with the ' . implode(' or ', $httpMethods) . ' method.');
        }

        if ($access === 'auth') {
            AuthController::requireAuth();
        } elseif (is_array($access)) {
            AuthController::requireRole(...$access);
        }

        (new $class())->$method();
    }
}
