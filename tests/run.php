<?php
declare(strict_types=1);

/*
 * Test otomatis tanpa dependensi. Dijalankan di dalam container web:
 *   docker compose exec web php tests/run.php
 *   docker compose exec web php tests/run.php upload   (hanya test yang namanya mengandung "upload")
 *
 * Setiap test berjalan di dalam transaksi database yang dibatalkan di akhir,
 * sehingga data asli tidak berubah. Request diproses langsung lewat handle()
 * tanpa server HTTP, jadi status, header, dan isi response bisa diperiksa.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../src/bootstrap.php';

$coverDir = sys_get_temp_dir() . '/perpusku-test-covers-' . getmypid();
config_override('cover_dir', $coverDir);
config_override('loan_days', 7);
config_override('fine_per_day', 1000);
config_override('max_active', 3);
config_override('demo_mode', false);

/* ---------- Kerangka test ---------- */

$tests = [];
function test(string $name, callable $fn): void
{
    $GLOBALS['tests'][$name] = $fn;
}

final class AssertionFailed extends Exception
{
}

function check(bool $condition, string $message = 'Asersi gagal'): void
{
    if (!$condition) {
        throw new AssertionFailed($message);
    }
}

function same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new AssertionFailed(($message ? "$message: " : '') . 'diharapkan ' . var_export($expected, true)
            . ', didapat ' . var_export($actual, true));
    }
}

function contains(string $needle, string $haystack, string $message = ''): void
{
    check(str_contains($haystack, $needle), ($message ? "$message: " : '') . "tidak menemukan \"$needle\"");
}

function not_contains(string $needle, string $haystack, string $message = ''): void
{
    check(!str_contains($haystack, $needle), ($message ? "$message: " : '') . "seharusnya tidak ada \"$needle\"");
}

/* ---------- Bantuan request & data ---------- */

function reset_request(): void
{
    $_GET = $_POST = $_FILES = [];
    unset($GLOBALS['__unread_cleared'], $GLOBALS['__today']);
    forget_current_user();
}

/** Menjalankan satu request. Token CSRF ditambahkan otomatis kecuali $csrf = false. */
function request(string $method, string $uri, array $post = [], array $files = [], bool $csrf = true): Response
{
    $_GET = [];
    parse_str((string) parse_url($uri, PHP_URL_QUERY), $_GET);
    $_POST = $post + ($csrf && $method === 'POST' ? ['_csrf' => csrf_token()] : []);
    $_FILES = $files;
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    unset($GLOBALS['__unread_cleared']);
    forget_current_user();
    $response = handle($method, $uri);
    take_flashes();
    return $response;
}

function login_as(array $user): void
{
    $_SESSION['uid'] = (int) $user['id'];
    forget_current_user();
}

function logout(): void
{
    unset($_SESSION['uid']);
    forget_current_user();
}

function make_user(string $role = 'siswa', string $status = 'aktif', array $extra = []): array
{
    static $n = 0;
    $n++;
    $username = $extra['username'] ?? 'uji_' . $role . '_' . $n . '_' . getmypid();
    q('INSERT INTO users (role, name, username, email, class_name, password_hash, status) VALUES (?, ?, ?, ?, ?, ?, ?)', [
        $role, $extra['name'] ?? 'Pengguna Uji ' . $n, $username, $username . '@uji.test', $extra['class_name'] ?? null,
        password_hash($extra['password'] ?? 'rahasia123', PASSWORD_DEFAULT), $status,
    ]);
    return q_one('SELECT * FROM users WHERE id = ?', [(int) db()->lastInsertId()]);
}

function make_book(int $stock = 2, array $extra = []): array
{
    static $n = 0;
    $n++;
    q('INSERT INTO books (title, author, publisher, stock, available) VALUES (?, ?, ?, ?, ?)',
        [$extra['title'] ?? 'Buku Uji ' . $n . ' ' . getmypid(), $extra['author'] ?? 'Penulis Uji', 'Penerbit Uji', $stock, $stock]);
    return book((int) db()->lastInsertId());
}

