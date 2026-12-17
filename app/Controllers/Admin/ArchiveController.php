<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Services\ArchiveService;

/** Download the site as one file, or replace it with one — admin only. */
final class ArchiveController extends BaseController
{
    public function index(Request $r): Response
    {
        return $this->render('admin/transfer', ['title' => 'نقل الموقع']);
    }

    public function export(Request $r): Response
    {
        try {
            $path = (new ArchiveService())->export();
        } catch (\InvalidArgumentException $e) {
            return $this->back('/admin/transfer', $e->getMessage(), 'danger');
        }
        $body = (string) file_get_contents($path);
        unlink($path);
        return new Response($body, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="site-' . date('Y-m-d') . '.zip"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function import(Request $r): Response
    {
        if (!$r->input('confirm')) {
            return $this->back('/admin/transfer', 'أكّد استبدال محتوى الموقع أولًا', 'danger');
        }
        $upload = $_FILES['archive'] ?? [];
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            return $this->back('/admin/transfer', 'اختر ملف zip لا يتجاوز 16 ميجابايت', 'danger');
        }
        try {
            (new ArchiveService())->import($upload['tmp_name']);
        } catch (\InvalidArgumentException $e) {
            return $this->back('/admin/transfer', $e->getMessage(), 'danger');
        }
        return $this->back('/admin/transfer', 'تم استيراد الموقع.');
    }
}
