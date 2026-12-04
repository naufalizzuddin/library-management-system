<div class="page-head">
  <div>
    <span class="label">Katalog</span>
    <h1>Mau baca apa hari ini?</h1>
    <p>Ajukan pinjaman dari sini, lalu ambil bukunya di meja sirkulasi.
      <?= $slotsLeft > 0 ? 'Kamu masih bisa meminjam <b>' . (int) $slotsLeft . ' buku</b> lagi.' : '<b>Batas pinjamanmu sudah penuh.</b>' ?></p>
  </div>
</div>

<form class="toolbar" method="get" action="/katalog" role="search">
  <label class="search">
    <span class="sr-only">Cari buku</span>
    <?= icon('search') ?>
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Judul, penulis, atau penerbit…" data-search>
    <kbd>/</kbd>
  </label>
  <select class="select" name="kategori" aria-label="Kategori" data-autosubmit>
    <option value="">Semua kategori</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $category) ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="check"><input type="checkbox" name="tersedia" value="1" data-autosubmit<?= query('tersedia') === '1' ? ' checked' : '' ?>> Hanya yang tersedia</label>
  <button type="submit" class="btn" data-no-loading>Cari</button>
</form>

<?php if ($books): ?>
  <div class="catalog">
    <?php foreach ($books as $book): $state = $mine[$book['id']] ?? null; ?>
      <article class="book-card">
        <div class="cover-shelf"><?php partial('cover', ['book' => $book]); ?></div>
        <div class="info">
          <h3><?= e($book['title']) ?></h3>
          <p class="by"><?= e($book['author']) ?></p>
          <div class="facts">
            <span class="call" title="Nomor panggil"><?= e(call_number($book)) ?></span>
            <?php if ($book['category']): ?><span class="call" style="border-style:solid"><?= e($book['category']) ?></span><?php endif; ?>
          </div>
        </div>
        <div class="act">
          <?php if ($state): ?>
            <a class="btn btn-sm btn-block" href="/pinjaman-saya"><?= icon('check') ?><?= $state === 'diajukan' ? 'Sudah diajukan' : 'Sedang kamu pinjam' ?></a>
          <?php elseif (!$book['available']): ?>
            <button class="btn btn-sm btn-block" disabled><?= icon('clock') ?>Stok habis</button>
          <?php elseif ($slotsLeft <= 0): ?>
            <button class="btn btn-sm btn-block" disabled title="Kembalikan buku dulu">Batas pinjam penuh</button>
          <?php else: ?>
            <form method="post" action="/katalog/<?= (int) $book['id'] ?>/ajukan"
                  data-confirm="Kamu akan mengajukan “<?= e($book['title']) ?>”. Satu eksemplar disisihkan untukmu sampai petugas menyerahkannya."
                  data-confirm-title="Ajukan pinjaman?" data-confirm-ok="Ajukan">
              <?= csrf_field() ?><?= back_field() ?>
              <button type="submit" class="btn btn-sm btn-accent btn-block"><?= icon('book') ?>Ajukan · sisa <?= (int) $book['available'] ?></button>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php partial('pagination', ['pager' => $pager]); ?>
<?php else: ?>
  <section class="card">
    <?php partial('empty', ['title' => 'Buku tidak ditemukan', 'text' => 'Coba kata kunci lain, atau tanyakan ke petugas apakah buku itu bisa diadakan.',
        'action' => '<a class="btn" href="/katalog">Lihat semua buku</a>']); ?>
  </section>
<?php endif; ?>
