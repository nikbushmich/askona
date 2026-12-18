<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\PreparedStatements;
use DateTimeImmutable;
use DateTimeZone;

final class AuthAttemptRepository
{
    public const REGISTER = 'register';

    public const LOGIN = 'login';

    public const PROFILE = 'profile';

    public const PASSWORD = 'password';

    public const DELETE = 'delete';

    public const CSRF = 'csrf';

    public const LIMIT = 5;

    public const WINDOW_SECONDS = 900;

    public function __construct(
        private readonly PreparedStatements $db,
    ) {
    }

    public function forgetOlderThan(DateTimeImmutable $before): void
    {
        $delete = $this->db->prepare('DELETE FROM auth_attempts WHERE created_at < :before');
        $delete->execute(['before' => $this->stamp($before)]);
    }

    public function countSince(string $ip, string $action, DateTimeImmutable $since): int
    {
        $select = $this->db->prepare(
            'SELECT COUNT(*) AS attempts FROM auth_attempts WHERE ip = :ip AND action = :action AND created_at >= :since',
        );
        $select->execute([
            'ip' => $ip,
            'action' => $action,
            'since' => $this->stamp($since),
        ]);
        $row = $select->fetch();

        return is_array($row) ? (int) $row['attempts'] : 0;
    }

    public function countSubjectSince(string $subject, string $action, DateTimeImmutable $since): int
    {
        $select = $this->db->prepare(
            'SELECT COUNT(*) AS attempts FROM auth_attempts WHERE subject = :subject AND action = :action AND created_at >= :since',
        );
        $select->execute([
            'subject' => $subject,
            'action' => $action,
            'since' => $this->stamp($since),
        ]);
        $row = $select->fetch();

        return is_array($row) ? (int) $row['attempts'] : 0;
    }

    public function oldestSince(string $ip, string $action, DateTimeImmutable $since): ?DateTimeImmutable
    {
        $select = $this->db->prepare(
            'SELECT created_at FROM auth_attempts WHERE ip = :ip AND action = :action AND created_at >= :since ORDER BY created_at ASC LIMIT 1',
        );
        $select->execute([
            'ip' => $ip,
            'action' => $action,
            'since' => $this->stamp($since),
        ]);
        $row = $select->fetch();
        if (!is_array($row) || !is_string($row['created_at'])) {
            return null;
        }

        return new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC'));
    }

    public function oldestSubjectSince(string $subject, string $action, DateTimeImmutable $since): ?DateTimeImmutable
    {
        $select = $this->db->prepare(
            'SELECT created_at FROM auth_attempts WHERE subject = :subject AND action = :action AND created_at >= :since ORDER BY created_at ASC LIMIT 1',
        );
        $select->execute([
            'subject' => $subject,
            'action' => $action,
            'since' => $this->stamp($since),
        ]);
        $row = $select->fetch();
        if (!is_array($row) || !is_string($row['created_at'])) {
            return null;
        }

        return new DateTimeImmutable($row['created_at'], new DateTimeZone('UTC'));
    }

    public function add(string $ip, string $action, DateTimeImmutable $at, string $subject = ''): void
    {
        $insert = $this->db->prepare(
            'INSERT INTO auth_attempts (ip, action, subject, created_at) VALUES (:ip, :action, :subject, :created_at)',
        );
        $insert->execute([
            'ip' => $ip,
            'action' => $action,
            'subject' => $subject,
            'created_at' => $this->stamp($at),
        ]);
    }

    public function clearSubject(string $subject, string $action): void
    {
        $delete = $this->db->prepare(
            'DELETE FROM auth_attempts WHERE subject = :subject AND action = :action',
        );
        $delete->execute([
            'subject' => $subject,
            'action' => $action,
        ]);
    }

    public function lockSeconds(?DateTimeImmutable $oldest, DateTimeImmutable $now): int
    {
        if ($oldest === null) {
            return self::WINDOW_SECONDS;
        }

        $seconds = $oldest->modify('+' . self::WINDOW_SECONDS . ' seconds')->getTimestamp() - $now->getTimestamp();

        return $seconds > 0 ? $seconds : 1;
    }

    private function stamp(DateTimeImmutable $time): string
    {
        return $time->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
