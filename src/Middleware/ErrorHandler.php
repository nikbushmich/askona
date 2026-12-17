<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Http\Request;
use App\Http\Response;
use Throwable;

final class ErrorHandler implements Middleware
{
    public function process(Request $request, callable $next): Response
    {
        try {
            return $next($request);
        } catch (Throwable) {
            return Response::error(500, 'internal_error', 'Internal server error');
        }
    }
}
