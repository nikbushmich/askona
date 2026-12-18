<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Auth\UserSession;
use App\Http\Request;
use App\Http\Response;

final class RequireCsrf implements Middleware
{
    public function __construct(
        private readonly UserSession $session,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $token = $request->header('X-CSRF-Token');
        if ($token === null || !$this->session->consumeToken($token)) {
            return Response::error(419, 'csrf_failed', 'Сессия устарела. Повторите действие.');
        }

        return $next($request);
    }
}
