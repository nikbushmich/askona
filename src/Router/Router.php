<?php

declare(strict_types=1);

namespace App\Router;

use App\Http\Request;
use App\Http\Response;
use InvalidArgumentException;

final class Router
{
    private const METHODS = ['GET', 'POST', 'PATCH', 'DELETE'];

    /** @var array<string, array<string, callable(Request): Response>> */
    private array $routes = [];

    /**
     * @param callable(Request): Response $handler
     */
    public function map(string $method, string $path, callable $handler): void
    {
        $method = strtoupper($method);
        if (!in_array($method, self::METHODS, true)) {
            throw new InvalidArgumentException('Unsupported method');
        }
        if ($path === '' || !str_starts_with($path, '/')) {
            throw new InvalidArgumentException('Path must start with /');
        }
        if (isset($this->routes[$path][$method])) {
            throw new InvalidArgumentException('Route already registered');
        }

        $this->routes[$path][$method] = $handler;
    }

    public function dispatch(Request $request): Response
    {
        $allowed = $this->routes[$request->path()] ?? null;
        if ($allowed === null) {
            return Response::error(404, 'not_found', 'Не найдено');
        }
        if (!isset($allowed[$request->method()])) {
            return Response::error(405, 'method_not_allowed', 'Метод не поддерживается', [
                'Allow' => implode(', ', array_keys($allowed)),
            ]);
        }

        return $allowed[$request->method()]($request);
    }
}
