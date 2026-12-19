<?php

declare(strict_types=1);

namespace App\Validator;

final class PasswordPolicy
{
    public const MAX_BYTES = 72;

    /** @return list<string> */
    public function violations(string $password): array
    {
        $errors = [];
        if (self::length($password) < 8) {
            $errors[] = 'В пароле минимум 8 символов';
        }
        if (strlen($password) > self::MAX_BYTES) {
            $errors[] = 'Пароль слишком длинный';
        }
        if (preg_match('/\p{Lu}/u', $password) !== 1) {
            $errors[] = 'В пароле нужна заглавная буква';
        }
        if (preg_match('/\p{Ll}/u', $password) !== 1) {
            $errors[] = 'В пароле нужна строчная буква';
        }
        if (preg_match('/[0-9]/', $password) !== 1) {
            $errors[] = 'В пароле нужна цифра';
        }
        if (preg_match('/[^\p{L}\p{N}]/u', $password) !== 1) {
            $errors[] = 'В пароле нужен символ';
        }

        return $errors;
    }

    private static function length(string $value): int
    {
        $count = preg_match_all('/./us', $value);

        return $count === false ? 0 : $count;
    }
}
