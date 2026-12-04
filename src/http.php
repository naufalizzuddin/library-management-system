<?php
declare(strict_types=1);

final class Response
{
    public function __construct(
        public string $body = '',
        public int $status = 200,
        public array $headers = [],
        public ?string $file = null,
    ) {
    }
}

/** Galat HTTP yang dirender sebagai halaman galat (403, 404, 405, 419). */
final class HttpError extends RuntimeException
{
    public function __construct(public int $status, string $message = '')
    {
        parent::__construct($message);
    }
}

/** Pelanggaran aturan perpustakaan yang pesannya aman ditampilkan ke pengguna. */
final class RuleError extends RuntimeException
{
}

function redirect(string $to): Response
{
    return new Response('', 303, ['Location' => $to]);
}

/** Kembali ke halaman asal (hanya alamat internal), atau ke $fallback. */
function back(string $fallback): Response
{
    $to = $_POST['_back'] ?? '';
    if (is_string($to) && preg_match('#^/(?!/)[^\s\\\\]*$#', $to)) {
        return redirect($to);
    }
    return redirect($fallback);
}

function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function query(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function query_int(string $key, int $default = 0): int
{
    $value = query($key);
    return ctype_digit($value) ? (int) $value : $default;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}

/* ---------- Session, CSRF, flash ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function regenerate_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    unset($_SESSION['csrf']);
}

/* ---------- Paginasi ---------- */

function paginate(int $total, int $page, ?int $perPage = null): array
{
    $perPage ??= config('per_page');
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return [
        'total'  => $total,
        'page'   => $page,
        'pages'  => $pages,
        'per'    => $perPage,
        'offset' => ($page - 1) * $perPage,
        'from'   => $total ? ($page - 1) * $perPage + 1 : 0,
        'to'     => min($total, $page * $perPage),
    ];
}

/** Alamat halaman saat ini dengan sebagian parameter query diganti. */
function url_with(array $changes): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $params = array_filter(array_merge($_GET, $changes), fn ($v) => $v !== null && $v !== '' && is_scalar($v));
    return $path . ($params ? '?' . http_build_query($params) : '');
}

/** Nomor halaman yang ditampilkan: 1 … 4 5 [6] 7 8 … 20 */
function page_window(int $page, int $pages): array
{
    $list = [];
    foreach (range(1, $pages) as $n) {
        if ($n === 1 || $n === $pages || abs($n - $page) <= 2) {
            $list[] = $n;
        } elseif (end($list) !== null) {
            $list[] = null;
        }
    }
    return $list;
}

/* ---------- CSV ---------- */

/** Mencegah sel CSV dibaca sebagai rumus oleh Excel/Sheets (CSV injection). */
function csv_cell(mixed $value): string
{
    $value = (string) $value;
    if ($value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
        $value = "'" . $value;
    }
    return $value;
}

function csv_response(string $filename, array $header, iterable $rows): Response
{
    $out = fopen('php://temp', 'r+');
    fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
    fputcsv($out, $header, ';', '"', '');
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_cell', $row), ';', '"', '');
    }
    rewind($out);
    $body = stream_get_contents($out);
    fclose($out);
    return new Response($body, 200, [
        'Content-Type'        => 'text/csv; charset=utf-8',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
    ]);
}

/* ---------- Mengirim response ---------- */

function send_response(Response $response): void
{
    http_response_code($response->status);
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; "
        . "script-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (!isset($response->headers['Content-Type'])) {
        header('Content-Type: text/html; charset=utf-8');
    }
    if (!isset($response->headers['Cache-Control'])) {
        header('Cache-Control: no-store');
    }
    foreach ($response->headers as $name => $value) {
        header($name . ': ' . $value);
    }
    if ($response->file !== null) {
        header('Content-Length: ' . filesize($response->file));
        readfile($response->file);
        return;
    }
    echo $response->body;
}