function book(int $id): ?array
{
    return q_one('SELECT * FROM books WHERE id = ?', [$id]);
}

function loan(int $id): ?array
{
    return q_one('SELECT * FROM loans WHERE id = ?', [$id]);
}

/** Pinjaman langsung di database dengan tanggal tertentu (untuk menguji keterlambatan). */
function make_loan(array $student, array $book, string $borrowedOn, string $dueOn): int
{
    q("INSERT INTO loans (book_id, user_id, status, borrowed_on, due_on) VALUES (?, ?, 'dipinjam', ?, ?)",
        [$book['id'], $student['id'], $borrowedOn, $dueOn]);
    $id = (int) db()->lastInsertId();
    q('UPDATE books SET available = available - 1 WHERE id = ?', [$book['id']]);
    return $id;
}

function days(int $offset): string
{
    return date('Y-m-d', strtotime("$offset days", strtotime(today())));
}

function fake_upload(string $contents, string $name): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($tmp, $contents);
    return ['cover' => ['name' => $name, 'type' => 'image/jpeg', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK,
        'size' => strlen($contents)]];
}

function png_bytes(int $w = 400, int $h = 600): string
{
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 120, 40, 90));
    ob_start();
    imagepng($img);
    return (string) ob_get_clean();
}

function queries_executed(): int
{
    return (int) q_one("SHOW SESSION STATUS LIKE 'Questions'")['Value'];
}

/* ==========================================================================
   Aturan perpustakaan (unit)
   ========================================================================== */

test('denda: tepat waktu gratis, terlambat dihitung per hari', function () {
    same(0, loan_fine('2026-03-10', '2026-03-10'));
    same(0, loan_fine('2026-03-10', '2026-03-02'));
    same(3000, loan_fine('2026-03-10', '2026-03-13'));
    same(0, days_late('2026-03-10', '2026-03-01'));
});

test('jatuh tempo bawaan mengikuti PERPUSKU_LAMA_PINJAM', function () {
    same('2026-01-08', default_due_date('2026-01-01'));
    same('2026-03-04', default_due_date('2026-02-25'));
});

test('validasi ISBN-10 dan ISBN-13 dengan digit cek', function () {
    check(valid_isbn('9780306406157'));
    check(valid_isbn('0306406152'));
    check(valid_isbn('080442957X'));
    check(!valid_isbn('9780306406158'), 'digit cek salah harus ditolak');
    check(!valid_isbn('12345'));
    same('9780306406157', normalize_isbn('978-0-306-40615-7'));
});

test('validasi tanggal menolak tanggal yang tidak ada', function () {
    check(valid_date('2028-02-29'));
    check(!valid_date('2026-02-30'));
    check(!valid_date('2026-1-5'));
    check(!valid_date("2026-01-05' OR 1=1"));
});

test('sel CSV yang diawali karakter rumus diberi tanda kutip', function () {
    same("'=HYPERLINK(\"x\")", csv_cell('=HYPERLINK("x")'));
    same("'+62812", csv_cell('+62812'));
    same("'@SUM(A1)", csv_cell('@SUM(A1)'));
    same('Laskar Pelangi', csv_cell('Laskar Pelangi'));
    same('', csv_cell(''));
});

test('paginasi membatasi nomor halaman', function () {
    $p = paginate(41, 99, 20);
    same(3, $p['page']);
    same(40, $p['offset']);
    same(41, $p['from']);
    same(41, $p['to']);
    same(1, paginate(0, 5)['pages']);
    same([1, null, 4, 5, 6, 7, 8, null, 20], page_window(6, 20));
});

test('escape HTML dan nomor panggil', function () {
    same('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', e("<script>alert('x')</script>"));
    same('HIR l', call_number(['title' => 'Laskar Pelangi', 'author' => 'Andrea Hirata']));
});

/* ==========================================================================
   Akses & autentikasi
   ========================================================================== */

