<div class="page-head">
  <div>
    <span class="label">Jejak kerja</span>
    <h1>Log aktivitas</h1>
    <p>Setiap peminjaman, pengembalian, perubahan buku, dan persetujuan akun tercatat beserta pelakunya.</p>
  </div>
</div>

<section class="card">
  <?php if ($rows): ?>
    <div class="table-wrap">
      <table class="table table-stack">
        <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aktivitas</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $a): ?>
            <tr>
              <td data-label="Waktu" class="nowrap"><span title="<?= e($a['created_at']) ?>"><?= e(tgl($a['created_at'])) ?> <span class="muted"><?= e(substr($a['created_at'], 11, 5)) ?></span></span></td>
              <td data-label="Pelaku"><?= e($a['name'] ?? 'Sistem') ?></td>
              <td class="primary"><?= e($a['detail']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php partial('pagination', ['pager' => $pager]); ?>
  <?php else: ?>
    <?php partial('empty', ['title' => 'Belum ada aktivitas']); ?>
  <?php endif; ?>
</section>
