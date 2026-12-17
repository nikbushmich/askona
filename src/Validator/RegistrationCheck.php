<?php

declare(strict_types=1);

namespace App\Validator;

final class RegistrationCheck
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(
        public readonly array $errors,
        public readonly string $email,
        public readonly string $name,
        public readonly string $password,
    ) {
    }
}
