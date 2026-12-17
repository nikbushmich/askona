<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Http\Request;
use App\Http\Response;

final class Pipeline
{
    /**
     * @param list<Middleware> $middleware
     */
    public function __construct(
        private readonly array $middleware,
    ) {
    }

    /**
     * @param callable(Request): Response $destination
     */
    public function handle(Request $request, callable $destination): Response
    {
        $next = $destination;

        foreach (array_reverse($this->middleware) as $middleware) {
            $next = static function (Request $request) use ($middleware, $next): Response {
                return $middleware->process($request, $next);
            };
        }

        return $next($request);
    }
}
