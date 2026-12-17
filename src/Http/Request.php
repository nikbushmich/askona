<?php

declare(strict_types=1);

namespace App\Http;

use JsonException;

final class Request
{
    private function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly string $contentType,
        private readonly string $rawBody,
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }

        $path = rawurldecode($path);
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        if ($path === '') {
            $path = '/';
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (!is_string($contentType)) {
            $contentType = '';
        }

        $rawBody = file_get_contents('php://input');
        if ($rawBody === false) {
            $rawBody = '';
        }

        return new self($method, $path, $contentType, $rawBody);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $_SERVER[$key] ?? null;
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    public function clientIp(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        return $ip;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function jsonObject(): ?array
    {
        $mime = strtolower(trim(strtok($this->contentType, ';') ?: ''));
        if ($mime !== 'application/json') {
            return null;
        }

        try {
            $decoded = json_decode($this->rawBody, false, 512, JSON_THROW_ON_ERROR);
            if (!is_object($decoded)) {
                return null;
            }

            return json_decode($this->rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
    }
}
