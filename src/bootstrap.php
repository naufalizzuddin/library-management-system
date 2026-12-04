<?php
declare(strict_types=1);

/*
 * Titik masuk bersama untuk web, skrip CLI, dan test.
 * File ini hanya mendefinisikan fungsi dan konfigurasi; tidak memulai session
 * dan tidak mengirim output apa pun.
 */

const APP_ROOT = __DIR__ . '/..';

date_default_timezone_set(getenv('TZ') ?: 'Asia/Jakarta');
mb_internal_encoding('UTF-8');

function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

function env_bool(string $key, bool $default = false): bool
{
    $value = env($key);
    return $value === null ? $default : in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
}

function env_int(string $key, int $default, int $min = 0): int
{
    $value = env($key);
    return ($value !== null && ctype_digit($value)) ? max($min, (int) $value) : $default;
}

function config(string $key): mixed
{
    if (array_key_exists($key, $GLOBALS['__config_override'] ?? [])) {
        return $GLOBALS['__config_override'][$key];
    }
    static $config = null;
    if ($config === null) {
        $config = [
            'app_name'        => 'Perpusku',
            'school'          => env('PERPUSKU_SEKOLAH', 'Perpustakaan Sekolah'),
            'loan_days'       => env_int('PERPUSKU_LAMA_PINJAM', 7, 1),
            'fine_per_day'    => env_int('PERPUSKU_DENDA_PER_HARI', 1000),
            'max_active'      => env_int('PERPUSKU_MAKS_PINJAM', 3, 1),
            'max_cover_mb'    => env_int('PERPUSKU_MAKS_SAMPUL_MB', 2, 1),
            'cover_dir'       => env('PERPUSKU_COVER_DIR', APP_ROOT . '/storage/covers'),
            'demo_mode'       => env_bool('PERPUSKU_DEMO_MODE'),
            'demo_password'   => env('PERPUSKU_DEMO_PASSWORD'),
            'secure_cookies'  => env_bool('PERPUSKU_SECURE_COOKIES'),
            'debug'           => env_bool('PERPUSKU_DEBUG'),
            'per_page'        => 15,
        ];
    }
    return $config[$key];
}

/** Hanya untuk test: mengganti satu nilai konfigurasi. */
function config_override(string $key, mixed $value): void
{
    $GLOBALS['__config_override'][$key] = $value;
}

require __DIR__ . '/db.php';
require __DIR__ . '/http.php';
require __DIR__ . '/view.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/library.php';
require __DIR__ . '/covers.php';
require __DIR__ . '/routes.php';
