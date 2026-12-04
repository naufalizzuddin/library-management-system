<?php
$tabs = ['' => 'Semua', 'menunggu' => 'Menunggu', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'];
$all = array_sum(array_map('intval', $counts));
?>
<div class="page-head">
  <div>
    <span class="label">Keanggotaan</span>
    <h1>Anggota</h1>
    <p>Siswa yang mendaftar sendiri masuk ke tab <b>Menunggu</b>. Setujui agar mereka bisa masuk dan meminjam.</p>
  </div>
</div>

<form class="toolbar" method="get" action="/anggota" role="search">
  <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <label class="search">
    <span class="sr-only">Cari anggota</span>
    <?= icon('search') ?>
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, username, kelas…" data-search>
    <kbd>/</kbd>
  </label>
  <button type="submit" class="btn" data-no-loading>Cari</button>
</form>

<nav class="tabs" aria-label="Filter status">
  <?php foreach ($tabs as $key => $label): $n = $key === '' ? $all : (int) ($counts[$key] ?? 0); ?>
    <a class="tab" href="<?= e('/anggota' . ($key ? '?status=' . $key : '') . ($q !== '' ? ($key ? '&' : '?') . 'q=' . urlencode($q) : '')) ?>"<?= $status === $key ? ' aria-current="page"' : '' ?>>
      <?= e($label) ?> <span class="n"><?= $n ?></span>
    </a>
  <?php endforeach; ?>
</nav>
<section class="card">
  <?php if ($members): ?>
    <div class="table-wrap">
      <table class="table table-stack">
        <thead><tr><th>Nama</th><th>Kelas</th><th>Email</th><th>Status</th><th class="num">Pinjaman aktif</th><th class="actions"><span class="sr-only">Aksi</span></th></tr></thead>
        <tbody>
          <?php foreach ($members as $m): ?>
            <tr>
              <td class="primary">
                <div class="cell-book" style="min-width:0">
                  <span class="avatar" style="border-color:var(--line)" aria-hidden="true"><?= e(inisial($m['name'])) ?></span>
                  <span><b class="cell-title"><?= e($m['name']) ?></b><span class="cell-sub mono">@<?= e($m['username']) ?></span></span>
                </div>
              </td>
              <td data-label="Kelas"><?= $m['class_name'] ? e($m['class_name']) : '<span class="muted">–</span>' ?></td>
              <td data-label="Email"><?= e($m['email']) ?></td>
              <td data-label="Status"><?= badge($m['status']) ?></td>
              <td data-label="Pinjaman aktif" class="num">
                <?= (int) $m['active_loans'] ?><?= $m['late_loans'] ? ' <span class="tag tag-danger">' . (int) $m['late_loans'] . ' terlambat</span>' : '' ?>
              </td>
              <td class="actions">
                <div class="row">
                  <?php if ($m['status'] !== 'aktif'): ?>
                    <form method="post" action="/anggota/<?= (int) $m['id'] ?>/status" class="inline-form">
                      <?= csrf_field() ?><?= back_field() ?>
                      <input type="hidden" name="status" value="aktif">
                      <button type="submit" class="btn btn-sm btn-primary"><?= icon('user-check') ?><?= $m['status'] === 'menunggu' ? 'Setujui' : 'Aktifkan' ?></button>
                    </form>
                  <?php endif; ?>
                  <?php if ($m['status'] !== 'nonaktif'): ?>
                    <form method="post" action="/anggota/<?= (int) $m['id'] ?>/status" class="inline-form"
                          data-confirm="<?= e($m['name']) ?> tidak akan bisa masuk sampai diaktifkan lagi. Riwayat pinjamannya tetap tersimpan."
                          data-confirm-title="<?= $m['status'] === 'menunggu' ? 'Tolak pendaftaran?' : 'Nonaktifkan akun?' ?>"
                          data-confirm-ok="<?= $m['status'] === 'menunggu' ? 'Tolak' : 'Nonaktifkan' ?>" data-confirm-tone="danger">
                      <?= csrf_field() ?><?= back_field() ?>
                      <input type="hidden" name="status" value="nonaktif">
                      <button type="submit" class="btn btn-sm btn-ghost"><?= icon('x') ?><?= $m['status'] === 'menunggu' ? 'Tolak' : 'Nonaktifkan' ?></button>
                    </form>
                  <?php endif; ?>
                  <?php if ($m['status'] === 'aktif'): ?>
                    <a class="btn btn-sm btn-ghost" href="/pesan?untuk=<?= (int) $m['id'] ?>" title="Kirim pesan"><?= icon('mail') ?><span class="sr-only">Kirim pesan</span></a>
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
    <?php partial('empty', ['title' => $status === 'menunggu' ? 'Tidak ada pendaftar baru' : 'Tidak ada anggota',
        'text' => $q !== '' ? 'Tidak ada yang cocok dengan pencarian ini.' : 'Siswa bisa mendaftar sendiri lewat halaman Daftar.']); ?>
  <?php endif; ?>
</section>
