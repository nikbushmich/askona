<?php

declare(strict_types=1);

namespace App\Database;

use PDOStatement;

interface PreparedStatements
{
    public function prepare(string $sql): PDOStatement;

    public function lastInsertId(): string;
}
