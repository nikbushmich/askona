<?php

declare(strict_types=1);

use App\Database\Connection;
use App\Database\Migrator;

require __DIR__ . '/src/autoload.php';

try {
    $applied = (new Migrator(Connection::fromEnvironment(), __DIR__ . '/migrations'))->apply();
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

echo $applied === 0 ? "migrations are up to date\n" : "applied {$applied}\n";
