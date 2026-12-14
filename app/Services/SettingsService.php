<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Lang;
use App\Repositories\SettingsRepository;

final class SettingsService
{
    private static ?array $cache = null;

    public function __construct(private SettingsRepository $repo = new SettingsRepository())
    {
    }

    public function all(): array
    {
        if (self::$cache === null) {
            self::$cache = Cache::remember('settings', 3600, function (): array {
                $defaults = require base_path('app/Config/settings.php');
                return array_merge($defaults, array_filter($this->repo->all(), fn ($k) => !str_starts_with($k, '_'), ARRAY_FILTER_USE_KEY));
            });
        }
        return self::$cache;
    }

    public function get(string $key, string $default = ''): string
    {
        return (string) ($this->all()[$key] ?? $default);
    }

    private const ENUMS = [
        'theme' => ['light', 'dark', 'auto'],
        'radius' => ['none', 'sm', 'md', 'lg'],
    ];
    private const URLS = ['map_url', 'instagram', 'facebook', 'x', 'tiktok', 'youtube'];
    private const COLORS = ['primary', 'accent'];

    /** Only keys declared in app/Config/settings.php are accepted, and each value is validated. */
    public function save(array $input): void
    {
        $defaults = require base_path('app/Config/settings.php');
        $types = require base_path('app/Config/site-types.php');
        foreach ($input as $k => $v) {
            if (!array_key_exists($k, $defaults) || !is_scalar($v)) {
                continue;
            }
            $v = mb_substr(trim((string) $v), 0, 300);
            $v = match (true) {
                $k === 'lang' => array_key_exists($v, Lang::available()) ? $v : $defaults[$k],
                isset(self::ENUMS[$k]) => in_array($v, self::ENUMS[$k], true) ? $v : $defaults[$k],
                $k === 'site_type' => isset($types[$v]) ? $v : $defaults[$k],
                in_array($k, self::COLORS, true) => preg_match('/^#[0-9a-f]{6}$/i', $v) ? $v : $defaults[$k],
                in_array($k, self::URLS, true) => ($v === '' || preg_match('#^https?://#i', $v)) ? $v : '',
                $k === 'whatsapp', $k === 'phone' => preg_replace('/[^\d+\s()-]/', '', $v) ?? '',
                $k === 'currency_code' => preg_match('/^[A-Za-z]{3}$/', $v) ? strtoupper($v) : $defaults[$k],
                $k === 'country' => preg_match('/^[A-Za-z]{2}$/', $v) ? strtoupper($v) : $defaults[$k],
                $k === 'logo' => (str_starts_with($v, 'uploads/') && !str_contains($v, '..')) ? $v : '',
                default => $v,
            };
            $this->repo->set($k, $v);
        }
        self::$cache = null;
        Cache::flush();
    }

    public function raw(string $key): ?string
    {
        return $this->repo->all()[$key] ?? null;
    }

    public function setRaw(string $key, string $v): void
    {
        $this->repo->set($key, $v);
    }

    public function siteType(): array
    {
        $types = require base_path('app/Config/site-types.php');
        return $types[$this->get('site_type')] ?? $types['business'];
    }
}
