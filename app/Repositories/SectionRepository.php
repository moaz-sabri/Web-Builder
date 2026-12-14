<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Section;

final class SectionRepository
{
    /** @return list<Section> */
    public function all(bool $onlyEnabled = false): array
    {
        $query = Section::query();
        if ($onlyEnabled) {
            $query->where('enabled', 1);
        }
        return $query->orderBy('position')->orderBy('id')->get()->all();
    }

    public function find(int $id): ?Section
    {
        return Section::query()->find($id);
    }

    public function create(string $type, string $title, array $data): int
    {
        $position = (int) Section::query()->max('position') + 1;
        return (int) Section::query()->insertGetId([
            'type' => $type, 'title' => $title, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'position' => $position, 'enabled' => 1,
        ]);
    }

    public function update(int $id, array $fields): void
    {
        Section::query()->whereKey($id)->update($fields);
    }

    public function delete(int $id): void
    {
        Section::query()->whereKey($id)->delete();
    }

    /** Swap position with the neighbour above (-1) or below (+1). Positions can tie, so the whole list is renumbered. */
    public function move(int $id, int $dir): void
    {
        $order = Section::query()->orderBy('position')->orderBy('id')->pluck('id')->map(fn ($v) => (int) $v)->all();
        $i = array_search($id, $order, true);
        if ($i === false || !isset($order[$i + $dir])) {
            return;
        }
        [$order[$i], $order[$i + $dir]] = [$order[$i + $dir], $order[$i]];
        foreach ($order as $position => $sid) {
            Section::query()->whereKey($sid)->update(['position' => $position + 1]);
        }
    }

    /** Removes every section and restarts the ids (demo seeding). */
    public function clear(): void
    {
        Section::query()->truncate();
    }
}
