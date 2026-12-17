<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Cache;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;

final class AdminOnly
{
    public function __invoke(Request $r, callable $next): Response
    {
        if (!(new AuthService())->check()) {
            return Response::redirect('/admin/login');
        }
        if ($r->method === 'POST' && !Session::csrfValid($r)) {
            Session::flash('انتهت الجلسة، أعد المحاولة.', 'danger');
            return Response::redirect('/admin');
        }
        $res = $next($r);
        if ($r->method === 'POST') {
            Cache::flush();   // any admin write invalidates the public cache
        }
        return $res;
    }
}
