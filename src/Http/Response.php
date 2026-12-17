<?php

declare(strict_types=1);

namespace App\Http;

use InvalidArgumentException;

final class Response
{
    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    private function __construct(
        private readonly int $status,
        private readonly array $body,
        private array $headers = [],
    ) {
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function json(int $status, array $body): self
    {
        return new self($status, $body);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function error(int $status, string $code, string $message, array $headers = []): self
    {
        $response = new self($status, [
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ]);

        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    public function withHeader(string $name, string $value): self
    {
        if (preg_match('/[\r\n]/', $name . $value) === 1) {
            throw new InvalidArgumentException('Invalid header');
        }

        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    public function send(): void
    {
        http_response_code($this->status);

        $headers = $this->headers;
        $headers['Content-Type'] = 'application/json; charset=utf-8';
        $headers['X-Content-Type-Options'] = 'nosniff';
        $headers['Cache-Control'] = 'no-store';

        foreach ($headers as $name => $value) {
            header($name . ': ' . $value, true);
        }

        echo json_encode(
            $this->body,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
}
