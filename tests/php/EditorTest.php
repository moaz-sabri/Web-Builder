<?php
declare(strict_types=1);

use App\Core\{App, Cache, Request};
use App\Services\{AuthService, BlockService, InstallService, PageService};

/** Signs in and returns a POST helper that carries the CSRF token. */
$admin = function (): Closure {
    (new InstallService())->ensureSchema();
    Cache::clearHits('login:test');
    Cache::flush();
    $_SESSION = [];
    $auth = new AuthService();
    $auth->createAdmin('admin', 'password123');
    (new PageService())->seedHome([['heading', ['text' => 'Site', 'level' => 'h1']], ['text', ['body' => 'x']]]);
    $auth->attempt('admin', 'password123', 'test');
    $_SESSION['csrf'] = 't';
    return fn (string $path, array $post = []) => App::handle(require base_path('app/routes.php'), new Request('POST', $path, post: $post + ['_csrf' => 't']));
};
$get = fn (string $path) => App::handle(require base_path('app/routes.php'), new Request('GET', $path));
$order = fn (int $page) => array_column((new BlockService())->forPage($page, false), 'id');

return [
    'create a page, fill it, preview the draft, publish it' => function () use ($admin, $get): void {
        $post = $admin();
        $res = $post('/admin/pages', ['title' => 'خدماتنا']);
        $id = (int) basename($res->headers['Location']);
        $block = (int) basename($post("/admin/pages/$id/blocks", ['template' => 'text.0', 'after' => '0'])->headers['Location']);
        $post("/admin/blocks/$block", ['body' => 'hello blocks', 'width' => 'half']);
        assert_true(str_contains($get("/admin/pages/$id")->body, 'hello blocks'));
        assert_true(str_contains($get("/admin/blocks/$block")->body, 'name="body"'));
        assert_true(str_contains($get("/admin/pages/$id/preview")->body, 'col-md-6'));
        $slug = (new PageService())->find($id)['slug'];
        assert_same(404, $get("/$slug")->status);
        $post("/admin/pages/$id", ['title' => 'خدماتنا', 'slug' => 'services', 'published' => '1', 'in_nav' => '1']);
        assert_true(str_contains($get('/services')->body, 'hello blocks'));
        assert_true(str_contains($get('/')->body, '/services"'));
        assert_true(str_contains($get('/admin/pages')->body, 'خدماتنا'));
    },
    'blocks: insert, move, duplicate, hide, delete' => function () use ($admin, $get, $order): void {
        $post = $admin();
        $id = (new PageService())->create('P', 'p', published: true);
        $blocks = new BlockService();
        $a = $blocks->add($id, 'text', ['body' => 'aaa']);
        $c = $blocks->add($id, 'text', ['body' => 'ccc']);
        $b = $blocks->add($id, 'text', ['body' => 'bbb'], after: $a);
        assert_same([$a, $b, $c], $order($id));
        $post("/admin/blocks/$c/move", ['dir' => '-1']);
        assert_same([$a, $c, $b], $order($id));
        $post("/admin/blocks/$a/duplicate");
        assert_same(4, count($order($id)));
        assert_same($a, $order($id)[0]);
        $post("/admin/blocks/$b/toggle");
        assert_true(!str_contains($get('/p')->body, 'bbb'));
        $post("/admin/blocks/$c/delete");
        assert_true(!in_array($c, $order($id), true));
    },
    'pages: home cannot be deleted, another page can take its place' => function () use ($admin, $get): void {
        $post = $admin();
        $pages = new PageService();
        $home = $pages->all()[0]['id'];
        $new = $pages->create('New home', 'fresh');
        (new BlockService())->add($new, 'heading', ['text' => 'New home']);
        $post("/admin/pages/$home/delete");
        assert_true($pages->find($home) !== null);
        $post("/admin/pages/$new/home");
        assert_true(str_contains($get('/')->body, 'New home'));
        $post("/admin/pages/$home/delete");
        assert_true($pages->find($home) === null);
    },
    'the editor needs a session and a CSRF token' => function () use ($admin, $get): void {
        $post = $admin();
        $post('/admin/pages', ['title' => 'X', '_csrf' => 'wrong']);
        assert_same(1, count((new PageService())->all()));
        $_SESSION = [];
        assert_same(302, $get('/admin/pages')->status);
    },
    'the form cannot point an image field at a file' => function () use ($admin): void {
        $post = $admin();
        $id = (new PageService())->create('P', 'p');
        $block = (new BlockService())->add($id, 'image');
        $post("/admin/blocks/$block", ['src' => 'uploads/other.webp', 'alt' => 'x']);
        assert_same('', (new BlockService())->find($block)['data']['src']);
    },
    'the guide explains every block type' => function () use ($admin, $get): void {
        $admin();
        $body = $get('/admin/help')->body;
        foreach ((new BlockService())->types() as $def) {
            assert_true(str_contains($body, $def['help']), $def['label']);
        }
    },
    'the editor shows the public design, a panel per block, and ready templates' => function () use ($admin, $get): void {
        $post = $admin();
        $page = (new PageService())->create('P', 'p');
        $blocks = new BlockService();
        foreach ($blocks->templates() as $group => $list) {
            foreach (array_keys($list) as $i) {
                assert_same(302, $post("/admin/pages/$page/blocks", ['template' => "$group.$i", 'after' => ''])->status, "$group.$i");
            }
        }
        foreach (array_keys($blocks->types()) as $type) {
            assert_true(isset($blocks->templates()[$type]), $type);
        }
        $body = $get("/admin/pages/$page")->body;
        assert_true(str_contains($body, 'class="site editing"') && str_contains($body, 'id="ed-add"'));
        assert_true(!str_contains($body, 'class="ed-panel"'));
        $first = $blocks->forPage($page, false)[0]['id'];
        assert_true(str_contains($get("/admin/blocks/$first")->body, 'class="ed-panel"'));
        assert_true(str_contains(App::handle(require base_path('app/routes.php'), new Request('GET', "/admin/pages/$page", query: ['panel' => 'page']))->body, 'name="slug"'));
    },
    'a template is inserted in order after a block' => function () use ($admin): void {
        $admin();
        $page = (new PageService())->create('P', 'p');
        $blocks = new BlockService();
        $a = $blocks->add($page, 'divider');
        $b = $blocks->add($page, 'divider');
        $blocks->addTemplate($page, 'sections.0', $a);
        assert_same(['divider', 'image', 'text', 'divider'], array_column($blocks->forPage($page, false), 'type'));
        assert_throws(fn () => $blocks->addTemplate($page, 'sections.99'), InvalidArgumentException::class);
        assert_throws(fn () => $blocks->addTemplate($page, '../x.0'), InvalidArgumentException::class);
    },
    'urls that leave the site in disguise are refused, extra gallery pictures are reported' => function () use ($admin): void {
        $admin();
        $page = (new PageService())->create('P', 'p');
        $blocks = new BlockService();
        foreach (['/\\evil.example', '//evil.example', 'javascript:alert(1)'] as $url) {
            $id = $blocks->add($page, 'button', ['text' => 't', 'url' => $url]);
            assert_same('', $blocks->find($id)['data']['url'], $url);
        }
        $gallery = $blocks->add($page, 'gallery');
        $files = ['images' => ['name' => array_fill(0, 13, 'a.png'), 'type' => array_fill(0, 13, 'image/png'), 'tmp_name' => array_fill(0, 13, ''), 'error' => array_fill(0, 13, UPLOAD_ERR_OK), 'size' => array_fill(0, 13, 1)]];
        assert_throws(fn () => $blocks->update($gallery, [], $files), InvalidArgumentException::class);
    },
];
