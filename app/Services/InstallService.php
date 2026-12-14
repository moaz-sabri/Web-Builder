<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Schema;

/** First-run: schema + chosen site type's starting sections + admin account. */
final class InstallService
{
    public function ensureSchema(): void
    {
        Schema::ensureOnce();
    }

    public function install(string $type, string $name, string $user, string $pass): void
    {
        $types = require base_path('app/Config/site-types.php');
        if (!isset($types[$type])) {
            throw new \RuntimeException('نوع الموقع غير صالح.');
        }
        $auth = new AuthService();
        $auth->createAdmin($user, $pass);   // validates first
        $settings = new SettingsService();
        $settings->save(['site_type' => $type, 'name' => $name !== '' ? $name : 'موقعي']);
        $sections = new SectionService();
        if (!$sections->all()) {
            $sections->seedFor($types[$type]['sections']);
        }
    }
}
