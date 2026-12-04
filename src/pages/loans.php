<?php
declare(strict_types=1);

const LOAN_TABS = [
    'aktif'     => 'Dipinjam',
    'terlambat' => 'Terlambat',
    'diajukan'  => 'Pengajuan',
    'kembali'   => 'Dikembalikan',
    'semua'     => 'Semua',
];

function loan_filters(): array
{
    $tab = array_key_exists(query('status'), LOAN_TABS) ? query('status') : 'aktif';
    $where = [];
    $args = [];
    switch ($tab) {
        case 'aktif':
            $where[] = "l.status = 'dipinjam'";
            break;
        case 'terlambat':
            $where[] = "l.status = 'dipinjam' AND l.due_on < ?";
            $args[] = today();
            break;
        case 'diajukan':
        case 'kembali':
            $where[] = 'l.status = ?';
            $args[] = $tab;
            break;
        default:
            $where[] = '1 = 1';
    }
    $q = mb_substr(query('q'), 0, 100);
    if ($q !== '') {
        $where[] = '(b.title LIKE ? OR u.name LIKE ? OR u.username LIKE ? OR u.class_name LIKE ?)';
        array_push($args, like($q), like($q), like($q), like($q));
    }
    $order = match ($tab) {
        'aktif', 'terlambat' => 'l.due_on, l.id',
        'diajukan'           => 'l.created_at, l.id',
        default              => 'l.id DESC',
    };
    return [$tab, implode(' AND ', $where), $args, $q, $order];
}

const LOAN_SELECT = 'SELECT l.*, b.title, b.author, b.cover, u.name, u.username, u.class_name
    FROM loans l JOIN books b ON b.id = l.book_id JOIN users u ON u.id = l.user_id';