test('tamu diarahkan ke halaman masuk', function () {
    foreach (['/dashboard', '/buku', '/katalog', '/akun', '/peminjaman/ekspor'] as $path) {
        $r = request('GET', $path);
        same(303, $r->status, $path);
        same('/masuk', $r->headers['Location'], $path);
    }
});

test('peran dibatasi: siswa tidak bisa membuka halaman petugas dan sebaliknya', function () {
    login_as(make_user('siswa'));
    foreach (['/dashboard', '/buku', '/anggota', '/peminjaman', '/pesan', '/buku/tambah'] as $path) {
        same(403, request('GET', $path)->status, $path);
    }
    login_as(make_user('petugas'));
    foreach (['/katalog', '/pinjaman-saya', '/kotak-masuk'] as $path) {
        same(403, request('GET', $path)->status, $path);
    }
});

test('aksi petugas tidak bisa dipanggil tamu (approve/hapus/kembalikan)', function () {
    $student = make_user('siswa', 'menunggu');
    $book = make_book();
    foreach (["/anggota/{$student['id']}/status", "/buku/{$book['id']}/hapus", '/peminjaman/1/kembalikan'] as $path) {
        same('/masuk', request('POST', $path, ['status' => 'aktif'])->headers['Location'] ?? null, $path);
    }
    same('menunggu', q_value('SELECT status FROM users WHERE id = ?', [$student['id']]));
    check(book($book['id']) !== null, 'buku tidak boleh terhapus');
});

test('aksi lewat GET ditolak dengan 405', function () {
    login_as(make_user('petugas'));
    $book = make_book();
    same(405, request('GET', "/buku/{$book['id']}/hapus")->status);
    same(405, request('GET', '/peminjaman/1/kembalikan')->status);
});

test('POST tanpa token CSRF ditolak dengan 419', function () {
    login_as(make_user('petugas'));
    $book = make_book();
    same(419, request('POST', "/buku/{$book['id']}/hapus", [], [], false)->status);
    same(419, request('POST', "/buku/{$book['id']}/hapus", ['_csrf' => 'palsu'], [], false)->status);
    check(book($book['id']) !== null);
});

test('login berhasil mengarahkan sesuai peran', function () {
    $staff = make_user('petugas', 'aktif', ['password' => 'sandiPetugas1']);
    $r = request('POST', '/masuk', ['username' => strtoupper($staff['username']), 'password' => 'sandiPetugas1']);
    same(303, $r->status);
    same('/dashboard', $r->headers['Location']);
    same((int) $staff['id'], $_SESSION['uid']);
    logout();
    $student = make_user('siswa', 'aktif', ['password' => 'sandiSiswa12']);
    same('/katalog', request('POST', '/masuk', ['username' => $student['username'], 'password' => 'sandiSiswa12'])->headers['Location']);
});

test('login gagal: sandi salah dan percobaan SQL injection', function () {
    $user = make_user('petugas');
    $r = request('POST', '/masuk', ['username' => $user['username'], 'password' => 'salah']);
    same(422, $r->status);
    contains('Username atau kata sandi salah', $r->body);
    $r = request('POST', '/masuk', ['username' => "' OR 1=1 -- ", 'password' => "' OR '1'='1"]);
    same(422, $r->status);
    check(!isset($_SESSION['uid']));
    contains('value="&#039; or 1=1 --"', $r->body, 'username diisi ulang dalam bentuk ter-escape');
});

test('login dikunci setelah 5 kali gagal, walau sandi berikutnya benar', function () {
    $user = make_user('siswa', 'aktif', ['password' => 'benarSekali1']);
    for ($i = 0; $i < 5; $i++) {
        request('POST', '/masuk', ['username' => $user['username'], 'password' => 'salah' . $i]);
    }
    $r = request('POST', '/masuk', ['username' => $user['username'], 'password' => 'benarSekali1']);
    same(422, $r->status);
    contains('Terlalu banyak percobaan', $r->body);
});

