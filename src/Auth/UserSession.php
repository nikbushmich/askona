<?php

declare(strict_types=1);

namespace App\Auth;

final class UserSession
{
    private const USER_ID = 'user_id';

    private const VERSION = 'session_version';

    private const CSRF = 'csrf_tokens';

    private const CSRF_LIMIT = 5;

    private const CSRF_TTL = 900;

    public function start(int $userId, int $sessionVersion): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $this->configure();
            session_start();
        }

        session_regenerate_id(true);
        $_SESSION[self::USER_ID] = $userId;
        $_SESSION[self::VERSION] = $sessionVersion;
    }

    public function version(): ?int
    {
        if (!$this->resume()) {
            return null;
        }

        $version = $_SESSION[self::VERSION] ?? null;

        return is_int($version) && $version > 0 ? $version : null;
    }

    public function rememberVersion(int $sessionVersion): void
    {
        $_SESSION[self::VERSION] = $sessionVersion;
    }

    public function issueToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $this->configure();
            session_start();
        }

        $token = bin2hex(random_bytes(32));
        $tokens = $this->freshTokens();
        $tokens[] = [
            'token' => $token,
            'issued_at' => time(),
        ];
        if (count($tokens) > self::CSRF_LIMIT) {
            $tokens = array_slice($tokens, -self::CSRF_LIMIT);
        }
        $_SESSION[self::CSRF] = $tokens;

        return $token;
    }

    public function consumeToken(string $token): bool
    {
        if (!$this->resume() || $token === '') {
            return false;
        }

        $tokens = $this->freshTokens();
        $matched = false;
        $kept = [];
        foreach ($tokens as $stored) {
            if (!$matched && hash_equals($stored['token'], $token)) {
                $matched = true;
                continue;
            }
            $kept[] = $stored;
        }
        $_SESSION[self::CSRF] = $kept;

        return $matched;
    }

    /**
     * @return list<array{token: string, issued_at: int}>
     */
    private function freshTokens(): array
    {
        $stored = $_SESSION[self::CSRF] ?? [];
        if (!is_array($stored)) {
            return [];
        }

        $now = time();
        $tokens = [];
        foreach ($stored as $item) {
            if (!is_array($item)) {
                continue;
            }
            $value = $item['token'] ?? null;
            $issuedAt = $item['issued_at'] ?? null;
            if (!is_string($value) || $value === '' || !is_int($issuedAt)) {
                continue;
            }
            if ($issuedAt + self::CSRF_TTL < $now) {
                continue;
            }
            $tokens[] = [
                'token' => $value,
                'issued_at' => $issuedAt,
            ];
        }

        return $tokens;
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
        if (!$this->resume()) {
            return null;
        }

        $id = $_SESSION[self::USER_ID] ?? null;
        if (is_int($id) && $id > 0) {
            return $id;
        }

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

    private function resume(): bool
    {
        if (!$this->hasCookie()) {
            return false;
        }

        $cookie = $_COOKIE[session_name()];
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $this->configure();
            session_start();
        }

        if (!is_string($cookie) || $cookie !== session_id()) {
            $this->drop();

            return false;
        }

        return true;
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
