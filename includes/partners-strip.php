<?php
$stripPartners = $pdo->query(
    'SELECT name, logo FROM partners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 8'
)->fetchAll();

// Nothing to show: no section at all
if (!$stripPartners) {
    return;
}
?>
<section class="logo-strip">
  <div class="container">
    <div class="logo-strip-label">Partners &amp; certifications</div>
    <div class="logo-strip-row">
      <?php foreach ($stripPartners as $sp): ?>
        <?php if ($sp['logo']): ?>
          <img src="<?= BASE_URL ?>/<?= e($sp['logo']) ?>" alt="<?= e($sp['name']) ?>" loading="lazy">
        <?php else: ?>
          <span class="logo-strip-name"><?= e($sp['name']) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>