test('akun menunggu dan nonaktif tidak bisa masuk', function () {
    $pending = make_user('siswa', 'menunggu', ['password' => 'rahasia123']);
    contains('belum disetujui', request('POST', '/masuk', ['username' => $pending['username'], 'password' => 'rahasia123'])->body);
    $off = make_user('siswa', 'nonaktif', ['password' => 'rahasia123']);
    contains('dinonaktifkan', request('POST', '/masuk', ['username' => $off['username'], 'password' => 'rahasia123'])->body);
});

test('akun yang dinonaktifkan langsung kehilangan akses walau session masih ada', function () {
    $student = make_user('siswa');
    login_as($student);
    same(200, request('GET', '/katalog')->status);
    q("UPDATE users SET status = 'nonaktif' WHERE id = ?", [$student['id']]);
    same('/masuk', request('GET', '/katalog')->headers['Location']);
});

test('keluar hanya lewat POST dan menghapus session', function () {
    login_as(make_user('siswa'));
    same(405, request('GET', '/keluar')->status);
    same('/masuk', request('POST', '/keluar')->headers['Location']);
    check(!isset($_SESSION['uid']));
});

test('pendaftaran: sandi di-hash, status menunggu, duplikat ditolak', function () {
    $username = 'uji_daftar_' . getmypid();
    $data = ['name' => 'Siswa Baru', 'class_name' => 'X IPA 1', 'username' => $username,
             'email' => $username . '@uji.test', 'password' => 'sandiBaru123', 'password_confirm' => 'sandiBaru123'];
    same('/masuk', request('POST', '/daftar', $data)->headers['Location']);
    $user = q_one('SELECT * FROM users WHERE username = ?', [$username]);
    same('menunggu', $user['status']);
    check(password_verify('sandiBaru123', $user['password_hash']));
    not_contains('sandiBaru123', $user['password_hash']);
    $r = request('POST', '/daftar', $data);
    same(422, $r->status);
    contains('Username sudah dipakai', $r->body);
    contains('Email sudah terdaftar', $r->body);
});

test('pendaftaran: validasi username, email, dan sandi', function () {
    $r = request('POST', '/daftar', ['name' => 'X', 'username' => "a'; DROP TABLE users;--", 'email' => 'bukan-email',
        'password' => 'pendek', 'password_confirm' => 'pendek']);
    same(422, $r->status);
    contains('Nama 3–100 karakter', $r->body);
    contains('Username 3–30 karakter', $r->body);
    contains('Alamat email tidak valid', $r->body);
    contains('minimal 8 karakter', $r->body);
    check((bool) q_value("SHOW TABLES LIKE 'users'"));
});

test('ganti sandi memerlukan sandi lama yang benar', function () {
    $user = make_user('siswa', 'aktif', ['password' => 'sandiLama123']);
    login_as($user);
    $r = request('POST', '/akun', ['current' => 'keliru', 'password' => 'sandiBaru123', 'password_confirm' => 'sandiBaru123']);
    same(422, $r->status);
    $r = request('POST', '/akun', ['current' => 'sandiLama123', 'password' => 'sandiBaru123', 'password_confirm' => 'sandiBaru123']);
    same(303, $r->status);
    check(password_verify('sandiBaru123', (string) q_value('SELECT password_hash FROM users WHERE id = ?', [$user['id']])));
});

test('redirect "kembali" hanya ke alamat internal', function () {
    login_as(make_user('petugas'));
    $student = make_user('siswa', 'menunggu');
    $r = request('POST', "/anggota/{$student['id']}/status", ['status' => 'aktif', '_back' => '//situs-jahat.test/x']);
    same('/anggota', $r->headers['Location']);
    $r = request('POST', "/anggota/{$student['id']}/status", ['status' => 'aktif', '_back' => '/anggota?status=menunggu']);
    same('/anggota?status=menunggu', $r->headers['Location']);
});

/* ==========================================================================
   Buku & sampul
   ========================================================================== */

