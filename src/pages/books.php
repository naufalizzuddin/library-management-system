<?php
declare(strict_types=1);

/** Kondisi WHERE bersama untuk daftar buku petugas dan katalog siswa. */
function book_filters(): array
{
    $where = ['1 = 1'];
    $params = [];
    $q = mb_substr(query('q'), 0, 100);
    if ($q !== '') {
        $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.publisher LIKE ? OR b.isbn = ?)';
        array_push($params, like($q), like($q), like($q), normalize_isbn($q) ?: '-');
    }
    $category = query_int('kategori');
    if ($category) {
        $where[] = 'b.category_id = ?';
        $params[] = $category;
    }
    if (query('tersedia') === '1') {
        $where[] = 'b.available > 0';
    }
    return [implode(' AND ', $where), $params, $q, $category];
}

function page_books(array $params): Response
{
    [$where, $args, $q, $category] = book_filters();
    $sort = match (query('urut')) {
        'penulis' => 'b.author, b.title',
        'terbaru' => 'b.id DESC',
        'stok'    => 'b.available, b.title',
        default   => 'b.title',
    };
    $total = (int) q_value("SELECT COUNT(*) FROM books b WHERE $where", $args);
    $pager = paginate($total, query_int('halaman', 1));
    $books = q_all("SELECT b.*, c.name AS category FROM books b LEFT JOIN categories c ON c.id = b.category_id
                    WHERE $where ORDER BY $sort LIMIT {$pager['per']} OFFSET {$pager['offset']}", $args);
    return view('staff/books', [
        'pageTitle'  => 'Koleksi buku',
        'books'      => $books,
        'pager'      => $pager,
        'q'          => $q,
        'category'   => $category,
        'categories' => categories(),
    ]);
}

function page_book_detail(array $params): Response
{
    $book = find_book((int) $params['id']);
    $total = (int) q_value('SELECT COUNT(*) FROM loans WHERE book_id = ?', [$book['id']]);
    $pager = paginate($total, query_int('halaman', 1), 10);
    $loans = q_all("SELECT l.*, u.name, u.username, u.class_name FROM loans l JOIN users u ON u.id = l.user_id
                    WHERE l.book_id = ? ORDER BY l.id DESC LIMIT {$pager['per']} OFFSET {$pager['offset']}",
        [$book['id']]);
    return view('staff/book_detail', [
        'pageTitle' => $book['title'],
        'book'      => $book,
        'loans'     => $loans,
        'pager'     => $pager,
    ]);
}

function page_book_form(array $params): Response
{
    $existing = isset($params['id']) ? find_book((int) $params['id']) : null;
    $errors = [];
    $old = $existing ? [
        'title' => $existing['title'], 'author' => $existing['author'], 'publisher' => $existing['publisher'],
        'isbn' => (string) $existing['isbn'], 'year' => (string) $existing['year'],
        'category_id' => (string) $existing['category_id'], 'new_category' => '',
        'stock' => (string) $existing['stock'], 'description' => (string) $existing['description'],
    ] : ['title' => '', 'author' => '', 'publisher' => '', 'isbn' => '', 'year' => '', 'category_id' => '',
         'new_category' => '', 'stock' => '1', 'description' => ''];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $fields = ['title', 'author', 'publisher', 'isbn', 'year', 'category_id', 'new_category', 'stock', 'description'];
        $in = array_combine($fields, array_map('input', $fields));
        [$data, $errors] = validate_book($in, $existing);
        $old = $in;
        $cover = null;
        if (!$errors) {
            [$cover, $coverError] = store_cover($_FILES['cover'] ?? null);
            if ($coverError) {
                $errors['cover'] = $coverError;
            }
        }
        if (!$errors) {
            $id = save_book($data, $existing, $cover);
            if ($cover && $existing) {
                delete_cover($existing['cover']);
            }
            if ($existing && input('remove_cover') === '1' && !$cover) {
                q('UPDATE books SET cover = NULL WHERE id = ?', [$id]);
                delete_cover($existing['cover']);
            }
            flash('success', $existing ? 'Perubahan "' . $data['title'] . '" disimpan.'
                : '"' . $data['title'] . '" ditambahkan ke koleksi.');
            return redirect('/buku/' . $id);
        }
    }

    return view('staff/book_form', [
        'pageTitle'  => $existing ? 'Ubah buku' : 'Tambah buku',
        'book'       => $existing,
        'old'        => $old,
        'errors'     => $errors,
        'categories' => categories(),
    ], 'app', $errors ? 422 : 200);
}

function page_book_delete(array $params): Response
{
    try {
        $book = delete_book((int) $params['id']);
        delete_cover($book['cover']);
        flash('success', '"' . $book['title'] . '" dihapus dari koleksi.');
        return redirect('/buku');
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
        return back('/buku/' . (int) $params['id']);
    }
}

/* ---------- Anggota ---------- */

function page_members(array $params): Response
{
    $status = in_array(query('status'), ['menunggu', 'aktif', 'nonaktif'], true) ? query('status') : '';
    $where = ["u.role = 'siswa'"];
    $args = [];
    if ($status) {
        $where[] = 'u.status = ?';
        $args[] = $status;
    }
    $q = mb_substr(query('q'), 0, 100);
    if ($q !== '') {
        $where[] = '(u.name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.class_name LIKE ?)';
        array_push($args, like($q), like($q), like($q), like($q));
    }
    $whereSql = implode(' AND ', $where);
    $total = (int) q_value("SELECT COUNT(*) FROM users u WHERE $whereSql", $args);
    $pager = paginate($total, query_int('halaman', 1));
    $members = q_all("SELECT u.*, COALESCE(a.active, 0) AS active_loans, COALESCE(a.late, 0) AS late_loans
        FROM users u
        LEFT JOIN (SELECT user_id, SUM(status IN ('diajukan', 'dipinjam')) AS active,
                          SUM(status = 'dipinjam' AND due_on < ?) AS late
                   FROM loans GROUP BY user_id) a ON a.user_id = u.id
        WHERE $whereSql
        ORDER BY FIELD(u.status, 'menunggu', 'aktif', 'nonaktif'), u.name
        LIMIT {$pager['per']} OFFSET {$pager['offset']}", [today(), ...$args]);
    $counts = array_column(q_all("SELECT status, COUNT(*) AS total FROM users WHERE role = 'siswa' GROUP BY status"),
        'total', 'status');
    return view('staff/members', [
        'pageTitle' => 'Anggota',
        'members'   => $members,
        'pager'     => $pager,
        'status'    => $status,
        'q'         => $q,
        'counts'    => $counts,
    ]);
}

function page_member_status(array $params): Response
{
    $new = input('status');
    if (!in_array($new, ['aktif', 'nonaktif'], true)) {
        throw new HttpError(422);
    }
    $member = q_one("SELECT id, name, status FROM users WHERE id = ? AND role = 'siswa'", [(int) $params['id']]);
    if (!$member) {
        throw new HttpError(404);
    }
    q('UPDATE users SET status = ? WHERE id = ?', [$new, $member['id']]);
    $verb = $new === 'aktif' ? ($member['status'] === 'menunggu' ? 'menyetujui' : 'mengaktifkan') : 'menonaktifkan';
    log_activity('anggota', ucfirst($verb) . ' akun ' . $member['name']);
    flash('success', 'Berhasil ' . $verb . ' akun ' . $member['name'] . '.');
    return back('/anggota');
}
