<?php

declare(strict_types=1);

namespace App\Validator;

final class PasswordChangeValidator
{
    public function __construct(
        private readonly PasswordPolicy $passwords,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public function check(array $input): PasswordChangeCheck
    {
        $errors = [];
        $currentPassword = '';
        $newPassword = '';

        $rawCurrent = $input['current_password'] ?? null;
        if (!is_string($rawCurrent) || $rawCurrent === '') {
            $errors['current_password'] = 'Укажите текущий пароль';
        } elseif (strlen($rawCurrent) > PasswordPolicy::MAX_BYTES) {
            $errors['current_password'] = 'Пароль слишком длинный';
        } else {
            $currentPassword = $rawCurrent;
        }

        $rawNew = $input['new_password'] ?? null;
        if (!is_string($rawNew) || $rawNew === '') {
            $errors['new_password'] = 'Укажите новый пароль';
        } else {
            $newPassword = $rawNew;
            $violations = $this->passwords->violations($newPassword);
            if ($violations !== []) {
                $errors['new_password'] = implode("\n", $violations);
            }
        }

        return new PasswordChangeCheck($errors, $currentPassword, $newPassword);
    }
}
