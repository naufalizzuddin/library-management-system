<?php
/** @var array $book  @var string $size  (xs|sm|''|lg) */
$size = $size ?? '';
?>
<div class="cover<?= $size ? ' cover-' . e($size) : '' ?>" style="--h: <?= cover_hue($book['title']) ?>">
  <?php if (!empty($book['cover'])): ?>
    <img src="/sampul/<?= e($book['cover']) ?>" alt="" loading="lazy" decoding="async" width="360" height="540">
  <?php else: ?>
    <div class="cover-art" aria-hidden="true">
      <span class="cover-title"><?= e($book['title']) ?></span>
      <span class="cover-author"><?= e($book['author'] ?? '') ?></span>
    </div>
  <?php endif; ?>
</div>
