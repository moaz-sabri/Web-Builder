<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Session;
use App\Repositories\UserRepository;

/**
 * Single administrator. A session stays valid while it is used (IDLE_SECONDS) and while the
 * password is unchanged: a new password signs out every other session.
 */
final class AuthService
{
    private const IDLE_SECONDS = 7200;
    private const MAX_FAILS = 5;
    private const LOCK_SECONDS = 900;

    public function __construct(private UserRepository $users = new UserRepository())
    {
    }

    public function isSetUp(): bool
    {
        return $this->users->admin() !== null;
    }

    public function createAdmin(string $username, string $password): void
    {
        if ($this->isSetUp()) {
            throw new \RuntimeException('تم إعداد المدير مسبقًا.');
        }
        if (mb_strlen($username) < 3 || mb_strlen($username) > 60) {
            throw new \RuntimeException('اسم المستخدم من 3 إلى 60 حرفًا.');
        }
        $this->users->create($username, $this->hash($password));
    }

    public function changePassword(string $current, string $new): void
    {
        $user = $this->users->admin();
        if (!$user || !password_verify($current, (string) $user['password_hash'])) {
            throw new \RuntimeException('كلمة المرور الحالية غير صحيحة.');
        }
        $hash = $this->hash($new);
        $this->users->setPassword((int) $user['id'], $hash);
        $_SESSION['auth'] = $this->fingerprint($hash);
    }

    /** Server-side recovery (console only): sets a random password and returns it with the username. */
    public function resetPassword(): array
    {
        $user = $this->users->admin() ?? throw new \RuntimeException('لا يوجد مدير بعد.');
        $password = bin2hex(random_bytes(8));
        $this->users->setPassword((int) $user['id'], $this->hash($password));
        return ['user' => (string) $user['username'], 'password' => $password];
    }

    public function attempt(string $username, string $password, string $ip): bool
    {
        $key = 'login:' . $ip;
        if (Cache::count($key) >= self::MAX_FAILS) {
            throw new \RuntimeException('محاولات كثيرة. حاول بعد 15 دقيقة.');
        }
        $user = $this->users->admin();
        if ($user && password_verify($password, (string) $user['password_hash']) && hash_equals((string) $user['username'], $username)) {
            Cache::clearHits($key);
            Session::regenerate();
            $_SESSION = ['auth' => $this->fingerprint((string) $user['password_hash']), 'seen' => time()];
            return true;
        }
        Cache::hit($key, self::LOCK_SECONDS);
        usleep(400000);
        return false;
    }

    public function check(): bool
    {
        $user = isset($_SESSION['auth']) ? $this->users->admin() : null;
        if (!$user
            || time() - (int) ($_SESSION['seen'] ?? 0) > self::IDLE_SECONDS
            || !hash_equals($this->fingerprint((string) $user['password_hash']), (string) $_SESSION['auth'])) {
            unset($_SESSION['auth']);
            return false;
        }
        $_SESSION['seen'] = time();
        return true;
    }

    public function logout(): void
    {
        Session::destroy();
    }

    private function hash(string $password): string
    {
        // bcrypt ignores everything after 72 bytes.
        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new \RuntimeException('كلمة المرور 8 أحرف على الأقل (وبحد أقصى 72 بايت).');
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }

    private function fingerprint(string $hash): string
    {
        return hash('sha256', $hash);
    }
}
