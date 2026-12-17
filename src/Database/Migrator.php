<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use RuntimeException;

final class Migrator
{
    private const JOURNAL = <<<'SQL'
        CREATE TABLE IF NOT EXISTS schema_migrations (
            filename VARCHAR(255) NOT NULL,
            applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (filename)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL;

    public function __construct(
        private readonly Connection $connection,
        private readonly string $directory,
    ) {
    }

    public function apply(): int
    {
        $this->connection->exec(self::JOURNAL);

        $applied = $this->applied();
        $count = 0;

        foreach ($this->files() as $filename) {
            if (isset($applied[$filename])) {
                continue;
            }

            $sql = trim($this->read($filename));
            if ($sql === '') {
                throw new RuntimeException('Migration contains no statements');
            }

            $this->connection->exec($sql);

            $insert = $this->connection->prepare(
                'INSERT INTO schema_migrations (filename) VALUES (:filename)',
            );
            $insert->execute(['filename' => $filename]);
            $count++;
        }

        return $count;
    }

    /** @return array<string, true> */
    private function applied(): array
    {
        $select = $this->connection->prepare('SELECT filename FROM schema_migrations');
        $select->execute();

        $applied = [];
        foreach ($select->fetchAll(PDO::FETCH_COLUMN) as $filename) {
            if (is_string($filename)) {
                $applied[$filename] = true;
            }
        }

        return $applied;
    }

    /** @return list<string> */
    private function files(): array
    {
        $paths = glob($this->directory . '/*.sql');
        if ($paths === false) {
            throw new RuntimeException('Cannot read migrations directory');
        }

        $filenames = [];
        foreach ($paths as $path) {
            $filename = basename($path);
            if (preg_match('/^\d{3}_[a-z0-9_]+\.sql$/', $filename) !== 1) {
                throw new RuntimeException('Invalid migration filename ' . $filename);
            }
            $filenames[] = $filename;
        }

        sort($filenames, SORT_STRING);

        return $filenames;
    }

    private function read(string $filename): string
    {
        $path = $this->directory . '/' . $filename;
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException('Cannot read migration ' . $filename);
        }

        return $sql;
    }
}
