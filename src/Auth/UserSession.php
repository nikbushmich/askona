<?php

declare(strict_types=1);

namespace App\Auth;

final class UserSession
{
    private const USER_ID = 'user_id';

    public function start(int $userId): void
    {
        $this->configure(sendCookie: true);
        session_start();
        session_regenerate_id(true);
        $_SESSION[self::USER_ID] = $userId;
    }

    public function discard(): void
    {
        if (!$this->hasCookie()) {
            return;
        }

        $this->configure(sendCookie: false);
        session_start();
        $_SESSION = [];
        session_destroy();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => '/',
            'secure' => $this->secure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function hasCookie(): bool
    {
        $value = $_COOKIE[session_name()] ?? null;

        return is_string($value) && $value !== '';
    }

    private function configure(bool $sendCookie): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cache_limiter', '');
        ini_set('session.use_cookies', $sendCookie ? '1' : '0');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $this->secure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function secure(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return true;
        }

        $scheme = $_SERVER['REQUEST_SCHEME'] ?? '';

        return is_string($scheme) && strtolower($scheme) === 'https';
    }
}
