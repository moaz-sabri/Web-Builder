<?php
// Project commands for `php bin/console` (db:install and db:status are built in).
declare(strict_types=1);

use App\Services\{ArchiveService, AuthService, DemoSeeder, InstallService, SetupTokenService};

return [
    'install' => ['Install: --type= --name= --user= --pass=', function (array $o): int {
        (new InstallService())->ensureSchema();
        (new InstallService())->install((string) ($o['type'] ?? 'business'), (string) ($o['name'] ?? ''), (string) ($o['user'] ?? 'admin'), (string) ($o['pass'] ?? ''));
        echo "Installed. Open /admin/login\n";
        return 0;
    }],
    'setup-token' => ['Show the token the first-run page asks for', function (): int {
        (new InstallService())->ensureSchema();
        if ((new AuthService())->isSetUp()) {
            fwrite(STDERR, "Already set up.\n");
            return 1;
        }
        echo (new SetupTokenService())->token() . "\n";
        return 0;
    }],
    'reset-password' => ['Give the administrator a new random password (signs out every session)', function (): int {
        $account = (new AuthService())->resetPassword();
        echo "User: {$account['user']}\nNew password: {$account['password']}\n";
        return 0;
    }],
    'export' => ['Write the whole site (content, settings, images) to one zip: [--file=]', function (array $o): int {
        $file = (string) ($o['file'] ?? base_path('storage/exports/site-' . date('Ymd-His') . '.zip'));
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0750, true);
        }
        $tmp = (new ArchiveService())->export();
        copy($tmp, $file);
        unlink($tmp);
        echo "Exported: $file\n";
        return 0;
    }],
    'import' => ['Replace the site content with an exported zip: --file= --yes', function (array $o): int {
        if (empty($o['file']) || empty($o['yes'])) {
            fwrite(STDERR, "Usage: import --file=site.zip --yes   (replaces pages, items, forms and settings)\n");
            return 1;
        }
        (new InstallService())->ensureSchema();
        try {
            (new ArchiveService())->import((string) $o['file']);
        } catch (\InvalidArgumentException $e) {
            fwrite(STDERR, $e->getMessage() . "\n");
            return 1;
        }
        echo "Imported.\n";
        return 0;
    }],
    'types' => ['List the site types', function (): int {
        foreach (require base_path('app/Config/site-types.php') as $k => $t) {
            echo str_pad((string) $k, 12) . $t['label'] . "\n";
        }
        return 0;
    }],
    'seed-demo' => ['Fictional shop with products, images and specs: [--user= --pass=]', function (array $o): int {
        (new DemoSeeder())->run((string) ($o['user'] ?? 'admin'), (string) ($o['pass'] ?? 'demo12345'));
        echo "Demo ready. Admin: admin / demo12345\n";
        return 0;
    }],
];
