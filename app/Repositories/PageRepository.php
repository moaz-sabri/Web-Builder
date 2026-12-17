<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Page;

final class PageRepository
{
    public function find(int $id): ?Page
    {
        return Page::query()->where('id', $id)->first();
    }

    public function home(): ?Page
    {
        return Page::query()->where('is_home', 1)->where('status', 'published')->orderBy('id')->first();
    }

    public function findPublished(string $slug): ?Page
    {
        return Page::query()->where('slug', $slug)->where('status', 'published')->first();
    }

    /** @return list<Page> in menu order */
    public function all(): array
    {
        return Page::query()->orderBy('position')->orderBy('id')->get()->all();
    }

    /** @return list<Page> published pages in menu order */
    public function published(bool $onlyNav = false): array
    {
        $query = Page::query()->where('status', 'published');
        if ($onlyNav) {
            $query->where('in_nav', 1);
        }
        return $query->orderBy('position')->orderBy('id')->get()->all();
    }

    public function count(): int
    {
        return Page::query()->count();
    }

    public function slugExists(string $slug, int $exceptId = 0): bool
    {
        return Page::query()->where('slug', $slug)->where('id', '!=', $exceptId)->exists();
    }

    public function create(array $data): int
    {
        $data['position'] = (int) Page::query()->max('position') + 1;
        return (int) Page::query()->insertGetId($data);
    }

    public function update(int $id, array $data): void
    {
        Page::query()->where('id', $id)->update($data);
    }

    public function setHome(int $id): void
    {
        Page::query()->where('id', '!=', $id)->update(['is_home' => 0]);
        Page::query()->where('id', $id)->update(['is_home' => 1, 'status' => 'published']);
    }

    /** @param list<int> $ids every page id, in the new order */
    public function reorder(array $ids): void
    {
        foreach ($ids as $position => $id) {
            Page::query()->where('id', $id)->update(['position' => $position + 1]);
        }
    }

    public function delete(int $id): void
    {
        (new BlockRepository())->deleteForPage($id);
        Page::query()->where('id', $id)->delete();
    }

    /** Removes every page and its blocks (demo seeding). */
    public function clear(): void
    {
        foreach (Page::query()->pluck('id') as $id) {
            $this->delete((int) $id);
        }
    }
}
