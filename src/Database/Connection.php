<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOStatement;
use RuntimeException;

final class Connection implements PreparedStatements
{
    private function __construct(
        private readonly PDO $pdo,
    ) {
    }

    public static function fromEnvironment(): self
    {
        $host = self::required('DB_HOST', '/^[A-Za-z0-9.-]+$/');
        $port = self::required('DB_PORT', '/^\d+$/');
        $database = self::required('DB_DATABASE', '/^[A-Za-z0-9_]+$/');
        $username = self::required('DB_USERNAME', '/^[A-Za-z0-9_]+$/');
        $password = self::required('DB_PASSWORD');

        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database),
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            ],
        );

        return new self($pdo);
    }

    public function prepare(string $sql): PDOStatement
    {
        return $this->pdo->prepare($sql);
    }

    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    public function exec(string $sql): void
    {
        $this->pdo->exec($sql);
    }

    private static function required(string $name, ?string $pattern = null): string
    {
        $value = getenv($name);
        if (!is_string($value) || $value === '') {
            throw new RuntimeException('Missing environment variable ' . $name);
        }
        if ($pattern !== null && preg_match($pattern, $value) !== 1) {
            throw new RuntimeException('Invalid environment variable ' . $name);
        }

        return $value;
    }
}
