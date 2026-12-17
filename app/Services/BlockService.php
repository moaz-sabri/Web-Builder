<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Uploader;
use App\Models\Block;
use App\Repositories\BlockRepository;
use InvalidArgumentException;

/** Block data is shaped by app/Config/blocks.php: only declared fields are stored or rendered. */
final class BlockService
{
    public const WIDTHS = ['full' => 'كامل', 'half' => 'نصف', 'third' => 'ثلث'];

    private const MAX_IMAGES = 12;

    private array $types;

    public function __construct(private BlockRepository $repo = new BlockRepository())
    {
        $this->types = require base_path('app/Config/blocks.php');
    }

    public function types(): array
    {
        return $this->types;
    }

    /** @param int|null $after block id to follow; 0 = top of the page, null = end */
    public function add(int $pageId, string $type, array $data = [], string $width = 'full', ?int $after = null): int
    {
        if (!isset($this->types[$type])) {
            throw new InvalidArgumentException('نوع بلوك غير معروف');
        }
        $id = $this->repo->create($pageId, $type, $this->clean($type, $data), $this->width($width));
        if ($after !== null) {
            $this->place($pageId, $id, $after);
        }
        return $id;
    }

    /** @return array<string,list<array{0:string,1:list<array>}>> ready templates by block type, plus "sections" */
    public function templates(): array
    {
        return require base_path('app/Config/block-templates.php');
    }

    /**
     * Adds the blocks of a ready template, in order.
     *
     * @param string $key "<group>.<index>" from app/Config/block-templates.php
     * @return list<int> ids of the new blocks
     */
    public function addTemplate(int $pageId, string $key, ?int $after = null): array
    {
        [$group, $index] = array_pad(explode('.', $key, 2), 2, '');
        $template = ctype_digit($index) ? ($this->templates()[$group][(int) $index] ?? null) : null;
        if (!$template) {
            throw new InvalidArgumentException('قالب غير معروف');
        }
        $ids = [];
        foreach ($template[1] as $block) {
            $after = $this->add($pageId, $block[0], $block[1], $block[2] ?? 'full', $after);
            $ids[] = $after;
        }
        return $ids;
    }

    /** The blocks of every template, shaped like stored ones, for the picker's thumbnails. */
    public function templatePreviews(): array
    {
        $out = [];
        foreach ($this->templates() as $group => $list) {
            foreach ($list as $i => [$name, $blocks]) {
                $out[$group]["$group.$i"] = ['name' => $name, 'blocks' => array_map(fn (array $b) => [
                    'id' => 0, 'type' => $b[0], 'width' => $b[2] ?? 'full', 'data' => $this->clean($b[0], $b[1]),
                ], $blocks)];
            }
        }
        return $out;
    }

    /** @return array{id:int,page_id:int,type:string,width:string,visible:bool,data:array<string,string>}|null */
    public function find(int $id): ?array
    {
        $block = $this->repo->find($id);
        return $block && isset($this->types[$block['type']]) ? $this->hydrate($block) : null;
    }

    /** @return list<array> blocks of a known type, in order */
    public function forPage(int $pageId, bool $onlyVisible = true): array
    {
        $blocks = array_filter($this->repo->forPage($pageId, $onlyVisible), fn (Block $b) => isset($this->types[$b['type']]));
        return array_values(array_map($this->hydrate(...), $blocks));
    }

