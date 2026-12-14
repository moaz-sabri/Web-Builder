<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Core\Uploader;
use App\Models\Section;
use App\Repositories\SectionRepository;

final class SectionService
{
    private array $schema;

    public function __construct(private SectionRepository $repo = new SectionRepository())
    {
        $this->schema = require base_path('app/Config/sections.php');
    }

    public function schema(): array
    {
        return $this->schema;
    }

    /** Landing sections for the public page, with decoded data. */
    public function visible(): array
    {
        return array_map(fn ($s) => $this->hydrate($s), $this->repo->all(true));
    }

    public function all(): array
    {
        return array_map(fn ($s) => $this->hydrate($s), $this->repo->all());
    }

    public function find(int $id): ?Section
    {
        $s = $this->repo->find($id);
        return $s ? $this->hydrate($s) : null;
    }

    private function hydrate(Section $s): Section
    {
        $data = json_decode((string) $s['data'], true) ?: [];
        // Every declared field always exists, so templates never hit a missing key.
        foreach ($this->schema[$s['type']]['fields'] ?? [] as $name => $def) {
            $data[$name] ??= match ($def[0]) {
                'lines', 'images' => [],
                'number' => 6,
                'select' => (string) array_key_first($def[2]),
                default => '',
            };
        }
        $s['data'] = $data;
        return $s;
    }

    public function add(string $type, ?string $title = null): int
    {
        if (!isset($this->schema[$type])) {
            throw new \InvalidArgumentException('نوع قسم غير معروف');
        }
        return $this->repo->create($type, $title ?? $this->schema[$type]['label'], $this->schema[$type]['defaults'] ?? []);
    }

    /** Seed starting sections for a site type. */
    public function seedFor(array $types): void
    {
        foreach ($types as $t) {
            $this->add($t);
        }
    }

    public function updateFromRequest(int $id, Request $r): void
    {
        $s = $this->find($id);
        if (!$s) {
            return;
        }
        $fields = $this->schema[$s['type']]['fields'];
        $data = $s['data'];
        foreach ($fields as $name => $def) {
            [$kind, , $extra] = $def + [2 => null];
            $in = $r->post['f'][$name] ?? null;
            switch ($kind) {
                case 'image':
                    $new = Uploader::image($_FILES['file_' . $name] ?? []);
                    if ($new) {
                        Uploader::delete($data[$name] ?? null);
                        $data[$name] = $new;
                    } elseif (!empty($r->post['clear_' . $name])) {
                        Uploader::delete($data[$name] ?? null);
                        $data[$name] = '';
                    }
                    break;
                case 'images':
                    $keep = array_values(array_diff($data[$name] ?? [], (array) ($r->post['remove_' . $name] ?? [])));
                    foreach (array_diff($data[$name] ?? [], $keep) as $gone) {
                        Uploader::delete($gone);
                    }
                    foreach ($this->normalizeFiles($_FILES['file_' . $name] ?? []) as $file) {
                        if ($p = Uploader::image($file)) {
                            $keep[] = $p;
                        }
                    }
                    $data[$name] = $keep;
                    break;
                case 'lines':
                    $data[$name] = $this->parseLines((string) $in, count($extra ?? [1]));
                    break;
                case 'select':
                    $data[$name] = array_key_exists((string) $in, $extra) ? (string) $in : array_key_first($extra);
                    break;
                case 'number':
                    $data[$name] = max(1, min(60, (int) $in));
                    break;
                case 'url':
                    $data[$name] = $this->safeUrl((string) $in);
                    break;
                default:
                    $data[$name] = mb_substr(trim((string) $in), 0, 3000);
            }
        }
        $this->repo->update($id, [
            'title' => mb_substr(trim((string) $r->input('title', $s['title'])), 0, 200),
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'enabled' => $r->input('enabled') ? 1 : 0,
        ]);
    }

    public function delete(int $id): void
    {
        if ($s = $this->find($id)) {
            foreach ($this->schema[$s['type']]['fields'] as $n => $d) {
                if ($d[0] === 'image') {
                    Uploader::delete($s['data'][$n] ?? null);
                } elseif ($d[0] === 'images') {
                    array_map([Uploader::class, 'delete'], $s['data'][$n] ?? []);
                }
            }
            $this->repo->delete($id);
        }
    }

    public function move(int $id, int $dir): void
    {
        $this->repo->move($id, $dir);
    }

    public function linesToText(array $rows): string
    {
        return implode("\n", array_map(fn ($r) => implode(' | ', (array) $r), $rows));
    }

    private function parseLines(string $text, int $cols): array
    {
        $out = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, $cols));
            $out[] = array_pad($parts, $cols, '');
        }
        return array_slice($out, 0, 50);
    }

    private function safeUrl(string $u): string
    {
        $u = trim($u);
        return ($u === '' || preg_match('#^(https?://|/|\#|mailto:|tel:)#i', $u)) ? mb_substr($u, 0, 500) : '';
    }

    private function normalizeFiles(array $f): array
    {
        if (!isset($f['name']) || !is_array($f['name'])) {
            return [];
        }
        $out = [];
        foreach ($f['name'] as $i => $_) {
            $out[] = ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $out;
    }
}
