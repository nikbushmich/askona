<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\UserSession;
use App\Http\Request;
use App\Http\Response;
use App\Repository\DuplicateEmail;
use App\Repository\UserRepository;
use App\User\User;
use App\Validator\ProfileValidator;

final class ProfileController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly ProfileValidator $profiles,
        private readonly UserSession $session,
    ) {
    }

    public function show(): Response
    {
        $user = $this->current();
        if ($user === null) {
            return $this->unauthenticated();
        }

        return $this->user($user);
    }

    public function update(Request $request): Response
    {
        $user = $this->current();
        if ($user === null) {
            return $this->unauthenticated();
        }

        $payload = $request->jsonObject();
        if ($payload === null) {
            return Response::error(400, 'invalid_json', 'Request body must be a JSON object');
        }

        $profile = $this->profiles->check($payload);
        if ($profile->errors !== []) {
            return Response::error(422, 'validation_failed', 'Validation failed', [], $profile->errors);
        }
        if ($profile->email === null && $profile->name === null) {
            return Response::error(422, 'validation_failed', 'Name or email is required');
        }

        if ($profile->email !== null && $profile->email !== $user->email) {
            $password = $payload['current_password'] ?? null;
            if (!is_string($password) || $password === '') {
                return Response::error(422, 'validation_failed', 'Validation failed', [], [
                    'current_password' => 'Current password is required',
                ]);
            }

            $credentials = $this->users->findCredentialsById($user->id);
            if ($credentials === null) {
                return $this->unauthenticated();
            }
            if (!password_verify($password, $credentials->passwordHash)) {
                return Response::error(401, 'invalid_credentials', 'Invalid password');
            }
        }

        try {
            $saved = $this->users->update(new User(
                $user->id,
                $profile->email ?? $user->email,
                $profile->name ?? $user->name,
            ));
        } catch (DuplicateEmail) {
            return Response::error(409, 'email_taken', 'Email is already registered');
        }

        return $this->user($saved);
    }

    public function delete(Request $request): Response
    {
        $id = $this->session->id();
        if ($id === null) {
            return $this->unauthenticated();
        }

        $credentials = $this->users->findCredentialsById($id);
        if ($credentials === null) {
            return $this->unauthenticated();
        }

        $payload = $request->jsonObject();
        if ($payload === null) {
            return Response::error(400, 'invalid_json', 'Request body must be a JSON object');
        }

        $password = $payload['password'] ?? null;
        if (!is_string($password) || $password === '') {
            return Response::error(422, 'validation_failed', 'Validation failed', [], [
                'password' => 'Password is required',
            ]);
        }

        if (!password_verify($password, $credentials->passwordHash)) {
            return Response::error(401, 'invalid_credentials', 'Invalid password');
        }

        $this->users->delete($credentials->id);
        $this->session->discard();

        return Response::noContent();
    }

    private function current(): ?User
    {
        $id = $this->session->id();
        if ($id === null) {
            return null;
        }

        return $this->users->findById($id);
    }

    private function unauthenticated(): Response
    {
        return Response::error(401, 'unauthenticated', 'Authentication required');
    }

    private function user(User $user): Response
    {
        return Response::json(200, [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
        ]);
    }
}
