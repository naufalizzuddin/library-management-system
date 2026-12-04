<?php
$max = max(array_column($months, 'total')) ?: 0;
$yearTotal = array_sum(array_column($months, 'total'));
$hour = (int) date('G');
$greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
$firstName = explode(' ', current_user()['name'])[0];
?>
<div class="page-head">
  <div>
    <span class="label"><?= e(tgl(today(), false)) ?></span>
    <h1><?= e($greeting) ?>, <?= e($firstName) ?>.</h1>
    <?php
    $todo = array_filter([
        $stats['requests'] ? '<b>' . (int) $stats['requests'] . ' pengajuan</b> menunggu' : null,
        $stats['overdue'] ? '<b>' . (int) $stats['overdue'] . ' buku</b> terlambat' : null,
        $stats['pending'] ? '<b>' . (int) $stats['pending'] . ' pendaftar baru</b>' : null,
    ]);
    $last = array_pop($todo);
    ?>
    <p>
      <?php if ($last): ?>
        Hari ini ada <?= $todo ? implode(', ', $todo) . ' dan ' : '' ?><?= $last ?>.
      <?php else: ?>
        Semua beres: tidak ada pengajuan, pendaftar, atau buku terlambat.
      <?php endif; ?>
    </p>
  </div>
  <div class="actions">
    <a class="btn" href="/buku/tambah"><?= icon('plus') ?>Tambah buku</a>
    <a class="btn btn-accent" href="/peminjaman/baru"><?= icon('swap') ?>Catat peminjaman</a>
  </div>
</div>

<div class="stats">
  <a class="stat" href="/buku">
    <?= icon('books', 'stat-icon') ?>
    <span class="label">Koleksi</span>
    <div class="value"><?= angka((int) $stats['titles']) ?></div>
    <div class="hint"><?= angka((int) $stats['copies']) ?> eksemplar</div>
  </a>
  <a class="stat" href="/peminjaman">
    <?= icon('swap', 'stat-icon') ?>
    <span class="label">Sedang dipinjam</span>
    <div class="value"><?= angka((int) $stats['borrowed']) ?></div>
    <div class="hint"><?= (int) $stats['requests'] ?> pengajuan menunggu</div>
  </a>
  <a class="stat<?= $stats['overdue'] ? ' is-alert' : '' ?>" href="/peminjaman?status=terlambat">
    <?= icon('clock', 'stat-icon') ?>
    <span class="label">Terlambat</span>
    <div class="value"><?= angka((int) $stats['overdue']) ?></div>
    <div class="hint">Denda bulan ini <?= e(rupiah((int) $stats['fines_month'])) ?></div>
  </a>
  <a class="stat" href="/anggota">
    <?= icon('users', 'stat-icon') ?>
    <span class="label">Anggota aktif</span>
    <div class="value"><?= angka((int) $stats['members']) ?></div>
    <div class="hint"><?= (int) $stats['pending'] ?> menunggu persetujuan</div>
  </a>
</div>

<div class="grid grid-main">
  <div class="stack" style="gap:22px">
    <section class="card">
      <div class="card-head">
        <h2>Rak peminjaman</h2>
        <span class="meta"><?= angka($yearTotal) ?> peminjaman dalam 12 bulan</span>
      </div>
      <div class="shelf">
        <div class="shelf-books" role="img" aria-label="Grafik jumlah peminjaman per bulan selama 12 bulan terakhir">
          <?php foreach ($months as $i => $m):
            $pct = $max ? max(4, round($m['total'] / $max * 100)) : 4;
            $cls = $m['total'] === 0 ? ' is-empty' : ($m['total'] === $max ? ' is-max' : ''); ?>
            <div class="spine-col<?= $cls ?>" style="--p:<?= $pct ?>%" tabindex="0" title="<?= e($m['full']) ?>: <?= $m['total'] ?> peminjaman">
              <span class="spine-value"><?= $m['total'] ?></span>
              <div class="spine" style="height:<?= $pct ?>%;--h:<?= (260 + $i * 9) % 360 ?>;--i:<?= $i ?>"></div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="shelf-plank"></div>
        <div class="shelf-labels" aria-hidden="true">
          <?php foreach ($months as $m): ?><span><?= e($m['label']) ?></span><?php endforeach; ?>
        </div>
        <table class="sr-only">
          <caption>Peminjaman per bulan</caption>
          <?php foreach ($months as $m): ?><tr><th><?= e($m['full']) ?></th><td><?= $m['total'] ?></td></tr><?php endforeach; ?>
        </table>
      </div>
    </section>

    <section class="card">
      <div class="card-head">
        <h2>Lewat jatuh tempo</h2>
        <a class="meta" href="/peminjaman?status=terlambat">Lihat semua</a>
      </div>
      <?php if ($overdue): ?>
        <ul class="list">
          <?php foreach ($overdue as $loan): $late = days_late($loan['due_on']); ?>
            <li>
              <span class="grow">
                <b><?= e($loan['title']) ?></b>
                <span class="cell-sub"><?= e($loan['name']) ?><?= $loan['class_name'] ? ' · ' . e($loan['class_name']) : '' ?> · jatuh tempo <?= e(tgl($loan['due_on'])) ?></span>
              </span>
              <span class="tag tag-danger"><?= $late ?> hari</span>
              <form method="post" action="/peminjaman/<?= (int) $loan['id'] ?>/ingatkan" class="inline-form">
                <?= csrf_field() ?><?= back_field() ?>
                <button type="submit" class="btn btn-sm" title="Kirim pengingat ke kotak masuk siswa"><?= icon('bell') ?>Ingatkan</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <?php partial('empty', ['title' => 'Tidak ada yang terlambat', 'text' => 'Semua buku yang dipinjam masih dalam masa pinjam.']); ?>
      <?php endif; ?>
    </section>
  </div>

  <div class="stack" style="gap:22px">
    <section class="card">
      <div class="card-head"><h2>Paling sering dipinjam</h2></div>
      <?php if ($popular): ?>
        <ul class="list">
          <?php foreach ($popular as $i => $book): ?>
            <li>
              <span class="rank"><?= $i + 1 ?></span>
              <?php partial('cover', ['book' => $book, 'size' => 'xs']); ?>
              <span class="grow">
                <b><a href="/buku/<?= (int) $book['id'] ?>"><?= e($book['title']) ?></a></b>
                <span class="cell-sub"><?= e($book['author']) ?></span>
              </span>
              <span class="mono small"><?= (int) $book['total'] ?>×</span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <?php partial('empty', ['title' => 'Belum ada data', 'text' => 'Peringkat muncul setelah ada peminjaman.']); ?>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head">
        <h2>Aktivitas terbaru</h2>
        <a class="meta" href="/aktivitas">Semua</a>
      </div>
      <?php if ($activities): ?>
        <ul class="list timeline">
          <?php foreach ($activities as $a): ?>
            <li>
              <span class="dot" aria-hidden="true"></span>
              <span class="grow">
                <span><?= e($a['detail']) ?></span>
                <span class="cell-sub" style="display:block"><?= e($a['name'] ?? 'Sistem') ?> · <?= e(waktu_lalu($a['created_at'])) ?></span>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <?php partial('empty', ['title' => 'Belum ada aktivitas']); ?>
      <?php endif; ?>
    </section>
  </div>
</div>
