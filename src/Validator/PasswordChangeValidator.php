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
            $errors['current_password'] = 'Current password is required';
        } else {
            $currentPassword = $rawCurrent;
        }

        $rawNew = $input['new_password'] ?? null;
        if (!is_string($rawNew) || $rawNew === '') {
            $errors['new_password'] = 'New password is required';
        } else {
            $newPassword = $rawNew;
            $violations = $this->passwords->violations($newPassword);
            if ($violations !== []) {
                $errors['new_password'] = implode(' ', $violations);
            }
        }

        return new PasswordChangeCheck($errors, $currentPassword, $newPassword);
    }
}
