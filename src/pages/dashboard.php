<?php
declare(strict_types=1);

/**
 * Dashboard petugas. Jumlah query tetap berapa pun banyaknya data:
 * semua angka dihitung dengan query agregat, bukan dengan memuat baris ke PHP.
 */
function page_dashboard(array $params): Response
{
    $today = today();
    $stats = q_one("SELECT
        (SELECT COUNT(*) FROM books) AS titles,
        (SELECT COALESCE(SUM(stock), 0) FROM books) AS copies,
        (SELECT COUNT(*) FROM loans WHERE status = 'dipinjam') AS borrowed,
        (SELECT COUNT(*) FROM loans WHERE status = 'dipinjam' AND due_on < ?) AS overdue,
        (SELECT COUNT(*) FROM loans WHERE status = 'diajukan') AS requests,
        (SELECT COUNT(*) FROM users WHERE role = 'siswa' AND status = 'aktif') AS members,
        (SELECT COUNT(*) FROM users WHERE role = 'siswa' AND status = 'menunggu') AS pending,
        (SELECT COALESCE(SUM(fine), 0) FROM loans WHERE status = 'kembali' AND returned_on >= ?) AS fines_month",
        [$today, date('Y-m-01', strtotime($today))]);

    // Peminjaman per bulan, 12 bulan terakhir (memakai index borrowed_on).
    $start = (new DateTimeImmutable($today))->modify('first day of this month')->modify('-11 months');
    $rows = q_all("SELECT DATE_FORMAT(borrowed_on, '%Y-%m') AS ym, COUNT(*) AS total FROM loans
                   WHERE borrowed_on >= ? GROUP BY ym", [$start->format('Y-m-d')]);
    $counts = array_column($rows, 'total', 'ym');
    $months = [];
    for ($i = 0; $i < 12; $i++) {
        $month = $start->modify("+$i months");
        $months[] = [
            'label' => mb_substr(BULAN[(int) $month->format('n') - 1], 0, 3),
            'full'  => BULAN[(int) $month->format('n') - 1] . ' ' . $month->format('Y'),
            'total' => (int) ($counts[$month->format('Y-m')] ?? 0),
        ];
    }

    $overdue = q_all("SELECT l.id, l.due_on, b.title, u.name, u.class_name FROM loans l
                      JOIN books b ON b.id = l.book_id JOIN users u ON u.id = l.user_id
                      WHERE l.status = 'dipinjam' AND l.due_on < ? ORDER BY l.due_on LIMIT 5", [$today]);

    $popular = q_all("SELECT b.id, b.title, b.author, b.cover, COUNT(*) AS total FROM loans l
                      JOIN books b ON b.id = l.book_id
                      WHERE l.borrowed_on >= ? GROUP BY b.id ORDER BY total DESC, b.title LIMIT 5",
        [$start->format('Y-m-d')]);

    $activities = q_all('SELECT a.action, a.detail, a.created_at, u.name FROM activities a
                         LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 7');

    return view('staff/dashboard', [
        'pageTitle'  => 'Dashboard',
        'stats'      => $stats,
        'months'     => $months,
        'overdue'    => $overdue,
        'popular'    => $popular,
        'activities' => $activities,
    ]);
}

function page_activities(array $params): Response
{
    $total = (int) q_value('SELECT COUNT(*) FROM activities');
    $pager = paginate($total, query_int('halaman', 1), 25);
    $rows = q_all('SELECT a.action, a.detail, a.created_at, u.name FROM activities a
                   LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT ' . $pager['per']
                   . ' OFFSET ' . $pager['offset']);
    return view('staff/activities', ['pageTitle' => 'Log aktivitas', 'rows' => $rows, 'pager' => $pager]);
}
