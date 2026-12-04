<?php
declare(strict_types=1);

function page_catalog(array $params): Response
{
    $user = current_user();
    [$where, $args, $q, $category] = book_filters();
    $total = (int) q_value("SELECT COUNT(*) FROM books b WHERE $where", $args);
    $pager = paginate($total, query_int('halaman', 1), 12);
    $books = q_all("SELECT b.id, b.title, b.author, b.publisher, b.year, b.cover, b.available, b.stock,
                           c.name AS category
                    FROM books b LEFT JOIN categories c ON c.id = b.category_id
                    WHERE $where ORDER BY b.title LIMIT {$pager['per']} OFFSET {$pager['offset']}", $args);
    $mine = array_column(q_all("SELECT book_id, status FROM loans WHERE user_id = ? AND status IN ('diajukan', 'dipinjam')",
        [$user['id']]), 'status', 'book_id');
    return view('student/catalog', [
        'pageTitle'  => 'Katalog',
        'books'      => $books,
        'pager'      => $pager,
        'q'          => $q,
        'category'   => $category,
        'categories' => categories(),
        'mine'       => $mine,
        'slotsLeft'  => config('max_active') - count($mine),
    ]);
}

function page_catalog_request(array $params): Response
{
    try {
        loan_request((int) current_user()['id'], (int) $params['id']);
        flash('success', 'Pengajuan terkirim. Ambil bukunya di meja sirkulasi setelah disetujui petugas.');
        return redirect('/pinjaman-saya');
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
        return back('/katalog');
    }
}

function page_my_loans(array $params): Response
{
    $user = current_user();
    $active = q_all("SELECT l.*, b.title, b.author, b.cover FROM loans l JOIN books b ON b.id = l.book_id
                     WHERE l.user_id = ? AND l.status IN ('diajukan', 'dipinjam')
                     ORDER BY l.status = 'diajukan', l.due_on, l.id", [$user['id']]);
    $total = (int) q_value("SELECT COUNT(*) FROM loans WHERE user_id = ? AND status IN ('kembali', 'ditolak', 'batal')",
        [$user['id']]);
    $pager = paginate($total, query_int('halaman', 1), 10);
    $history = q_all("SELECT l.*, b.title, b.author FROM loans l JOIN books b ON b.id = l.book_id
                      WHERE l.user_id = ? AND l.status IN ('kembali', 'ditolak', 'batal')
                      ORDER BY l.id DESC LIMIT {$pager['per']} OFFSET {$pager['offset']}", [$user['id']]);
    return view('student/my_loans', [
        'pageTitle' => 'Pinjaman saya',
        'active'    => $active,
        'history'   => $history,
        'pager'     => $pager,
    ]);
}

function page_my_loan_cancel(array $params): Response
{
    try {
        loan_cancel((int) $params['id'], (int) current_user()['id']);
        flash('success', 'Pengajuan dibatalkan.');
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
    return redirect('/pinjaman-saya');
}

function page_inbox(array $params): Response
{
    $user = current_user();
    $total = (int) q_value('SELECT COUNT(*) FROM notifications WHERE recipient_id = ?', [$user['id']]);
    $pager = paginate($total, query_int('halaman', 1), 10);
    $messages = q_all("SELECT n.*, s.name AS sender FROM notifications n JOIN users s ON s.id = n.sender_id
                       WHERE n.recipient_id = ? ORDER BY n.id DESC LIMIT {$pager['per']} OFFSET {$pager['offset']}",
        [$user['id']]);
    // Tandai dibaca setelah diambil, supaya pesan baru masih bisa disorot di tampilan ini.
    q('UPDATE notifications SET read_at = NOW() WHERE recipient_id = ? AND read_at IS NULL', [$user['id']]);
    $GLOBALS['__unread_cleared'] = true;
    return view('student/inbox', ['pageTitle' => 'Kotak masuk', 'messages' => $messages, 'pager' => $pager]);
}
