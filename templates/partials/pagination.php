<?php /** @var array $pager */ if ($pager['total'] > 0): ?>
<div class="pager">
  <span class="info">Menampilkan <?= angka($pager['from']) ?>–<?= angka($pager['to']) ?> dari <?= angka($pager['total']) ?></span>
  <?php if ($pager['pages'] > 1): ?>
  <nav aria-label="Halaman">
    <?php if ($pager['page'] > 1): ?>
      <a href="<?= e(url_with(['halaman' => $pager['page'] - 1])) ?>" aria-label="Halaman sebelumnya">‹</a>
    <?php endif; ?>
    <?php foreach (page_window($pager['page'], $pager['pages']) as $n): ?>
      <?php if ($n === null): ?><span class="gap">…</span>
      <?php elseif ($n === $pager['page']): ?><span class="cur" aria-current="page"><?= $n ?></span>
      <?php else: ?><a href="<?= e(url_with(['halaman' => $n])) ?>"><?= $n ?></a><?php endif; ?>
    <?php endforeach; ?>
    <?php if ($pager['page'] < $pager['pages']): ?>
      <a href="<?= e(url_with(['halaman' => $pager['page'] + 1])) ?>" aria-label="Halaman berikutnya">›</a>
    <?php endif; ?>
  </nav>
  <?php endif; ?>
</div>
<?php endif; ?>
