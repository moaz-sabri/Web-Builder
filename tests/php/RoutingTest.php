<?php
declare(strict_types=1);

use App\Core\{App, Request, Response};
use App\Services\{AuthService, InstallService};

$routes = fn () => require base_path('app/routes.php');

return [
    'before setup every page redirects to /admin/setup' => function () use ($routes): void {
        $res = App::handle($routes(), new Request('GET', '/'));
        assert_same(302, $res->status);
        assert_true(str_ends_with($res->headers['Location'], '/admin/setup'));
    },
    'unknown path is a 404 page' => function () use ($routes): void {
        (new InstallService())->ensureSchema();   // routes create it only on the first request
        (new AuthService())->createAdmin('admin', 'password123');
        $res = App::handle($routes(), new Request('GET', '/no-such-page'));
        assert_same(404, $res->status);
    },
    'security headers are sent with the configured CSP' => function (): void {
        $h = Response::securityHeaders();
        assert_true(str_contains($h['Content-Security-Policy'], 'maps.google.com'));
        assert_same('nosniff', $h['X-Content-Type-Options']);
    },
];
