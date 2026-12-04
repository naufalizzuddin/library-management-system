<div class="error-page">
  <div>
    <div class="error-code" aria-hidden="true"><?= (int) $status ?></div>
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <a class="btn btn-primary" href="/"><?= icon('arrow-left') ?>Kembali ke beranda</a>
  </div>
</div>
