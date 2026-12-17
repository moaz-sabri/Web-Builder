<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Cache;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\CategoryRepository;
use App\Repositories\ItemRepository;
use App\Services\InquiryService;
use App\Services\FormService;
use App\Services\PageService;
use App\Services\QrService;
use App\Services\SeoService;

final class SiteController extends BaseController
{
    public function home(Request $r): Response
    {
        $view = Cache::remember('page:/', 600, fn () => (new PageService())->home());
        $s = $this->settings->all();
        $image = $view ? $this->firstImage($view['blocks']) : null;
        return $this->render('pages/page', [
            'page' => $view['page'] ?? null,
            'blocks' => $view['blocks'] ?? [],
            'title' => $s['name'],
            'seo' => SeoService::page(['path' => '/', 'graph' => array_values(array_filter([SeoService::website($s), SeoService::faq($view['blocks'] ?? [])])), 'image' => $image]),
        ]);
    }

    public function page(Request $r, string $slug): Response
    {
        $view = (new PageService())->bySlug($slug);
        if (!$view) {
            return $this->render('pages/404', ['seo' => SeoService::noindex()], 404);
        }
        if ($view['page']['is_home']) {
            return Response::redirect('/');
        }
        $s = $this->settings->all();
        $page = $view['page'];
        $text = implode(' ', array_column(array_column($view['blocks'], 'data'), 'body'));
        return $this->render('pages/page', $view + [
            'title' => $page['title'],
            'seo' => SeoService::page([
                'title' => ($page['seo_title'] ?: $page['title']) . ' | ' . $s['name'],
                'description' => $page['seo_description'] ?: (SeoService::excerpt($text) ?: $s['meta_description']),
                'path' => '/' . $page['slug'],
                'graph' => array_values(array_filter([SeoService::faq($view['blocks'])])),
                'image' => $this->firstImage($view['blocks']),
            ]),
        ]);
    }

    private function firstImage(array $blocks): ?string
    {
        foreach ($blocks as $block) {
            if ($block['type'] === 'image' && $block['data']['src'] !== '') {
                return $block['data']['src'];
            }
        }
        return null;
    }

    public function items(Request $r): Response
    {
        $cat = (int) $r->input('cat', 0);
        $q = $r->str('q', 80);
        $label = $this->settings->siteType()['items'];
        $categories = Cache::remember('categories', 600, fn () => (new CategoryRepository())->all());
        $load = fn () => (new ItemRepository())->list(true, $cat ?: null, false, null, $q);
        // Visitors choose q and cat: caching every value would let them fill the disk.
        $known = $q === '' && ($cat === 0 || in_array($cat, array_map('intval', array_column($categories, 'id')), true));
        $items = $known ? Cache::remember("items:$cat", 300, $load) : array_map(fn ($item) => $item->toArray(), $load());
        $name = $this->settings->get('name');

        $seo = SeoService::page([
            'title' => $label . ' | ' . $name,
            'description' => $label . ' ' . $name . ($this->settings->get('tagline') !== '' ? ' — ' . $this->settings->get('tagline') : ''),
            'path' => '/items' . ($cat && $q === '' ? '?cat=' . $cat : ''),
            'robots' => $q !== '' ? 'noindex,follow' : 'index,follow,max-image-preview:large,max-snippet:-1',
            'graph' => $q !== '' ? [] : array_filter([
                SeoService::breadcrumb([[$name, SeoService::abs('/')], [$label, SeoService::abs('/items')]]),
                $items ? SeoService::itemList($items, $label) : null,
            ]),
        ]);
        return $this->render('pages/items', ['items' => $items, 'categories' => $categories, 'cat' => $cat, 'q' => $q, 'title' => $label, 'seo' => $seo]);
    }