test('XSS di data buku dan nama siswa ditampilkan ter-escape', function () {
    login_as(make_user('petugas'));
    $book = make_book(1, ['title' => '<script>alert(1)</script>', 'author' => '<img src=x onerror=alert(2)>']);
    make_user('siswa', 'menunggu', ['name' => '<b onmouseover=alert(3)>Jahil</b>']);
    foreach (['/buku', "/buku/{$book['id']}", '/anggota?status=menunggu', '/dashboard'] as $path) {
        $body = request('GET', $path)->body;
        not_contains('<script>alert(1)', $body, $path);
        not_contains('<img src=x', $body, $path);
        not_contains('<b onmouseover', $body, $path);
    }
    contains('&lt;script&gt;alert(1)&lt;/script&gt;', request('GET', "/buku/{$book['id']}")->body);
});

test('pencarian buku memakai parameter (aman dari SQL injection)', function () {
    login_as(make_user('petugas'));
    $book = make_book(1, ['title' => 'Bulan di Atas Kuburan ' . getmypid()]);
    contains(e($book['title']), request('GET', '/buku?q=' . urlencode('Bulan di Atas'))->body);
    $r = request('GET', '/buku?q=' . urlencode("x%') OR 1=1 -- "));
    same(200, $r->status);
    not_contains(e($book['title']), $r->body);
    same(200, request('GET', '/buku?q=%25&urut=stok;DROP')->status);
});

test('tambah buku: validasi lalu simpan dengan stok tersedia = jumlah eksemplar', function () {
    login_as(make_user('petugas'));
    $r = request('POST', '/buku/tambah', ['title' => '', 'author' => 'A', 'publisher' => 'B', 'stock' => '0', 'isbn' => '123']);
    same(422, $r->status);
    contains('Wajib diisi', $r->body);
    contains('Jumlah eksemplar 1–999', $r->body);
    contains('ISBN tidak valid', $r->body);

    $title = 'Buku Baru ' . getmypid();
    $r = request('POST', '/buku/tambah', ['title' => $title, 'author' => 'Penulis', 'publisher' => 'Penerbit',
        'stock' => '4', 'isbn' => '978-0-306-40615-7', 'new_category' => 'Kategori Uji ' . getmypid()]);
    same(303, $r->status);
    $saved = q_one('SELECT * FROM books WHERE title = ?', [$title]);
    same(4, (int) $saved['stock']);
    same(4, (int) $saved['available']);
    same('9780306406157', $saved['isbn']);
    check($saved['category_id'] !== null, 'kategori baru dibuat');
});

test('ubah buku: stok tidak boleh di bawah eksemplar yang sedang keluar', function () {
    login_as($staff = make_user('petugas'));
    $book = make_book(3);
    foreach ([make_user(), make_user()] as $s) {
        loan_create((int) $s['id'], (int) $book['id'], today(), days(7), (int) $staff['id']);
    }
    $base = ['title' => $book['title'], 'author' => 'A', 'publisher' => 'B'];
    $r = request('POST', "/buku/{$book['id']}/ubah", $base + ['stock' => '1']);
    same(422, $r->status);
    contains('Ada 2 eksemplar', $r->body);
    same(303, request('POST', "/buku/{$book['id']}/ubah", $base + ['stock' => '5'])->status);
    same(3, (int) book($book['id'])['available'], 'tersedia = 5 - 2 keluar');
});

test('upload sampul: file PHP yang menyamar ditolak, gambar asli diubah jadi WebP', function () {
    login_as(make_user('petugas'));
    $base = ['title' => 'Sampul ' . getmypid(), 'author' => 'A', 'publisher' => 'B', 'stock' => '1'];
    $r = request('POST', '/buku/tambah', $base, fake_upload("<?php system(\$_GET['c']); ?>", 'sampul.jpg'));
    same(422, $r->status);
    contains('Sampul harus berupa gambar', $r->body);
    $r = request('POST', '/buku/tambah', $base, fake_upload("GIF89a<?php echo 1; ?>", 'shell.php'));
    same(422, $r->status);

    $r = request('POST', '/buku/tambah', $base, fake_upload(png_bytes(), 'sampul asli.png'));
    same(303, $r->status);
    $cover = (string) q_value('SELECT cover FROM books WHERE title = ?', [$base['title']]);
    check((bool) preg_match(COVER_NAME_PATTERN, $cover), 'nama file acak: ' . $cover);
    $size = getimagesize(cover_path($cover));
    same(360, $size[0]);
    same(540, $size[1]);
    same('image/webp', $size['mime']);
});

