<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Block;

final class BlockRepository
{
    public function find(int $id): ?Block
    {
        return Block::query()->where('id', $id)->first();
    }

    /** @return list<Block> */
    public function forPage(int $pageId, bool $onlyVisible = true): array
    {
        $query = Block::query()->where('page_id', $pageId);
        if ($onlyVisible) {
            $query->where('visible', 1);
        }
        return $query->orderBy('position')->orderBy('id')->get()->all();
    }

    /** Adds at the end of the page. */
    public function create(int $pageId, string $type, array $data, string $width, int $visible = 1): int
    {
        return (int) Block::query()->insertGetId([
            'page_id' => $pageId,
            'type' => $type,
            'width' => $width,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'position' => (int) Block::query()->where('page_id', $pageId)->max('position') + 1,
            'visible' => $visible,
        ]);
    }

    public function update(int $id, array $data, string $width): void
    {
        Block::query()->where('id', $id)->update(['data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'width' => $width]);
    }

    public function setVisible(int $id, bool $visible): void
    {
        Block::query()->where('id', $id)->update(['visible' => (int) $visible]);
    }

    /** @param list<int> $ids every block id of one page, in the new order */
    public function reorder(array $ids): void
    {
        foreach ($ids as $position => $id) {
            Block::query()->where('id', $id)->update(['position' => $position + 1]);
        }
    }

    public function delete(int $id): void
    {
        Block::query()->where('id', $id)->delete();
    }

    public function deleteForPage(int $pageId): void
    {
        Block::query()->where('page_id', $pageId)->delete();
    }

    /** Whether any block still shows this uploaded file (copies share it). */
    public function usesFile(string $path): bool
    {
        // json_encode writes "/" as "\/", so search for the file name only.
        return Block::query()->where('data', 'like', '%' . basename($path) . '%')->exists();
    }
}