    public function item(Request $r, string $id): Response
    {
        $item = (new ItemRepository())->find((int) $id);
        if (!$item || !$item['active']) {
            return $this->render('pages/404', ['seo' => SeoService::noindex()], 404);
        }
        $s = $this->settings->all();
        $type = $this->settings->siteType();
        $path = '/items/' . (int) $item['id'];
        $seo = SeoService::page([
            'title' => $item['title'] . ' | ' . $s['name'],
            'description' => SeoService::excerpt((string) $item['description']) ?: $s['tagline'],
            'path' => $path,
            'image' => $item['image'] ?: null,
            'og_type' => ($type['schema'] ?? '') === 'Product' ? 'product' : 'website',
            'graph' => [
                SeoService::item($item, $s, $type),
                SeoService::breadcrumb([
                    [$s['name'], SeoService::abs('/')],
                    [$type['items'], SeoService::abs('/items')],
                    [$item['title'], SeoService::abs($path)],
                ]),
            ],
        ]);
        return $this->render('pages/item', ['item' => $item, 'title' => $item['title'], 'seo' => $seo]);
    }

    public function robots(Request $r): Response
    {
        $body = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /inquire\nDisallow: /track/\nDisallow: /items?q=\n\nSitemap: " . SeoService::abs('/sitemap.xml') . "\n";
        return new Response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    /** XML sitemap with image entries (helps Google Images). */
    public function sitemap(Request $r): Response
    {
        $x = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = Cache::remember('sitemap', 600, function () use ($x): string {
            $rows = [['loc' => SeoService::abs('/'), 'last' => null, 'img' => null, 'title' => null],
                     ['loc' => SeoService::abs('/items'), 'last' => null, 'img' => null, 'title' => null]];
            foreach ((new PageService())->listed() as $p) {
                $rows[] = ['loc' => SeoService::abs('/' . $p['slug']), 'last' => null, 'img' => null, 'title' => null];
            }
            foreach ((new ItemRepository())->list(true) as $it) {
                $rows[] = ['loc' => SeoService::abs('/items/' . $it['id']), 'last' => substr((string) $it['created_at'], 0, 10),
                           'img' => $it['image'] ?: null, 'title' => $it['title']];
            }
            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
            foreach ($rows as $row) {
                $out .= '  <url><loc>' . $x($row['loc']) . '</loc>';
                if ($row['last'] && preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['last'])) {
                    $out .= '<lastmod>' . $row['last'] . '</lastmod>';
                }
                if ($row['img']) {
                    $out .= '<image:image><image:loc>' . $x(SeoService::abs($row['img'])) . '</image:loc><image:title>' . $x((string) $row['title']) . '</image:title></image:image>';
                }
                $out .= "</url>\n";
            }
            return $out . '</urlset>';
        });
        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Cache-Control' => 'public, max-age=600']);
    }

    /** A submission of a form block. Only forms placed on a published page accept answers. */
    public function form(Request $r, string $id): Response
    {
        $target = (new PageService())->formBlock((int) $id);
        if (!$target) {
            return $this->render('pages/404', ['seo' => SeoService::noindex()], 404);
        }
        [$path, $form] = $target;
        if (!Session::csrfValid($r)) {
            return $this->back($path, 'انتهت الجلسة، أعد المحاولة.', 'danger');
        }
        try {
            (new FormService())->submit($form, $r);
        } catch (\RuntimeException $e) {
            return $this->back($path, $e->getMessage(), 'danger');
        }
        return $this->back($path, 'تم الإرسال، شكرًا لك.');
    }

