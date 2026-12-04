<?php
declare(strict_types=1);

/*
 * Aturan perpustakaan: peminjaman, pengembalian, denda, dan stok.
 * Setiap perubahan stok dilakukan dengan UPDATE bersyarat di dalam transaksi
 * sehingga stok tidak bisa minus dan pengembalian ganda tidak menambah stok dua kali.
 */

function today(): string
{
    return $GLOBALS['__today'] ?? date('Y-m-d');
}

function days_between(string $from, string $to): int
{
    return (int) (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->format('%r%a');
}

/** Hari keterlambatan (0 jika belum lewat jatuh tempo). */
function days_late(string $dueOn, ?string $on = null): int
{
    return max(0, days_between($dueOn, $on ?? today()));
}

function loan_fine(string $dueOn, ?string $returnedOn = null, ?int $perDay = null): int
{
    return days_late($dueOn, $returnedOn) * ($perDay ?? config('fine_per_day'));
}

function default_due_date(?string $from = null): string
{
    return (new DateTimeImmutable($from ?? today()))->modify('+' . config('loan_days') . ' days')->format('Y-m-d');
}

function valid_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

/** Status tampilan: 'dipinjam' yang lewat jatuh tempo menjadi 'terlambat'. */
function loan_display_status(array $loan): string
{
    if ($loan['status'] === 'dipinjam' && $loan['due_on'] < today()) {
        return 'terlambat';
    }
    return $loan['status'];
}

function find_loan(int $id): array
{
    $loan = q_one('SELECT * FROM loans WHERE id = ?', [$id]);
    if (!$loan) {
        throw new HttpError(404);
    }
    return $loan;
}

/** Mengunci baris siswa dan memastikan ia boleh meminjam buku ini. */
function assert_can_borrow(int $userId, int $bookId): array
{
    $student = q_one("SELECT id, name, status FROM users WHERE id = ? AND role = 'siswa' FOR UPDATE", [$userId]);
    if (!$student) {
        throw new RuleError('Siswa tidak ditemukan.');
    }
    if ($student['status'] !== 'aktif') {
        throw new RuleError('Akun ' . $student['name'] . ' belum aktif.');
    }
    $active = q_all("SELECT book_id FROM loans WHERE user_id = ? AND status IN ('diajukan', 'dipinjam')", [$userId]);
    if (in_array($bookId, array_map('intval', array_column($active, 'book_id')), true)) {
        throw new RuleError('Buku ini sedang dipinjam atau diajukan oleh ' . $student['name'] . '.');
    }
    if (count($active) >= config('max_active')) {
        throw new RuleError('Batas ' . config('max_active') . ' pinjaman aktif sudah tercapai.');
    }
    $hasOverdue = q_value("SELECT 1 FROM loans WHERE user_id = ? AND status = 'dipinjam' AND due_on < ? LIMIT 1",
        [$userId, today()]);
    if ($hasOverdue) {
        throw new RuleError('Masih ada buku yang terlambat dikembalikan. Kembalikan dulu sebelum meminjam lagi.');
    }
    return $student;
}

/** Mengurangi stok tersedia secara atomik. */
function take_stock(int $bookId): array
{
    $book = q_one('SELECT id, title FROM books WHERE id = ?', [$bookId]);
    if (!$book) {
        throw new RuleError('Buku tidak ditemukan.');
    }
    if (q('UPDATE books SET available = available - 1 WHERE id = ? AND available > 0', [$bookId])->rowCount() !== 1) {
        throw new RuleError('Stok "' . $book['title'] . '" sedang habis.');
    }
    return $book;
}

function release_stock(int $bookId): void
{
    q('UPDATE books SET available = LEAST(stock, available + 1) WHERE id = ?', [$bookId]);
}

/** Petugas mencatat peminjaman langsung di meja sirkulasi. */
function loan_create(int $userId, int $bookId, string $borrowedOn, string $dueOn, int $staffId): int
{
    if (!valid_date($borrowedOn) || !valid_date($dueOn)) {
        throw new RuleError('Tanggal tidak valid.');
    }
    if ($dueOn < $borrowedOn) {
        throw new RuleError('Jatuh tempo tidak boleh sebelum tanggal pinjam.');
    }
    if ($borrowedOn > today()) {
        throw new RuleError('Tanggal pinjam tidak boleh di masa depan.');
    }
    return db_tx(function () use ($userId, $bookId, $borrowedOn, $dueOn, $staffId) {
        $student = assert_can_borrow($userId, $bookId);
        $book = take_stock($bookId);
        q("INSERT INTO loans (book_id, user_id, status, borrowed_on, due_on, processed_by)
           VALUES (?, ?, 'dipinjam', ?, ?, ?)", [$bookId, $userId, $borrowedOn, $dueOn, $staffId]);
        $id = (int) db()->lastInsertId();
        log_activity('pinjam', $student['name'] . ' meminjam "' . $book['title'] . '"', $staffId);
        return $id;
    });
}

/** Siswa mengajukan pinjaman dari katalog. Stok langsung dipesan. */
function loan_request(int $userId, int $bookId): int
{
    return db_tx(function () use ($userId, $bookId) {
        $student = assert_can_borrow($userId, $bookId);
        $book = take_stock($bookId);
        q("INSERT INTO loans (book_id, user_id, status) VALUES (?, ?, 'diajukan')", [$bookId, $userId]);
        $id = (int) db()->lastInsertId();
        log_activity('ajukan', $student['name'] . ' mengajukan "' . $book['title'] . '"', $userId);
        return $id;
    });
}

/** Mengubah status dengan syarat status lama, lalu mengembalikan data pinjaman. */
function loan_transition(int $id, string $from, string $sql, array $params): array
{
    $loan = find_loan($id);
    if (q("UPDATE loans SET $sql WHERE id = ? AND status = ?", [...$params, $id, $from])->rowCount() !== 1) {
        throw new RuleError('Status pinjaman sudah berubah. Muat ulang halaman.');
    }
    return $loan + q_one('SELECT b.title, u.name FROM loans l JOIN books b ON b.id = l.book_id
                          JOIN users u ON u.id = l.user_id WHERE l.id = ?', [$id]);
}

function loan_approve(int $id, int $staffId): void
{
    db_tx(function () use ($id, $staffId) {
        $loan = loan_transition($id, 'diajukan', "status = 'dipinjam', borrowed_on = ?, due_on = ?, processed_by = ?",
            [today(), default_due_date(), $staffId]);
        log_activity('setujui', 'Pengajuan ' . $loan['name'] . ' untuk "' . $loan['title'] . '" disetujui', $staffId);
    });
}

function loan_reject(int $id, int $staffId): void
{
    db_tx(function () use ($id, $staffId) {
        $loan = loan_transition($id, 'diajukan', "status = 'ditolak', processed_by = ?", [$staffId]);
        release_stock((int) $loan['book_id']);
        log_activity('tolak', 'Pengajuan ' . $loan['name'] . ' untuk "' . $loan['title'] . '" ditolak', $staffId);
    });
}

function loan_cancel(int $id, int $userId): void
{
    db_tx(function () use ($id, $userId) {
        $loan = find_loan($id);
        if ((int) $loan['user_id'] !== $userId) {
            throw new HttpError(404);
        }
        $loan = loan_transition($id, 'diajukan', "status = 'batal'", []);
        release_stock((int) $loan['book_id']);
        log_activity('batal', $loan['name'] . ' membatalkan pengajuan "' . $loan['title'] . '"', $userId);
    });
}

/** Mengembalikan buku. Mengembalikan besar denda yang dicatat. */
function loan_return(int $id, int $staffId, ?string $returnedOn = null): int
{
    $returnedOn ??= today();
    return db_tx(function () use ($id, $staffId, $returnedOn) {
        $current = find_loan($id);
        $fine = $current['due_on'] ? loan_fine($current['due_on'], $returnedOn) : 0;
        $loan = loan_transition($id, 'dipinjam', 'status = \'kembali\', returned_on = ?, fine = ?, processed_by = ?',
            [$returnedOn, $fine, $staffId]);
        release_stock((int) $loan['book_id']);
        $note = $fine ? ' (denda ' . rupiah($fine) . ')' : '';
        log_activity('kembali', $loan['name'] . ' mengembalikan "' . $loan['title'] . '"' . $note, $staffId);
        return $fine;
    });
}

function send_notification(int $senderId, array $recipientIds, string $title, string $body): int
{
    if (!$recipientIds) {
        return 0;
    }
    return db_tx(function () use ($senderId, $recipientIds, $title, $body) {
        $stmt = db()->prepare('INSERT INTO notifications (sender_id, recipient_id, title, body) VALUES (?, ?, ?, ?)');
        foreach ($recipientIds as $id) {
            $stmt->execute([$senderId, $id, $title, $body]);
        }
        return count($recipientIds);
    });
}

/* ---------- Buku ---------- */

function categories(): array
{
    return q_all('SELECT id, name FROM categories ORDER BY name');
}

function find_book(int $id): array
{
    $book = q_one('SELECT b.*, c.name AS category FROM books b LEFT JOIN categories c ON c.id = b.category_id
                   WHERE b.id = ?', [$id]);
    if (!$book) {
        throw new HttpError(404);
    }
    return $book;
}

function normalize_isbn(string $isbn): string
{
    return strtoupper(preg_replace('/[^0-9Xx]/', '', $isbn) ?? '');
}

function valid_isbn(string $isbn): bool
{
    if (strlen($isbn) === 10) {
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $c = $isbn[$i];
            if ($c === 'X' && $i === 9) {
                $digit = 10;
            } elseif (ctype_digit($c)) {
                $digit = (int) $c;
            } else {
                return false;
            }
            $sum += $digit * (10 - $i);
        }
        return $sum % 11 === 0;
    }
    if (strlen($isbn) === 13 && ctype_digit($isbn)) {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $isbn[$i] * ($i % 2 ? 3 : 1);
        }
        return (10 - $sum % 10) % 10 === (int) $isbn[12];
    }
    return false;
}

/**
 * Validasi formulir buku. Mengembalikan [data bersih, galat].
 * $existing berisi buku lama saat mengubah, untuk menghitung ulang stok tersedia.
 */
function validate_book(array $in, ?array $existing = null): array
{
    $errors = [];
    $data = [
        'title'       => $in['title'] ?? '',
        'author'      => $in['author'] ?? '',
        'publisher'   => $in['publisher'] ?? '',
        'isbn'        => normalize_isbn($in['isbn'] ?? ''),
        'year'        => $in['year'] ?? '',
        'category_id' => $in['category_id'] ?? '',
        'new_category' => $in['new_category'] ?? '',
        'stock'       => $in['stock'] ?? '',
        'description' => $in['description'] ?? '',
    ];
    foreach (['title' => 200, 'author' => 120, 'publisher' => 120] as $field => $max) {
        if ($data[$field] === '') {
            $errors[$field] = 'Wajib diisi.';
        } elseif (mb_strlen($data[$field]) > $max) {
            $errors[$field] = "Maksimal $max karakter.";
        }
    }
    if ($data['isbn'] !== '') {
        if (!valid_isbn($data['isbn'])) {
            $errors['isbn'] = 'ISBN tidak valid (10 atau 13 digit, cek digit terakhir).';
        } elseif (q_value('SELECT 1 FROM books WHERE isbn = ? AND id <> ?', [$data['isbn'], $existing['id'] ?? 0])) {
            $errors['isbn'] = 'ISBN ini sudah dipakai buku lain.';
        }
    }
    if ($data['year'] !== '' && (!ctype_digit($data['year']) || (int) $data['year'] < 1000
            || (int) $data['year'] > (int) date('Y') + 1)) {
        $errors['year'] = 'Tahun terbit tidak valid.';
    }
    if (!ctype_digit($data['stock']) || (int) $data['stock'] < 1 || (int) $data['stock'] > 999) {
        $errors['stock'] = 'Jumlah eksemplar 1–999.';
    } elseif ($existing) {
        $out = (int) $existing['stock'] - (int) $existing['available'];
        if ((int) $data['stock'] < $out) {
            $errors['stock'] = "Ada $out eksemplar yang sedang dipinjam/diajukan; jumlah tidak boleh kurang dari itu.";
        }
    }
    if ($data['category_id'] !== '' && !q_value('SELECT 1 FROM categories WHERE id = ?', [(int) $data['category_id']])) {
        $errors['category_id'] = 'Kategori tidak ditemukan.';
    }
    if (mb_strlen($data['new_category']) > 60) {
        $errors['new_category'] = 'Maksimal 60 karakter.';
    }
    if (mb_strlen($data['description']) > 2000) {
        $errors['description'] = 'Maksimal 2.000 karakter.';
    }
    return [$data, $errors];
}

function resolve_category(array $data): ?int
{
    if ($data['new_category'] !== '') {
        q('INSERT IGNORE INTO categories (name) VALUES (?)', [$data['new_category']]);
        return (int) q_value('SELECT id FROM categories WHERE name = ?', [$data['new_category']]);
    }
    return $data['category_id'] === '' ? null : (int) $data['category_id'];
}

function save_book(array $data, ?array $existing, ?string $cover): int
{
    return db_tx(function () use ($data, $existing, $cover) {
        $categoryId = resolve_category($data);
        $values = [
            $data['isbn'] ?: null, $data['title'], $data['author'], $data['publisher'],
            $data['year'] === '' ? null : (int) $data['year'], $categoryId, $data['description'] ?: null,
        ];
        if ($existing) {
            $out = (int) $existing['stock'] - (int) $existing['available'];
            q('UPDATE books SET isbn = ?, title = ?, author = ?, publisher = ?, year = ?, category_id = ?,
               description = ?, stock = ?, available = ?, cover = COALESCE(?, cover) WHERE id = ?',
                [...$values, (int) $data['stock'], (int) $data['stock'] - $out, $cover, $existing['id']]);
            log_activity('ubah_buku', 'Mengubah data "' . $data['title'] . '"');
            return (int) $existing['id'];
        }
        q('INSERT INTO books (isbn, title, author, publisher, year, category_id, description, stock, available, cover)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$values, (int) $data['stock'], (int) $data['stock'], $cover]);
        log_activity('tambah_buku', 'Menambahkan "' . $data['title'] . '" (' . $data['stock'] . ' eksemplar)');
        return (int) db()->lastInsertId();
    });
}

/** Buku hanya bisa dihapus jika tidak pernah dipinjam (riwayat tetap utuh). */
function delete_book(int $id): array
{
    return db_tx(function () use ($id) {
        $book = find_book($id);
        if (q_value('SELECT 1 FROM loans WHERE book_id = ? LIMIT 1', [$id])) {
            throw new RuleError('"' . $book['title'] . '" punya riwayat peminjaman sehingga tidak bisa dihapus. '
                . 'Kurangi jumlah eksemplarnya jika buku hilang atau rusak.');
        }
        q('DELETE FROM books WHERE id = ?', [$id]);
        log_activity('hapus_buku', 'Menghapus "' . $book['title'] . '"');
        return $book;
    });
}
