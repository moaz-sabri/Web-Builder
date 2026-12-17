<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Item;

/**
 * Search-engine layer: canonical/OG/Twitter meta and schema.org JSON-LD
 * (Organization/LocalBusiness, WebSite + sitelinks search, Product/Service + Offer, BreadcrumbList, ItemList).
 * Pure functions over settings/items, so templates stay thin.
 */
final class SeoService
{
    private const AVAILABILITY = [
        'in_stock' => 'https://schema.org/InStock',
        'out_of_stock' => 'https://schema.org/OutOfStock',
        'preorder' => 'https://schema.org/PreOrder',
    ];

    public const AVAILABILITY_LABELS = ['in_stock' => 'متوفر', 'out_of_stock' => 'غير متوفر', 'preorder' => 'طلب مسبق'];

    /** Scheme + host only (APP_URL wins; otherwise derived from the request). */
    public static function origin(): string
    {
        $fixed = rtrim((string) env('APP_URL', ''), '/');
        if ($fixed !== '') {
            return $fixed;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = preg_replace('/[^a-z0-9.\-:\[\]]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return ($https ? 'https' : 'http') . '://' . $host;
    }

    /** Absolute URL for an app path or an uploaded file ("uploads/x.webp"). */
    public static function abs(string $path = '/'): string
    {
        return self::origin() . url($path);
    }

    public static function excerpt(string $text, int $max = 155): string
    {
        $t = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
        return mb_strlen($t) > $max ? rtrim(mb_substr($t, 0, $max - 1)) . '…' : $t;
    }

    /** "name | value" per line → [[name, value], ...] */
    public static function specs(?string $raw): array
    {
        $out = [];
        foreach (preg_split('/\R/u', (string) $raw) ?: [] as $line) {
            $p = array_map('trim', explode('|', $line, 2));
            if (count($p) === 2 && $p[0] !== '' && $p[1] !== '') {
                $out[] = [$p[0], $p[1]];
            }
        }
        return $out;
    }

    /** Recursively drop null / '' / [] so the JSON-LD only carries real data. */
    public static function clean(array $a): array
    {
        foreach ($a as $k => $v) {
            if (is_array($v)) {
                $v = self::clean($v);
            }
            if ($v === null || $v === '' || $v === []) {
                unset($a[$k]);
            } else {
                $a[$k] = $v;
            }
        }
        return array_is_list($a) ? array_values($a) : $a;
    }

    /**
     * Page-level SEO bundle consumed by layouts/site.twig.
     * @param array{path?:string,title?:string,description?:string,image?:?string,og_type?:string,robots?:string,canonical?:string,graph?:array} $o
     */
    public static function page(array $o = []): array
    {
        $svc = new SettingsService();
        $s = $svc->all();
        $title = $o['title'] ?? ($s['name'] . ($s['tagline'] !== '' ? ' | ' . $s['tagline'] : ''));
        $image = $o['image'] ?? ($s['logo'] !== '' ? $s['logo'] : null);
        $uri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        return [
            'title' => $title,
            'description' => $o['description'] ?? ($s['meta_description'] !== '' ? $s['meta_description'] : $s['tagline']),
            'canonical' => $o['canonical'] ?? (isset($o['path']) ? self::abs($o['path']) : self::origin() . $uri),
            'robots' => $o['robots'] ?? 'index,follow,max-image-preview:large,max-snippet:-1',
            'image' => $image ? self::abs($image) : null,
            'og_type' => $o['og_type'] ?? 'website',
            'graph' => self::clean(array_merge([self::organization($s)], $o['graph'] ?? [])),
        ];
    }

    public static function noindex(): array
    {
        return self::page(['robots' => 'noindex,follow', 'graph' => []]);
    }

    public static function organization(array $s): array
    {
        $local = $s['address'] !== '' || $s['phone'] !== '';
        $social = array_values(array_filter(array_map(fn ($k) => $s[$k] ?? '', ['instagram', 'facebook', 'x', 'tiktok', 'youtube'])));
        $legal = $s['legal_name'] !== '' ? $s['legal_name'] : $s['name'];
        $contact = array_filter([$s['phone'] ?: null, $s['whatsapp'] ?: null]);
        return [
            '@type' => $local ? 'LocalBusiness' : 'Organization',
            '@id' => self::abs('/') . '#organization',
            'name' => $legal,
            'alternateName' => $legal !== $s['name'] ? $s['name'] : null,
            'url' => self::abs('/'),
            'logo' => $s['logo'] !== '' ? ['@type' => 'ImageObject', 'url' => self::abs($s['logo'])] : null,
            'image' => $s['logo'] !== '' ? self::abs($s['logo']) : null,
            'description' => $s['meta_description'] ?: $s['tagline'],
            'telephone' => $s['phone'],
            'email' => $s['email'],
            'address' => ($s['address'] !== '' || $s['city'] !== '') ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $s['address'],
                'addressLocality' => $s['city'],
                'addressCountry' => $s['country'],
            ] : null,
            'hasMap' => $s['map_url'],
            'contactPoint' => $contact ? [[
                '@type' => 'ContactPoint',
                'telephone' => reset($contact),
                'contactType' => 'customer service',
                'availableLanguage' => $s['lang'] === 'ar' ? ['Arabic'] : ['English'],
            ]] : null,
            'sameAs' => $social,
        ];
    }

    /** Home only: lets Google show a site-search box. */
    public static function website(array $s): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => self::abs('/') . '#website',
            'url' => self::abs('/'),
            'name' => $s['name'],
            'inLanguage' => $s['lang'],
            'publisher' => ['@id' => self::abs('/') . '#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => self::abs('/items') . '?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /** Product (shop) | Service (booking/business) | CreativeWork (portfolio), driven by app/Config/site-types.php. */
    public static function item(array|Item $item, array $s, array $type): array
    {
        $kind = (string) ($type['schema'] ?? 'Product');
        $url = self::abs('/items/' . $item['id']);
        $org = ['@id' => self::abs('/') . '#organization'];
        $node = [
            '@type' => $kind,
            '@id' => $url . '#item',
            'url' => $url,
            'name' => $item['title'],
            'description' => self::excerpt((string) $item['description'], 500),
            'image' => !empty($item['image']) ? [self::abs($item['image'])] : null,
            'category' => $item['category'] ?? null,
        ];
        if ($kind === 'Product') {
            $node += [
                'sku' => $item['sku'] ?? null,
                'brand' => !empty($item['brand']) ? ['@type' => 'Brand', 'name' => $item['brand']] : ['@type' => 'Brand', 'name' => $s['name']],
                'manufacturer' => $org,
                'additionalProperty' => array_map(
                    fn ($r) => ['@type' => 'PropertyValue', 'name' => $r[0], 'value' => $r[1]],
                    self::specs($item['specs'] ?? null)
                ),
            ];
        } else {
            $node += ['provider' => $org, 'areaServed' => $s['country'] ?: null];
        }
        if ($kind === 'CreativeWork') {
            $node['creator'] = $org;
        }
        if ($kind !== 'CreativeWork' && !empty($type['prices']) && $item['price'] !== null) {
            $node['offers'] = [
                '@type' => 'Offer',
                'url' => $url,
                'price' => number_format((float) $item['price'], 2, '.', ''),
                'priceCurrency' => $s['currency_code'],
                'priceValidUntil' => date('Y') . '-12-31',
                'availability' => self::AVAILABILITY[$item['availability'] ?? 'in_stock'] ?? self::AVAILABILITY['in_stock'],
                'itemCondition' => $kind === 'Product' ? 'https://schema.org/NewCondition' : null,
                'seller' => $org,
            ];
        }
        return $node;
    }

    /** @param list<array{0:string,1:string}> $crumbs [name, absoluteUrl] */
    public static function breadcrumb(array $crumbs): array
    {
        $i = 0;
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($c) => ['@type' => 'ListItem', 'position' => ++$i, 'name' => $c[0], 'item' => $c[1]], $crumbs),
        ];
    }

    public static function itemList(array $items, string $name): array
    {
        $i = 0;
        return [
            '@type' => 'ItemList',
            'name' => $name,
            'itemListElement' => array_map(fn ($it) => [
                '@type' => 'ListItem',
                'position' => ++$i,
                'url' => self::abs('/items/' . $it['id']),
                'name' => $it['title'],
                'image' => !empty($it['image']) ? self::abs($it['image']) : null,
            ], $items),
        ];
    }

    /** FAQPage from the page's FAQ blocks. */
    public static function faq(array $blocks): ?array
    {
        $qa = [];
        foreach ($blocks as $block) {
            if ($block['type'] !== 'faq') {
                continue;
            }
            foreach (preg_split('/\R/u', $block['data']['list']) ?: [] as $line) {
                [$question, $answer] = array_map('trim', explode('|', $line, 2)) + [1 => ''];
                if ($question !== '' && $answer !== '') {
                    $qa[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
                }
            }
        }
        return $qa ? ['@type' => 'FAQPage', 'mainEntity' => $qa] : null;
    }

    public static function jsonLd(array $graph): string
    {
        return (string) json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT
        );
    }
}
