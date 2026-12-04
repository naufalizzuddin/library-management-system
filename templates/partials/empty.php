<div class="empty">
  <div class="empty-art" aria-hidden="true"><i></i><i></i><i></i></div>
  <h3><?= e($title) ?></h3>
  <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
  <?php if (!empty($action)): ?><div style="margin-top:8px"><?= $action ?></div><?php endif; ?>
</div>
