<div class="auth-card card">
  <div class="card-body">
    <span class="label">Kartu anggota</span>
    <h1>Masuk</h1>
    <p class="lead">Gunakan akun petugas atau akun siswa yang sudah disetujui.</p>

    <?php if ($error): ?>
      <div class="alert alert-error" role="alert"><?= icon('alert') ?><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="/masuk" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="username">Username</label>
        <input class="input" id="username" name="username" value="<?= e($username) ?>" autocomplete="username"
               autocapitalize="none" spellcheck="false" required autofocus>
      </div>
      <div class="field">
        <label for="password">Kata sandi</label>
        <div class="input-wrap">
          <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
          <button type="button" class="reveal" data-reveal="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
            <svg class="icon" aria-hidden="true"><use href="#i-eye"></use></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>

    <?php if ($demo): ?>
      <div class="demo-box">
        <span class="label">Akun demo</span>
        <p class="small muted" style="margin-top:6px">Kata sandi kedua akun: <code class="mono"><?= e($demo['password']) ?></code></p>
        <div class="row">
          <?php foreach ($demo['accounts'] as [$demoUser, $demoLabel]): ?>
            <button type="button" class="btn btn-sm" data-demo="<?= e($demoUser) ?>" data-password="<?= e($demo['password']) ?>">
              <?= icon($demoUser === 'petugas' ? 'key' : 'book') ?>Masuk sebagai <?= e($demoLabel) ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <p class="auth-switch">Siswa baru? <a href="/daftar">Daftar jadi anggota</a></p>
  </div>
</div>
