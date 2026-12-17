<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Core\Uploader;
use App\Repositories\ItemRepository;

final class ItemService
{
    public function __construct(private ItemRepository $items = new ItemRepository())
    {
    }

    public function save(?int $id, Request $r): int
    {
        $title = $r->str('title', 200);
        if ($title === '') {
            throw new \RuntimeException('العنوان مطلوب.');
        }
        $old = $id ? $this->items->find($id) : null;
        $price = str_replace(',', '.', $r->str('price', 20));
        if ($price !== '' && (!is_numeric($price) || (float) $price < 0 || (float) $price > 99999999)) {
            throw new \RuntimeException('السعر غير صالح.');
        }
        $link = $r->str('link', 2000);
        if (mb_strlen($link) > 255) {
            throw new \RuntimeException('الرابط أطول من 255 حرفًا.');
        }
        $data = [
            'title' => $title,
            'description' => mb_substr(trim((string) $r->input('description', '')), 0, 5000),
            'price' => is_numeric($price) ? $price : null,
            'category_id' => (int) $r->input('category_id') ?: null,
            'featured' => $r->input('featured') ? 1 : 0,
            'active' => $r->input('active') ? 1 : 0,
            'orderable' => $r->input('orderable') ? 1 : 0,
            'position' => (int) $r->input('position', 0),
            'brand' => $r->str('brand', 120) ?: null,
            'sku' => $r->str('sku', 60) ?: null,
            'availability' => in_array($r->input('availability'), ['in_stock', 'out_of_stock', 'preorder'], true) ? $r->input('availability') : 'in_stock',
            'specs' => mb_substr(trim((string) $r->input('specs', '')), 0, 3000) ?: null,
            'link' => preg_match('#^https?://#i', $link) ? $link : null,
            'image' => $old['image'] ?? null,
        ];
        if ($new = Uploader::image($_FILES['image'] ?? [])) {
            Uploader::delete($old['image'] ?? null);
            $data['image'] = $new;
        } elseif ($r->input('clear_image')) {
            Uploader::delete($old['image'] ?? null);
            $data['image'] = null;
        }
        return $this->items->save($id, $data);
    }

    public function delete(int $id): void
    {
        if ($i = $this->items->find($id)) {
            Uploader::delete($i['image']);
            $this->items->delete($id);
        }
    }
}
