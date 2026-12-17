<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Auth\UserSession;
use App\Http\Request;
use App\Http\Response;

final class RequireUser implements Middleware
{
    public function __construct(
        private readonly UserSession $session,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        if ($this->session->id() === null) {
            return Response::error(401, 'unauthenticated', 'Authentication required');
        }

        return $next($request);
    }
}
