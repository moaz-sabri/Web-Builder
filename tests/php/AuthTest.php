<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Services\{AuthService, InstallService, SetupTokenService};

$auth = function (): AuthService {
    (new InstallService())->ensureSchema();
    Cache::clearHits('login:test');
    $_SESSION = [];
    $auth = new AuthService();
    $auth->createAdmin('admin', 'password123');
    return $auth;
};

return [
    'one account only, with a sensible password' => function () use ($auth): void {
        $a = $auth();
        assert_throws(fn () => $a->createAdmin('second', 'password123'), RuntimeException::class);
        assert_throws(fn () => $a->changePassword('password123', 'short'), RuntimeException::class);
    },
    'sign in, idle expiry' => function () use ($auth): void {
        $a = $auth();
        assert_true(!$a->check());
        assert_true($a->attempt('admin', 'password123', 'test'));
        assert_true($a->check());
        $_SESSION['seen'] = time() - 7300;
        assert_true(!$a->check());
    },
    'a password reset ends the session and the new password works' => function () use ($auth): void {
        $a = $auth();
        $a->attempt('admin', 'password123', 'test');
        $account = $a->resetPassword();
        assert_true(!$a->check());
        assert_true(!$a->attempt('admin', 'password123', 'test'));
        assert_true($a->attempt($account['user'], $account['password'], 'test'));
    },
    'five failures lock the address' => function () use ($auth): void {
        $a = $auth();
        for ($i = 0; $i < 5; $i++) {
            assert_true(!$a->attempt('admin', 'wrongwrong', 'test'));
        }
        assert_throws(fn () => $a->attempt('admin', 'password123', 'test'), RuntimeException::class);
        Cache::clearHits('login:test');
    },
    'setup token matches only itself' => function (): void {
        putenv('SETUP_TOKEN=abc123');
        $_ENV['SETUP_TOKEN'] = 'abc123';
        $t = new SetupTokenService();
        assert_true($t->matches(' abc123 '));
        assert_true(!$t->matches(''));
        putenv('SETUP_TOKEN');
        unset($_ENV['SETUP_TOKEN']);
    },
];
