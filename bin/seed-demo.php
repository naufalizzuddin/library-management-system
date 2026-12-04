<?php
declare(strict_types=1);

/*
 * Mengisi data contoh: 1 petugas, 18 siswa, 40 buku, dan sekitar setahun riwayat peminjaman.
 * Tanggal dibuat relatif terhadap hari ini sehingga selalu ada pinjaman aktif,
 * yang terlambat, dan pengajuan yang menunggu.
 *
 *   php bin/seed-demo.php --password <sandi>             isi jika database masih kosong
 *   php bin/seed-demo.php --password <sandi> --reset     HAPUS SEMUA DATA lalu isi ulang
 *   php bin/seed-demo.php --password <sandi> --if-empty  diam saja jika sudah ada data (untuk entrypoint)
 */

require __DIR__ . '/../src/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$opts = getopt('', ['password:', 'reset', 'if-empty']);
$password = (string) ($opts['password'] ?? '');
if (mb_strlen($password) < 8) {
    fwrite(STDERR, "Pakai --password dengan minimal 8 karakter.\n");
    exit(1);
}

$hasData = (int) q_value('SELECT (SELECT COUNT(*) FROM users) + (SELECT COUNT(*) FROM books)') > 0;
if ($hasData && isset($opts['if-empty'])) {
    echo "Data sudah ada, seed dilewati.\n";
    exit(0);
}
if ($hasData && !isset($opts['reset'])) {
    fwrite(STDERR, "Database sudah berisi data. Tambahkan --reset untuk MENGHAPUS SEMUA DATA lalu mengisi ulang.\n");
    exit(1);
}

if (isset($opts['reset'])) {
    db()->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['activities', 'notifications', 'loans', 'login_attempts', 'books', 'users'] as $table) {
        db()->exec("TRUNCATE TABLE $table");
    }
    db()->exec('SET FOREIGN_KEY_CHECKS = 1');
    foreach (glob(config('cover_dir') . '/*') ?: [] as $file) {
        if (preg_match(COVER_NAME_PATTERN, basename($file))) {
            unlink($file);
        }
    }
    echo "Semua data lama dihapus.\n";
}

mt_srand(2026);
$today = new DateTimeImmutable(today());
$day = fn (int $offset): string => $today->modify("$offset days")->format('Y-m-d');
$hash = password_hash($password, PASSWORD_DEFAULT);
$category = array_column(categories(), 'id', 'name');

