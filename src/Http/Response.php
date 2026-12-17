<?php

declare(strict_types=1);

namespace App\Http;

use InvalidArgumentException;

final class Response
{
    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $headers
     */
    private function __construct(
        private readonly int $status,
        private readonly ?array $body,
        private array $headers = [],
    ) {
    }

    public static function noContent(): self
    {
        return new self(204, null);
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
     * @param array<string, string> $fields
     */
    public static function error(
        int $status,
        string $code,
        string $message,
        array $headers = [],
        array $fields = [],
    ): self {
        $error = [
            'code' => $code,
            'message' => $message,
        ];
        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        $response = new self($status, [
            'error' => $error,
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
        $headers['X-Content-Type-Options'] = 'nosniff';
        $headers['Cache-Control'] = 'no-store';
        if ($this->body !== null) {
            $headers['Content-Type'] = 'application/json; charset=utf-8';
        }

        foreach ($headers as $name => $value) {
            header($name . ': ' . $value, true);
        }

        if ($this->body === null) {
            ini_set('default_mimetype', '');
            header_remove('Content-Type');
            return;
        }

        echo json_encode(
            $this->body,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
}