    /**
     * Saves the editor form. Image fields come from $files (upload) or "<name>_remove";
     * anything else the form sends for them is ignored.
     */
    public function update(int $id, array $input, array $files = []): void
    {
        $block = $this->find($id) ?? throw new InvalidArgumentException('البلوك غير موجود');
        $data = $block['data'];
        $old = [];
        // Checked before any file is stored: a picture over the limit is never dropped in silence.
        foreach ($this->types[$block['type']]['fields'] as $name => $def) {
            if ($def[0] !== 'images') {
                continue;
            }
            $kept = array_diff($this->paths($data[$name]), (array) ($input[$name . '_remove'] ?? []));
            $new = array_filter($this->uploads($files[$name] ?? []), fn (array $f) => ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
            if (count($kept) + count($new) > self::MAX_IMAGES) {
                throw new InvalidArgumentException('الحد الأقصى ' . self::MAX_IMAGES . ' صورة. احذف بعض الصور أو ارفع عددًا أقل.');
            }
        }
        foreach ($this->types[$block['type']]['fields'] as $name => $def) {
            if ($def[0] === 'images') {
                $kept = array_diff($this->paths($data[$name]), (array) ($input[$name . '_remove'] ?? []));
                $added = [];
                foreach ($this->uploads($files[$name] ?? []) as $file) {
                    if (($path = Uploader::image($file)) !== null) {
                        $added[] = $path;
                    }
                }
                array_push($old, ...array_diff($this->paths($data[$name]), $kept));
                $data[$name] = implode("\n", [...$kept, ...$added]);
                continue;
            }
            if ($def[0] !== 'image') {
                $data[$name] = $input[$name] ?? '';
                continue;
            }
            $new = Uploader::image($files[$name] ?? []);
            if ($new !== null || !empty($input[$name . '_remove'])) {
                $old[] = $data[$name];
                $data[$name] = $new ?? '';
            }
        }
        $this->repo->update($id, $this->clean($block['type'], $data), $this->width((string) ($input['width'] ?? $block['width'])));
        $this->release($old);
    }

    public function move(int $id, int $direction): void
    {
        $block = $this->repo->find($id);
        if (!$block) {
            return;
        }
        $ids = $this->ids((int) $block['page_id']);
        $from = (int) array_search($id, $ids, true);
        $to = $from + ($direction <=> 0);
        if (isset($ids[$to])) {
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            $this->repo->reorder($ids);
        }
    }

    /** @return int|null id of the copy, placed right after the original */
    public function duplicate(int $id): ?int
    {
        $block = $this->find($id);
        if (!$block) {
            return null;
        }
        $copy = $this->repo->create($block['page_id'], $block['type'], $block['data'], $block['width'], (int) $block['visible']);
        $this->place($block['page_id'], $copy, $id);
        return $copy;
    }

    public function toggle(int $id): void
    {
        if ($block = $this->repo->find($id)) {
            $this->repo->setVisible($id, !$block['visible']);
        }
    }

    public function delete(int $id): void
    {
        $block = $this->find($id);
        $this->repo->delete($id);
        if ($block) {
            $this->release($this->files($block));
        }
    }

    public function deleteForPage(int $pageId): void
    {
        $files = array_merge([], ...array_map($this->files(...), $this->forPage($pageId, false)));
        $this->repo->deleteForPage($pageId);
        $this->release($files);
    }

    private function files(array $block): array
    {
        $paths = [];
        foreach ($this->types[$block['type']]['fields'] as $name => $def) {
            if ($def[0] === 'image' || $def[0] === 'images') {
                array_push($paths, ...$this->paths($block['data'][$name]));
            }
        }
        return $paths;
    }

    /** @return list<string> */
    private function paths(string $value): array
    {
        return $value === '' ? [] : explode("\n", $value);
    }

    /** Turns PHP's name[] upload arrays into one entry per file. */
    private function uploads(array $files): array
    {
        $out = [];
        foreach ((array) ($files['name'] ?? []) as $i => $name) {
            $out[] = array_combine(array_keys($files), array_map(fn ($v) => ((array) $v)[$i], array_values($files)));
        }
        return $out;
    }

    private function isUpload(string $path): bool
    {
        return str_starts_with($path, 'uploads/') && !str_contains($path, '..');
    }

    /** Deletes uploads no block shows any more. */
    private function release(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            if (!$this->repo->usesFile($path)) {
                Uploader::delete($path);
            }
        }
    }

    private function place(int $pageId, int $id, int $after): void
    {
        $ids = array_values(array_diff($this->ids($pageId), [$id]));
        $at = $after === 0 ? 0 : array_search($after, $ids, true);
        if ($at === false) {
            return;
        }
        array_splice($ids, $after === 0 ? 0 : $at + 1, 0, [$id]);
        $this->repo->reorder($ids);
    }

    /** @return list<int> */
    private function ids(int $pageId): array
    {
        return array_map(fn (Block $b) => (int) $b['id'], $this->repo->forPage($pageId, false));
    }

    private function width(string $width): string
    {
        return isset(self::WIDTHS[$width]) ? $width : 'full';
    }

    private function hydrate(Block $b): array
    {
        return [
            'id' => (int) $b['id'],
            'page_id' => (int) $b['page_id'],
            'type' => (string) $b['type'],
            'width' => (string) $b['width'],
            'visible' => (bool) $b['visible'],
            'data' => $data = $this->clean((string) $b['type'], json_decode((string) $b['data'], true) ?: []),
            'empty' => $this->isEmpty((string) $b['type'], $data),
        ];
    }

    /** A block with content fields, none of them filled. Blocks made of choices only are never empty. */
    private function isEmpty(string $type, array $data): bool
    {
        $content = array_filter($this->types[$type]['fields'], fn (array $def) => $def[0] !== 'select');
        return $content !== [] && array_filter(array_intersect_key($data, $content), fn (string $v) => $v !== '') === [];
    }

    /** @return array<string,string> every declared field, validated */
    private function clean(string $type, array $data): array
    {
        $out = [];
        foreach ($this->types[$type]['fields'] as $name => $def) {
            $value = is_scalar($data[$name] ?? null) ? trim((string) $data[$name]) : '';
            $out[$name] = match ($def[0]) {
                'select' => isset($def[2][$value]) ? $value : (string) array_key_first($def[2]),
                'image' => $this->isUpload($value) ? $value : '',
                'images' => implode("\n", array_slice(array_filter($this->paths($value), $this->isUpload(...)), 0, self::MAX_IMAGES)),
                'form' => ctype_digit($value) && $value !== '0' ? $value : '',
                'url' => preg_match('#^(https?://|/(?![/\\\\])|\#|mailto:|tel:)#i', $value) ? mb_substr($value, 0, 500) : '',
                'textarea' => mb_substr($value, 0, 10000),
                default => mb_substr($value, 0, 300),
            };
        }
        return $out;
    }
}
