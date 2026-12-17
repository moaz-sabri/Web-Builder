<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Page;
use App\Repositories\ItemRepository;
use App\Repositories\PageRepository;
use InvalidArgumentException;

final class PageService
{
    /** Paths owned by the application: a page can never take them. */
    public const RESERVED = ['admin', 'items', 'inquire', 'track', 'api', 'forms', 'icons', 'assets', 'uploads', 'fonts', 'showcase'];

    public function __construct(
        private PageRepository $repo = new PageRepository(),
        private BlockService $blocks = new BlockService(),
    ) {
    }

    /** @return array{page:array,blocks:list<array>}|null */
    public function home(): ?array
    {
        return $this->withBlocks($this->repo->home());
    }

    /** @return array{page:array,blocks:list<array>}|null published pages only */
    public function bySlug(string $slug): ?array
    {
        return $this->withBlocks($this->repo->findPublished($slug));
    }

    /** @return array{0:string,1:array}|null path and form of a visible form block on a published page */
    public function formBlock(int $blockId): ?array
    {
        $block = $this->blocks->find($blockId);
        if (!$block || $block['type'] !== 'form' || !$block['visible']) {
            return null;
        }
        $page = $this->repo->find($block['page_id']);
        $form = (new FormService())->find((int) $block['data']['form_id']);
        if (!$page || $page['status'] !== 'published' || !$form) {
            return null;
        }
        return [$page['is_home'] ? '/' : '/' . $page['slug'], $form];
    }

    /** @return array{0:string,1:string}|null path and ordered name of a visible order block on a published page */
    public function orderBlock(int $blockId): ?array
    {
        $block = $this->blocks->find($blockId);
        if (!$block || $block['type'] !== 'order' || !$block['visible'] || $block['data']['title'] === '') {
            return null;
        }
        $page = $this->repo->find($block['page_id']);
        return $page && $page['status'] === 'published' ? [$page['is_home'] ? '/' : '/' . $page['slug'], $block['data']['title']] : null;
    }

    /** @return list<array> pages shown in the site menu */
    public function navigation(): array
    {
        return array_map(fn (Page $p) => $p->toArray(), array_values(array_filter($this->repo->published(true), fn (Page $p) => !$p['is_home'])));
    }

    /** @return list<array> published pages other than the home page */
    public function listed(): array
    {
        return array_map(fn (Page $p) => $p->toArray(), array_values(array_filter($this->repo->published(), fn (Page $p) => !$p['is_home'])));
    }

    public function find(int $id): ?array
    {
        return $this->repo->find($id)?->toArray();
    }

    /** @return list<array> every page in menu order */
    public function all(): array
    {
        return array_map(fn (Page $p) => $p->toArray(), $this->repo->all());
    }

    /** A blank slug gets a free "page-N" (Arabic titles have no Latin form). */
    public function create(string $title, string $slug = '', bool $published = false, bool $home = false, bool $inNav = false): int
    {
        if ($slug === '') {
            for ($n = $this->repo->count() + 1; $this->repo->slugExists($slug = "page-$n"); $n++);
        }
        return $this->repo->create([
            'title' => $this->title($title), 'slug' => $this->slug($slug), 'status' => $published ? 'published' : 'draft',
            'is_home' => (int) $home, 'in_nav' => (int) $inNav,
        ]);
    }

    /** The home page stays published. */
    public function update(int $id, array $input): void
    {
        $page = $this->repo->find($id) ?? throw new InvalidArgumentException('الصفحة غير موجودة');
        $this->repo->update($id, [
            'title' => $this->title((string) ($input['title'] ?? '')),
            'slug' => $this->slug((string) ($input['slug'] ?? ''), $id),
            'status' => $page['is_home'] || !empty($input['published']) ? 'published' : 'draft',
            'in_nav' => (int) !empty($input['in_nav']),
            'seo_title' => mb_substr(trim((string) ($input['seo_title'] ?? '')), 0, 200),
            'seo_description' => mb_substr(trim((string) ($input['seo_description'] ?? '')), 0, 300),
        ]);
    }

    public function makeHome(int $id): void
    {
        if ($this->repo->find($id)) {
            $this->repo->setHome($id);
        }
    }

    public function move(int $id, int $direction): void
    {
        $ids = array_map(fn (Page $p) => (int) $p['id'], $this->repo->all());
        $from = array_search($id, $ids, true);
        if ($from === false || !isset($ids[$to = $from + ($direction <=> 0)])) {
            return;
        }
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
        $this->repo->reorder($ids);
    }

    public function delete(int $id): void
    {
        $page = $this->repo->find($id);
        if (!$page) {
            return;
        }
        if ($page['is_home']) {
            throw new InvalidArgumentException('لا يمكن حذف الصفحة الرئيسية');
        }
        $this->blocks->deleteForPage($id);
        $this->repo->delete($id);
    }

    private function title(string $title): string
    {
        $title = mb_substr(trim($title), 0, 200);
        if ($title === '') {
            throw new InvalidArgumentException('العنوان مطلوب');
        }
        return $title;
    }

    private function slug(string $slug, int $exceptId = 0): string
    {
        $slug = strtolower(trim($slug));
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 120 || in_array($slug, self::RESERVED, true)) {
            throw new InvalidArgumentException('رابط الصفحة: أحرف إنجليزية وأرقام وشرطة فقط');
        }
        if ($this->repo->slugExists($slug, $exceptId)) {
            throw new InvalidArgumentException('رابط الصفحة مستخدم');
        }
        return $slug;
    }

    /**
     * First install: a published home page with the ready blocks of the site type.
     *
     * @param list<array{0:string,1:array<string,string>}> $blocks
     */
    public function seedHome(array $blocks): void
    {
        if ($this->repo->count() > 0) {
            return;
        }
        $id = $this->create('الرئيسية', 'home', published: true, home: true);
        foreach ($blocks as [$type, $data]) {
            $this->blocks->add($id, $type, $data);
        }
    }

    private function withBlocks(?Page $page): ?array
    {
        return $page ? ['page' => $page->toArray(), 'blocks' => $this->withContent($this->blocks->forPage((int) $page['id']))] : null;
    }

    /** Adds what a block shows from elsewhere: the chosen form (null once deleted), or catalog items. */
    public function withContent(array $blocks): array
    {
        $forms = new FormService();
        $items = new ItemRepository();
        return array_map(fn (array $b) => match ($b['type']) {
            'form' => $b + ['form' => $forms->find((int) $b['data']['form_id'])],
            'items' => $b + ['items' => array_map(
                fn ($item) => $item->toArray(),
                $items->list(true, null, $b['data']['source'] === 'featured', (int) $b['data']['limit']),
            )],
            default => $b,
        }, $blocks);
    }
}
