<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Uploader;
use App\Repositories\ArchiveRepository;
use InvalidArgumentException;
use Phar;
use PharData;

/**
 * The site as one zip: site.json (settings and content) plus the uploaded images it shows.
 * Uses PharData, so no PHP zip extension is needed. An imported file is untrusted input:
 * every value is re-validated and only real WebP images with plain names are written.
 */
final class ArchiveService
{
    private const FORMAT = 1;
    private const MANIFEST = 'site.json';
    private const IMAGE = '#^uploads/[A-Za-z0-9_-]+\.webp$#';
    private const MAX_JSON = 5 * 1024 * 1024;
    private const MAX_IMAGE = 6 * 1024 * 1024;
    private const MAX_IMAGES_TOTAL = 64 * 1024 * 1024;

    public function __construct(private ArchiveRepository $repo = new ArchiveRepository())
    {
    }

    /** @return string path of a new zip; the caller removes it */
    public function export(): string
    {
        $tables = [];
        foreach (ArchiveRepository::TABLES as $table) {
            $tables[$table] = $this->repo->rows($table);
        }
        $settings = (new SettingsService())->all();
        $settings = array_intersect_key($settings, require base_path('app/Config/settings.php'));

        $path = $this->tempPath();
        $zip = new PharData($path, 0, null, Phar::ZIP);
        $zip->addFromString(self::MANIFEST, (string) json_encode(
            ['format' => self::FORMAT, 'settings' => $settings, 'tables' => $tables],
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT,
        ));
        $total = 0;
        foreach ($this->references($settings, $tables) as $file) {
            $source = base_path('public/' . $file);
            if (!is_file($source)) {
                continue;
            }
            if (($total += (int) filesize($source)) > self::MAX_IMAGES_TOTAL) {
                unset($zip);
                unlink($path);
                throw new InvalidArgumentException('صور الموقع أكبر من حد التصدير (64 ميجابايت)');
            }
            $zip->addFromString($file, (string) file_get_contents($source));
        }
        return $path;
    }

    /** Replaces the site's content and settings with the archive's. The account stays. */
    public function import(string $file): void
    {
        $path = $this->tempPath();   // PharData picks the format from the extension
        if (!is_file($file) || !copy($file, $path)) {
            throw new InvalidArgumentException('تعذّرت قراءة الملف');
        }
        try {
            $this->load(new PharData($path));
        } catch (\UnexpectedValueException | \PharException) {
            throw new InvalidArgumentException('الملف ليس zip صالحًا');
        } finally {
            unlink($path);
        }
    }

    private function load(PharData $zip): void
    {
        if (!isset($zip[self::MANIFEST]) || $zip[self::MANIFEST]->getSize() > self::MAX_JSON) {
            throw new InvalidArgumentException('الملف ليس تصديرًا لموقع');
        }
        $data = json_decode($zip[self::MANIFEST]->getContent(), true);
        if (!is_array($data) || ($data['format'] ?? null) !== self::FORMAT || !is_array($data['settings'] ?? null)) {
            throw new InvalidArgumentException('صيغة الملف غير مدعومة');
        }
        $tables = (new ArchiveRows())->clean((array) ($data['tables'] ?? []));
        $defaults = require base_path('app/Config/settings.php');
        $settings = array_merge($defaults, array_intersect_key(array_filter($data['settings'], 'is_scalar'), $defaults));
        if ($settings['logo'] !== '' && !preg_match(self::IMAGE, (string) $settings['logo'])) {
            $settings['logo'] = '';
        }

        // Read and check every image before anything changes.
        $images = [];
        $total = 0;
        foreach ($this->references($settings, $tables) as $name) {
            if (!isset($zip[$name])) {
                continue;
            }
            $size = $zip[$name]->getSize();
            if ($size > self::MAX_IMAGE || ($total += $size) > self::MAX_IMAGES_TOTAL) {
                throw new InvalidArgumentException('صور الملف أكبر من الحد المسموح');
            }
            $bytes = $zip[$name]->getContent();
            if ((@getimagesizefromstring($bytes)['mime'] ?? '') !== 'image/webp') {
                throw new InvalidArgumentException('الملف يحوي صورة غير صالحة: ' . $name);
            }
            $images[$name] = $bytes;
        }

        $old = [];
        foreach (ArchiveRepository::TABLES as $table) {
            $old[$table] = $this->repo->rows($table);
        }
        $oldFiles = $this->references((new SettingsService())->all(), $old);

        $this->repo->replace($tables, fn () => (new SettingsService())->save($settings));

        if ($images && !is_dir(base_path('public/uploads'))) {
            mkdir(base_path('public/uploads'), 0755, true);
        }
        foreach ($images as $name => $bytes) {
            if (file_put_contents(base_path('public/' . $name), $bytes) === false) {
                throw new InvalidArgumentException('تعذّر حفظ الصور: تحقّق من صلاحيات public/uploads');
            }
        }
        foreach (array_diff($oldFiles, $this->references($settings, $tables)) as $name) {
            Uploader::delete($name);
        }
        Cache::flush();
    }

    /** @return list<string> images shown by the logo, the items and the blocks */
    private function references(array $settings, array $tables): array
    {
        $values = [(string) ($settings['logo'] ?? '')];
        foreach ($tables['items'] ?? [] as $item) {
            $values[] = (string) ($item['image'] ?? '');
        }
        foreach ($tables['blocks'] ?? [] as $block) {
            foreach ((array) json_decode((string) ($block['data'] ?? ''), true) as $value) {
                array_push($values, ...explode("\n", (string) $value));
            }
        }
        return array_values(array_unique(array_filter($values, fn (string $v) => preg_match(self::IMAGE, $v) === 1)));
    }

    private function tempPath(): string
    {
        return sys_get_temp_dir() . '/site-' . bin2hex(random_bytes(8)) . '.zip';
    }
}
