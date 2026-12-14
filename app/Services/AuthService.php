<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;

/** Single administrator. Credentials live in the settings table (keys starting with "_" are never exposed). */
final class AuthService
{
    public function __construct(private SettingsService $settings = new SettingsService())
    {
    }

    public function isSetUp(): bool
    {
        return (bool) $this->settings->raw('_admin_hash');
    }

    public function createAdmin(string $user, string $pass): void
    {
        if ($this->isSetUp()) {
            throw new \RuntimeException('تم إعداد المدير مسبقًا.');
        }
        if (mb_strlen($user) < 3 || strlen($pass) < 8) {
            throw new \RuntimeException('اسم المستخدم 3 أحرف على الأقل وكلمة المرور 8 أحرف على الأقل.');
        }
        $this->settings->setRaw('_admin_user', $user);
        $this->settings->setRaw('_admin_hash', password_hash($pass, PASSWORD_DEFAULT));
    }

    public function changePassword(string $current, string $new): void
    {
        if (!$this->verify((string) $this->settings->raw('_admin_user'), $current)) {
            throw new \RuntimeException('كلمة المرور الحالية غير صحيحة.');
        }
        if (strlen($new) < 8) {
            throw new \RuntimeException('كلمة المرور الجديدة 8 أحرف على الأقل.');
        }
        $this->settings->setRaw('_admin_hash', password_hash($new, PASSWORD_DEFAULT));
    }

    public function verify(string $user, string $pass): bool
    {
        $hash = (string) $this->settings->raw('_admin_hash');
        $ok = $hash !== '' && password_verify($pass, $hash);
        return $ok && hash_equals((string) $this->settings->raw('_admin_user'), $user);
    }

    public function attempt(string $user, string $pass): bool
    {
        $ipKey = 'login:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        if (Cache::count($ipKey) >= 10) {   // per-IP limit that survives new sessions (needs Redis)
            throw new \RuntimeException('محاولات كثيرة من هذا العنوان. حاول بعد 15 دقيقة.');
        }
        $fails = $_SESSION['login_fails'] ?? 0;
        $until = $_SESSION['login_lock'] ?? 0;
        if ($until > time()) {
            throw new \RuntimeException('محاولات كثيرة. انتظر دقيقة ثم أعد المحاولة.');
        }
        if ($this->verify($user, $pass)) {
            session_regenerate_id(true);
            $_SESSION = ['admin' => true, 'csrf' => bin2hex(random_bytes(16))];
            return true;
        }
        Cache::hit($ipKey, 900);
        $_SESSION['login_fails'] = ++$fails;
        if ($fails >= 5) {
            $_SESSION['login_lock'] = time() + 60;
            $_SESSION['login_fails'] = 0;
        }
        usleep(400000);
        return false;
    }

    public static function check(): bool
    {
        return !empty($_SESSION['admin']);
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
