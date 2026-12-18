<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Connects addresses to controller methods.
 *
 *   $router->get('/login', [AuthController::class, 'showLogin']);
 *   $router->get('/items/{id}', [ItemController::class, 'show']);   // {id} is passed to show($request, '5')
 *
 * Every POST request must carry a valid CSRF token, so no controller can forget the check.
 */
final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    /** @param array{0: class-string, 1: string} $action */
    public function get(string $path, array $action): void
    {
        $this->routes['GET'][$path] = $action;
    }

    /** @param array{0: class-string, 1: string} $action */
    public function post(string $path, array $action): void
    {
        $this->routes['POST'][$path] = $action;
    }

    public function dispatch(Request $request): void
    {
        $match = $this->match($request->method(), $request->path());

        if ($match === null) {
            $this->abort(404, 'Page not found');
            return;
        }

        if ($request->isPost() && !Csrf::verify($request->input(Csrf::FIELD))) {
            // 403 Forbidden (Apache turns unknown codes such as 419 into 500)
            $this->abort(403, 'Your session expired. Please go back, reload the page and try again.');
            return;
        }

        [$action, $params] = $match;
        [$controllerClass, $method] = $action;

        $controller = new $controllerClass();
        $controller->$method($request, ...$params);
    }

    /**
     * Find the route for a method and path.
     * Gives back [action, parameters] or null when no route matches.
     *
     * @return array{0: array{0: class-string, 1: string}, 1: list<string>}|null
     */
    public function match(string $method, string $path): ?array
    {
        foreach ($this->routes[$method] ?? [] as $pattern => $action) {
            // "/items/{id}" becomes the regular expression "#^/items/([0-9]+)$#":
            // {id} only matches numbers, any other {name} matches one part of the path
            $regex = '#^' . preg_replace(['#\{id\}#', '#\{[a-z_]+\}#'], ['([0-9]+)', '([^/]+)'], $pattern) . '$#';

            if (preg_match($regex, $path, $found)) {
                array_shift($found);
                return [$action, array_values($found)];
            }
        }

        return null;
    }

    private function abort(int $status, string $message): void
    {
        http_response_code($status);
        View::render('errors/error', [
            'pageTitle' => (string) $status,
            'status'    => $status,
            'message'   => $message,
        ]);
    }
}
