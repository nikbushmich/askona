<?php

declare(strict_types=1);

namespace App\Validator;

final class ProfileValidator
{
    /**
     * @param array<string, mixed> $input
     */
    public function check(array $input): ProfileCheck
    {
        $errors = [];
        $email = null;
        $name = null;

        if (array_key_exists('email', $input)) {
            $rawEmail = $input['email'];
            if (!is_string($rawEmail) || trim($rawEmail) === '') {
                $errors['email'] = 'Укажите почту';
            } else {
                $email = strtolower(trim($rawEmail));
                if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || self::length($email) > 255) {
                    $errors['email'] = 'Некорректный адрес';
                    $email = null;
                }
            }
        }

        if (array_key_exists('name', $input)) {
            $rawName = $input['name'];
            if (!is_string($rawName) || trim($rawName) === '') {
                $errors['name'] = 'Укажите имя';
            } else {
                $name = trim($rawName);
                if (preg_match('/\p{Cc}/u', $name) === 1) {
                    $errors['name'] = 'В имени недопустимые символы';
                    $name = null;
                } elseif (self::length($name) > 255) {
                    $errors['name'] = 'Имя слишком длинное';
                    $name = null;
                }
            }
        }

        return new ProfileCheck($errors, $email, $name);
    }

    private static function length(string $value): int
    {
        $count = preg_match_all('/./us', $value);

        return $count === false ? 0 : $count;
    }
}
