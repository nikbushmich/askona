<?php

declare(strict_types=1);

namespace App\Auth;

final class UserSession
{
    private const USER_ID = 'user_id';

    public function start(int $userId): void
    {
        $this->configure();
        session_start();
        session_regenerate_id(true);
        $_SESSION[self::USER_ID] = $userId;
    }

    public function regenerate(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $this->configure();
            session_start();
        }

        session_regenerate_id(true);
    }

    public function id(): ?int
    {
        if (!$this->hasCookie()) {
            return null;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $this->configure();
            session_start();
        }

        $id = $_SESSION[self::USER_ID] ?? null;
        if (is_int($id) && $id > 0) {
            return $id;
        }

        $this->drop();

        return null;
    }

    public function discard(): void
    {
        if (!$this->hasCookie()) {
            return;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            $this->configure();
            session_start();
        }

        $this->drop();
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

    private function drop(): void
    {
        $_SESSION = [];
        session_destroy();
        header_remove('Set-Cookie');
    }

    private function configure(): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cache_limiter', '');
        ini_set('session.use_cookies', '1');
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
