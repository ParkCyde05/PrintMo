<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\Middleware;

/**
 * Maps "METHOD /path/{id}" to a controller method. {id} parts must be whole
 * numbers and are passed to the method as int arguments.
 */
final class Router
{
    /** @var list<array{string, string, array{class-string, string}, list<Middleware>}> */
    private array $routes = [];

    /** @param list<Middleware> $middleware */
    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    /** @param list<Middleware> $middleware */
    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function dispatch(string $method, string $path): void
    {
        $pathMatched = false;
        foreach ($this->routes as [$routeMethod, $regex, $handler, $middleware]) {
            if (!preg_match($regex, $path, $match)) {
                continue;
            }
            $pathMatched = true;
            if ($routeMethod !== $method) {
                continue;
            }
            foreach ($middleware as $check) {
                $check->handle();
            }
            [$class, $action] = $handler;
            $args = array_map('intval', array_slice($match, 1));
            (new $class())->$action(...$args);
            return;
        }
        throw $pathMatched ? new HttpException(405, 'This action is not allowed here.') : HttpException::notFound();
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $regex = '#^' . preg_replace('#\{[a-zA-Z]+\}#', '(\d{1,10})', $path) . '$#';
        $this->routes[] = [$method, $regex, $handler, $middleware];
    }
}
