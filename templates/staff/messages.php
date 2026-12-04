<div class="page-head">
  <div>
    <span class="label">Pengumuman</span>
    <h1>Pesan</h1>
    <p>Pesan masuk ke kotak masuk siswa di Perpusku. Pengingat jatuh tempo bisa dikirim langsung dari halaman Peminjaman.</p>
  </div>
</div>

<div class="grid grid-main">
  <section class="card">
    <div class="card-head">
      <h2>Terkirim</h2>
      <span class="meta"><?= angka($pager['total']) ?> pesan</span>
    </div>
    <?php if ($messages): ?>
      <?php foreach ($messages as $m): ?>
        <article class="message">
          <div class="row">
            <h3><?= e($m['title']) ?></h3>
            <span class="spacer"></span>
            <?= $m['read_at'] ? '<span class="tag tag-success">Dibaca</span>' : '<span class="tag tag-muted">Belum dibaca</span>' ?>
          </div>
          <p class="meta">Untuk <b><?= e($m['recipient']) ?></b> · dari <?= e($m['sender']) ?> · <?= e(waktu_lalu($m['created_at'])) ?></p>
          <p class="body"><?= e($m['body']) ?></p>
        </article>
      <?php endforeach; ?>
      <?php partial('pagination', ['pager' => $pager]); ?>
    <?php else: ?>
      <?php partial('empty', ['title' => 'Belum ada pesan terkirim']); ?>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head"><h2>Tulis pesan</h2></div>
    <form method="post" action="/pesan" class="card-body stack" novalidate>
      <?= csrf_field() ?>
      <div class="<?= field_class($errors, 'recipient') ?>">
        <label for="recipient">Penerima</label>
        <select class="select" id="recipient" name="recipient" required<?= aria_error($errors, 'recipient') ?>>
          <option value="">Pilih penerima…</option>
          <option value="semua"<?= selected('semua', $old['recipient']) ?>>Semua siswa aktif (<?= count($students) ?>)</option>
          <?php foreach ($students as $s): ?>
            <option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $old['recipient']) ?>><?= e($s['name']) ?><?= $s['class_name'] ? ' — ' . e($s['class_name']) : '' ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'recipient') ?>
      </div>
      <div class="<?= field_class($errors, 'title') ?>">
        <label for="title">Judul</label>
        <input class="input" id="title" name="title" value="<?= e($old['title']) ?>" maxlength="120" required<?= aria_error($errors, 'title') ?>>
        <?= field_error($errors, 'title') ?>
      </div>
      <div class="<?= field_class($errors, 'body') ?>">
        <label for="body">Isi pesan</label>
        <textarea class="textarea" id="body" name="body" maxlength="2000" required data-count="body-count"<?= aria_error($errors, 'body') ?>><?= e($old['body']) ?></textarea>
        <p class="field-hint" id="body-count"></p>
        <?= field_error($errors, 'body') ?>
      </div>
      <div><button type="submit" class="btn btn-primary"><?= icon('send') ?>Kirim pesan</button></div>
    </form>
  </section>
</div>
