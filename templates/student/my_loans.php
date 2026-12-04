<div class="page-head">
  <div>
    <span class="label">Slip tanggal kembali</span>
    <h1>Pinjaman saya</h1>
    <p>Kembalikan buku sebelum jatuh tempo. Lewat dari itu dikenai denda <?= e(rupiah(config('fine_per_day'))) ?> per hari.</p>
  </div>
  <div class="actions"><a class="btn btn-accent" href="/katalog"><?= icon('search') ?>Cari buku</a></div>
</div>

<?php if ($active): ?>
  <div class="slips" style="margin-bottom:34px">
    <?php foreach ($active as $loan):
      $status = loan_display_status($loan);
      $left = $loan['due_on'] ? days_between(today(), $loan['due_on']) : null;
      $cls = $status === 'terlambat' ? ' is-late' : (($left !== null && $left <= 2) ? ' is-soon' : ''); ?>
      <article class="slip<?= $cls ?>">
        <?php partial('cover', ['book' => $loan]); ?>
        <div class="slip-body">
          <div><?= badge($status) ?></div>
          <h3><?= e($loan['title']) ?></h3>
          <p class="cell-sub"><?= e($loan['author']) ?></p>
          <?php if ($loan['status'] === 'dipinjam'): ?>
            <p class="cell-sub">Dipinjam <?= e(tgl($loan['borrowed_on'])) ?></p>
          <?php else: ?>
            <p class="cell-sub">Diajukan <?= e(waktu_lalu($loan['created_at'])) ?>. Ambil di meja sirkulasi.</p>
          <?php endif; ?>
        </div>
        <div class="slip-due">
          <?php if ($loan['status'] === 'dipinjam'): ?>
            <div class="slip-date"><small>Kembalikan sebelum</small><?= e(tgl($loan['due_on'], false)) ?></div>
            <div class="slip-count">
              <?php if ($left < 0): ?><?= -$left ?> hari terlambat<br><span class="small">Denda <?= e(rupiah(loan_fine($loan['due_on']))) ?></span>
              <?php elseif ($left === 0): ?>Hari ini!
              <?php else: ?><?= $left ?> hari lagi<?php endif; ?>
            </div>
          <?php else: ?>
            <div class="slip-date"><small>Status</small>Menunggu petugas</div>
            <form method="post" action="/pinjaman-saya/<?= (int) $loan['id'] ?>/batal" class="inline-form" style="margin-left:auto"
                  data-confirm="Pengajuan “<?= e($loan['title']) ?>” akan dibatalkan." data-confirm-title="Batalkan pengajuan?"
                  data-confirm-ok="Batalkan" data-confirm-tone="danger">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-sm btn-ghost"><?= icon('x') ?>Batalkan</button>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <section class="card" style="margin-bottom:34px">
    <?php partial('empty', ['title' => 'Tidak ada pinjaman aktif', 'text' => 'Cari buku di katalog lalu ajukan pinjaman.',
        'action' => '<a class="btn btn-accent" href="/katalog">' . icon('books') . 'Buka katalog</a>']); ?>
  </section>
<?php endif; ?>

<section class="card">
  <div class="card-head">
    <h2>Riwayat</h2>
    <span class="meta"><?= angka($pager['total']) ?> catatan</span>
  </div>
  <?php if ($history): ?>
    <div class="table-wrap">
      <table class="table table-stack">
        <thead><tr><th>Buku</th><th>Status</th><th>Pinjam</th><th>Kembali</th><th class="num">Denda</th></tr></thead>
        <tbody>
          <?php foreach ($history as $loan): ?>
            <tr>
              <td class="primary"><b><?= e($loan['title']) ?></b> <span class="cell-sub"><?= e($loan['author']) ?></span></td>
              <td data-label="Status"><?= badge($loan['status']) ?></td>
              <td data-label="Pinjam" class="nowrap"><?= e(tgl($loan['borrowed_on'])) ?></td>
              <td data-label="Kembali" class="nowrap"><?= e(tgl($loan['returned_on'])) ?></td>
              <td data-label="Denda" class="num"><?= $loan['fine'] ? e(rupiah((int) $loan['fine'])) : '–' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php partial('pagination', ['pager' => $pager]); ?>
  <?php else: ?>
    <?php partial('empty', ['title' => 'Belum ada riwayat']); ?>
  <?php endif; ?>
</section>
