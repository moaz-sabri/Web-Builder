<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Key/value settings (table `settings`: k, v). No model: rows are plain pairs. */
final class SettingsRepository
{
    /** @return array<string,string> */
    public function all(): array
    {
        return array_map('strval', Database::table('settings')->pluck('v', 'k')->all());
    }

    public function get(string $key): ?string
    {
        $v = Database::table('settings')->where('k', $key)->value('v');
        return $v === null ? null : (string) $v;
    }

    public function set(string $key, string $value): void
    {
        Database::table('settings')->updateOrInsert(['k' => $key], ['v' => $value]);
    }
}
