<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\InstallService;

final class AuthController extends BaseController
{
    public function setupForm(Request $r): Response
    {
        if ((new AuthService())->isSetUp()) {
            return Response::redirect('/admin/login');
        }
        return $this->render('admin/setup', ['types' => require base_path('app/Config/site-types.php'), 'title' => 'إعداد الموقع']);
    }

    public function setup(Request $r): Response
    {
        if (!Session::csrfValid($r)) {
            return $this->back('/admin/setup', 'انتهت الجلسة.', 'danger');
        }
        try {
            (new InstallService())->install($r->str('site_type', 30), $r->str('name', 150), $r->str('user', 60), (string) $r->input('pass', ''));
        } catch (\RuntimeException $e) {
            return $this->back('/admin/setup', $e->getMessage(), 'danger');
        }
        return $this->back('/admin/login', 'تم الإعداد. سجّل الدخول.');
    }

    public function loginForm(Request $r): Response
    {
        return AuthService::check() ? Response::redirect('/admin') : $this->render('admin/login', ['title' => 'دخول المدير']);
    }

    public function login(Request $r): Response
    {
        if (!Session::csrfValid($r)) {
            return $this->back('/admin/login', 'انتهت الجلسة.', 'danger');
        }
        try {
            if ((new AuthService())->attempt($r->str('user', 60), (string) $r->input('pass', ''))) {
                return Response::redirect('/admin');
            }
        } catch (\RuntimeException $e) {
            return $this->back('/admin/login', $e->getMessage(), 'danger');
        }
        return $this->back('/admin/login', 'بيانات الدخول غير صحيحة.', 'danger');
    }

    public function logout(Request $r): Response
    {
        (new AuthService())->logout();
        return Response::redirect('/admin/login');
    }
}
