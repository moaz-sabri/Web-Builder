<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Proves that whoever creates the first account controls the server: the token is SETUP_TOKEN
 * from .env, or else a random one kept in storage/setup-token.txt until the account exists.
 */
final class SetupTokenService
{
    public function token(): string
    {
        $env = (string) env('SETUP_TOKEN', '');
        if ($env !== '') {
            return $env;
        }
        $file = $this->file();
        if (!is_file($file)) {
            $dir = dirname($file);
            if ((!is_dir($dir) && !mkdir($dir, 0750, true)) || file_put_contents($file, bin2hex(random_bytes(16)), LOCK_EX) === false) {
                throw new \RuntimeException('تعذّر إنشاء رمز الإعداد: المجلد storage غير قابل للكتابة.');
            }
            chmod($file, 0640);
        }
        return trim((string) file_get_contents($file));
    }

    public function matches(string $input): bool
    {
        return hash_equals($this->token(), trim($input));
    }

    public function discard(): void
    {
        if (is_file($this->file())) {
            unlink($this->file());
        }
    }

    private function file(): string
    {
        return base_path('storage/setup-token.txt');
    }
}
