<?php
declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

/** Rebuilds imported rows column by column; nothing else from the file reaches the database. */
final class ArchiveRows
{
    private const IMAGE = '#^uploads/[A-Za-z0-9_-]+\.webp$#';

    /** @return array<string,list<array<string,mixed>>> */
    public function clean(array $tables): array
    {
        $rows = fn (string $t): array => array_values(array_filter((array) ($tables[$t] ?? []), 'is_array'));

        $categories = $this->unique(array_map(fn (array $r) => [
            'id' => $this->id($r), 'name' => $this->text($r, 'name', 150), 'position' => (int) ($r['position'] ?? 0),
        ], $rows('categories')));
        $categoryIds = array_column($categories, 'id');

        $items = $this->unique(array_map(fn (array $r) => [
            'id' => $this->id($r),
            'category_id' => in_array((int) ($r['category_id'] ?? 0), $categoryIds, true) ? (int) $r['category_id'] : null,
            'title' => $this->text($r, 'title', 200),
            'description' => $this->text($r, 'description', 5000),
            'price' => is_numeric($r['price'] ?? null) ? $r['price'] : null,
            'image' => preg_match(self::IMAGE, $this->text($r, 'image', 255)) ? $r['image'] : null,
            'link' => preg_match('#^https?://#i', $this->text($r, 'link', 255)) ? $r['link'] : null,
            'featured' => (int) !empty($r['featured']), 'active' => (int) !empty($r['active']), 'orderable' => (int) !empty($r['orderable'] ?? 1),
            'position' => (int) ($r['position'] ?? 0),
            'brand' => $this->text($r, 'brand', 120) ?: null,
            'sku' => $this->text($r, 'sku', 60) ?: null,
            'availability' => in_array($r['availability'] ?? '', ['in_stock', 'out_of_stock', 'preorder'], true) ? $r['availability'] : 'in_stock',
            'specs' => $this->text($r, 'specs', 3000) ?: null,
        ], $rows('items')));

        $forms = $this->unique(array_map(fn (array $r) => [
            'id' => $this->id($r), 'name' => $this->text($r, 'name', 100),
            'submit_label' => $this->text($r, 'submit_label', 60), 'fields' => $this->fields($r),
        ], $rows('forms')));

        $pages = $this->pages($rows('pages'));
        $pageIds = array_column($pages, 'id');

        $types = require base_path('app/Config/blocks.php');
        $blocks = [];
        foreach ($rows('blocks') as $r) {
            $type = $this->text($r, 'type', 40);
            if (!isset($types[$type]) || !in_array((int) ($r['page_id'] ?? 0), $pageIds, true)) {
                continue;
            }
            $blocks[] = [
                'id' => $this->id($r), 'page_id' => (int) $r['page_id'], 'type' => $type,
                'width' => isset(BlockService::WIDTHS[$r['width'] ?? '']) ? $r['width'] : 'full',
                'data' => $this->blockData($types[$type]['fields'], $r),
                'position' => (int) ($r['position'] ?? 0), 'visible' => (int) !empty($r['visible']),
            ];
        }

        return ['categories' => $categories, 'items' => $items, 'forms' => $forms, 'pages' => $pages, 'blocks' => $this->unique($blocks)];
    }

    /** Valid unique addresses, and exactly one published home page. */
    private function pages(array $rows): array
    {
        $pages = [];
        $slugs = [];
        $homes = 0;
        foreach ($rows as $r) {
            $slug = $this->text($r, 'slug', 120);
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || in_array($slug, PageService::RESERVED, true) || isset($slugs[$slug])) {
                throw new InvalidArgumentException('رابط صفحة غير صالح في الملف');
            }
            $slugs[$slug] = true;
            $homes += $home = (int) !empty($r['is_home']);
            $pages[] = [
                'id' => $this->id($r), 'slug' => $slug, 'title' => $this->text($r, 'title', 200),
                'status' => $home || ($r['status'] ?? '') === 'published' ? 'published' : 'draft',
                'is_home' => $home, 'in_nav' => (int) !empty($r['in_nav']), 'position' => (int) ($r['position'] ?? 0),
                'seo_title' => $this->text($r, 'seo_title', 200), 'seo_description' => $this->text($r, 'seo_description', 300),
            ];
        }
        if ($homes !== 1) {
            throw new InvalidArgumentException('الملف يجب أن يحوي صفحة رئيسية واحدة');
        }
        return $this->unique($pages);
    }

    private function fields(array $row): string
    {
        $fields = [];
        foreach (array_slice((array) json_decode((string) ($row['fields'] ?? ''), true), 0, 20) as $f) {
            if (!is_array($f) || ($label = $this->text($f, 'label', 100)) === '') {
                continue;
            }
            $fields[] = [
                'label' => $label,
                'type' => isset(FormService::TYPES[$f['type'] ?? '']) ? $f['type'] : 'text',
                'required' => !empty($f['required']),
                'options' => array_values(array_filter((array) ($f['options'] ?? []), 'is_string')),
            ];
        }
        return (string) json_encode($fields, JSON_UNESCAPED_UNICODE);
    }

    /** Declared fields only; image fields keep plain upload names (they end up inside CSS url()). */
    private function blockData(array $fields, array $row): string
    {
        $data = (array) json_decode((string) ($row['data'] ?? ''), true);
        $out = [];
        foreach ($fields as $name => $def) {
            $value = $this->text($data, $name, 10000);
            if ($def[0] === 'image' || $def[0] === 'images') {
                $value = implode("\n", array_filter(explode("\n", $value), fn (string $v) => preg_match(self::IMAGE, $v) === 1));
            }
            $out[$name] = $value;
        }
        return (string) json_encode($out, JSON_UNESCAPED_UNICODE);
    }

    private function id(array $row): int
    {
        $id = (int) ($row['id'] ?? 0);
        if ($id < 1) {
            throw new InvalidArgumentException('بيانات الملف تالفة');
        }
        return $id;
    }

    private function unique(array $rows): array
    {
        if (count(array_unique(array_column($rows, 'id'))) !== count($rows)) {
            throw new InvalidArgumentException('بيانات الملف تالفة');
        }
        return $rows;
    }

    private function text(array $row, string $key, int $max): string
    {
        return is_scalar($row[$key] ?? null) ? mb_substr((string) $row[$key], 0, $max) : '';
    }
}
