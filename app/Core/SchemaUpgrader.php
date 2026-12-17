<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

/**
 * Brings an existing database up to database/schema.sql without losing data.
 *
 * It only adds (tables, columns and the indexes that come with them) and renames. It never drops
 * and never changes a column's type. A rename is declared in schema.sql, one comment per column:
 *   -- rename: users.tam_uid > ms_uid
 * A new NOT NULL column without DEFAULT is added as nullable, so existing rows stay valid.
 */
final class SchemaUpgrader
{
    /** @param list<string> $statements the schema in the dialect of this connection */
    public function __construct(private readonly PDO $pdo, private readonly array $statements, private readonly string $source = '')
    {
    }

    /** @return list<string> "table" or "table.column" the file declares and the database does not have */
    public function missing(): array
    {
        $have    = $this->columns();
        $missing = [];
        foreach ($this->declared() as $table => $def) {
            if (!isset($have[$table])) {
                $missing[] = $table;
                continue;
            }
            foreach (array_keys($def['columns']) as $column) {
                if (!in_array(strtolower($column), $have[$table], true)) {
                    $missing[] = "$table.$column";
                }
            }
        }

        return $missing;
    }

    /** @return array{done: list<string>, failed: list<string>} $dry lists the SQL and runs nothing */
    public function upgrade(bool $dry = false): array
    {
        $done = $failed = [];
        $run  = function (string $sql) use ($dry, &$done, &$failed): bool {
            try {
                if (!$dry) {
                    $this->pdo->exec($sql);
                }
                $done[] = $sql;

                return true;
            } catch (Throwable $e) {
                $failed[] = $sql . ' — ' . $e->getMessage();

                return false;
            }
        };
        $mysql    = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $have     = $this->columns();
        $declared = $this->declared();
        $added    = [];   // table => columns added now; true = the whole table

        $this->pdo->exec($mysql ? 'SET FOREIGN_KEY_CHECKS = 0' : 'PRAGMA foreign_keys = OFF');
        try {
            foreach ($this->renames() as [$table, $old, $new]) {
                $columns = $have[$table] ?? [];
                if (in_array(strtolower($old), $columns, true) && !in_array(strtolower($new), $columns, true)
                    && $run("ALTER TABLE $table RENAME COLUMN $old TO $new")) {
                    $have[$table][] = strtolower($new);
                }
            }
            foreach ($declared as $table => $def) {
                if (!isset($have[$table])) {
                    if ($run($def['sql'])) {
                        $added[$table] = true;
                    }
                    continue;
                }
                foreach ($def['columns'] as $column => $line) {
                    if (in_array(strtolower($column), $have[$table], true)) {
                        continue;
                    }
                    $unique = preg_match('/\bUNIQUE\b/i', $line) === 1;
                    $line   = trim((string) preg_replace('/\s+(UNIQUE|PRIMARY\s+KEY)\b/i', '', $line));
                    if (stripos($line, 'DEFAULT') === false) {
                        $line = (string) preg_replace('/\s+NOT\s+NULL\b/i', '', $line);
                    }
                    if (!$run("ALTER TABLE $table ADD COLUMN $line")) {
                        continue;
                    }
                    $added[$table][] = $column;
                    if ($unique) {
                        $run("CREATE UNIQUE INDEX idx_{$table}_{$column} ON $table ($column)");
                    }
                }
                // MySQL keys and foreign keys written inside CREATE TABLE, for the columns just added.
                foreach ($mysql && isset($added[$table]) ? $def['keys'] : [] as $key) {
                    if ($this->mentions($key, $added[$table])) {
                        $run("ALTER TABLE $table ADD $key");
                    }
                }
            }
            foreach ($this->statements as $sql) {
                if (preg_match('/^CREATE\s+(?:UNIQUE\s+)?INDEX\s+\S+\s+ON\s+[`"]?(\w+)[`"]?\s*\((.*)\)/is', $sql, $m) !== 1) {
                    continue;
                }
                $new = $added[$m[1]] ?? null;
                if ($new === true || (is_array($new) && $this->mentions($m[2], $new))) {
                    $run($sql);
                }
            }
        } finally {
            $this->pdo->exec($mysql ? 'SET FOREIGN_KEY_CHECKS = 1' : 'PRAGMA foreign_keys = ON');
        }

        return ['done' => $done, 'failed' => $failed];
    }

    /** @param list<string> $columns */
    private function mentions(string $sql, array $columns): bool
    {
        // Only the column list before REFERENCES: the other table's columns do not count.
        $sql = (string) preg_split('/\bREFERENCES\b/i', $sql)[0];
        foreach ($columns as $column) {
            if (preg_match('/[(,]\s*[`"]?' . preg_quote($column, '/') . '[`"]?\s*[(,)\s]/i', $sql . ' ') === 1) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{string, string, string}> */
    private function renames(): array
    {
        preg_match_all('/^--\s*rename:\s*(\w+)\.(\w+)\s*>\s*(\w+)\s*$/mi', str_replace("\r", '', $this->source), $m, PREG_SET_ORDER);

        return array_map(static fn (array $r): array => [$r[1], $r[2], $r[3]], $m);
    }

    /** @return array<string, array{sql: string, columns: array<string, string>, keys: list<string>}> */
    private function declared(): array
    {
        $tables = [];
        foreach ($this->statements as $sql) {
            if (preg_match('/^CREATE TABLE\s+(?:IF NOT EXISTS\s+)?[`"]?(\w+)[`"]?\s*\((.*)\)[^)]*$/is', $sql, $m) !== 1) {
                continue;
            }
            $columns = $keys = [];
            foreach ($this->split($m[2]) as $line) {
                if (preg_match('/^(PRIMARY\s+KEY|UNIQUE\b|KEY\b|INDEX\b|FULLTEXT\b|CONSTRAINT\b|FOREIGN\s+KEY|CHECK\b)/i', $line) === 1) {
                    if (preg_match('/^PRIMARY/i', $line) !== 1) {
                        $keys[] = $line;
                    }
                } elseif (preg_match('/^[`"]?(\w+)[`"]?\s/', $line, $c) === 1) {
                    $columns[$c[1]] = $line;
                }
            }
            $tables[$m[1]] = ['sql' => $sql, 'columns' => $columns, 'keys' => $keys];
        }

        return $tables;
    }

    /** @return list<string> the parts of a table body, split on the commas that are not inside () or quotes */
    private function split(string $body): array
    {
        preg_match_all("/(?:'(?:[^'\\\\]|\\\\.|'')*'|(?<p>\\((?:[^()']|'[^']*'|(?&p))*\\))|[^,()'])+/s", $body, $m);

        return array_values(array_filter(array_map('trim', $m[0])));
    }

    /** @return array<string, list<string>> table => its columns, lower case */
    private function columns(): array
    {
        $columns = [];
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $rows = $this->pdo->query('SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()');
            foreach ($rows->fetchAll(PDO::FETCH_NUM) as [$table, $column]) {
                $columns[$table][] = strtolower($column);
            }

            return $columns;
        }
        $tables = $this->pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            foreach ($this->pdo->query("PRAGMA table_info(\"$table\")")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $columns[$table][] = strtolower($row['name']);
            }
        }

        return $columns;
    }
}
