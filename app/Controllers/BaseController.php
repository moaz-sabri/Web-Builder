<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\SettingsService;

abstract class BaseController
{
    protected SettingsService $settings;

    public function __construct()
    {
        $this->settings = new SettingsService();
    }

    protected function render(string $view, array $data = [], int $status = 200): Response
    {
        return new Response(View::render($view, $data), $status);
    }

    protected function back(string $to, string $msg, string $kind = 'success'): Response
    {
        Session::flash(Lang::t($msg), $kind);   // upload errors arrive as translation keys (upload.*)
        return Response::redirect($to);
    }
}
