<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Services\BlockService;
use App\Services\FormService;
use App\Services\PageService;

/** Pages and their blocks — admin only. */
final class PageController extends BaseController
{
    private PageService $pages;
    private BlockService $blocks;

    public function __construct()
    {
        parent::__construct();
        $this->pages = new PageService();
        $this->blocks = new BlockService();
    }

    public function index(Request $r): Response
    {
        return $this->render('admin/pages', ['title' => 'الصفحات', 'pages' => $this->pages->all()]);
    }

    public function create(Request $r): Response
    {
        try {
            $id = $this->pages->create($r->str('title', 200));
        } catch (\InvalidArgumentException $e) {
            return $this->back('/admin/pages', $e->getMessage(), 'danger');
        }
        return Response::redirect("/admin/pages/$id");
    }

    public function edit(Request $r, string $id): Response
    {
        $page = $this->pages->find((int) $id);
        return $page ? $this->editor($page, $r->str('panel') === 'page' ? 'page' : null) : Response::redirect('/admin/pages');
    }

    /** The page as visitors see it, plus the editing tools; $panel is a block, "page" or nothing. */
    private function editor(array $page, array|string|null $panel): Response
    {
        $blocks = $this->pages->withContent($this->blocks->forPage($page['id'], false));
        return $this->render('admin/editor', [
            'title' => $page['title'],
            'page' => $page,
            'blocks' => $blocks,
            'panel' => $panel,
            'types' => $this->blocks->types(),
            'widths' => BlockService::WIDTHS,
            'templates' => $this->blocks->templatePreviews(),
            'sample' => $this->pages->withContent([['type' => 'items', 'data' => ['source' => 'all', 'limit' => '3']]])[0]['items'],
            'forms' => is_array($panel) && $panel['type'] === 'form' ? (new FormService())->all() : [],
        ]);
    }

    /** The public template with this page's blocks, drafts included. */
    public function preview(Request $r, string $id): Response
    {
        $page = $this->pages->find((int) $id);
        if (!$page) {
            return Response::redirect('/admin/pages');
        }
        return $this->render('pages/page', ['title' => $page['title'], 'page' => $page, 'blocks' => $this->pages->withContent($this->blocks->forPage($page['id']))]);
    }

    public function save(Request $r, string $id): Response
    {
        try {
            $this->pages->update((int) $id, $r->post);
        } catch (\InvalidArgumentException $e) {
            return $this->back("/admin/pages/$id?panel=page", $e->getMessage(), 'danger');
        }
        return $this->back("/admin/pages/$id", 'تم حفظ الصفحة.');
    }

    public function move(Request $r, string $id): Response
    {
        $this->pages->move((int) $id, $r->int('dir'));
        return Response::redirect('/admin/pages');
    }

    public function home(Request $r, string $id): Response
    {
        $this->pages->makeHome((int) $id);
        return $this->back('/admin/pages', 'تغيّرت الصفحة الرئيسية.');
    }

    public function delete(Request $r, string $id): Response
    {
        try {
            $this->pages->delete((int) $id);
        } catch (\InvalidArgumentException $e) {
            return $this->back('/admin/pages', $e->getMessage(), 'danger');
        }
        return $this->back('/admin/pages', 'تم الحذف.');
    }

    public function addBlock(Request $r, string $id): Response
    {
        if (!$this->pages->find((int) $id)) {
            return Response::redirect('/admin/pages');
        }
        // "after" is a block id, 0 for the top; absent means the end.
        $after = ($raw = $r->str('after', 20)) === '' ? null : (int) $raw;
        try {
            $ids = $this->blocks->addTemplate((int) $id, $r->str('template', 40), $after);
        } catch (\InvalidArgumentException $e) {
            return $this->back("/admin/pages/$id", $e->getMessage(), 'danger');
        }
        // One element: open its fields. A section: show it in place.
        return Response::redirect(count($ids) === 1 ? "/admin/blocks/{$ids[0]}" : $this->anchor($this->blocks->find($ids[0])));
    }

    public function editBlock(Request $r, string $id): Response
    {
        $block = $this->blocks->find((int) $id);
        $page = $block ? $this->pages->find($block['page_id']) : null;
        return $page ? $this->editor($page, $block) : Response::redirect('/admin/pages');
    }

    public function saveBlock(Request $r, string $id): Response
    {
        $block = $this->blocks->find((int) $id);
        if (!$block) {
            return Response::redirect('/admin/pages');
        }
        try {
            $this->blocks->update($block['id'], $r->post, $r->files);
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            return $this->back("/admin/blocks/$id", $e->getMessage(), 'danger');
        }
        return $this->back($this->anchor($block), 'تم الحفظ.');
    }

    public function moveBlock(Request $r, string $id): Response
    {
        return $this->onBlock((int) $id, fn () => $this->blocks->move((int) $id, $r->int('dir')));
    }

    public function toggleBlock(Request $r, string $id): Response
    {
        return $this->onBlock((int) $id, fn () => $this->blocks->toggle((int) $id));
    }

    public function duplicateBlock(Request $r, string $id): Response
    {
        return $this->onBlock((int) $id, fn () => $this->blocks->duplicate((int) $id));
    }

    public function deleteBlock(Request $r, string $id): Response
    {
        return $this->onBlock((int) $id, fn () => $this->blocks->delete((int) $id));
    }

    /** Runs an action and returns to the same spot in the editor. */
    private function onBlock(int $id, callable $action): Response
    {
        $block = $this->blocks->find($id);
        if (!$block) {
            return Response::redirect('/admin/pages');
        }
        $action();
        return Response::redirect($this->anchor($block));
    }

    private function anchor(array $block): string
    {
        return "/admin/pages/{$block['page_id']}#b{$block['id']}";
    }
}
