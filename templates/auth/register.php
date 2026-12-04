<div class="auth-card card">
  <div class="card-body">
    <span class="label">Formulir anggota</span>
    <h1>Daftar</h1>
    <p class="lead">Akunmu aktif setelah disetujui petugas perpustakaan.</p>

    <form method="post" action="/daftar" novalidate>
      <?= csrf_field() ?>
      <div class="<?= field_class($errors, 'name') ?>">
        <label for="name">Nama lengkap</label>
        <input class="input" id="name" name="name" value="<?= e($old['name']) ?>" autocomplete="name" maxlength="100" required<?= aria_error($errors, 'name') ?>>
        <?= field_error($errors, 'name') ?>
      </div>
      <div class="form-grid">
        <div class="<?= field_class($errors, 'username') ?>">
          <label for="username">Username</label>
          <input class="input" id="username" name="username" value="<?= e($old['username']) ?>" autocomplete="username"
                 autocapitalize="none" spellcheck="false" maxlength="30" required<?= aria_error($errors, 'username') ?>>
          <?= field_error($errors, 'username') ?>
        </div>
        <div class="<?= field_class($errors, 'class_name') ?>">
          <label for="class_name">Kelas <span class="opt">(opsional)</span></label>
          <input class="input" id="class_name" name="class_name" value="<?= e($old['class_name']) ?>" placeholder="mis. XI IPA 2" maxlength="20"<?= aria_error($errors, 'class_name') ?>>
          <?= field_error($errors, 'class_name') ?>
        </div>
      </div>
      <div class="<?= field_class($errors, 'email') ?>">
        <label for="email">Email</label>
        <input class="input" id="email" name="email" type="email" value="<?= e($old['email']) ?>" autocomplete="email" maxlength="120" required<?= aria_error($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </div>
      <div class="form-grid">
        <div class="<?= field_class($errors, 'password') ?>">
          <label for="password">Kata sandi</label>
          <input class="input" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required<?= aria_error($errors, 'password') ?>>
          <?= field_error($errors, 'password') ?: '<p class="field-hint">Minimal 8 karakter.</p>' ?>
        </div>
        <div class="<?= field_class($errors, 'password_confirm') ?>">
          <label for="password_confirm">Ulangi sandi</label>
          <input class="input" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required<?= aria_error($errors, 'password_confirm') ?>>
          <?= field_error($errors, 'password_confirm') ?>
        </div>
      </div>
      <button type="submit" class="btn btn-accent btn-block">Kirim pendaftaran</button>
    </form>
    <p class="auth-switch">Sudah punya akun? <a href="/masuk">Masuk</a></p>
  </div>
</div>
