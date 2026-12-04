<?php $action = $book ? '/buku/' . (int) $book['id'] . '/ubah' : '/buku/tambah'; ?>
<a class="back-link" href="<?= $book ? '/buku/' . (int) $book['id'] : '/buku' ?>"><?= icon('arrow-left') ?><?= $book ? e($book['title']) : 'Koleksi buku' ?></a>
<div class="page-head">
  <div>
    <span class="label"><?= $book ? 'Ubah data' : 'Buku baru' ?></span>
    <h1><?= $book ? 'Ubah buku' : 'Tambah buku' ?></h1>
    <p>Sampul bersifat opsional. Jika kosong, Perpusku membuatkan sampul dari judul dan penulis.</p>
  </div>
</div>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="grid grid-main">
    <section class="card">
      <div class="card-head"><h2>Data buku</h2></div>
      <div class="card-body form-grid">
        <div class="<?= field_class($errors, 'title') ?> full">
          <label for="title">Judul</label>
          <input class="input" id="title" name="title" value="<?= e($old['title']) ?>" maxlength="200" required<?= aria_error($errors, 'title') ?>>
          <?= field_error($errors, 'title') ?>
        </div>
        <div class="<?= field_class($errors, 'author') ?>">
          <label for="author">Penulis</label>
          <input class="input" id="author" name="author" value="<?= e($old['author']) ?>" maxlength="120" required<?= aria_error($errors, 'author') ?>>
          <?= field_error($errors, 'author') ?>
        </div>
        <div class="<?= field_class($errors, 'publisher') ?>">
          <label for="publisher">Penerbit</label>
          <input class="input" id="publisher" name="publisher" value="<?= e($old['publisher']) ?>" maxlength="120" required<?= aria_error($errors, 'publisher') ?>>
          <?= field_error($errors, 'publisher') ?>
        </div>
        <div class="<?= field_class($errors, 'isbn') ?>">
          <label for="isbn">ISBN <span class="opt">(opsional)</span></label>
          <input class="input mono" id="isbn" name="isbn" value="<?= e($old['isbn']) ?>" maxlength="20" inputmode="numeric" placeholder="978…"<?= aria_error($errors, 'isbn') ?>>
          <?= field_error($errors, 'isbn') ?>
        </div>
        <div class="<?= field_class($errors, 'year') ?>">
          <label for="year">Tahun terbit <span class="opt">(opsional)</span></label>
          <input class="input" id="year" name="year" value="<?= e($old['year']) ?>" inputmode="numeric" maxlength="4"<?= aria_error($errors, 'year') ?>>
          <?= field_error($errors, 'year') ?>
        </div>
        <div class="<?= field_class($errors, 'category_id') ?>">
          <label for="category_id">Kategori</label>
          <select class="select" id="category_id" name="category_id"<?= aria_error($errors, 'category_id') ?>>
            <option value="">Tanpa kategori</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int) $c['id'] ?>"<?= selected($c['id'], $old['category_id']) ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error($errors, 'category_id') ?>
        </div>
        <div class="<?= field_class($errors, 'new_category') ?>">
          <label for="new_category">…atau kategori baru <span class="opt">(opsional)</span></label>
          <input class="input" id="new_category" name="new_category" value="<?= e($old['new_category']) ?>" maxlength="60"<?= aria_error($errors, 'new_category') ?>>
          <?= field_error($errors, 'new_category') ?>
        </div>
        <div class="<?= field_class($errors, 'stock') ?>">
          <label for="stock">Jumlah eksemplar</label>
          <input class="input" id="stock" name="stock" type="number" min="1" max="999" value="<?= e($old['stock']) ?>" required<?= aria_error($errors, 'stock') ?>>
          <?= field_error($errors, 'stock') ?: ($book ? '<p class="field-hint">Sedang keluar: ' . ((int) $book['stock'] - (int) $book['available']) . ' eksemplar. Stok tersedia dihitung otomatis.</p>' : '<p class="field-hint">Semua eksemplar baru langsung tersedia.</p>') ?>
        </div>
        <div class="<?= field_class($errors, 'description') ?> full">
          <label for="description">Sinopsis <span class="opt">(opsional)</span></label>
          <textarea class="textarea" id="description" name="description" maxlength="2000" data-count="desc-count"<?= aria_error($errors, 'description') ?>><?= e($old['description']) ?></textarea>
          <p class="field-hint" id="desc-count"></p>
          <?= field_error($errors, 'description') ?>
        </div>
      </div>
    </section>

    <section class="card">
      <div class="card-head"><h2>Sampul</h2></div>
      <div class="card-body stack">
        <div data-cover-preview style="display:grid;place-items:center;padding:8px 0">
          <?php partial('cover', ['book' => ['title' => $old['title'] ?: 'Judul buku', 'author' => $old['author'] ?: 'Penulis',
              'cover' => $book['cover'] ?? null]]); ?>
        </div>
        <div class="<?= field_class($errors, 'cover') ?>">
          <label for="cover">Unggah gambar <span class="opt">(JPG, PNG, WebP · maks. <?= (int) config('max_cover_mb') ?> MB)</span></label>
          <input class="input" id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp"
                 data-cover-input data-max-mb="<?= (int) config('max_cover_mb') ?>"<?= aria_error($errors, 'cover') ?>>
          <?= field_error($errors, 'cover') ?>
          <p class="field-hint" data-cover-note>Gambar dipotong ke rasio 2:3 dan diperkecil otomatis.</p>
        </div>
        <?php if (!empty($book['cover'])): ?>
          <label class="check"><input type="checkbox" name="remove_cover" value="1"> Hapus sampul, pakai sampul otomatis</label>
        <?php endif; ?>
      </div>
      <div class="card-foot row">
        <button type="submit" class="btn btn-primary"><?= icon('check') ?><?= $book ? 'Simpan perubahan' : 'Simpan buku' ?></button>
        <a class="btn btn-ghost" href="<?= $book ? '/buku/' . (int) $book['id'] : '/buku' ?>">Batal</a>
      </div>
    </section>
  </div>
</form>
