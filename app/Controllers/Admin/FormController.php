<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\FormRepository;
use App\Services\FormService;

/** Form designer and inbox — admin only. */
final class FormController extends BaseController
{
    private FormService $forms;

    public function __construct()
    {
        parent::__construct();
        $this->forms = new FormService();
    }

    public function index(Request $r): Response
    {
        return $this->render('admin/forms', ['title' => 'الفورمات', 'forms' => $this->forms->all(), 'new' => (new FormRepository())->newCounts()]);
    }

    public function create(Request $r): Response
    {
        try {
            $id = $this->forms->create($r->str('name', 100));
        } catch (\InvalidArgumentException $e) {
            return $this->back('/admin/forms', $e->getMessage(), 'danger');
        }
        return Response::redirect("/admin/forms/$id");
    }

    public function edit(Request $r, string $id): Response
    {
        $form = $this->forms->find((int) $id);
        if (!$form) {
            return Response::redirect('/admin/forms');
        }
        return $this->render('admin/form-edit', ['title' => $form['name'], 'form' => $form, 'types' => FormService::TYPES, 'entries' => $this->forms->entries($form['id'])]);
    }

    public function save(Request $r, string $id): Response
    {
        try {
            $this->forms->update((int) $id, $r->post);
        } catch (\InvalidArgumentException $e) {
            return $this->back("/admin/forms/$id", $e->getMessage(), 'danger');
        }
        return $this->back("/admin/forms/$id", 'تم حفظ الفورم.');
    }

    public function delete(Request $r, string $id): Response
    {
        $this->forms->delete((int) $id);
        return $this->back('/admin/forms', 'تم الحذف.');
    }

    public function toggleEntry(Request $r, string $id): Response
    {
        return $this->toForm($this->forms->toggleEntry((int) $id));
    }

    public function deleteEntry(Request $r, string $id): Response
    {
        return $this->toForm($this->forms->deleteEntry((int) $id));
    }

    private function toForm(?int $formId): Response
    {
        return Response::redirect($formId ? "/admin/forms/$formId#entries" : '/admin/forms');
    }
}
