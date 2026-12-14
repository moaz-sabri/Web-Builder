<?php
// Project commands for `php bin/console` (db:install and db:status are built in).
declare(strict_types=1);

use App\Services\{DemoSeeder, InstallService};

return [
    'install' => ['Install: --type= --name= --user= --pass=', function (array $o): int {
        (new InstallService())->ensureSchema();
        (new InstallService())->install((string) ($o['type'] ?? 'business'), (string) ($o['name'] ?? ''), (string) ($o['user'] ?? 'admin'), (string) ($o['pass'] ?? ''));
        echo "Installed. Open /admin/login\n";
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
