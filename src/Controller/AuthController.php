<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\UserSession;
use App\Http\Request;
use App\Http\Response;
use App\Repository\DuplicateEmail;
use App\Repository\UserRepository;
use App\Validator\LoginValidator;
use App\Validator\RegistrationValidator;

final class AuthController
{
    private const DUMMY_HASH = '$2y$10$XsP/IB9WMIUFyO.2vOs0VednmoBmm3Yi0y9sBBn9dPIlRPZh9ZxeW';

    public function __construct(
        private readonly UserRepository $users,
        private readonly RegistrationValidator $registration,
        private readonly LoginValidator $login,
        private readonly UserSession $session,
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

    public function login(Request $request): Response
    {
        $payload = $request->jsonObject();
        if ($payload === null) {
            return Response::error(400, 'invalid_json', 'Request body must be a JSON object');
        }

        $login = $this->login->check($payload);
        if ($login->errors !== []) {
            return Response::error(422, 'validation_failed', 'Validation failed', [], $login->errors);
        }

        $credentials = $this->users->findByEmail($login->email);
        $hash = $credentials?->passwordHash ?? self::DUMMY_HASH;
        $valid = password_verify($login->password, $hash) && $credentials !== null;
        if (!$valid || $credentials === null) {
            return Response::error(401, 'invalid_credentials', 'Invalid email or password');
        }

        $this->session->start($credentials->id);

        return Response::json(200, [
            'id' => $credentials->id,
            'email' => $credentials->email,
            'name' => $credentials->name,
        ]);
    }

    public function logout(): Response
    {
        $this->session->discard();

        return Response::noContent();
    }
}
