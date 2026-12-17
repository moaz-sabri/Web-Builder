<?php
declare(strict_types=1);

namespace App\Core;

/**
 * The database comes from one file: database/schema.sql. There are no migration files.
 *
 * - The file holds the whole, current schema. To change it, edit it: `php bin/console db:upgrade` adds the
 *   new tables and columns and applies declared renames, keeping the data (see SchemaUpgrader).
 *   `db:install --fresh` drops every table and loses all data: never on a server.
 * - Placeholders keep one file portable between MySQL and SQLite:
 *   {ID} auto-increment primary key, {TEXT} long text, {INT} integer,
 *   {NOW} DEFAULT CURRENT_TIMESTAMP, {ENGINE} MySQL table options (empty on SQLite).
 * - Each project has its own database (DB_NAME=p00x), so table names never clash between projects.
 */
final class Schema
{
    /** Builds every table. Refuses a database that already has tables unless $fresh, which drops them first. */
    public static function install(bool $fresh = false): array
    {
        $existing = self::existingTables();
        if ($existing && !$fresh) {
            throw new \RuntimeException('The database already has ' . count($existing) . ' table(s). Run: php bin/console db:install --fresh');
        }
        $pdo = Database::pdo();
        $sqlite = Database::isSqlite();
        $pdo->exec($sqlite ? 'PRAGMA foreign_keys = OFF' : 'SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($existing as $table) {
                $pdo->exec($sqlite ? "DROP TABLE IF EXISTS \"$table\"" : "DROP TABLE IF EXISTS `$table`");
            }
            foreach (self::statements() as $sql) {
                $pdo->exec(strtr($sql, self::placeholders()));
            }
        } finally {
            $pdo->exec($sqlite ? 'PRAGMA foreign_keys = ON' : 'SET FOREIGN_KEY_CHECKS = 1');
        }
        return self::tables();
    }

    /**
     * Installs into an empty database, upgrades one that is behind the file, and does nothing when it matches.
     * What cannot be upgraded without losing data is an error.
     */
    public static function ensure(): void
    {
        if (!self::missing()) {
            return;
        }
        $result = self::upgrade();
        $missing = self::missing();
        if ($result['failed'] || $missing) {
            throw new \RuntimeException('Database does not match database/schema.sql (missing: ' . implode(', ', $missing) . '). Run: php bin/console db:upgrade');
        }
    }

    /**
     * An empty database is installed; one with tables only gets what it lacks, and keeps its rows.
     *
     * @return array{done: list<string>, failed: list<string>} the statements run ($dry: that would run)
     */
    public static function upgrade(bool $dry = false): array
    {
        if (self::existingTables()) {
            return self::upgrader()->upgrade($dry);
        }
        if (!$dry) {
            self::install();
        }
        return ['done' => array_map(static fn (string $t): string => "CREATE TABLE $t", self::tables()), 'failed' => []];
    }

    private static function upgrader(): SchemaUpgrader
    {
        $statements = array_map(static fn (string $sql): string => strtr($sql, self::placeholders()), self::statements());
        return new SchemaUpgrader(Database::pdo(), $statements, (string) file_get_contents(self::file()));
    }

    /**
     * ensure() once per schema file version, for app/routes.php: a host without SSH gets its tables on the first request.
     * A marker keyed by the file's hash and the database keeps the per-request cost to one is_file() call;
     * a lock stops two first requests racing. An in-memory database (tests) lives for one process: no marker.
     */
    public static function ensureOnce(): void
    {
        $database = Database::isSqlite() ? (string) env('DB_PATH', 'storage/db/app.sqlite') : env('DB_HOST', '') . '/' . env('DB_NAME', 'app');
        if (str_ends_with($database, ':memory:')) {
            self::ensure();
            return;
        }
        $schema = is_file(self::file()) ? (string) file_get_contents(self::file()) : '';
        $marker = base_path('storage/cache/schema-' . md5($schema . "\n" . $database));
        if (is_file($marker)) {
            return;
        }
        $lock = @fopen(base_path('storage/cache/schema.lock'), 'c');
        if ($lock === false) {
            // Without the lock two first requests may install at once; the second then sees every table and stops.
            Logger::warning('Schema: lock file cannot be opened; installing without a lock');
        } else {
            flock($lock, LOCK_EX);
        }
        try {
            if (!is_file($marker)) {
                self::ensure();
                if (@file_put_contents($marker, date('c')) === false) {
                    // Not fatal, but every request will re-check the tables until it is fixed.
                    Logger::warning('Schema: marker cannot be written', ['marker' => basename($marker)]);
                }
            }
        } finally {
            if ($lock !== false) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    /** @return list<string> "table" or "table.column" the file declares that the database does not have */
    public static function missing(): array
    {
        return self::upgrader()->missing();
    }

    /** @return list<string> tables declared in database/schema.sql, in file order */
    public static function tables(): array
    {
        $tables = [];
        foreach (self::statements() as $sql) {
            if (preg_match('/^CREATE TABLE\s+(?:IF NOT EXISTS\s+)?[`"]?(\w+)[`"]?/i', $sql, $m)) {
                $tables[] = $m[1];
            }
        }
        return $tables;
    }

    /** @return list<string> */
    public static function existingTables(): array
    {
        $rows = Database::isSqlite()
            ? Database::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")
            : Database::select('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
        return array_map(static fn (array $r): string => (string) $r['name'], $rows);
    }

    /** @return array<string,string> */
    public static function placeholders(): array
    {
        $sqlite = Database::isSqlite();
        return [
            '{ID}' => $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY',
            '{TEXT}' => $sqlite ? 'TEXT' : 'LONGTEXT',
            '{INT}' => $sqlite ? 'INTEGER' : 'INT',
            '{NOW}' => 'DEFAULT CURRENT_TIMESTAMP',
            '{ENGINE}' => $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        ];
    }

    public static function file(): string
    {
        return base_path('database/schema.sql');
    }

    /** @return list<string> */
    private static function statements(): array
    {
        $sql = is_file(self::file()) ? (string) file_get_contents(self::file()) : '';
        if (trim($sql) === '') {
            throw new \RuntimeException('Schema file is missing or empty: database/schema.sql');
        }
        $lines = [];
        foreach (explode("\n", str_replace("\r\n", "\n", $sql)) as $line) {
            $line = rtrim($line);
            if ($line === '' || str_starts_with(ltrim($line), '--')) {
                continue;
            }
            $lines[] = $line;
        }
        return array_values(array_filter(array_map('trim', explode(';', implode("\n", $lines))), fn (string $s) => $s !== ''));
    }
}
