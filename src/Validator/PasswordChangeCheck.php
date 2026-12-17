<?php

declare(strict_types=1);

namespace App\Validator;

final class PasswordChangeCheck
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(
        public readonly array $errors,
        public readonly string $currentPassword,
        public readonly string $newPassword,
    ) {
    }
}
