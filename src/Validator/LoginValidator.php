<?php

declare(strict_types=1);

namespace App\Validator;

final class LoginValidator
{
    /**
     * @param array<string, mixed> $input
     */
    public function check(array $input): LoginCheck
    {
        $errors = [];
        $email = '';
        $password = '';

        $rawEmail = $input['email'] ?? null;
        if (!is_string($rawEmail) || trim($rawEmail) === '') {
            $errors['email'] = 'Укажите почту';
        } else {
            $email = strtolower(trim($rawEmail));
            if (self::length($email) > 255) {
                $errors['email'] = 'Некорректный адрес';
            }
        }

        $rawPassword = $input['password'] ?? null;
        if (!is_string($rawPassword) || $rawPassword === '') {
            $errors['password'] = 'Укажите пароль';
        } elseif (strlen($rawPassword) > PasswordPolicy::MAX_BYTES) {
            $errors['password'] = 'Пароль слишком длинный';
        } else {
            $password = $rawPassword;
        }

        return new LoginCheck($errors, $email, $password);
    }

    private static function length(string $value): int
    {
        $count = preg_match_all('/./us', $value);

        return $count === false ? 0 : $count;
    }
}
