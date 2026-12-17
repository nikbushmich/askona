<?php

declare(strict_types=1);

namespace App\Database;

use PDOStatement;

final class LazyConnection implements PreparedStatements
{
    private ?Connection $connection = null;

    public function prepare(string $sql): PDOStatement
    {
        return $this->open()->prepare($sql);
    }

    public function lastInsertId(): string
    {
        return $this->open()->lastInsertId();
    }

    private function open(): Connection
    {
        return $this->connection ??= Connection::fromEnvironment();
    }
}
