<?php $crumbs = $crumbs ?? []; ?>
<section class="page-banner <?= e($bannerClass ?? '') ?>">
  <div class="container">
    <h1><?= e($bannerTitle ?? '') ?></h1>
    <?php if (!empty($bannerSubtitle)): ?>
      <p class="lead mb-3"><?= e($bannerSubtitle) ?></p>
    <?php endif; ?>

    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
        <?php foreach ($crumbs as $label => $url): ?>
          <?php if ($url): ?>
            <li class="breadcrumb-item"><a href="<?= e($url) ?>"><?= e($label) ?></a></li>
          <?php else: ?>
            <li class="breadcrumb-item active" aria-current="page"><?= e($label) ?></li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ol>
    </nav>
  </div>
</section>