<?php
declare(strict_types=1);

use App\Core\{App, Cache, Request};
use App\Repositories\{BlockRepository, ItemRepository};
use App\Services\{AuthService, BlockService, InstallService, PageService, SettingsService};

$page = function (): int {
    (new InstallService())->ensureSchema();
    (new AuthService())->createAdmin('admin', 'password123');
    Cache::flush();
    return (new PageService())->create('P', 'p', published: true);
};
$get = fn () => App::handle(require base_path('app/routes.php'), new Request('GET', '/p'))->body;

return [
    'button: only safe links' => function () use ($page, $get): void {
        $id = $page();
        $blocks = new BlockService();
        $blocks->add($id, 'button', ['text' => 'Go', 'url' => '/items']);
        $blocks->add($id, 'button', ['text' => 'Bad', 'url' => 'javascript:alert(1)']);
        $blocks->add($id, 'button', ['text' => 'Other', 'url' => '//evil.test']);
        $html = $get();
        assert_true(str_contains($html, 'href="/items">Go</a>'));
        assert_true(!str_contains($html, 'javascript:alert') && !str_contains($html, 'evil.test'));
    },
    'table: rows and cells, escaped' => function () use ($page, $get): void {
        (new BlockService())->add($page(), 'table', ['rows' => "A|B\r\n<i>1</i> | 2\n\n"]);
        $html = $get();
        assert_true(str_contains($html, '<th scope="col">A</th>'));
        assert_true(str_contains($html, '<td>&lt;i&gt;1&lt;/i&gt;</td><td>2</td>'));
        assert_same(2, substr_count($html, '<tr>'));
    },
    'slider: keeps uploads only, removes chosen images; divider is never empty' => function () use ($page, $get): void {
        $id = $page();
        $blocks = new BlockService();
        $slider = $blocks->add($id, 'slider', ['images' => "uploads/a.webp\nhttp://x/y.png\nuploads/b.webp"]);
        assert_same("uploads/a.webp\nuploads/b.webp", $blocks->find($slider)['data']['images']);
        $blocks->update($slider, ['images_remove' => ['uploads/a.webp'], 'alt' => 'x']);
        assert_same('uploads/b.webp', $blocks->find($slider)['data']['images']);
        assert_true(str_contains($get(), 'class="b-slider"'));
        assert_true((new BlockRepository())->usesFile('uploads/b.webp'));
        assert_true(!$blocks->find($blocks->add($id, 'divider'))['empty']);
        assert_true($blocks->find($blocks->add($id, 'slider'))['empty']);
    },
    'every block type renders, empty or filled' => function () use ($page, $get): void {
        $id = $page();
        (new SettingsService())->save(['email' => 'hi@example.test', 'site_type' => 'shop']);
        $blocks = new BlockService();
        foreach ($blocks->types() as $type => $def) {
            $blocks->add($id, $type);
            $data = [];
            foreach ($def['fields'] as $name => $field) {
                $data[$name] = match ($field[0]) { 'image', 'images' => 'uploads/x.webp', 'url' => '/items', 'select' => '', default => "<b>$name</b> | two" };
            }
            $blocks->add($id, $type, $data);
        }
        $html = $get();
        assert_true(!str_contains($html, '<b>'));
        assert_true(str_contains($html, 'FAQPage'));
        foreach (['class="hero', 'feature surface', 'stat surface', 'class="gallery"', 'class="quote"', '<details class="surface">', 'row-h', 'cta-box', 'contact-list', 'name="page" value="p"', 'mailto:hi@example.test'] as $mark) {
            assert_true(str_contains($html, $mark), "missing $mark");
        }
        assert_true(!str_contains($html, 'name="quantity"'), 'one thing per order, no quantity');
    },
    'items block lists catalog items' => function () use ($page, $get): void {
        $id = $page();
        (new ItemRepository())->save(null, ['title' => 'Chair', 'active' => 1]);
        (new BlockService())->add($id, 'items');
        assert_true(str_contains($get(), 'Chair'));
    },
];
