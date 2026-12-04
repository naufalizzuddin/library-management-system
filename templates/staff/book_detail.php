<a class="back-link" href="/buku"><?= icon('arrow-left') ?>Koleksi buku</a>

<section class="card" style="margin-bottom:26px">
  <div class="card-body book-hero" style="padding:28px">
    <?php partial('cover', ['book' => $book, 'size' => 'lg']); ?>
    <div>
      <span class="label"><?= e($book['category'] ?? 'Tanpa kategori') ?> · <span class="mono"><?= e(call_number($book)) ?></span></span>
      <h1 style="font-size:clamp(28px,3.4vw,40px);margin-top:8px"><?= e($book['title']) ?></h1>
      <p class="muted" style="margin-top:6px;font-size:17px"><?= e($book['author']) ?></p>

      <dl class="facts-list">
        <dt>Penerbit</dt><dd><?= e($book['publisher']) ?><?= $book['year'] ? ', ' . (int) $book['year'] : '' ?></dd>
        <dt>ISBN</dt><dd class="mono"><?= $book['isbn'] ? e($book['isbn']) : '–' ?></dd>
        <dt>Tersedia</dt>
        <dd>
          <span class="stock<?= $book['available'] ? '' : ' is-out' ?>"><?= (int) $book['available'] ?><small>dari <?= (int) $book['stock'] ?> eksemplar</small></span>
          <div class="meter" style="width:160px"><span style="width:<?= $book['stock'] ? round($book['available'] / $book['stock'] * 100) : 0 ?>%"></span></div>
        </dd>
        <dt>Ditambahkan</dt><dd><?= e(tgl($book['created_at'], false)) ?></dd>
      </dl>
      <?php if ($book['description']): ?><p class="description"><?= e($book['description']) ?></p><?php endif; ?>

      <div class="row" style="margin-top:24px">
        <?php if ($book['available']): ?>
          <a class="btn btn-accent" href="/peminjaman/baru?buku=<?= (int) $book['id'] ?>"><?= icon('swap') ?>Pinjamkan</a>
        <?php endif; ?>
        <a class="btn" href="/buku/<?= (int) $book['id'] ?>/ubah"><?= icon('edit') ?>Ubah</a>
        <?php if (!$pager['total']): ?>
          <form method="post" action="/buku/<?= (int) $book['id'] ?>/hapus" class="inline-form"
                data-confirm="“<?= e($book['title']) ?>” akan dihapus permanen dari koleksi." data-confirm-title="Hapus buku?"
                data-confirm-ok="Hapus" data-confirm-tone="danger">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger"><?= icon('trash') ?>Hapus</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="card">
  <div class="card-head">
    <h2>Riwayat peminjaman</h2>
    <span class="meta"><?= angka($pager['total']) ?> kali</span>
  </div>
  <?php if ($loans): ?>
    <div class="table-wrap">
      <table class="table table-stack">
        <thead><tr><th>Peminjam</th><th>Status</th><th>Pinjam</th><th>Jatuh tempo</th><th>Kembali</th><th class="num">Denda</th></tr></thead>
        <tbody>
          <?php foreach ($loans as $loan): $status = loan_display_status($loan); ?>
            <tr class="<?= $status === 'terlambat' ? 'row-late' : '' ?>">
              <td class="primary"><b><?= e($loan['name']) ?></b> <span class="cell-sub">@<?= e($loan['username']) ?><?= $loan['class_name'] ? ' · ' . e($loan['class_name']) : '' ?></span></td>
              <td data-label="Status"><?= badge($status) ?></td>
              <td data-label="Pinjam" class="nowrap"><?= e(tgl($loan['borrowed_on'])) ?></td>
              <td data-label="Jatuh tempo" class="nowrap"><?= e(tgl($loan['due_on'])) ?></td>
              <td data-label="Kembali" class="nowrap"><?= e(tgl($loan['returned_on'])) ?></td>
              <td data-label="Denda" class="num"><?= $loan['fine'] ? e(rupiah((int) $loan['fine'])) : '–' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php partial('pagination', ['pager' => $pager]); ?>
  <?php else: ?>
    <?php partial('empty', ['title' => 'Belum pernah dipinjam', 'text' => 'Riwayat akan muncul di sini setelah buku ini dipinjam.']); ?>
  <?php endif; ?>
</section>
