<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Repositories\{ArchiveRepository, FormRepository};
use App\Services\{ArchiveService, AuthService, BlockService, FormService, InstallService, PageService, SettingsService};

$fresh = function (): void {
    (new InstallService())->ensureSchema();
    (new AuthService())->createAdmin('admin', 'password123');
    Cache::flush();
};
$zip = function (array $manifest, array $files = []): string {
    $path = sys_get_temp_dir() . '/t-' . bin2hex(random_bytes(6)) . '.zip';
    $phar = new PharData($path, 0, null, Phar::ZIP);
    $phar->addFromString('site.json', json_encode($manifest));
    foreach ($files as $name => $bytes) {
        $phar->addFromString($name, $bytes);
    }
    return $path;
};

return [
    'export then import restores content, settings and images, not accounts' => function () use ($fresh): void {
        $fresh();
        $image = 'uploads/test-' . bin2hex(random_bytes(6)) . '.webp';
        @mkdir(base_path('public/uploads'), 0755, true);
        imagewebp(imagecreatetruecolor(4, 4), base_path("public/$image"));
        (new SettingsService())->save(['name' => 'Demo']);
        $formId = (new FormService())->create('F');
        $pages = new PageService();
        $home = $pages->create('Home', 'home', published: true, home: true);
        (new BlockService())->add($home, 'image', ['src' => $image]);
        (new BlockService())->add($home, 'form', ['form_id' => (string) $formId]);

        $file = (new ArchiveService())->export();
        assert_true(!str_contains((string) file_get_contents($file), 'password_hash'));

        (new SettingsService())->save(['name' => 'Other']);
        (new ArchiveRepository())->replace(array_fill_keys(ArchiveRepository::TABLES, []), fn () => null);
        (new PageService())->create('Junk', 'junk', published: true, home: true);
        unlink(base_path("public/$image"));

        (new ArchiveService())->import($file);
        assert_same('Demo', (new SettingsService())->get('name'));
        $restored = (new PageService())->home();
        assert_same(['image', 'form'], array_column($restored['blocks'], 'type'));
        assert_same('F', $restored['blocks'][1]['form']['name']);
        assert_true((new PageService())->bySlug('junk') === null);
        assert_true(is_file(base_path("public/$image")));
        unlink(base_path("public/$image"));
        unlink($file);
    },
    'a bad archive changes nothing' => function () use ($zip): void {
        $pages = new PageService();
        $before = count($pages->all());
        $page = ['id' => 1, 'slug' => 'home', 'title' => 'H', 'is_home' => 1];
        $fake = ['id' => 1, 'page_id' => 1, 'type' => 'image', 'visible' => 1, 'data' => json_encode(['src' => 'uploads/x.webp'])];
        foreach ([
            $zip(['format' => 9]),
            $zip(['format' => 1, 'settings' => [], 'tables' => ['pages' => []]]),
            $zip(['format' => 1, 'settings' => [], 'tables' => ['pages' => [['slug' => 'admin'] + $page]]]),
            $zip(['format' => 1, 'settings' => [], 'tables' => ['pages' => [$page], 'blocks' => [$fake]]], ['uploads/x.webp' => '<?php echo 1;']),
            __FILE__,
        ] as $file) {
            assert_throws(fn () => (new ArchiveService())->import($file), InvalidArgumentException::class);
        }
        assert_same($before, count($pages->all()));
        assert_true(!is_file(base_path('public/uploads/x.webp')));
    },
    'the demo seeds again over its own data' => function (): void {
        ob_start();
        (new \App\Services\DemoSeeder())->run();
        (new \App\Services\DemoSeeder())->run();
        ob_end_clean();
        assert_same(8, (new \App\Repositories\ItemRepository())->count());
    },
];
