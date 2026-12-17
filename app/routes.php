<?php
// Every route of the site. Handlers: [Controller::class, 'method'].
declare(strict_types=1);

use App\Controllers\Admin\AdminController;
use App\Controllers\Admin\ArchiveController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\FormController;
use App\Controllers\Admin\PageController;
use App\Controllers\SiteController;
use App\Core\{Request, Response, Router};
use App\Middleware\{AdminOnly, RequireSetup};
use App\Services\{InstallService, SeoService};

return static function (Router $r): void {
    (new InstallService())->ensureSchema();   // cheap check per request; self-heals after a DB reset

    $r->notFound(fn (Request $req): Response => Response::view('pages/404', ['seo' => SeoService::noindex()], 404));


    // Setup comes first: until an admin exists, every other page redirects here.
    $r->get('/admin/setup', [AuthController::class, 'setupForm']);
    $r->post('/admin/setup', [AuthController::class, 'setup']);

    $r->group('', [RequireSetup::class], function (Router $r): void {
        $r->get('/', [SiteController::class, 'home']);
        $r->get('/items', [SiteController::class, 'items']);
        $r->get('/items/{id}', [SiteController::class, 'item']);
        $r->post('/inquire', [SiteController::class, 'inquire']);
        $r->get('/track/{code}', [SiteController::class, 'track']);
        $r->post('/forms/{id}', [SiteController::class, 'form']);
        $r->get('/robots.txt', [SiteController::class, 'robots']);
        $r->get('/sitemap.xml', [SiteController::class, 'sitemap']);
        $r->get('/manifest.webmanifest', [SiteController::class, 'manifest']);
        $r->get('/icons/icon-{size}.png', [SiteController::class, 'icon']);

        $r->get('/admin/login', [AuthController::class, 'loginForm']);
        $r->post('/admin/login', [AuthController::class, 'login']);

        $r->group('/admin', [AdminOnly::class], function (Router $r): void {
            $r->post('/logout', [AuthController::class, 'logout']);

            $r->get('', [AdminController::class, 'dashboard']);
            $r->get('/help', [AdminController::class, 'help']);
            $r->get('/settings', [AdminController::class, 'settingsForm']);
            $r->post('/settings', [AdminController::class, 'settingsSave']);
            $r->post('/password', [AdminController::class, 'password']);

            $r->get('/transfer', [ArchiveController::class, 'index']);
            $r->get('/transfer/export', [ArchiveController::class, 'export']);
            $r->post('/transfer/import', [ArchiveController::class, 'import']);

            $r->get('/pages', [PageController::class, 'index']);
            $r->post('/pages', [PageController::class, 'create']);
            $r->get('/pages/{id}', [PageController::class, 'edit']);
            $r->get('/pages/{id}/preview', [PageController::class, 'preview']);
            $r->post('/pages/{id}', [PageController::class, 'save']);
            $r->post('/pages/{id}/move', [PageController::class, 'move']);
            $r->post('/pages/{id}/home', [PageController::class, 'home']);
            $r->post('/pages/{id}/delete', [PageController::class, 'delete']);
            $r->post('/pages/{id}/blocks', [PageController::class, 'addBlock']);

            $r->get('/blocks/{id}', [PageController::class, 'editBlock']);
            $r->post('/blocks/{id}', [PageController::class, 'saveBlock']);
            $r->post('/blocks/{id}/move', [PageController::class, 'moveBlock']);
            $r->post('/blocks/{id}/toggle', [PageController::class, 'toggleBlock']);
            $r->post('/blocks/{id}/duplicate', [PageController::class, 'duplicateBlock']);
            $r->post('/blocks/{id}/delete', [PageController::class, 'deleteBlock']);

            $r->get('/forms', [FormController::class, 'index']);
            $r->post('/forms', [FormController::class, 'create']);
            $r->get('/forms/{id}', [FormController::class, 'edit']);
            $r->post('/forms/{id}', [FormController::class, 'save']);
            $r->post('/forms/{id}/delete', [FormController::class, 'delete']);
            $r->post('/form-entries/{id}/toggle', [FormController::class, 'toggleEntry']);
            $r->post('/form-entries/{id}/delete', [FormController::class, 'deleteEntry']);

            $r->get('/items', [AdminController::class, 'items']);
            $r->post('/items', [AdminController::class, 'itemSave']);
            $r->get('/items/{id}', [AdminController::class, 'itemForm']);
            $r->post('/items/{id}/delete', [AdminController::class, 'itemDelete']);

            $r->get('/categories', [AdminController::class, 'categories']);
            $r->post('/categories', [AdminController::class, 'categoryAdd']);
            $r->post('/categories/{id}', [AdminController::class, 'categoryRename']);
            $r->post('/categories/{id}/delete', [AdminController::class, 'categoryDelete']);

            $r->get('/inquiries', [AdminController::class, 'inquiries']);
            $r->post('/inquiries/{id}', [AdminController::class, 'inquiryStatus']);
            $r->post('/inquiries/{id}/delete', [AdminController::class, 'inquiryDelete']);
        });

        // Last: any other single segment is a page.
        $r->get('/{slug}', [SiteController::class, 'page']);
    });
};