test('sampul hanya untuk pengguna yang login dan nama file divalidasi', function () {
    $name = str_repeat('a', 32) . '.webp';
    @mkdir(config('cover_dir'), 0775, true);
    file_put_contents(cover_path($name), 'x');
    same('/masuk', request('GET', '/sampul/' . $name)->headers['Location']);
    login_as(make_user('siswa'));
    $r = request('GET', '/sampul/' . $name);
    same(200, $r->status);
    same('image/webp', $r->headers['Content-Type']);
    same(404, request('GET', '/sampul/..%2F..%2Fsrc%2Fdb.php')->status);
    same(404, request('GET', '/sampul/' . str_repeat('b', 32) . '.webp')->status);
});

test('hapus buku: ditolak jika punya riwayat pinjam', function () {
    login_as($staff = make_user('petugas'));
    $used = make_book(1);
    loan_create((int) make_user()['id'], (int) $used['id'], today(), days(7), (int) $staff['id']);
    request('POST', "/buku/{$used['id']}/hapus");
    check(book($used['id']) !== null, 'buku dengan riwayat tetap ada');
    $unused = make_book(1);
    same('/buku', request('POST', "/buku/{$unused['id']}/hapus")->headers['Location']);
    check(book($unused['id']) === null);
});

test('halaman yang tidak ada dan buku yang tidak ada menghasilkan 404', function () {
    login_as(make_user('petugas'));
    same(404, request('GET', '/tidak-ada')->status);
    same(404, request('GET', '/buku/999999999')->status);
    same(303, request('GET', '/buku/')->status, 'garis miring di akhir dialihkan');
});

/* ==========================================================================
   Peminjaman
   ========================================================================== */

test('pinjam mengurangi stok; stok habis ditolak', function () {
    $staff = make_user('petugas');
    $book = make_book(1);
    loan_create((int) make_user()['id'], (int) $book['id'], today(), days(7), (int) $staff['id']);
    same(0, (int) book($book['id'])['available']);
    try {
        loan_create((int) make_user()['id'], (int) $book['id'], today(), days(7), (int) $staff['id']);
        check(false, 'seharusnya stok habis');
    } catch (RuleError $e) {
        contains('sedang habis', $e->getMessage());
    }
    same(0, (int) book($book['id'])['available'], 'stok tidak minus');
});

test('aturan pinjam: batas aktif, judul ganda, siswa belum aktif, tanggal', function () {
    $staffId = (int) make_user('petugas')['id'];
    $student = make_user();
    $books = [make_book(), make_book(), make_book(), make_book()];
    foreach (array_slice($books, 0, 3) as $b) {
        loan_create((int) $student['id'], (int) $b['id'], today(), days(7), $staffId);
    }
    $expect = function (callable $fn, string $text) {
        try {
            $fn();
            check(false, "seharusnya gagal: $text");
        } catch (RuleError $e) {
            contains($text, $e->getMessage());
        }
    };
    $expect(fn () => loan_create((int) $student['id'], (int) $books[3]['id'], today(), days(7), $staffId), 'Batas 3');
    $other = make_user();
    loan_create((int) $other['id'], (int) $books[3]['id'], today(), days(7), $staffId);
    $expect(fn () => loan_create((int) $other['id'], (int) $books[3]['id'], today(), days(7), $staffId), 'sedang dipinjam');
    $pending = make_user('siswa', 'menunggu');
    $expect(fn () => loan_create((int) $pending['id'], (int) $books[0]['id'], today(), days(7), $staffId), 'belum aktif');
    $expect(fn () => loan_create((int) make_user()['id'], (int) $books[0]['id'], today(), days(-1), $staffId), 'Jatuh tempo');
    $expect(fn () => loan_create((int) make_user()['id'], (int) $books[0]['id'], days(1), days(8), $staffId), 'masa depan');
});

