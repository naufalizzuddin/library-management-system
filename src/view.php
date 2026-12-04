<?php
declare(strict_types=1);

/** Escape HTML. Semua data yang berasal dari pengguna atau database lewat sini. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Merender templates/$template.php di dalam layout.
 * $layout: 'app' (setelah login), 'auth' (halaman masuk/daftar), atau null.
 */
function view(string $template, array $data = [], ?string $layout = 'app', int $status = 200): Response
{
    $content = render_partial($template, $data);
    if ($layout !== null) {
        $content = render_partial('layouts/' . $layout, $data + ['content' => $content]);
    }
    return new Response($content, $status);
}

function render_partial(string $template, array $data = []): string
{
    $file = APP_ROOT . '/templates/' . $template . '.php';
    return (static function (string $__file, array $__data): string {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            require $__file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    })($file, $data);
}

function partial(string $template, array $data = []): void
{
    echo render_partial('partials/' . $template, $data);
}

function asset(string $path): string
{
    static $versions = [];
    $file = APP_ROOT . '/public/assets/' . $path;
    $versions[$path] ??= is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '0';
    return '/assets/' . $path . '?v=' . $versions[$path];
}

function icon(string $name, string $class = ''): string
{
    return '<svg class="icon ' . e($class) . '" aria-hidden="true"><use href="#i-' . e($name) . '"></use></svg>';
}

/** Kelas "has-error" dan pesan galat untuk satu kolom formulir. */
function field_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'field has-error' : 'field';
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<p class="field-error" id="err-' . e($key) . '">' . e($errors[$key]) . '</p>'
        : '';
}

function aria_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="err-' . e($key) . '"' : '';
}

function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Input tersembunyi berisi alamat halaman saat ini untuk kembali setelah aksi. */
function back_field(): string
{
    return '<input type="hidden" name="_back" value="' . e($_SERVER['REQUEST_URI'] ?? '/') . '">';
}

function current_path(): string
{
    return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
}

/** aria-current untuk tautan navigasi yang aktif. */
function nav_current(string $prefix): string
{
    $path = current_path();
    $active = $prefix === '/' ? $path === '/' : ($path === $prefix || str_starts_with($path, $prefix . '/'));
    return $active ? ' aria-current="page"' : '';
}

/** Angka kecil di navigasi: pengajuan & anggota baru (petugas), pesan belum dibaca (siswa). */
function nav_badges(array $user): array
{
    if ($user['role'] === 'petugas') {
        return q_one("SELECT (SELECT COUNT(*) FROM loans WHERE status = 'diajukan') AS requests,
                             (SELECT COUNT(*) FROM users WHERE role = 'siswa' AND status = 'menunggu') AS pending");
    }
    $unread = empty($GLOBALS['__unread_cleared'])
        ? (int) q_value('SELECT COUNT(*) FROM notifications WHERE recipient_id = ? AND read_at IS NULL', [$user['id']])
        : 0;
    return ['unread' => $unread];
}

/* ---------- Format ---------- */

const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus',
    'September', 'Oktober', 'November', 'Desember'];

function tgl(?string $date, bool $short = true): string
{
    if (!$date) {
        return '–';
    }
    $ts = strtotime($date);
    $month = BULAN[(int) date('n', $ts) - 1];
    return date('j', $ts) . ' ' . ($short ? mb_substr($month, 0, 3) : $month) . ' ' . date('Y', $ts);
}

function waktu_lalu(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    return match (true) {
        $diff < 60       => 'baru saja',
        $diff < 3600     => intdiv($diff, 60) . ' menit lalu',
        $diff < 86400    => intdiv($diff, 3600) . ' jam lalu',
        $diff < 86400 * 7 => intdiv($diff, 86400) . ' hari lalu',
        default          => tgl($datetime),
    };
}

function rupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}

function angka(int $n): string
{
    return number_format($n, 0, ',', '.');
}

function inisial(string $name): string
{
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, 2));
    return implode('', $letters) ?: '?';
}

/** Warna sampul buatan, stabil untuk judul yang sama. */
function cover_hue(string $title): int
{
    return crc32(mb_strtolower($title)) % 360;
}

/** Nomor panggil ala katalog perpustakaan: 3 huruf pengarang + huruf awal judul. */
function call_number(array $book): string
{
    $author = preg_replace('/[^A-Za-z]/', '', (string) ($book['author'] ?? ''));
    $lastName = preg_split('/\s+/', trim((string) ($book['author'] ?? ''))) ?: [''];
    $last = preg_replace('/[^A-Za-z]/', '', (string) end($lastName)) ?: $author;
    $title = preg_replace('/[^A-Za-z]/', '', (string) ($book['title'] ?? ''));
    return strtoupper(substr($last ?: 'XXX', 0, 3)) . ' ' . strtolower(substr($title, 0, 1) ?: 'x');
}

function status_label(string $status): array
{
    return match ($status) {
        'diajukan' => ['Diajukan', 'info'],
        'dipinjam' => ['Dipinjam', 'accent'],
        'terlambat' => ['Terlambat', 'danger'],
        'kembali'  => ['Kembali', 'success'],
        'ditolak'  => ['Ditolak', 'muted'],
        'batal'    => ['Dibatalkan', 'muted'],
        'menunggu' => ['Menunggu', 'warning'],
        'aktif'    => ['Aktif', 'success'],
        'nonaktif' => ['Nonaktif', 'muted'],
        default    => [ucfirst($status), 'muted'],
    };
}

function badge(string $status): string
{
    [$label, $tone] = status_label($status);
    return '<span class="tag tag-' . $tone . '">' . e($label) . '</span>';
}
