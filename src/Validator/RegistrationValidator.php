<?php

declare(strict_types=1);

namespace App\Validator;

final class RegistrationValidator
{
    public function __construct(
        private readonly PasswordPolicy $passwords,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public function check(array $input): RegistrationCheck
    {
        $errors = [];
        $email = '';
        $name = '';
        $password = '';

        $rawEmail = $input['email'] ?? null;
        if (!is_string($rawEmail) || trim($rawEmail) === '') {
            $errors['email'] = 'Email is required';
        } else {
            $email = strtolower(trim($rawEmail));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || self::length($email) > 255) {
                $errors['email'] = 'Email is invalid';
            }
        }

        $rawName = $input['name'] ?? null;
        if (!is_string($rawName) || trim($rawName) === '') {
            $errors['name'] = 'Name is required';
        } else {
            $name = trim($rawName);
            if (self::length($name) > 255) {
                $errors['name'] = 'Name is too long';
            }
        }

        $rawPassword = $input['password'] ?? null;
        if (!is_string($rawPassword) || $rawPassword === '') {
            $errors['password'] = 'Password is required';
        } else {
            $password = $rawPassword;
            $violations = $this->passwords->violations($password);
            if ($violations !== []) {
                $errors['password'] = implode(' ', $violations);
            }
        }

        return new RegistrationCheck($errors, $email, $name, $password);
    }

    private static function length(string $value): int
    {
        $count = preg_match_all('/./u', $value);

        return $count === false ? 0 : $count;
    }
}