db_tx(function () use ($hash, $category, $day, $today) {
    /* ---------- Akun ---------- */
    $insertUser = db()->prepare('INSERT INTO users (role, name, username, email, class_name, password_hash, status, created_at)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $insertUser->execute(['petugas', 'Ratna Sari Dewi', 'petugas', 'petugas@perpusku.test', null, $hash, 'aktif',
        $day(-400) . ' 08:00:00']);
    $staffId = (int) db()->lastInsertId();

    $students = [
        ['Alya Kusuma Wardani', 'siswa', 'XI IPA 2', 'aktif'],
        ['Raka Pratama', 'raka', 'X IPA 1', 'aktif'],
        ['Nadia Putri Lestari', 'nadia', 'XI IPS 2', 'aktif'],
        ['Bagas Wicaksono', 'bagas', 'XII IPA 3', 'aktif'],
        ['Salsabila Azzahra', 'salsa', 'X IPS 1', 'aktif'],
        ['Dimas Aditya Nugroho', 'dimas', 'XI IPA 1', 'aktif'],
        ['Aulia Rahmawati', 'aulia', 'XII IPS 1', 'aktif'],
        ['Fajar Ramadhan', 'fajar', 'X IPA 2', 'aktif'],
        ['Kirana Maheswari', 'kirana', 'XI IPA 2', 'aktif'],
        ['Rizky Maulana', 'rizky', 'XII IPA 1', 'aktif'],
        ['Intan Permatasari', 'intan', 'X IPS 2', 'aktif'],
        ['Yoga Saputra', 'yoga', 'XI IPS 1', 'aktif'],
        ['Citra Ayu Lestari', 'citra', 'XII IPS 2', 'aktif'],
        ['Hendra Gunawan', 'hendra', 'XII IPA 2', 'nonaktif'],
        ['Gilang Mahardika', 'gilang', 'X IPA 3', 'menunggu'],
        ['Putri Anjani', 'putri', 'X IPS 3', 'menunggu'],
        ['Bima Sakti Nugraha', 'bima', 'X IPA 1', 'menunggu'],
        ['Laras Wulandari', 'laras', 'XI IPS 3', 'aktif'],
    ];
    $studentIds = [];
    foreach ($students as $i => [$name, $username, $class, $status]) {
        $created = $status === 'menunggu' ? $day(-mt_rand(0, 3)) . ' 1' . mt_rand(0, 9) . ':15:00' : $day(-380 + $i * 9) . ' 09:30:00';
        $insertUser->execute(['siswa', $name, $username, $username . '@siswa.perpusku.test', $class, $hash, $status, $created]);
        $studentIds[$username] = ['id' => (int) db()->lastInsertId(), 'status' => $status, 'name' => $name];
    }
    $active = array_values(array_filter($studentIds, fn ($s) => $s['status'] !== 'menunggu'));

    /* ---------- Buku ---------- */
    $books = [
        ['Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 'Sastra Indonesia', 4, 9],
        ['Sang Pemimpi', 'Andrea Hirata', 'Bentang Pustaka', 2006, 'Sastra Indonesia', 2, 5],
        ['Bumi Manusia', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 2005, 'Sastra Indonesia', 3, 7],
        ['Rumah Kaca', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 2006, 'Sastra Indonesia', 1, 2],
        ['Ronggeng Dukuh Paruk', 'Ahmad Tohari', 'Gramedia Pustaka Utama', 2003, 'Sastra Indonesia', 2, 3],
        ['Cantik Itu Luka', 'Eka Kurniawan', 'Gramedia Pustaka Utama', 2004, 'Sastra Indonesia', 2, 4],
        ['Laut Bercerita', 'Leila S. Chudori', 'Kepustakaan Populer Gramedia', 2017, 'Sastra Indonesia', 3, 8],
        ['Pulang', 'Leila S. Chudori', 'Kepustakaan Populer Gramedia', 2012, 'Sastra Indonesia', 2, 3],
        ['Gadis Kretek', 'Ratih Kumala', 'Gramedia Pustaka Utama', 2012, 'Sastra Indonesia', 2, 4],
        ['Negeri 5 Menara', 'Ahmad Fuadi', 'Gramedia Pustaka Utama', 2009, 'Fiksi', 3, 6],
        ['Perahu Kertas', 'Dee Lestari', 'Bentang Pustaka', 2009, 'Fiksi', 2, 5],
        ['Hujan', 'Tere Liye', 'Gramedia Pustaka Utama', 2016, 'Fiksi', 3, 9],
        ['Bumi', 'Tere Liye', 'Gramedia Pustaka Utama', 2014, 'Fiksi', 3, 8],
        ['Pulang-Pergi', 'Tere Liye', 'Sabak Grip', 2021, 'Fiksi', 2, 5],
        ['Orang-Orang Biasa', 'Andrea Hirata', 'Bentang Pustaka', 2019, 'Fiksi', 2, 3],
        ['Dilan: Dia adalah Dilanku Tahun 1990', 'Pidi Baiq', 'Pastel Books', 2014, 'Fiksi', 3, 6],
        ['Harry Potter dan Batu Bertuah', 'J.K. Rowling', 'Gramedia Pustaka Utama', 2000, 'Fiksi', 3, 7],
        ['The Lord of the Rings', 'J.R.R. Tolkien', 'Allen & Unwin', 1954, 'Fiksi', 2, 3],
        ['Filosofi Teras', 'Henry Manampiring', 'Penerbit Buku Kompas', 2018, 'Pengembangan Diri', 3, 7],
        ['Atomic Habits', 'James Clear', 'Avery', 2018, 'Pengembangan Diri', 2, 6],
        ['Sebuah Seni untuk Bersikap Bodo Amat', 'Mark Manson', 'Grasindo', 2018, 'Pengembangan Diri', 2, 4],
        ['Sapiens: Riwayat Singkat Umat Manusia', 'Yuval Noah Harari', 'Kepustakaan Populer Gramedia', 2017, 'Sejarah', 2, 4],
        ['Sejarah Indonesia Modern 1200–2008', 'M.C. Ricklefs', 'Serambi', 2008, 'Sejarah', 1, 2],
        ['Habis Gelap Terbitlah Terang', 'R.A. Kartini', 'Balai Pustaka', 1922, 'Biografi', 2, 2],
        ['Educated', 'Tara Westover', 'Random House', 2018, 'Biografi', 1, 2],
        ['A Brief History of Time', 'Stephen Hawking', 'Bantam Books', 1988, 'Sains', 1, 2],
        ['Cosmos', 'Carl Sagan', 'Random House', 1980, 'Sains', 1, 2],
        ['The Selfish Gene', 'Richard Dawkins', 'Oxford University Press', 1976, 'Sains', 1, 1],
        ['Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 'Teknologi', 2, 3],
        ['The Pragmatic Programmer', 'Andrew Hunt & David Thomas', 'Addison-Wesley', 1999, 'Teknologi', 1, 2],
        ['Algoritma dan Pemrograman', 'Rinaldi Munir', 'Informatika', 2016, 'Teknologi', 3, 4],
        ['Matematika Kelas XI', 'Tim Penulis', 'Erlangga', 2017, 'Pelajaran', 6, 6],
        ['Fisika Kelas XII', 'Tim Penulis', 'Erlangga', 2018, 'Pelajaran', 5, 5],
        ['Biologi Kelas X', 'Tim Penulis', 'Erlangga', 2017, 'Pelajaran', 5, 4],
        ['Bahasa Inggris: Think Globally Act Locally', 'Tim Penulis', 'Pusat Kurikulum dan Perbukuan', 2017, 'Pelajaran', 4, 3],
        ['Kamus Besar Bahasa Indonesia', 'Badan Bahasa', 'Balai Pustaka', 2008, 'Referensi', 2, 1],
        ['Atlas Indonesia dan Dunia', 'Tim Redaksi', 'Erlangga', 2019, 'Referensi', 2, 1],
        ['Ensiklopedia Sains untuk Pelajar', 'Tim Redaksi', 'Erlangga', 2015, 'Referensi', 1, 1],
        ['Si Juki: Anak Kosan', 'Faza Meonk', 'Bukune', 2014, 'Komik', 2, 5],
        ['Lagak Jakarta', 'Benny & Mice', 'Kepustakaan Populer Gramedia', 2009, 'Komik', 1, 2],
    ];
    $insertBook = db()->prepare('INSERT INTO books (title, author, publisher, year, category_id, stock, available, created_at)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $bookIds = [];
    $pool = []; // buku diulang sesuai bobot popularitas
    foreach ($books as $i => [$title, $author, $publisher, $year, $cat, $stock, $weight]) {
        $insertBook->execute([$title, $author, $publisher, $year, $category[$cat] ?? null, $stock, $stock,
            $day(-420 + $i * 3) . ' 10:00:00']);
        $id = (int) db()->lastInsertId();
        $bookIds[] = ['id' => $id, 'stock' => $stock, 'title' => $title];
        array_push($pool, ...array_fill(0, $weight, count($bookIds) - 1));
    }

    /* ---------- Riwayat peminjaman 12 bulan ---------- */
    $insertLoan = db()->prepare('INSERT INTO loans (book_id, user_id, status, borrowed_on, due_on, returned_on, fine,
                                 processed_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $loanDays = config('loan_days');
    $perDay = config('fine_per_day');
    // Pola musiman sekolah: sepi saat libur Juni–Juli dan Desember.
    $season = [1 => 11, 2 => 14, 3 => 15, 4 => 12, 5 => 13, 6 => 5, 7 => 7, 8 => 14, 9 => 16, 10 => 15, 11 => 13, 12 => 6];
    $start = $today->modify('first day of this month')->modify('-11 months');
    $events = [];
    for ($m = 0; $m < 12; $m++) {
        $month = $start->modify("+$m months");
        $count = $season[(int) $month->format('n')] + mt_rand(-2, 2);
        for ($n = 0; $n < $count; $n++) {
            $borrowed = $month->modify('+' . mt_rand(0, (int) $month->format('t') - 1) . ' days');
            if ($borrowed >= $today->modify('-10 days')) {
                continue; // 10 hari terakhir diisi pinjaman aktif di bawah
            }
            $due = $borrowed->modify("+$loanDays days");
            $late = mt_rand(1, 100) <= 18 ? mt_rand(1, 6) : 0;
            $returned = $late ? $due->modify("+$late days") : $borrowed->modify('+' . mt_rand(2, $loanDays) . ' days');
            if ($returned >= $today) {
                $returned = $today->modify('-1 day');
                $late = max(0, (int) $due->diff($returned)->format('%r%a'));
            }
            $student = $active[mt_rand(0, count($active) - 1)];
            $book = $bookIds[$pool[mt_rand(0, count($pool) - 1)]];
            $insertLoan->execute([$book['id'], $student['id'], 'kembali', $borrowed->format('Y-m-d'), $due->format('Y-m-d'),
                $returned->format('Y-m-d'), $late * $perDay, $staffId, $borrowed->format('Y-m-d') . ' 0' . mt_rand(7, 9) . ':' . mt_rand(10, 59) . ':00']);
            $events[] = [$returned->format('Y-m-d'), $student['name'] . ' mengembalikan "' . $book['title'] . '"'
                . ($late ? ' (denda ' . rupiah($late * $perDay) . ')' : ''), 'kembali', $staffId];
        }
    }

    /* ---------- Pinjaman aktif, terlambat, dan pengajuan ---------- */
    $out = [];   // book index => jumlah eksemplar keluar
    $held = [];  // user id => [book index]
    $addActive = function (string $username, int $bookIndex, string $status, ?int $daysAgo) use (
        &$out, &$held, $studentIds, $bookIds, $insertLoan, $staffId, $day, $loanDays, &$events
    ): void {
        $student = $studentIds[$username];
        $book = $bookIds[$bookIndex];
        if (($out[$bookIndex] ?? 0) >= $book['stock'] || in_array($bookIndex, $held[$student['id']] ?? [], true)
            || count($held[$student['id']] ?? []) >= config('max_active')) {
            return;
        }
        $out[$bookIndex] = ($out[$bookIndex] ?? 0) + 1;
        $held[$student['id']][] = $bookIndex;
        if ($status === 'diajukan') {
            $insertLoan->execute([$book['id'], $student['id'], 'diajukan', null, null, null, 0, null,
                date('Y-m-d H:i:s', time() - mt_rand(1, 20) * 3600)]);
            $events[] = [$day(0), $student['name'] . ' mengajukan "' . $book['title'] . '"', 'ajukan', $student['id']];
            return;
        }
        $borrowed = $day(-$daysAgo);
        $due = $day(-$daysAgo + $loanDays);
        $insertLoan->execute([$book['id'], $student['id'], 'dipinjam', $borrowed, $due, null, 0, $staffId, $borrowed . ' 10:20:00']);
        $events[] = [$borrowed, $student['name'] . ' meminjam "' . $book['title'] . '"', 'pinjam', $staffId];
    };
    // Akun demo "siswa": satu pinjaman hampir jatuh tempo dan satu pengajuan.
    $addActive('siswa', 6, 'dipinjam', $loanDays - 2);
    $addActive('siswa', 18, 'diajukan', null);
    // Terlambat 1–6 hari.
    foreach ([['raka', 11, 9], ['bagas', 2, 12], ['yoga', 15, 13], ['citra', 0, 8]] as [$u, $b, $ago]) {
        $addActive($u, $b, 'dipinjam', $ago);
    }
    // Masih dalam masa pinjam.
    foreach ([['nadia', 12, 3], ['salsa', 16, 1], ['dimas', 28, 5], ['aulia', 9, 2], ['fajar', 19, 4],
              ['kirana', 0, 6], ['rizky', 30, 0], ['intan', 38, 3], ['laras', 21, 1], ['nadia', 10, 5]] as [$u, $b, $ago]) {
        $addActive($u, $b, 'dipinjam', $ago);
    }
    // Pengajuan menunggu.
    foreach ([['kirana', 13], ['laras', 3], ['dimas', 25]] as [$u, $b]) {
        $addActive($u, $b, 'diajukan', null);
    }
    // Beberapa pengajuan lama yang ditolak/dibatalkan.
    foreach ([['ditolak', 'aulia', 22, -40], ['batal', 'salsa', 5, -25], ['batal', 'siswa', 13, -60]] as [$st, $u, $b, $ago]) {
        $insertLoan->execute([$bookIds[$b]['id'], $studentIds[$u]['id'], $st, null, null, null, 0,
            $st === 'ditolak' ? $staffId : null, $day($ago) . ' 13:00:00']);
    }

    q('UPDATE books b SET available = b.stock - (SELECT COUNT(*) FROM loans l
       WHERE l.book_id = b.id AND l.status IN (\'diajukan\', \'dipinjam\'))');

    /* ---------- Pesan ---------- */
    $insertMsg = db()->prepare('INSERT INTO notifications (sender_id, recipient_id, title, body, read_at, created_at)
                                VALUES (?, ?, ?, ?, ?, ?)');
    $welcome = 'Perpustakaan buka Senin–Jumat pukul 07.00–15.00. Pinjaman berlaku ' . $loanDays
        . ' hari dan bisa diajukan dari katalog. Selamat membaca!';
    foreach ($active as $s) {
        $insertMsg->execute([$staffId, $s['id'], 'Selamat datang di Perpusku', $welcome, $day(-30) . ' 08:00:00',
            $day(-45) . ' 07:30:00']);
    }
    $insertMsg->execute([$staffId, $studentIds['siswa']['id'], 'Pengingat pengembalian buku',
        'Buku "Laut Bercerita" jatuh tempo dua hari lagi. Jangan lupa dikembalikan tepat waktu ya.', null,
        $day(0) . ' 07:45:00']);
    $insertMsg->execute([$staffId, $studentIds['siswa']['id'], 'Pekan Literasi Sekolah',
        "Ikuti lomba resensi buku selama Pekan Literasi. Kirim resensimu ke perpustakaan paling lambat akhir bulan.\nHadiah untuk tiga resensi terbaik!",
        null, $day(-2) . ' 09:10:00']);

    /* ---------- Log aktivitas (30 kejadian terakhir) ---------- */
    usort($events, fn ($a, $b) => strcmp($a[0], $b[0]));
    $insertAct = db()->prepare('INSERT INTO activities (user_id, action, detail, created_at) VALUES (?, ?, ?, ?)');
    foreach (array_slice($events, -30) as [$date, $detail, $action, $actorId]) {
        $time = $date === $day(0) ? date('H:i:s', time() - mt_rand(600, 7200)) : sprintf('%02d:%02d:00', mt_rand(7, 14), mt_rand(0, 59));
        $insertAct->execute([$actorId, $action, $detail, $date . ' ' . $time]);
    }
});

$counts = q_one("SELECT (SELECT COUNT(*) FROM books) AS books, (SELECT COUNT(*) FROM users WHERE role = 'siswa') AS students,
                 (SELECT COUNT(*) FROM loans) AS loans");
echo "Data contoh dibuat: {$counts['books']} buku, {$counts['students']} siswa, {$counts['loans']} catatan peminjaman.\n";
echo "Akun demo: petugas / siswa (kata sandi sesuai --password).\n";
