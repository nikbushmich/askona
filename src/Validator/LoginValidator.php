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
            $errors['email'] = 'Email is required';
        } else {
            $email = strtolower(trim($rawEmail));
        }

        $rawPassword = $input['password'] ?? null;
        if (!is_string($rawPassword) || $rawPassword === '') {
            $errors['password'] = 'Password is required';
        } else {
            $password = $rawPassword;
        }

        return new LoginCheck($errors, $email, $password);
    }
}
