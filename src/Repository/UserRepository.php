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
            $this->rethrow($exception);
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
            'SELECT id, email, name, password_hash, session_version FROM users WHERE email = :email',
        );
        $select->execute(['email' => $email]);

        return $this->credentials($select->fetch());
    }

    public function findCredentialsById(int $id): ?Credentials
    {
        $select = $this->db->prepare(
            'SELECT id, email, name, password_hash, session_version FROM users WHERE id = :id',
        );
        $select->execute(['id' => $id]);

        return $this->credentials($select->fetch());
    }

    public function findById(int $id): ?User
    {
        $select = $this->db->prepare(
            'SELECT id, email, name FROM users WHERE id = :id',
        );
        $select->execute(['id' => $id]);
        $row = $select->fetch();
        if (!is_array($row)) {
            return null;
        }

        return new User((int) $row['id'], (string) $row['email'], (string) $row['name']);
    }

    public function sessionVersion(int $id): ?int
    {
        $select = $this->db->prepare('SELECT session_version FROM users WHERE id = :id');
        $select->execute(['id' => $id]);
        $row = $select->fetch();
        if (!is_array($row)) {
            return null;
        }

        return (int) $row['session_version'];
    }

    public function update(User $user): User
    {
        try {
            $update = $this->db->prepare(
                'UPDATE users SET email = :email, name = :name WHERE id = :id',
            );
            $update->execute([
                'email' => $user->email,
                'name' => $user->name,
                'id' => $user->id,
            ]);
        } catch (PDOException $exception) {
            $this->rethrow($exception);
        }

        return $user;
    }

    public function updatePassword(int $id, string $currentHash, int $expectedVersion, string $passwordHash): ?int
    {
        $update = $this->db->prepare(
            'UPDATE users
             SET password_hash = :password_hash, session_version = session_version + 1
             WHERE id = :id AND password_hash = :current_hash AND session_version = :expected_version',
        );
        $update->execute([
            'password_hash' => $passwordHash,
            'id' => $id,
            'current_hash' => $currentHash,
            'expected_version' => $expectedVersion,
        ]);
        if ($update->rowCount() !== 1) {
            return null;
        }

        return $expectedVersion + 1;
    }

    public function delete(int $id): void
    {
        $delete = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $delete->execute(['id' => $id]);
    }

    private function credentials(mixed $row): ?Credentials
    {
        if (!is_array($row)) {
            return null;
        }

        return new Credentials(
            (int) $row['id'],
            (string) $row['email'],
            (string) $row['name'],
            (string) $row['password_hash'],
            (int) $row['session_version'],
        );
    }

    private function rethrow(PDOException $exception): never
    {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $detail = (string) ($exception->errorInfo[2] ?? '');
        if ($driverCode === 1062 && str_contains($detail, 'users_email_unique')) {
            throw new DuplicateEmail();
        }

        throw $exception;
    }
}
