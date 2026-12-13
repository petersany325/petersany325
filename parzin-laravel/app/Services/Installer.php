<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class Installer
{
    public static function isInstalled(): bool
    {
        return File::exists(storage_path('app/installed'));
    }

    /**
     * Shared hosts often extract without .env. Must run before session middleware.
     */
    public static function ensureBootstrapEnv(): void
    {
        $envPath = base_path('.env');
        $example = base_path('.env.example');
        try {
            if (! File::exists($envPath) && File::exists($example)) {
                File::copy($example, $envPath);
            }
            if (! File::exists($envPath)) {
                File::put($envPath, "APP_NAME=Parzin\nAPP_ENV=production\nAPP_DEBUG=false\n");
            }
        } catch (Throwable) {
            // Install screen reports writability; do not crash bootstrap.
        }

        config([
            'app.env' => 'production',
            'app.debug' => false,
            'session.driver' => 'file',
            'cache.default' => 'file',
        ]);

        try {
            if (self::envNeedsProductionHardening($envPath)) {
                self::writeEnv([
                    'APP_ENV' => 'production',
                    'APP_DEBUG' => 'false',
                ]);
            }
        } catch (Throwable) {
            // Keep the install form reachable when .env is not writable.
        }

        $key = (string) config('app.key');
        if ($key !== '') {
            return;
        }

        $appKey = self::stableInstallKey();
        try {
            self::writeEnv([
                'APP_KEY' => $appKey,
                'SESSION_DRIVER' => 'file',
                'CACHE_STORE' => 'file',
            ]);
        } catch (Throwable) {
            // Key is kept in storage/app/install.key so CSRF survives a locked .env.
        }
        config([
            'app.key' => $appKey,
            'session.driver' => 'file',
            'cache.default' => 'file',
        ]);
    }

    public static function markInstalled(): void
    {
        File::ensureDirectoryExists(storage_path('app'));
        File::put(storage_path('app/installed'), now()->toIso8601String());
        $tempKey = storage_path('app/install.key');
        if (File::exists($tempKey)) {
            File::delete($tempKey);
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public static function testDatabase(array $db): array
    {
        try {
            config([
                'database.default' => 'mysql',
                'database.connections.mysql.host' => $db['host'],
                'database.connections.mysql.port' => $db['port'],
                'database.connections.mysql.database' => $db['database'],
                'database.connections.mysql.username' => $db['username'],
                'database.connections.mysql.password' => $db['password'],
            ]);
            DB::purge('mysql');
            DB::connection('mysql')->getPdo();
            DB::connection('mysql')->select('select 1');

            return ['ok' => true, 'message' => 'اتصال به دیتابیس برقرار شد.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'خطای دیتابیس: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, message: string, admin_email?: string, admin_password?: string}
     */
    public static function install(array $db, string $appUrl): array
    {
        $test = self::testDatabase($db);
        if (! $test['ok']) {
            return $test;
        }

        $appKey = 'base64:'.base64_encode(random_bytes(32));
        $host = parse_url($appUrl, PHP_URL_HOST) ?: 'localhost';
        if (filter_var($host, FILTER_VALIDATE_IP) || in_array($host, ['localhost', '127.0.0.1'], true)) {
            $adminEmail = 'admin@example.com';
        } else {
            $adminEmail = 'admin@'.$host;
        }
        $adminPassword = Str::password(12, symbols: false);

        self::writeEnv([
            'APP_NAME' => 'گروه تولیدی و بازرگانی پرزین',
            'APP_ENV' => 'production',
            'APP_KEY' => $appKey,
            'APP_DEBUG' => 'false',
            'APP_URL' => rtrim($appUrl, '/'),
            'APP_LOCALE' => 'fa',
            'APP_FAKER_LOCALE' => 'fa_IR',
            'APP_FALLBACK_LOCALE' => 'en',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $db['host'],
            'DB_PORT' => (string) $db['port'],
            'DB_DATABASE' => $db['database'],
            'DB_USERNAME' => $db['username'],
            'DB_PASSWORD' => $db['password'],
            'SESSION_DRIVER' => 'database',
            'CACHE_STORE' => 'database',
            'QUEUE_CONNECTION' => 'database',
        ]);

        Artisan::call('config:clear');
        Artisan::call('cache:clear');

        config([
            'app.key' => $appKey,
            'app.url' => rtrim($appUrl, '/'),
            'database.default' => 'mysql',
            'database.connections.mysql.host' => $db['host'],
            'database.connections.mysql.port' => $db['port'],
            'database.connections.mysql.database' => $db['database'],
            'database.connections.mysql.username' => $db['username'],
            'database.connections.mysql.password' => $db['password'],
        ]);
        DB::purge('mysql');
        DB::reconnect('mysql');

        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'خطا در اجرای مایگریشن: '.$e->getMessage()];
        }

        // Password is stored plain here — User model casts password as hashed.
        User::query()->updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'مدیر سایت',
                'password' => $adminPassword,
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        Artisan::call('db:seed', [
            '--class' => \Database\Seeders\CmsSeeder::class,
            '--force' => true,
        ]);
        Artisan::call('db:seed', [
            '--class' => \Database\Seeders\MenuSeeder::class,
            '--force' => true,
        ]);
        Artisan::call('db:seed', [
            '--class' => \Database\Seeders\PageBuilderSeeder::class,
            '--force' => true,
        ]);

        self::markInstalled();

        return [
            'ok' => true,
            'message' => 'نصب با موفقیت انجام شد.',
            'admin_email' => $adminEmail,
            'admin_password' => $adminPassword,
        ];
    }

    public static function writeEnv(array $values): void
    {
        $path = base_path('.env');
        $example = base_path('.env.example');
        if (! File::exists($path) && File::exists($example)) {
            File::copy($example, $path);
        }
        if (! File::exists($path)) {
            File::put($path, '');
        }

        $handle = fopen($path, 'c+');
        if ($handle === false) {
            throw new \RuntimeException('Cannot open .env for writing.');
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new \RuntimeException('Cannot lock .env for writing.');
            }

            rewind($handle);
            $content = stream_get_contents($handle);
            if ($content === false) {
                $content = '';
            }

            foreach ($values as $key => $value) {
                $escaped = self::envValue($value);
                $line = $key.'='.$escaped;
                if (preg_match("/^{$key}=.*/m", $content)) {
                    $content = preg_replace("/^{$key}=.*/m", $line, $content) ?? $content;
                } else {
                    $content = rtrim($content)."\n{$line}\n";
                }
            }

            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, $content);
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }

    private static function stableInstallKey(): string
    {
        $path = storage_path('app/install.key');
        try {
            File::ensureDirectoryExists(storage_path('app'));
            if (File::exists($path)) {
                $existing = trim(File::get($path));
                if (str_starts_with($existing, 'base64:') && strlen($existing) > 16) {
                    return $existing;
                }
            }
            $appKey = 'base64:'.base64_encode(random_bytes(32));
            File::put($path, $appKey);

            return $appKey;
        } catch (Throwable) {
            return 'base64:'.base64_encode(random_bytes(32));
        }
    }

    private static function envNeedsProductionHardening(string $envPath): bool
    {
        if (! File::exists($envPath) || ! is_readable($envPath)) {
            return false;
        }

        $raw = File::get($envPath);

        return ! preg_match('/^APP_DEBUG=false\s*$/m', $raw)
            || ! preg_match('/^APP_ENV=production\s*$/m', $raw);
    }

    private static function envValue(string $value): string
    {
        if ($value === '') {
            return '""';
        }
        if (preg_match('/\s|#|"|\'/', $value)) {
            return '"'.str_replace('"', '\"', $value).'"';
        }

        return $value;
    }
}
