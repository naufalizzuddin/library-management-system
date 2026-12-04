<?php
// Rak dekoratif: tinggi & warna punggung buku dibuat tetap supaya tampilannya konsisten.
$spines = [[22, 120, 330], [18, 150, 12], [26, 110, 285], [16, 135, 200], [24, 158, 22], [20, 100, 300],
    [28, 140, 260], [17, 125, 350], [22, 150, 35], [19, 115, 190], [25, 138, 310], [18, 105, 20],
    [23, 152, 270], [21, 128, 340], [16, 112, 215], [27, 146, 5], [19, 120, 295], [24, 134, 30]];
?><!doctype html>
<html lang="id">
<head>
<?php partial('head', ['pageTitle' => $pageTitle ?? '']); ?>
</head>
<body>
<?php partial('icons'); ?>
<button type="button" class="icon-btn theme-toggle auth-theme" data-theme-toggle aria-label="Ganti tema terang/gelap">
  <?= icon('sun', 'i-sun') ?><?= icon('moon', 'i-moon') ?>
</button>

<div class="auth">
  <aside class="auth-art">
    <a class="brand" href="/masuk">
      <img class="brand-mark" src="<?= e(asset('img/logo.svg')) ?>" alt="" width="40" height="40">
      <span>
        <span class="brand-name">Perpusku</span>
        <span class="brand-sub"><?= e(config('school')) ?></span>
      </span>
    </a>
    <div class="auth-copy">
      <p class="auth-quote">Setiap buku punya <em>tempatnya</em>.</p>
      <p class="auth-sub">Cari koleksi, ajukan pinjaman, dan pantau tanggal kembali dari mana saja.
        Petugas mencatat sirkulasi tanpa buku besar.</p>
    </div>
    <div class="auth-shelf" aria-hidden="true">
      <?php foreach ($spines as $i => [$w, $h, $hue]): ?>
        <i class="<?= $i === 11 ? 'lean' : '' ?>" style="width:<?= $w ?>px;height:<?= $h ?>px;--h:<?= $hue ?>"></i>
      <?php endforeach; ?>
    </div>
  </aside>

  <main class="auth-main" id="konten">
    <?= $content ?>
  </main>
</div>

<?php partial('toasts'); ?>
</body>
</html>
