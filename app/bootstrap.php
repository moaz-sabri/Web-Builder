<?php
// Loads the environment and boots shared services, then registers this project's Twig functions and globals.
declare(strict_types=1);

use App\Core\{Database, Env, Lang, Session, View};
use App\Repositories\{FormRepository, InquiryRepository};
use App\Services\{PageService, SeoService, SettingsService};
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;

// Our helpers first: they win over Illuminate's e()/env() (which need extra packages).
require __DIR__ . '/Core/helpers.php';
require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/helpers.php';

Env::load(base_path('.env'));
date_default_timezone_set((string) env('APP_TIMEZONE', 'UTC'));
ini_set('display_errors', env('APP_DEBUG', 'false') === 'true' ? '1' : '0');
Database::boot();
Lang::set(Lang::default());

// Every page gets the settings (s), the site type, the CSRF token and default SEO data.
View::share(function (): array {
    $settings = new SettingsService();
    $s = $settings->all();
    Lang::set($s['lang'] ?? Lang::default());
    return [
        's' => $s,
        'type' => $settings->siteType(),
        'nav_pages' => (new PageService())->navigation(),
        'csrf' => Session::csrf(),
        'seo' => SeoService::page(),
    ];
});

View::extend(function (Environment $twig): void {
    $html = ['is_safe' => ['html']];
    $twig->addFunction(new TwigFunction('money', 'money'));
    $twig->addFunction(new TwigFunction('hex_rgb', function (string $hex): string {
        $h = ltrim($hex, '#');
        return preg_match('/^[0-9a-f]{6}$/i', $h) ? implode(',', array_map('hexdec', str_split($h, 2))) : '13,110,253';
    }));
    $twig->addFunction(new TwigFunction('digits', fn (string $s): string => preg_replace('/\D/', '', $s) ?? ''));
    $twig->addFunction(new TwigFunction('json_ld', fn (array $g): string => SeoService::jsonLd($g), $html));
    $twig->addFunction(new TwigFunction('specs', fn (?string $raw): array => SeoService::specs($raw)));
    $twig->addFunction(new TwigFunction('availability_label', fn (?string $k): string => SeoService::AVAILABILITY_LABELS[$k ?? 'in_stock'] ?? ''));
    $twig->addFunction(new TwigFunction('icon', fn (string $n, string $c = ''): string => '<svg class="ic ' . e($c) . '" aria-hidden="true"><use href="#i-' . e($n) . '"/></svg>', $html));
    // "a | b" per line, as typed in list and table blocks; every row is padded to $columns cells.
    $twig->addFilter(new TwigFilter('rows', fn (string $text, int $columns = 1): array => array_map(
        fn (string $line): array => array_pad(array_map('trim', explode('|', $line)), $columns, ''),
        array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []), 'strlen')),
    )));
    $twig->addFunction(new TwigFunction('form_new', fn (): int => array_sum((new FormRepository())->newCounts())));
    $twig->addFunction(new TwigFunction('inq_counts', fn (): array => (new InquiryRepository())->countByStatus()));
    $twig->addFunction(new TwigFunction('ago', function (?string $dt): string {
        $t = $dt ? strtotime($dt) : false;
        if (!$t) {
            return '';
        }
        $d = max(0, time() - $t);
        return match (true) {
            $d < 60 => Lang::t('time.now'),
            $d < 3600 => Lang::t('time.minutes_ago', ['n' => intdiv($d, 60)]),
            $d < 86400 => Lang::t('time.hours_ago', ['n' => intdiv($d, 3600)]),
            $d < 604800 => Lang::t('time.days_ago', ['n' => intdiv($d, 86400)]),
            default => date('Y/m/d', $t),
        };
    }));
    $twig->addFunction(new TwigFunction('today', fn (): string => date('Y-m-d')));
});
