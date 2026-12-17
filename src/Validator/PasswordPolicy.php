<?php

declare(strict_types=1);

namespace App\Validator;

final class PasswordPolicy
{
    /** @return list<string> */
    public function violations(string $password): array
    {
        $errors = [];
        if (self::length($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (preg_match('/\p{Lu}/u', $password) !== 1) {
            $errors[] = 'Password must include an uppercase letter.';
        }
        if (preg_match('/\p{Ll}/u', $password) !== 1) {
            $errors[] = 'Password must include a lowercase letter.';
        }
        if (preg_match('/[0-9]/', $password) !== 1) {
            $errors[] = 'Password must include a digit.';
        }
        if (preg_match('/[^\p{L}\p{N}]/u', $password) !== 1) {
            $errors[] = 'Password must include a symbol.';
        }

        return $errors;
    }

    private static function length(string $value): int
    {
        $count = preg_match_all('/./u', $value);

        return $count === false ? 0 : $count;
    }
}
