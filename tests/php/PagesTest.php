<?php
declare(strict_types=1);

use App\Core\{App, Cache, Request};
use App\Services\{AuthService, BlockService, InstallService, PageService};

$fresh = function (): void {
    (new InstallService())->ensureSchema();
    (new AuthService())->createAdmin('admin', 'password123');
    Cache::flush();
};
$get = fn (string $path) => App::handle(require base_path('app/routes.php'), new Request('GET', $path));

return [
    'home page renders its blocks in order, with widths, escaped' => function () use ($fresh, $get): void {
        $fresh();
        $id = (new PageService())->create('Home', 'home', published: true, home: true);
        $blocks = new BlockService();
        $blocks->add($id, 'heading', ['text' => '<script>x</script>', 'level' => 'script']);
        $blocks->add($id, 'text', ['body' => "line one\nline two"], 'half');
        $blocks->add($id, 'image', ['src' => 'javascript:alert(1)', 'alt' => 'x'], 'huge');
        $res = $get('/');
        assert_same(200, $res->status);
        assert_true(str_contains($res->body, '<h2 class="section-title mb-0">&lt;script&gt;x&lt;/script&gt;</h2>'));
        assert_true(str_contains($res->body, 'col-md-6'));
        assert_true(str_contains($res->body, 'line one<br />'));
        assert_true(!str_contains($res->body, 'javascript:alert'));
        assert_true(strpos($res->body, 'section-title') < strpos($res->body, 'line one'));
    },
    'published pages are served by slug, drafts are not' => function () use ($fresh, $get): void {
        $fresh();
        $pages = new PageService();
        $pages->create('من نحن', 'about', published: true, inNav: true);
        $pages->create('Draft', 'draft-page');
        $res = $get('/about');
        assert_same(200, $res->status);
        assert_true(str_contains($res->body, 'من نحن'));
        assert_same(404, $get('/draft-page')->status);
        assert_true(str_contains($get('/sitemap.xml')->body, '/about</loc>'));
        assert_true(!str_contains($get('/sitemap.xml')->body, 'draft-page'));
    },
    'the home page has one address' => function () use ($fresh, $get): void {
        $fresh();
        (new PageService())->seedHome([['text', ['body' => 'x']]]);
        assert_same(302, $get('/home')->status);
    },
    'slugs: reserved, malformed and duplicate are refused' => function () use ($fresh): void {
        $fresh();
        $pages = new PageService();
        $pages->create('A', 'a');
        foreach (['admin', 'items', 'A B', '../x', 'a'] as $slug) {
            assert_throws(fn () => $pages->create('X', $slug), InvalidArgumentException::class);
        }
    },
    'every site type starts with a ready home page' => function () use ($fresh, $get): void {
        $fresh();
        foreach (require base_path('app/Config/site-types.php') as $type => $preset) {
            Cache::flush();
            (new \App\Repositories\PageRepository())->clear();
            (new \App\Services\SettingsService())->save(['site_type' => $type, 'name' => 'Site']);
            (new PageService())->seedHome($preset['blocks']);
            $home = (new PageService())->home();
            assert_same(array_column($preset['blocks'], 0), array_column($home['blocks'], 'type'));
            $res = $get('/');
            assert_same(200, $res->status);
            assert_true(str_contains($res->body, $preset['blocks'][0][1]['cta_label']));
            assert_true(str_contains($res->body, 'id="contact"'));
        }
    },
    'unknown block types are refused' => function () use ($fresh): void {
        $fresh();
        $id = (new PageService())->create('A', 'a');
        assert_throws(fn () => (new BlockService())->add($id, 'nope'), InvalidArgumentException::class);
    },
];
