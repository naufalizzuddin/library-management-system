<?php
$user = current_user();
$badges = nav_badges($user);
$isStaff = $user['role'] === 'petugas';
?><!doctype html>
<html lang="id">
<head>
<?php partial('head', ['pageTitle' => $pageTitle ?? '']); ?>
</head>
<body>
<?php partial('icons'); ?>
<a class="skip-link" href="#konten">Lewati ke konten utama</a>

<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= e(home_for($user)) ?>">
      <img class="brand-mark" src="<?= e(asset('img/logo.svg')) ?>" alt="" width="34" height="34">
      <span>
        <span class="brand-name">Perpusku</span>
        <span class="brand-sub"><?= e(config('school')) ?></span>
      </span>
    </a>

    <nav class="nav" aria-label="Navigasi utama">
      <?php if ($isStaff): ?>
        <a href="/dashboard"<?= nav_current('/dashboard') ?>><?= icon('home') ?>Dashboard</a>
        <a href="/buku"<?= nav_current('/buku') ?>><?= icon('books') ?>Koleksi</a>
        <a href="/peminjaman"<?= nav_current('/peminjaman') ?>><?= icon('swap') ?>Peminjaman
          <?php if ($badges['requests']): ?><span class="count" title="Pengajuan menunggu"><?= (int) $badges['requests'] ?></span><?php endif; ?></a>
        <a href="/anggota"<?= nav_current('/anggota') ?>><?= icon('users') ?>Anggota
          <?php if ($badges['pending']): ?><span class="count" title="Pendaftar baru"><?= (int) $badges['pending'] ?></span><?php endif; ?></a>
        <a href="/pesan"<?= nav_current('/pesan') ?>><?= icon('mail') ?>Pesan</a>
        <a href="/aktivitas"<?= nav_current('/aktivitas') ?>><?= icon('activity') ?>Aktivitas</a>
      <?php else: ?>
        <a href="/katalog"<?= nav_current('/katalog') ?>><?= icon('books') ?>Katalog</a>
        <a href="/pinjaman-saya"<?= nav_current('/pinjaman-saya') ?>><?= icon('book') ?>Pinjaman saya</a>
        <a href="/kotak-masuk"<?= nav_current('/kotak-masuk') ?>><?= icon('inbox') ?>Kotak masuk
          <?php if ($badges['unread']): ?><span class="count" title="Pesan belum dibaca"><?= (int) $badges['unread'] ?></span><?php endif; ?></a>
      <?php endif; ?>
    </nav>

    <div class="topbar-actions">
      <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Ganti tema terang/gelap">
        <?= icon('sun', 'i-sun') ?><?= icon('moon', 'i-moon') ?>
      </button>
      <a class="user-chip" href="/akun" title="Akun saya"<?= nav_current('/akun') ?>>
        <span class="avatar" aria-hidden="true"><?= e(inisial($user['name'])) ?></span>
        <span class="who"><b><?= e($user['name']) ?></b><span><?= $isStaff ? 'Petugas' : 'Siswa' . ($user['class_name'] ? ' · ' . e($user['class_name']) : '') ?></span></span>
      </a>
      <form method="post" action="/keluar" class="inline-form" data-no-loading
            data-confirm="Sesi ini akan diakhiri." data-confirm-title="Keluar dari Perpusku?" data-confirm-ok="Keluar">
        <?= csrf_field() ?>
        <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar"><?= icon('logout') ?></button>
      </form>
    </div>
  </div>
</header>

<main class="page" id="konten" tabindex="-1">
  <?= $content ?>
</main>

<footer class="footer">
  <span>Perpusku · <?= e(config('school')) ?></span>
  <span>·</span>
  <span>Lama pinjam <?= (int) config('loan_days') ?> hari, denda <?= e(rupiah(config('fine_per_day'))) ?>/hari, maks. <?= (int) config('max_active') ?> buku</span>
</footer>

<?php partial('toasts'); ?>
<?php partial('confirm'); ?>
</body>
</html>
