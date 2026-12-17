<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Inquiry;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;

final class ItemRepository
{
    /** @return list<Item> */
    public function list(bool $onlyActive = true, ?int $categoryId = null, bool $featured = false, ?int $limit = null, string $q = ''): array
    {
        $query = $this->base();
        if ($onlyActive) {
            $query->where('i.active', 1);
        }
        if ($categoryId) {
            $query->where('i.category_id', $categoryId);
        }
        if ($featured) {
            $query->where('i.featured', 1);
        }
        if ($q !== '') {
            $query->where(fn (Builder $w) => $w->where('i.title', 'like', "%$q%")->orWhere('i.description', 'like', "%$q%"));
        }
        if ($limit) {
            $query->limit($limit);
        }
        return $query->orderBy('i.position')->orderByDesc('i.id')->get()->all();
    }

    public function find(int $id): ?Item
    {
        return $this->base()->where('i.id', $id)->first();
    }

    public function save(?int $id, array $data): int
    {
        if ($id) {
            Item::query()->whereKey($id)->update($data);
            return $id;
        }
        return (int) Item::query()->insertGetId($data);
    }

    public function delete(int $id): void
    {
        Inquiry::query()->where('item_id', $id)->update(['item_id' => null]);
        Item::query()->whereKey($id)->delete();
    }

    public function count(): int
    {
        return Item::query()->count();
    }

    /** Removes every item (demo seeding). MySQL refuses TRUNCATE on a referenced table. */
    public function clear(): void
    {
        Item::query()->delete();
    }

    /** Items joined with their category name (alias `category`). */
    private function base(): Builder
    {
        return Item::query()->from('items as i')
            ->leftJoin('categories as c', 'c.id', '=', 'i.category_id')
            ->select('i.*', 'c.name as category');
    }
}
