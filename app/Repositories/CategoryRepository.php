<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Category;
use App\Models\Item;

final class CategoryRepository
{
    /** @return list<Category> with `items_count` = active items in the category */
    public function all(): array
    {
        $count = Item::query()->selectRaw('COUNT(*)')->whereColumn('items.category_id', 'categories.id')->where('items.active', 1);
        return Category::query()->select('categories.*')->selectSub($count, 'items_count')
            ->orderBy('position')->orderBy('id')->get()->all();
    }

    public function create(string $name): int
    {
        $position = (int) Category::query()->max('position') + 1;
        return (int) Category::query()->insertGetId(['name' => $name, 'position' => $position]);
    }

    public function rename(int $id, string $name): void
    {
        Category::query()->whereKey($id)->update(['name' => $name]);
    }

    public function delete(int $id): void
    {
        Item::query()->where('category_id', $id)->update(['category_id' => null]);
        Category::query()->whereKey($id)->delete();
    }

    /** Removes every category (demo seeding). MySQL refuses TRUNCATE on a referenced table. */
    public function clear(): void
    {
        Category::query()->delete();
    }
}
