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

    public const LIMIT = 5;

    public const WINDOW_SECONDS = 900;

    public function __construct(
        private readonly PreparedStatements $db,
    ) {
    }

    public function forgetOlderThan(string $ip, string $action, DateTimeImmutable $before): void
    {
        $delete = $this->db->prepare(
            'DELETE FROM auth_attempts WHERE ip = :ip AND action = :action AND created_at < :before',
        );
        $delete->execute([
            'ip' => $ip,
            'action' => $action,
            'before' => $this->stamp($before),
        ]);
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

    public function add(string $ip, string $action, DateTimeImmutable $at): void
    {
        $insert = $this->db->prepare(
            'INSERT INTO auth_attempts (ip, action, created_at) VALUES (:ip, :action, :created_at)',
        );
        $insert->execute([
            'ip' => $ip,
            'action' => $action,
            'created_at' => $this->stamp($at),
        ]);
    }

    public function clear(string $ip, string $action): void
    {
        $delete = $this->db->prepare(
            'DELETE FROM auth_attempts WHERE ip = :ip AND action = :action',
        );
        $delete->execute([
            'ip' => $ip,
            'action' => $action,
        ]);
    }

    private function stamp(DateTimeImmutable $time): string
    {
        return $time->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
