<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Whole-site content, table by table, for export and import. Accounts, received
 * form answers and inquiries are never part of it.
 */
final class ArchiveRepository
{
    /** Parents first: the order rows are inserted in. */
    public const TABLES = ['categories', 'items', 'forms', 'pages', 'blocks'];

    /** @return list<array<string,mixed>> */
    public function rows(string $table): array
    {
        return Database::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }

    /**
     * Replaces every content row, then runs $after, all or nothing.
     * Deleting forms deletes their answers; inquiries stay and lose their item link.
     *
     * @param array<string,list<array<string,mixed>>> $tables
     */
    public function replace(array $tables, callable $after): void
    {
        Database::transaction(function () use ($tables, $after): void {
            foreach (array_reverse(self::TABLES) as $table) {
                Database::table($table)->delete();
            }
            foreach (self::TABLES as $table) {
                foreach ($tables[$table] as $row) {
                    Database::table($table)->insert($row);
                }
            }
            $after();
        });
    }
}
