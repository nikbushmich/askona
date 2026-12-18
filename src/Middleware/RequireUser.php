<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Auth\UserSession;
use App\Http\Request;
use App\Http\Response;
use App\Repository\UserRepository;

final class RequireUser implements Middleware
{
    public function __construct(
        private readonly UserSession $session,
        private readonly UserRepository $users,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $id = $this->session->id();
        if ($id === null) {
            return $this->unauthenticated();
        }

        $version = $this->users->sessionVersion($id);
        if ($version === null || $version !== $this->session->version()) {
            $this->session->discard();

            return $this->unauthenticated();
        }

        return $next($request);
    }

    private function unauthenticated(): Response
    {
        return Response::error(401, 'unauthenticated', 'Authentication required');
    }
}
