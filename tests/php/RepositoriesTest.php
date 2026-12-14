<?php
// Runs on SQLite in memory (tests/php/run.php). Docker: docker compose exec app-001 composer test
declare(strict_types=1);

use App\Repositories\{CategoryRepository, InquiryRepository, ItemRepository, SectionRepository, SettingsRepository};
use App\Services\InstallService;

$fresh = function (): void {
    (new InstallService())->ensureSchema();
};

return [
    'categories count only active items' => function () use ($fresh): void {
        $fresh();
        $cats = new CategoryRepository();
        $items = new ItemRepository();
        $a = $cats->create('A');
        $b = $cats->create('B');
        $items->save(null, ['title' => 'one', 'category_id' => $a, 'active' => 1]);
        $items->save(null, ['title' => 'two', 'category_id' => $a, 'active' => 0]);
        $all = $cats->all();
        assert_same(2, count($all));
        assert_same('A', $all[0]['name']);
        assert_same(1, (int) $all[0]['items_count']);
        assert_same(0, (int) $all[1]['items_count']);
        assert_true($b > $a);
    },
    'items: filters, search, join with category name' => function () use ($fresh): void {
        $fresh();
        $cat = (new CategoryRepository())->create('Chairs');
        $items = new ItemRepository();
        $id = $items->save(null, ['title' => 'Oak chair', 'description' => 'solid', 'category_id' => $cat, 'featured' => 1, 'active' => 1]);
        $items->save(null, ['title' => 'Lamp', 'active' => 1]);
        $items->save(null, ['title' => 'Hidden', 'active' => 0]);
        assert_same(2, count($items->list()));
        assert_same(3, count($items->list(false)));
        assert_same(1, count($items->list(true, $cat)));
        assert_same(1, count($items->list(true, null, true)));
        assert_same(1, count($items->list(true, null, false, null, 'oak')));
        assert_same('Chairs', $items->find($id)['category']);
        $items->save($id, ['title' => 'Walnut chair']);
        assert_same('Walnut chair', $items->find($id)['title']);
        assert_same(3, $items->count());
    },
    'deleting an item detaches its inquiries' => function () use ($fresh): void {
        $fresh();
        $items = new ItemRepository();
        $inq = new InquiryRepository();
        $id = $items->save(null, ['title' => 'x', 'active' => 1]);
        $q = $inq->create(['kind' => 'order', 'item_id' => $id, 'name' => 'Sam']);
        assert_same('x', $inq->list()[0]['item_title']);
        $items->delete($id);
        assert_same(null, $inq->list()[0]['item_id']);
        $inq->setStatus($q, 'done');
        assert_same(['done' => 1], $inq->countByStatus());
        assert_same(14, count($inq->daily()));
    },
    'sections: create, move, clear' => function () use ($fresh): void {
        $fresh();
        $s = new SectionRepository();
        $a = $s->create('hero', 'A', ['x' => 1]);
        $b = $s->create('about', 'B', []);
        $s->move($b, -1);
        assert_same(['B', 'A'], array_map(fn ($r) => $r['title'], $s->all()));
        assert_same('{"x":1}', (string) $s->find($a)['data']);
        $s->clear();
        assert_same([], $s->all());
    },
    'settings: set overwrites' => function () use ($fresh): void {
        $fresh();
        $r = new SettingsRepository();
        $r->set('name', 'One');
        $r->set('name', 'Two');
        assert_same('Two', $r->get('name'));
        assert_same(null, $r->get('missing'));
    },
];
