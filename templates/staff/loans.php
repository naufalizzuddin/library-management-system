<div class="page-head">
  <div>
    <span class="label">Sirkulasi</span>
    <h1>Peminjaman</h1>
    <p>Denda dihitung otomatis <?= e(rupiah(config('fine_per_day'))) ?> per hari keterlambatan saat buku dikembalikan.</p>
  </div>
  <div class="actions">
    <a class="btn" href="<?= e('/peminjaman/ekspor?' . http_build_query(array_filter(['status' => $tab, 'q' => $q]))) ?>"><?= icon('download') ?>Ekspor CSV</a>
    <a class="btn btn-accent" href="/peminjaman/baru"><?= icon('plus') ?>Catat peminjaman</a>
  </div>
</div>

<form class="toolbar" method="get" action="/peminjaman" role="search">
  <input type="hidden" name="status" value="<?= e($tab) ?>">
  <label class="search">
    <span class="sr-only">Cari peminjaman</span>
    <?= icon('search') ?>
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, nama siswa, kelas…" data-search>
    <kbd>/</kbd>
  </label>
  <button type="submit" class="btn" data-no-loading>Cari</button>
</form>

<nav class="tabs" aria-label="Filter status">
  <?php foreach (LOAN_TABS as $key => $label): ?>
    <a class="tab" href="<?= e('/peminjaman?' . http_build_query(array_filter(['status' => $key, 'q' => $q]))) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
      <?= e($label) ?><?php if (isset($counts[$key]) && $counts[$key]): ?> <span class="n"><?= $counts[$key] ?></span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>
<section class="card">
  <?php if ($loans): ?>
    <div class="table-wrap">
      <table class="table table-stack">
        <thead>
          <tr><th>Buku</th><th>Peminjam</th><th>Status</th>
            <?php if ($tab === 'diajukan'): ?><th>Diajukan</th><?php else: ?><th>Pinjam</th><th>Jatuh tempo</th><?php endif; ?>
            <?php if (in_array($tab, ['kembali', 'semua'], true)): ?><th>Kembali</th><?php endif; ?>
            <th class="num">Denda</th><th class="actions"><span class="sr-only">Aksi</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($loans as $loan):
            $status = loan_display_status($loan);
            $fine = $loan['status'] === 'kembali' ? (int) $loan['fine'] : ($loan['status'] === 'dipinjam' ? loan_fine($loan['due_on']) : 0); ?>
            <tr class="<?= $status === 'terlambat' ? 'row-late' : '' ?>">
              <td class="primary">
                <div class="cell-book">
                  <?php partial('cover', ['book' => $loan, 'size' => 'xs']); ?>
                  <span><a class="cell-title" href="/buku/<?= (int) $loan['book_id'] ?>"><?= e($loan['title']) ?></a><span class="cell-sub"><?= e($loan['author']) ?></span></span>
                </div>
              </td>
              <td data-label="Peminjam"><span><b><?= e($loan['name']) ?></b><span class="cell-sub" style="display:block"><?= $loan['class_name'] ? e($loan['class_name']) : '@' . e($loan['username']) ?></span></span></td>
              <td data-label="Status">
                <span><?= badge($status) ?>
                <?php if ($status === 'terlambat'): ?><span class="cell-sub" style="display:block"><?= days_late($loan['due_on']) ?> hari</span><?php endif; ?></span>
              </td>
              <?php if ($tab === 'diajukan'): ?>
                <td data-label="Diajukan" class="nowrap"><?= e(waktu_lalu($loan['created_at'])) ?></td>
              <?php else: ?>
                <td data-label="Pinjam" class="nowrap"><?= e(tgl($loan['borrowed_on'])) ?></td>
                <td data-label="Jatuh tempo" class="nowrap"><?= e(tgl($loan['due_on'])) ?></td>
              <?php endif; ?>
              <?php if (in_array($tab, ['kembali', 'semua'], true)): ?><td data-label="Kembali" class="nowrap"><?= e(tgl($loan['returned_on'])) ?></td><?php endif; ?>
              <td data-label="Denda" class="num"><?= $fine ? '<b' . ($loan['status'] === 'dipinjam' ? ' title="Perkiraan jika dikembalikan hari ini"' : '') . '>' . e(rupiah($fine)) . '</b>' : '–' ?></td>
              <td class="actions">
                <div class="row">
                  <?php if ($loan['status'] === 'diajukan'): ?>
                    <form method="post" action="/peminjaman/<?= (int) $loan['id'] ?>/setujui" class="inline-form">
                      <?= csrf_field() ?><?= back_field() ?>
                      <button type="submit" class="btn btn-sm btn-primary"><?= icon('check') ?>Serahkan</button>
                    </form>
                    <form method="post" action="/peminjaman/<?= (int) $loan['id'] ?>/tolak" class="inline-form"
                          data-confirm="Pengajuan “<?= e($loan['title']) ?>” dari <?= e($loan['name']) ?> akan ditolak dan stoknya dikembalikan."
                          data-confirm-title="Tolak pengajuan?" data-confirm-ok="Tolak" data-confirm-tone="danger">
                      <?= csrf_field() ?><?= back_field() ?>
                      <button type="submit" class="btn btn-sm btn-ghost"><?= icon('x') ?>Tolak</button>
                    </form>
                  <?php elseif ($loan['status'] === 'dipinjam'): ?>
                    <form method="post" action="/peminjaman/<?= (int) $loan['id'] ?>/kembalikan" class="inline-form"
                          data-confirm="<?= e($loan['name']) ?> mengembalikan “<?= e($loan['title']) ?>”.<?= $fine ? ' Denda keterlambatan ' . e(rupiah($fine)) . '.' : ' Tepat waktu, tanpa denda.' ?>"
                          data-confirm-title="Terima pengembalian?" data-confirm-ok="Terima buku">
                      <?= csrf_field() ?><?= back_field() ?>
                      <button type="submit" class="btn btn-sm"><?= icon('return') ?>Kembalikan</button>
                    </form>
                    <form method="post" action="/peminjaman/<?= (int) $loan['id'] ?>/ingatkan" class="inline-form">
                      <?= csrf_field() ?><?= back_field() ?>
                      <button type="submit" class="btn btn-sm btn-ghost" title="Kirim pengingat ke kotak masuk siswa"><?= icon('bell') ?><span class="sr-only">Ingatkan</span></button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php partial('pagination', ['pager' => $pager]); ?>
  <?php else: ?>
    <?php partial('empty', [
        'title' => match ($tab) { 'terlambat' => 'Tidak ada yang terlambat', 'diajukan' => 'Tidak ada pengajuan',
            'aktif' => 'Tidak ada buku yang sedang dipinjam', default => 'Belum ada data' },
        'text'  => $q !== '' ? 'Tidak ada yang cocok dengan pencarian ini.' : null,
    ]); ?>
  <?php endif; ?>
</section>
