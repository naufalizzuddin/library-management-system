<?php
declare(strict_types=1);

foreach (glob(__DIR__ . '/pages/*.php') as $page) {
    require $page;
}

/**
 * Daftar rute: [metode, pola path, handler, peran].
 * Peran: null = publik, 'any' = semua yang login, 'petugas', atau 'siswa'.
 */
function routes(): array
{
    return [
        ['GET',  '/',                                 'page_home',             null],
        ['GET',  '/healthz',                          'page_health',           null],
        ['GET',  '/masuk',                            'page_login',            null],
        ['POST', '/masuk',                            'page_login',            null],
        ['GET',  '/daftar',                           'page_register',         null],
        ['POST', '/daftar',                           'page_register',         null],
        ['POST', '/keluar',                           'page_logout',           null],
        ['GET',  '/akun',                             'page_account',          'any'],
        ['POST', '/akun',                             'page_account',          'any'],
        ['GET',  '/sampul/(?<name>[a-f0-9]{32}\.(?:webp|jpg))', 'page_cover',  'any'],

        ['GET',  '/dashboard',                        'page_dashboard',        'petugas'],
        ['GET',  '/buku',                             'page_books',            'petugas'],
        ['GET',  '/buku/tambah',                      'page_book_form',        'petugas'],
        ['POST', '/buku/tambah',                      'page_book_form',        'petugas'],
        ['GET',  '/buku/(?<id>\d+)',                  'page_book_detail',      'petugas'],
        ['GET',  '/buku/(?<id>\d+)/ubah',             'page_book_form',        'petugas'],
        ['POST', '/buku/(?<id>\d+)/ubah',             'page_book_form',        'petugas'],
        ['POST', '/buku/(?<id>\d+)/hapus',            'page_book_delete',      'petugas'],
        ['GET',  '/anggota',                          'page_members',          'petugas'],
        ['POST', '/anggota/(?<id>\d+)/status',        'page_member_status',    'petugas'],
        ['GET',  '/peminjaman',                       'page_loans',            'petugas'],
        ['GET',  '/peminjaman/ekspor',                'page_loans_export',     'petugas'],
        ['GET',  '/peminjaman/baru',                  'page_loan_form',        'petugas'],
        ['POST', '/peminjaman/baru',                  'page_loan_form',        'petugas'],
        ['POST', '/peminjaman/(?<id>\d+)/(?<action>setujui|tolak|kembalikan|ingatkan)', 'page_loan_action', 'petugas'],
        ['GET',  '/pesan',                            'page_messages',         'petugas'],
        ['POST', '/pesan',                            'page_messages',         'petugas'],
        ['GET',  '/aktivitas',                        'page_activities',       'petugas'],

        ['GET',  '/katalog',                          'page_catalog',          'siswa'],
        ['POST', '/katalog/(?<id>\d+)/ajukan',        'page_catalog_request',  'siswa'],
        ['GET',  '/pinjaman-saya',                    'page_my_loans',         'siswa'],
        ['POST', '/pinjaman-saya/(?<id>\d+)/batal',   'page_my_loan_cancel',   'siswa'],
        ['GET',  '/kotak-masuk',                      'page_inbox',            'siswa'],
    ];
}

/** Menangani satu request dan mengembalikan Response. Dipakai oleh web dan test. */
function handle(string $method, string $uri): Response
{
    $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
    if ($path !== '/' && str_ends_with($path, '/')) {
        return redirect(rtrim($path, '/'));
    }
    $method = $method === 'HEAD' ? 'GET' : $method;

    try {
        $allowed = false;
        foreach (routes() as [$routeMethod, $pattern, $handler, $role]) {
            if (!preg_match('#^' . $pattern . '$#', $path, $match)) {
                continue;
            }
            $allowed = true;
            if ($routeMethod !== $method) {
                continue;
            }
            if ($method === 'POST' && !csrf_valid()) {
                throw new HttpError(419);
            }
            if ($guard = require_role($role)) {
                return $guard;
            }
            $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
            return $handler($params);
        }
        throw new HttpError($allowed ? 405 : 404);
    } catch (HttpError $e) {
        return error_page($e->status);
    } catch (Throwable $e) {
        error_log('[perpusku] ' . $e);
        if (config('debug') || PHP_SAPI === 'cli') {
            throw $e;
        }
        return error_page(500);
    }
}

function error_page(int $status): Response
{
    [$title, $message] = match ($status) {
        403 => ['Akses ditolak', 'Halaman ini bukan untuk peranmu.'],
        404 => ['Halaman tidak ditemukan', 'Mungkin alamatnya salah ketik, atau data yang dicari sudah dihapus.'],
        405 => ['Metode tidak diizinkan', 'Aksi ini harus dikirim lewat tombol pada halaman, bukan dari alamat langsung.'],
        419 => ['Formulir kedaluwarsa', 'Sesi formulir sudah berakhir. Muat ulang halaman lalu coba kirim lagi.'],
        default => ['Terjadi kesalahan', 'Ada yang tidak beres di server. Coba lagi sebentar lagi.'],
    };
    $layout = current_user_safe() ? 'app' : 'auth';
    return view('error', compact('status', 'title', 'message') + ['pageTitle' => $title], $layout, $status);
}

/** current_user() yang tidak melempar galat jika database sedang bermasalah. */
function current_user_safe(): ?array
{
    try {
        return current_user();
    } catch (Throwable) {
        return null;
    }
}