    /** An order for one catalog item or one order block, or a message from a contact block. */
    public function inquire(Request $r): Response
    {
        $type = $this->settings->siteType();
        $order = $type['inquiry'] === 'booking' ? 'booking' : 'order';
        $kind = $type['inquiry'];
        $subject = null;
        $itemId = (int) $r->input('item_id', 0) ?: null;
        $blockId = (int) $r->input('block_id', 0) ?: null;
        $page = $r->str('page', 120);   // the page holding the form
        $back = preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $page) ? '/' . $page : '/';
        if ($itemId) {
            $item = (new ItemRepository())->find($itemId);
            if (!$item || !$item['active']) {
                return $this->render('pages/404', ['seo' => SeoService::noindex()], 404);
            }
            $back = '/items/' . $itemId;
            $subject = (string) $item['title'];
            $kind = $item['orderable'] && $item['availability'] !== 'out_of_stock' ? $order : 'message';
        } elseif ($blockId) {
            $target = (new PageService())->orderBlock($blockId);
            if (!$target) {
                return $this->render('pages/404', ['seo' => SeoService::noindex()], 404);
            }
            [$back, $subject] = $target;
            $kind = $order;
        }
        if (!Session::csrfValid($r)) {
            return $this->back($back, 'انتهت الجلسة، أعد المحاولة.', 'danger');
        }
        try {
            $code = (new InquiryService())->submit($r, $kind, $itemId, $subject);
        } catch (\RuntimeException $e) {
            return $this->back($back, $e->getMessage(), 'danger');
        }
        if ($code !== null) {
            return $this->back('/track/' . $code, $kind === 'booking' ? 'تم استلام طلب الحجز، سنؤكد معك قريبًا.' : 'تم استلام طلبك، سنتواصل معك قريبًا.');
        }
        return $this->back($back, 'تم إرسال رسالتك، شكرًا لتواصلك.');
    }

    /** The customer's page for one order, reached only with its code. */
    public function track(Request $r, string $code): Response
    {
        $order = (new InquiryService())->track($code);
        if (!$order) {
            return $this->render('pages/404', ['seo' => SeoService::noindex()], 404);
        }
        $link = SeoService::abs('/track/' . $code);
        $res = $this->render('pages/track', ['order' => $order, 'link' => $link, 'qr' => (new QrService())->svg($link), 'seo' => SeoService::noindex()]);
        return $res->withHeader('Cache-Control', 'no-store');
    }

    /** PWA web app manifest, built from live site settings (name / colors / language). */
    public function manifest(Request $r): Response
    {
        $s = $this->settings->all();
        $manifest = [
            'name' => $s['name'],
            'short_name' => mb_substr((string) $s['name'], 0, 12),
            'description' => $s['tagline'] ?: $s['meta_description'],
            'start_url' => url('/'),
            'scope' => url('/'),
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => $s['primary'],
            'dir' => $s['lang'] === 'ar' ? 'rtl' : 'ltr',
            'lang' => $s['lang'],
            'icons' => [
                ['src' => url('/icons/icon-192.png') . '?c=' . ltrim($s['primary'], '#'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => url('/icons/icon-512.png') . '?c=' . ltrim($s['primary'], '#'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => url('/icons/icon-512.png') . '?c=' . ltrim($s['primary'], '#'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
        return new Response(
            json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            200,
            ['Content-Type' => 'application/manifest+json; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']
        );
    }

    /**
     * Neutral placeholder PWA icon (solid brand color + rounded mark) generated with GD —
     * satisfies install requirements until a real icon/logo is uploaded.
     * Replace by adding real files at public/icons/icon-192.png and icon-512.png.
     */
    public function icon(Request $r, string $size): Response
    {
        $px = in_array($size, ['192', '512'], true) ? (int) $size : 192;
        $hex = ltrim($this->settings->get('primary', '#0d6efd'), '#');
        $hex = preg_match('/^[0-9a-f]{6}$/i', $hex) ? $hex : '0d6efd';
        [$red, $green, $blue] = array_map('hexdec', str_split($hex, 2));

        $img = imagecreatetruecolor($px, $px);
        imagesavealpha($img, true);
        $bg = imagecolorallocate($img, $red, $green, $blue);
        imagefilledrectangle($img, 0, 0, $px, $px, $bg);

        $white = imagecolorallocate($img, 255, 255, 255);
        $cx = $cy = (int) ($px / 2);
        $r1 = (int) ($px * 0.28);
        imagefilledellipse($img, $cx, $cy, $r1 * 2, $r1 * 2, $white);

        ob_start();
        imagepng($img);
        $body = (string) ob_get_clean();
        imagedestroy($img);

        return new Response($body, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=86400']);
    }
}