test('siswa dengan buku terlambat tidak bisa meminjam lagi', function () {
    $student = make_user();
    make_loan($student, make_book(), days(-10), days(-3));
    try {
        loan_request((int) $student['id'], (int) make_book()['id']);
        check(false);
    } catch (RuleError $e) {
        contains('terlambat', $e->getMessage());
    }
});

test('pengembalian menghitung denda dan tidak bisa diulang', function () {
    login_as($staff = make_user('petugas'));
    $book = make_book(1);
    $id = make_loan(make_user(), $book, days(-12), days(-5));
    same(0, (int) book($book['id'])['available']);
    request('POST', "/peminjaman/$id/kembalikan");
    $l = loan($id);
    same('kembali', $l['status']);
    same(5000, (int) $l['fine']);
    same(today(), $l['returned_on']);
    same(1, (int) book($book['id'])['available']);
    request('POST', "/peminjaman/$id/kembalikan");
    same(1, (int) book($book['id'])['available'], 'stok tidak bertambah dua kali');
    same(5000, (int) loan($id)['fine']);
});

test('alur pengajuan: ajukan → setujui, tolak, dan batal mengembalikan stok', function () {
    $staff = make_user('petugas');
    $student = make_user();
    $book = make_book(2);
    login_as($student);
    same('/pinjaman-saya', request('POST', "/katalog/{$book['id']}/ajukan")->headers['Location']);
    $id = (int) q_value("SELECT id FROM loans WHERE user_id = ? AND book_id = ?", [$student['id'], $book['id']]);
    same('diajukan', loan($id)['status']);
    same(1, (int) book($book['id'])['available'], 'stok dipesan saat pengajuan');

    login_as($staff);
    request('POST', "/peminjaman/$id/setujui");
    $l = loan($id);
    same('dipinjam', $l['status']);
    same(today(), $l['borrowed_on']);
    same(days(7), $l['due_on']);

    $second = loan_request((int) make_user()['id'], (int) $book['id']);
    same(0, (int) book($book['id'])['available']);
    request('POST', "/peminjaman/$second/tolak");
    same('ditolak', loan($second)['status']);
    same(1, (int) book($book['id'])['available']);

    $other = make_user();
    $third = loan_request((int) $other['id'], (int) $book['id']);
    login_as($student);
    same(404, request('POST', "/pinjaman-saya/$third/batal")->status, 'tidak bisa membatalkan milik orang lain');
    login_as($other);
    request('POST', "/pinjaman-saya/$third/batal");
    same('batal', loan($third)['status']);
    same(1, (int) book($book['id'])['available']);
});

test('pengingat dikirim ke kotak masuk dan ditandai dibaca saat dibuka', function () {
    $staff = make_user('petugas');
    $student = make_user();
    $id = make_loan($student, make_book(), days(-9), days(-2));
    login_as($staff);
    request('POST', "/peminjaman/$id/ingatkan");
    $msg = q_one('SELECT * FROM notifications WHERE recipient_id = ?', [$student['id']]);
    contains('terlambat 2 hari', $msg['body']);
    login_as($student);
    $body = request('GET', '/kotak-masuk')->body;
    contains('is-new', $body);
    check(q_value('SELECT read_at FROM notifications WHERE id = ?', [$msg['id']]) !== null);
});

test('pesan ke semua siswa aktif', function () {
    login_as(make_user('petugas'));
    $active = (int) q_value("SELECT COUNT(*) FROM users WHERE role = 'siswa' AND status = 'aktif'");
    make_user('siswa', 'menunggu');
    $before = (int) q_value('SELECT COUNT(*) FROM notifications');
    request('POST', '/pesan', ['recipient' => 'semua', 'title' => 'Libur', 'body' => 'Perpustakaan tutup besok.']);
    same($before + $active, (int) q_value('SELECT COUNT(*) FROM notifications'));
    same(422, request('POST', '/pesan', ['recipient' => '999999999', 'title' => '', 'body' => ''])->status);
});

