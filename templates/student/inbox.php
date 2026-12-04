<div class="page-head">
  <div>
    <span class="label">Dari perpustakaan</span>
    <h1>Kotak masuk</h1>
    <p>Pengumuman dan pengingat dari petugas. Pesan baru ditandai dengan garis oranye.</p>
  </div>
</div>

<section class="card">
  <?php if ($messages): ?>
    <?php foreach ($messages as $m): ?>
      <article class="message<?= $m['read_at'] ? '' : ' is-new' ?>">
        <div class="row">
          <h3><?= e($m['title']) ?></h3>
          <?php if (!$m['read_at']): ?><span class="tag tag-danger">Baru</span><?php endif; ?>
        </div>
        <p class="meta"><?= e($m['sender']) ?> · <?= e(waktu_lalu($m['created_at'])) ?></p>
        <p class="body"><?= e($m['body']) ?></p>
      </article>
    <?php endforeach; ?>
    <?php partial('pagination', ['pager' => $pager]); ?>
  <?php else: ?>
    <?php partial('empty', ['title' => 'Kotak masuk kosong', 'text' => 'Pesan dari petugas perpustakaan akan muncul di sini.']); ?>
  <?php endif; ?>
</section>
