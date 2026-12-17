<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\PreparedStatements;
use App\User\Credentials;
use App\User\User;
use PDOException;
use RuntimeException;

final class UserRepository
{
    public function __construct(
        private readonly PreparedStatements $db,
    ) {
    }

    public function add(string $email, string $name, string $passwordHash): User
    {
        try {
            $insert = $this->db->prepare(
                'INSERT INTO users (email, name, password_hash) VALUES (:email, :name, :password_hash)',
            );
            $insert->execute([
                'email' => $email,
                'name' => $name,
                'password_hash' => $passwordHash,
            ]);
        } catch (PDOException $exception) {
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            $detail = (string) ($exception->errorInfo[2] ?? '');
            if ($driverCode === 1062 && str_contains($detail, 'users_email_unique')) {
                throw new DuplicateEmail();
            }

            throw $exception;
        }

        $id = $this->db->lastInsertId();
        if ($id === '' || preg_match('/^\d+$/', $id) !== 1) {
            throw new RuntimeException('User id was not generated');
        }

        return new User((int) $id, $email, $name);
    }

    public function findByEmail(string $email): ?Credentials
    {
        $select = $this->db->prepare(
            'SELECT id, email, name, password_hash FROM users WHERE email = :email',
        );
        $select->execute(['email' => $email]);
        $row = $select->fetch();
        if (!is_array($row)) {
            return null;
        }

        return new Credentials(
            (int) $row['id'],
            (string) $row['email'],
            (string) $row['name'],
            (string) $row['password_hash'],
        );
    }
}
