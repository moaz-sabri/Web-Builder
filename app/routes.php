<?php
// Every route of the site. Handlers: [Controller::class, 'method'].
declare(strict_types=1);

use App\Controllers\Admin\AdminController;
use App\Controllers\Admin\AuthController;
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

            $r->get('/sections', [AdminController::class, 'sections']);
            $r->post('/sections/add', [AdminController::class, 'sectionAdd']);
            $r->get('/sections/{id}', [AdminController::class, 'sectionEdit']);
            $r->post('/sections/{id}', [AdminController::class, 'sectionSave']);
            $r->post('/sections/{id}/move', [AdminController::class, 'sectionMove']);
            $r->post('/sections/{id}/delete', [AdminController::class, 'sectionDelete']);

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
    });
};
