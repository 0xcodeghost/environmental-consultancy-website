<?php
$testimonials = $pdo->query(
    'SELECT client_name, client_role, quote, photo
     FROM testimonials WHERE is_active = 1
     ORDER BY sort_order ASC, id DESC LIMIT 6'
)->fetchAll();

// No published testimonials: show nothing at all
if (!$testimonials) {
    return;
}
?>
<section class="section section-light">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Client feedback</span>
      <h2>What our clients say</h2>
    </div>

    <div class="row g-4 justify-content-center">
      <?php foreach ($testimonials as $t): ?>
        <div class="col-md-6 col-lg-4">
          <figure class="testimonial-card reveal">
            <i class="bi bi-quote testimonial-mark"></i>
            <blockquote><?= nl2br(e($t['quote'])) ?></blockquote>
            <figcaption>
              <?php if ($t['photo']): ?>
                <img class="testimonial-avatar" src="<?= BASE_URL ?>/<?= e($t['photo']) ?>" alt="" loading="lazy">
              <?php else: ?>
                <span class="testimonial-avatar testimonial-initial"><?= e(mb_strtoupper(mb_substr($t['client_name'], 0, 1))) ?></span>
              <?php endif; ?>
              <span>
                <strong><?= e($t['client_name']) ?></strong>
                <?php if ($t['client_role']): ?><small><?= e($t['client_role']) ?></small><?php endif; ?>
              </span>
            </figcaption>
          </figure>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>