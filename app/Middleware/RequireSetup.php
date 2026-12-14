<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

/** Until the first admin account exists, every page leads to /admin/setup. Admin pages are never indexed. */
final class RequireSetup
{
    public function __invoke(Request $r, callable $next): Response
    {
        if (!(new AuthService())->isSetUp()) {
            return Response::redirect('/admin/setup');
        }
        $res = $next($r);
        if (str_starts_with($r->path, '/admin')) {
            $res->withHeader('X-Robots-Tag', 'noindex, nofollow');
        }
        return $res;
    }
}
