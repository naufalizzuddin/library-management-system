<div class="page-head">
  <div>
    <span class="label">Koleksi</span>
    <h1>Buku</h1>
    <p>Cari berdasarkan judul, penulis, penerbit, atau ISBN. Klik judul untuk melihat riwayat peminjamannya.</p>
  </div>
  <div class="actions">
    <a class="btn btn-accent" href="/buku/tambah"><?= icon('plus') ?>Tambah buku</a>
  </div>
</div>

<form class="toolbar" method="get" action="/buku" role="search">
  <label class="search">
    <span class="sr-only">Cari buku</span>
    <?= icon('search') ?>
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, ISBN…" data-search>
    <kbd>/</kbd>
  </label>
  <select class="select" name="kategori" aria-label="Kategori" data-autosubmit>
    <option value="">Semua kategori</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $category) ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <select class="select" name="urut" aria-label="Urutkan" data-autosubmit>
    <option value="">Urut: judul</option>
    <option value="penulis"<?= selected('penulis', query('urut')) ?>>Urut: penulis</option>
    <option value="terbaru"<?= selected('terbaru', query('urut')) ?>>Urut: terbaru</option>
    <option value="stok"<?= selected('stok', query('urut')) ?>>Urut: stok paling sedikit</option>
  </select>
  <button type="submit" class="btn" data-no-loading>Cari</button>
  <?php if ($q !== '' || $category || query('urut')): ?><a class="btn btn-ghost" href="/buku">Reset</a><?php endif; ?>
</form>

<section class="card">
  <?php if ($books): ?>
    <div class="table-wrap">
      <table class="table table-stack">
        <thead>
          <tr><th>Buku</th><th>Kategori</th><th>Penerbit</th><th class="num">Tersedia</th><th class="actions"><span class="sr-only">Aksi</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($books as $book): ?>
            <tr>
              <td class="primary">
                <div class="cell-book">
                  <?php partial('cover', ['book' => $book, 'size' => 'xs']); ?>
                  <span>
                    <a class="cell-title" href="/buku/<?= (int) $book['id'] ?>"><?= e($book['title']) ?></a>
                    <span class="cell-sub"><?= e($book['author']) ?><?= $book['isbn'] ? ' · <span class="mono">' . e($book['isbn']) . '</span>' : '' ?></span>
                  </span>
                </div>
              </td>
              <td data-label="Kategori"><?= $book['category'] ? e($book['category']) : '<span class="muted">–</span>' ?></td>
              <td data-label="Penerbit"><?= e($book['publisher']) ?><?= $book['year'] ? ' <span class="muted">(' . (int) $book['year'] . ')</span>' : '' ?></td>
              <td data-label="Tersedia" class="num">
                <span class="stock<?= $book['available'] ? '' : ' is-out' ?>"><?= (int) $book['available'] ?><small>/ <?= (int) $book['stock'] ?></small></span>
              </td>
              <td class="actions">
                <div class="row">
                  <a class="btn btn-sm" href="/buku/<?= (int) $book['id'] ?>/ubah"><?= icon('edit') ?>Ubah</a>
                  <?php if ($book['available']): ?>
                    <a class="btn btn-sm" href="/peminjaman/baru?buku=<?= (int) $book['id'] ?>"><?= icon('swap') ?>Pinjamkan</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php partial('pagination', ['pager' => $pager]); ?>
  <?php elseif ($q !== '' || $category): ?>
    <?php partial('empty', ['title' => 'Tidak ada yang cocok', 'text' => 'Coba kata kunci lain atau hapus filter kategori.',
        'action' => '<a class="btn" href="/buku">Tampilkan semua buku</a>']); ?>
  <?php else: ?>
    <?php partial('empty', ['title' => 'Rak masih kosong', 'text' => 'Tambahkan buku pertama ke koleksi perpustakaan.',
        'action' => '<a class="btn btn-accent" href="/buku/tambah">' . icon('plus') . 'Tambah buku</a>']); ?>
  <?php endif; ?>
</section>