function page_loans(array $params): Response
{
    [$tab, $where, $args, $q, $order] = loan_filters();
    $total = (int) q_value("SELECT COUNT(*) FROM loans l JOIN books b ON b.id = l.book_id
                            JOIN users u ON u.id = l.user_id WHERE $where", $args);
    $pager = paginate($total, query_int('halaman', 1));
    $loans = q_all(LOAN_SELECT . " WHERE $where ORDER BY $order LIMIT {$pager['per']} OFFSET {$pager['offset']}", $args);
    $counts = q_one("SELECT SUM(status = 'dipinjam') AS aktif, SUM(status = 'dipinjam' AND due_on < ?) AS terlambat,
                     SUM(status = 'diajukan') AS diajukan FROM loans", [today()]);
    return view('staff/loans', [
        'pageTitle' => 'Peminjaman',
        'tab'       => $tab,
        'loans'     => $loans,
        'pager'     => $pager,
        'q'         => $q,
        'counts'    => array_map('intval', $counts),
    ]);
}

function page_loans_export(array $params): Response
{
    [$tab, $where, $args, , $order] = loan_filters();
    $rows = q(LOAN_SELECT . " WHERE $where ORDER BY $order", $args);
    $generator = (function () use ($rows) {
        foreach ($rows as $l) {
            $fine = $l['status'] === 'kembali' ? (int) $l['fine']
                : ($l['status'] === 'dipinjam' ? loan_fine($l['due_on']) : 0);
            yield [$l['id'], $l['name'], $l['username'], $l['class_name'], $l['title'],
                status_label(loan_display_status($l))[0], $l['borrowed_on'], $l['due_on'], $l['returned_on'], $fine];
        }
    })();
    log_activity('ekspor', 'Mengekspor data peminjaman (' . LOAN_TABS[$tab] . ')');
    return csv_response('peminjaman-' . $tab . '-' . today() . '.csv',
        ['ID', 'Nama', 'Username', 'Kelas', 'Judul buku', 'Status', 'Tanggal pinjam', 'Jatuh tempo',
         'Tanggal kembali', 'Denda (Rp)'], $generator);
}

function page_loan_form(array $params): Response
{
    $errors = [];
    $old = ['user_id' => query('siswa'), 'book_id' => query('buku'), 'borrowed_on' => today(),
            'due_on' => default_due_date()];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = ['user_id' => input('user_id'), 'book_id' => input('book_id'),
                'borrowed_on' => input('borrowed_on'), 'due_on' => input('due_on')];
        if (!ctype_digit($old['user_id'])) {
            $errors['user_id'] = 'Pilih siswa.';
        }
        if (!ctype_digit($old['book_id'])) {
            $errors['book_id'] = 'Pilih buku.';
        }
        if (!$errors) {
            try {
                loan_create((int) $old['user_id'], (int) $old['book_id'], $old['borrowed_on'], $old['due_on'],
                    (int) current_user()['id']);
                flash('success', 'Peminjaman dicatat. Jatuh tempo ' . tgl($old['due_on'], false) . '.');
                return redirect('/peminjaman');
            } catch (RuleError $e) {
                $errors['form'] = $e->getMessage();
            }
        }
    }
    $students = q_all("SELECT id, name, username, class_name FROM users WHERE role = 'siswa' AND status = 'aktif'
                       ORDER BY name");
    $books = q_all('SELECT id, title, author, available FROM books WHERE available > 0 ORDER BY title');
    return view('staff/loan_form', [
        'pageTitle' => 'Catat peminjaman',
        'old'       => $old,
        'errors'    => $errors,
        'students'  => $students,
        'books'     => $books,
    ], 'app', $errors ? 422 : 200);
}

function page_loan_action(array $params): Response
{
    $id = (int) $params['id'];
    $staffId = (int) current_user()['id'];
    try {
        switch ($params['action']) {
            case 'setujui':
                loan_approve($id, $staffId);
                flash('success', 'Pengajuan disetujui. Jatuh tempo ' . tgl(default_due_date(), false) . '.');
                break;
            case 'tolak':
                loan_reject($id, $staffId);
                flash('success', 'Pengajuan ditolak dan stok dikembalikan.');
                break;
            case 'kembalikan':
                $fine = loan_return($id, $staffId);
                flash('success', $fine ? 'Buku diterima. Denda keterlambatan ' . rupiah($fine) . '.'
                    : 'Buku diterima tepat waktu.');
                break;
            case 'ingatkan':
                $loan = q_one(LOAN_SELECT . " WHERE l.id = ? AND l.status = 'dipinjam'", [$id]);
                if (!$loan) {
                    throw new RuleError('Pinjaman tidak aktif.');
                }
                $late = days_late($loan['due_on']);
                $body = $late
                    ? "Buku \"{$loan['title']}\" sudah terlambat $late hari sejak jatuh tempo " . tgl($loan['due_on'], false)
                      . '. Denda saat ini ' . rupiah(loan_fine($loan['due_on'])) . '. Mohon segera dikembalikan.'
                    : "Buku \"{$loan['title']}\" jatuh tempo pada " . tgl($loan['due_on'], false)
                      . '. Jangan lupa dikembalikan tepat waktu ya.';
                send_notification($staffId, [(int) $loan['user_id']], 'Pengingat pengembalian buku', $body);
                log_activity('ingatkan', 'Mengirim pengingat ke ' . $loan['name'] . ' untuk "' . $loan['title'] . '"');
                flash('success', 'Pengingat dikirim ke kotak masuk ' . $loan['name'] . '.');
                break;
        }
    } catch (RuleError $e) {
        flash('error', $e->getMessage());
    }
    return back('/peminjaman');
}

/* ---------- Pesan ---------- */

function page_messages(array $params): Response
{
    $user = current_user();
    $errors = [];
    $old = ['recipient' => query('untuk'), 'title' => '', 'body' => ''];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = ['recipient' => input('recipient'), 'title' => input('title'), 'body' => input('body')];
        if ($old['recipient'] === 'semua') {
            $recipients = array_map('intval', array_column(
                q_all("SELECT id FROM users WHERE role = 'siswa' AND status = 'aktif'"), 'id'));
        } elseif (ctype_digit($old['recipient'])
            && q_value("SELECT 1 FROM users WHERE id = ? AND role = 'siswa'", [(int) $old['recipient']])) {
            $recipients = [(int) $old['recipient']];
        } else {
            $recipients = [];
            $errors['recipient'] = 'Pilih penerima.';
        }
        if ($old['title'] === '' || mb_strlen($old['title']) > 120) {
            $errors['title'] = 'Judul 1–120 karakter.';
        }
        if ($old['body'] === '' || mb_strlen($old['body']) > 2000) {
            $errors['body'] = 'Isi pesan 1–2.000 karakter.';
        }
        if (!$errors) {
            $sent = send_notification((int) $user['id'], $recipients, $old['title'], $old['body']);
            log_activity('pesan', 'Mengirim pesan "' . $old['title'] . '" ke ' . $sent . ' siswa');
            flash('success', 'Pesan terkirim ke ' . $sent . ' siswa.');
            return redirect('/pesan');
        }
    }
    $total = (int) q_value('SELECT COUNT(*) FROM notifications');
    $pager = paginate($total, query_int('halaman', 1), 10);
    $messages = q_all("SELECT n.*, r.name AS recipient, s.name AS sender FROM notifications n
                       JOIN users r ON r.id = n.recipient_id JOIN users s ON s.id = n.sender_id
                       ORDER BY n.id DESC LIMIT {$pager['per']} OFFSET {$pager['offset']}");
    $students = q_all("SELECT id, name, class_name FROM users WHERE role = 'siswa' AND status = 'aktif' ORDER BY name");
    return view('staff/messages', [
        'pageTitle' => 'Pesan',
        'old'       => $old,
        'errors'    => $errors,
        'messages'  => $messages,
        'pager'     => $pager,
        'students'  => $students,
    ], 'app', $errors ? 422 : 200);
}