test('ekspor CSV: BOM, pemisah titik koma, dan sel rumus dinetralkan', function () {
    login_as($staff = make_user('petugas'));
    $student = make_user('siswa', 'aktif', ['name' => '=CMD|calc!A1']);
    loan_create((int) $student['id'], (int) make_book()['id'], today(), days(7), (int) $staff['id']);
    $r = request('GET', '/peminjaman/ekspor?status=aktif');
    same('text/csv; charset=utf-8', $r->headers['Content-Type']);
    check(str_starts_with($r->body, "\xEF\xBB\xBF"));
    contains('ID;Nama;Username', $r->body);
    contains("'=CMD|calc!A1", $r->body);
});

test('persetujuan anggota baru', function () {
    login_as(make_user('petugas'));
    $student = make_user('siswa', 'menunggu');
    request('POST', "/anggota/{$student['id']}/status", ['status' => 'aktif']);
    same('aktif', q_value('SELECT status FROM users WHERE id = ?', [$student['id']]));
    same(422, request('POST', "/anggota/{$student['id']}/status", ['status' => 'admin'])->status);
    $staff2 = make_user('petugas');
    same(404, request('POST', "/anggota/{$staff2['id']}/status", ['status' => 'nonaktif'])->status, 'petugas tidak bisa diubah dari sini');
});

/* ==========================================================================
   Halaman & performa
   ========================================================================== */

test('semua halaman utama tampil tanpa galat', function () {
    $staff = make_user('petugas');
    $student = make_user();
    $book = make_book();
    make_loan($student, $book, days(-3), days(4));
    login_as($staff);
    foreach (['/dashboard', '/buku', "/buku/{$book['id']}", '/buku/tambah', "/buku/{$book['id']}/ubah", '/anggota',
              '/peminjaman', '/peminjaman?status=terlambat', '/peminjaman?status=diajukan', '/peminjaman?status=kembali',
              '/peminjaman?status=semua', '/peminjaman/baru', '/pesan', '/aktivitas', '/akun'] as $path) {
        same(200, request('GET', $path)->status, $path);
    }
    login_as($student);
    foreach (['/katalog', '/katalog?tersedia=1&halaman=2', '/pinjaman-saya', '/kotak-masuk', '/akun'] as $path) {
        same(200, request('GET', $path)->status, $path);
    }
    logout();
    same(200, request('GET', '/masuk')->status);
    same(200, request('GET', '/daftar')->status);
    same(200, request('GET', '/healthz')->status);
});

test('jumlah query dashboard tetap walau data bertambah', function () {
    login_as($staff = make_user('petugas'));
    request('GET', '/dashboard');
    $before = queries_executed();
    request('GET', '/dashboard');
    $small = queries_executed() - $before - 1;
    for ($i = 0; $i < 25; $i++) {
        make_loan(make_user(), make_book(), days(-($i % 20) - 1), days(-$i + 5));
    }
    $before = queries_executed();
    request('GET', '/dashboard');
    $large = queries_executed() - $before - 1;
    same($small, $large, 'jumlah query');
    check($large <= 8, "query dashboard terlalu banyak: $large");
});

/* ---------- Menjalankan ---------- */

$filter = $argv[1] ?? '';
$passed = $failed = 0;
$started = microtime(true);
foreach ($tests as $name => $fn) {
    if ($filter !== '' && !str_contains($name, $filter)) {
        continue;
    }
    $_SESSION = [];
    reset_request();
    db()->beginTransaction();
    try {
        $fn();
        $passed++;
        echo "  \033[32m✓\033[0m $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  \033[31m✗ $name\033[0m\n    " . get_class($e) . ': ' . $e->getMessage() . "\n";
        if (!$e instanceof AssertionFailed) {
            echo '    ' . str_replace("\n", "\n    ", $e->getTraceAsString()) . "\n";
        }
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

array_map('unlink', glob($coverDir . '/*') ?: []);
@rmdir($coverDir);

printf("\n%d lulus, %d gagal (%.1f detik)\n", $passed, $failed, microtime(true) - $started);
exit($failed ? 1 : 0);
