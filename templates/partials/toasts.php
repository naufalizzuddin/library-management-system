<?php $flashes = take_flashes(); if ($flashes): ?>
<div class="toasts" role="status" aria-live="polite">
  <?php foreach ($flashes as $flash): $type = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info'; ?>
    <div class="toast toast-<?= $type ?>">
      <?= icon($type === 'success' ? 'check' : ($type === 'error' ? 'alert' : 'bell')) ?>
      <span class="grow"><?= e($flash['message']) ?></span>
      <button type="button" data-dismiss aria-label="Tutup"><?= icon('x') ?></button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
