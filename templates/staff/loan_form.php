<a class="back-link" href="/peminjaman"><?= icon('arrow-left') ?>Peminjaman</a>
<div class="page-head">
  <div>
    <span class="label">Meja sirkulasi</span>
    <h1>Catat peminjaman</h1>
    <p>Untuk siswa yang datang langsung ke perpustakaan. Pengajuan dari katalog cukup disetujui di tab Pengajuan.</p>
  </div>
</div>

<div class="grid grid-main">
  <section class="card">
    <div class="card-head"><h2>Slip peminjaman</h2></div>
    <form method="post" action="/peminjaman/baru" novalidate>
      <?= csrf_field() ?>
      <div class="card-body form-grid">
        <?php if (isset($errors['form'])): ?>
          <div class="alert alert-error full" role="alert"><?= icon('alert') ?><span><?= e($errors['form']) ?></span></div>
        <?php endif; ?>
        <div class="<?= field_class($errors, 'user_id') ?> full">
          <label for="user_id">Siswa</label>
          <select class="select" id="user_id" name="user_id" required<?= aria_error($errors, 'user_id') ?>>
            <option value="">Pilih siswa aktif…</option>
            <?php foreach ($students as $s): ?>
              <option value="<?= (int) $s['id'] ?>"<?= selected($s['id'], $old['user_id']) ?>><?= e($s['name']) ?><?= $s['class_name'] ? ' — ' . e($s['class_name']) : '' ?> (@<?= e($s['username']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'user_id') ?>
        </div>
        <div class="<?= field_class($errors, 'book_id') ?> full">
          <label for="book_id">Buku</label>
          <select class="select" id="book_id" name="book_id" required<?= aria_error($errors, 'book_id') ?>>
            <option value="">Pilih buku yang tersedia…</option>
            <?php foreach ($books as $b): ?>
              <option value="<?= (int) $b['id'] ?>"<?= selected($b['id'], $old['book_id']) ?>><?= e($b['title']) ?> — <?= e($b['author']) ?> (sisa <?= (int) $b['available'] ?>)</option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'book_id') ?>
        </div>
        <div class="field">
          <label for="borrowed_on">Tanggal pinjam</label>
          <input class="input" id="borrowed_on" name="borrowed_on" type="date" value="<?= e($old['borrowed_on']) ?>" max="<?= e(today()) ?>" required data-borrowed>
        </div>
        <div class="field">
          <label for="due_on">Jatuh tempo</label>
          <input class="input" id="due_on" name="due_on" type="date" value="<?= e($old['due_on']) ?>" min="<?= e($old['borrowed_on']) ?>" required data-due data-days="<?= (int) config('loan_days') ?>">
          <p class="field-hint">Bawaan <?= (int) config('loan_days') ?> hari setelah tanggal pinjam.</p>
        </div>
      </div>
      <div class="card-foot row">
        <button type="submit" class="btn btn-primary"><?= icon('check') ?>Catat peminjaman</button>
        <a class="btn btn-ghost" href="/peminjaman">Batal</a>
      </div>
    </form>
  </section>

  <section class="card ruled">
    <div class="card-head"><h2>Aturan pinjam</h2></div>
    <div class="card-body">
      <ul class="stack" style="padding-left:18px;margin:0;gap:6px">
        <li>Maksimal <b><?= (int) config('max_active') ?> buku</b> aktif per siswa (termasuk pengajuan).</li>
        <li>Siswa yang masih punya buku terlambat tidak bisa meminjam lagi.</li>
        <li>Satu siswa tidak bisa meminjam judul yang sama dua kali bersamaan.</li>
        <li>Denda <b><?= e(rupiah(config('fine_per_day'))) ?></b> per hari dihitung saat buku dikembalikan.</li>
      </ul>
    </div>
  </section>
</div>
