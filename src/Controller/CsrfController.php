<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\UserSession;
use App\Http\Response;

final class CsrfController
{
    public function __construct(
        private readonly UserSession $session,
    ) {
    }

    public function show(): Response
    {
        return Response::json(200, [
            'token' => $this->session->issueToken(),
        ]);
    }
}
