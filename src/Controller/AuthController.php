<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\DuplicateEmail;
use App\Repository\UserRepository;
use App\Validator\RegistrationValidator;

final class AuthController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly RegistrationValidator $registration,
    ) {
    }

    public function register(Request $request): Response
    {
        $payload = $request->jsonObject();
        if ($payload === null) {
            return Response::error(400, 'invalid_json', 'Request body must be a JSON object');
        }

        $registration = $this->registration->check($payload);
        if ($registration->errors !== []) {
            return Response::error(422, 'validation_failed', 'Validation failed', [], $registration->errors);
        }

        try {
            $user = $this->users->add(
                $registration->email,
                $registration->name,
                password_hash($registration->password, PASSWORD_DEFAULT),
            );
        } catch (DuplicateEmail) {
            return Response::error(409, 'email_taken', 'Email is already registered');
        }

        return Response::json(201, [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
        ]);
    }
}
