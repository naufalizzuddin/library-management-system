<?php $user = current_user(); ?>
<div class="page-head">
  <div>
    <span class="label">Akun</span>
    <h1><?= e($user['name']) ?></h1>
    <p><?= $user['role'] === 'petugas' ? 'Petugas perpustakaan' : 'Anggota perpustakaan' ?> · <span class="mono">@<?= e($user['username']) ?></span></p>
  </div>
</div>

<div class="grid grid-main">
  <section class="card">
    <div class="card-head"><h2>Ganti kata sandi</h2></div>
    <div class="card-body">
      <form method="post" action="/akun" class="stack" novalidate>
        <?= csrf_field() ?>
        <div class="<?= field_class($errors, 'current') ?>">
          <label for="current">Kata sandi saat ini</label>
          <input class="input" id="current" name="current" type="password" autocomplete="current-password" required<?= aria_error($errors, 'current') ?>>
          <?= field_error($errors, 'current') ?>
        </div>
        <div class="form-grid">
          <div class="<?= field_class($errors, 'password') ?>">
            <label for="password">Kata sandi baru</label>
            <input class="input" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required<?= aria_error($errors, 'password') ?>>
            <?= field_error($errors, 'password') ?: '<p class="field-hint">Minimal 8 karakter.</p>' ?>
          </div>
          <div class="<?= field_class($errors, 'password_confirm') ?>">
            <label for="password_confirm">Ulangi kata sandi baru</label>
            <input class="input" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required<?= aria_error($errors, 'password_confirm') ?>>
            <?= field_error($errors, 'password_confirm') ?>
          </div>
        </div>
        <div><button type="submit" class="btn btn-primary"><?= icon('key') ?>Simpan kata sandi</button></div>
      </form>
    </div>
  </section>

  <section class="card ruled">
    <div class="card-head"><h2>Kartu anggota</h2></div>
    <div class="card-body">
      <dl class="facts-list" style="margin-top:0">
        <dt>Email</dt><dd><?= e($user['email']) ?></dd>
        <?php if ($user['class_name']): ?><dt>Kelas</dt><dd><?= e($user['class_name']) ?></dd><?php endif; ?>
        <?php if ($user['role'] === 'siswa'): ?>
          <dt>Selesai dipinjam</dt><dd><?= angka((int) $stats['total']) ?> buku</dd>
          <dt>Total denda</dt><dd><?= e(rupiah((int) $stats['fines'])) ?></dd>
        <?php else: ?>
          <dt>Peran</dt><dd>Petugas</dd>
        <?php endif; ?>
      </dl>
    </div>
  </section>
</div>
