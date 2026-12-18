<?php

declare(strict_types=1);

namespace App\Controller;

use App\Auth\UserSession;
use App\Http\Request;
use App\Http\Response;
use App\Repository\AuthAttemptRepository;
use App\Repository\DuplicateEmail;
use App\Repository\UserRepository;
use DateTimeImmutable;
use DateTimeZone;
use App\User\User;
use App\Validator\PasswordPolicy;
use App\Validator\ProfileValidator;

final class ProfileController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly ProfileValidator $profiles,
        private readonly UserSession $session,
        private readonly AuthAttemptRepository $attempts,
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
            return Response::error(400, 'invalid_json', 'Некорректный запрос');
        }

        $profile = $this->profiles->check($payload);
        if ($profile->errors !== []) {
            return Response::error(422, 'validation_failed', 'Проверка не пройдена', [], $profile->errors);
        }
        if ($profile->email === null && $profile->name === null) {
            return Response::error(422, 'validation_failed', 'Укажите имя или почту');
        }

        if ($profile->email !== null && $profile->email !== $user->email) {
            $password = $payload['current_password'] ?? null;
            if (!is_string($password) || $password === '') {
                return Response::error(422, 'validation_failed', 'Проверка не пройдена', [], [
                    'current_password' => 'Укажите текущий пароль',
                ]);
            }
            if (strlen($password) > PasswordPolicy::MAX_BYTES) {
                return Response::error(422, 'validation_failed', 'Проверка не пройдена', [], [
                    'current_password' => 'Пароль слишком длинный',
                ]);
            }

            $credentials = $this->users->findCredentialsById($user->id);
            if ($credentials === null) {
                return $this->unauthenticated();
            }
            if (!password_verify($password, $credentials->passwordHash)) {
                $this->note($request, AuthAttemptRepository::PROFILE);

                return Response::error(401, 'invalid_credentials', 'Неверный пароль');
            }
        }

        try {
            $saved = $this->users->update(new User(
                $user->id,
                $profile->email ?? $user->email,
                $profile->name ?? $user->name,
            ));
        } catch (DuplicateEmail) {
            return Response::error(409, 'email_taken', 'Эта почта уже зарегистрирована');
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
            return Response::error(400, 'invalid_json', 'Некорректный запрос');
        }

        $password = $payload['password'] ?? null;
        if (!is_string($password) || $password === '') {
            return Response::error(422, 'validation_failed', 'Проверка не пройдена', [], [
                'password' => 'Укажите пароль',
            ]);
        }
        if (strlen($password) > PasswordPolicy::MAX_BYTES) {
            return Response::error(422, 'validation_failed', 'Проверка не пройдена', [], [
                'password' => 'Пароль слишком длинный',
            ]);
        }

        if (!password_verify($password, $credentials->passwordHash)) {
            $this->note($request, AuthAttemptRepository::DELETE);

            return Response::error(401, 'invalid_credentials', 'Неверный пароль');
        }

        $this->users->delete($credentials->id);
        $this->session->discard();

        return Response::noContent();
    }

    private function note(Request $request, string $action): void
    {
        $ip = $request->clientIp();
        if ($ip === null) {
            return;
        }

        $this->attempts->add($ip, $action, new DateTimeImmutable('now', new DateTimeZone('UTC')));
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
        return Response::error(401, 'unauthenticated', 'Нужно войти');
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
