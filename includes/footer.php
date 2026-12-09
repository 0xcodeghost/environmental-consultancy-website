</main>

<?php
$fAbout   = setting('footer_about');
$fPhone   = setting('phone');
$fEmail   = setting('email');
$fAddress = setting('address');
$fHours   = setting('working_hours');
$fSecp    = setting('secp_number');
$fWa      = setting('whatsapp');
$fSocial  = social_links();
?>

<footer class="site-footer">
  <div class="container py-5">
    <div class="row g-4">

      <div class="col-lg-4">
                <?php $footerLogo = site_logo('logo.png', 'footer-logo', SITE_NAME); ?>
        <?php if ($footerLogo): ?>
          <div class="mb-3 d-flex align-items-center gap-2">
            <?= $footerLogo ?>
            <span class="footer-title"><?= e(SITE_NAME) ?></span>
          </div>
        <?php else: ?>
          <h5 class="footer-title">
            <?php if (!is_file(__DIR__ . '/../assets/images/logo.png')): ?><i class="bi bi-tree-fill"></i> <?php endif; ?><?= e(SITE_NAME) ?>
          </h5>
        <?php endif; ?>
        <?php if ($fAbout): ?><p><?= e($fAbout) ?></p><?php endif; ?>
        <?php if ($fSocial): ?>
          <div class="footer-social">
            <?php foreach ($fSocial as [$icon, $label, $url]): ?>
              <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($label) ?>"><i class="bi <?= e($icon) ?>"></i></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="col-6 col-lg-2">
        <h6 class="footer-title">Company</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= BASE_URL ?>/about.php">About Us</a></li>
          <li><a href="<?= BASE_URL ?>/team.php">Our Team</a></li>
          <li><a href="<?= BASE_URL ?>/partners.php">Partners</a></li>
          <li><a href="<?= BASE_URL ?>/contact.php">Contact</a></li>
        </ul>
      </div>

      <div class="col-6 col-lg-3">
        <h6 class="footer-title">Explore</h6>
        <ul class="list-unstyled footer-links">
          <li><a href="<?= BASE_URL ?>/services.php">Services</a></li>
          <li><a href="<?= BASE_URL ?>/projects.php">Projects</a></li>
          <li><a href="<?= BASE_URL ?>/resources.php">Resources</a></li>
          <li><a href="<?= BASE_URL ?>/blog.php">Blog</a></li>
        </ul>
      </div>

      <div class="col-lg-3">
        <h6 class="footer-title">Contact</h6>
        <ul class="list-unstyled footer-links">
          <?php if ($fAddress): ?><li><i class="bi bi-geo-alt"></i> <?= nl2br(e($fAddress)) ?></li><?php endif; ?>
          <?php if ($fPhone): ?><li><i class="bi bi-telephone"></i> <a href="<?= e(tel_href($fPhone)) ?>"><?= e($fPhone) ?></a></li><?php endif; ?>
          <?php if ($fEmail): ?><li><i class="bi bi-envelope"></i> <a href="mailto:<?= e($fEmail) ?>"><?= e($fEmail) ?></a></li><?php endif; ?>
          <?php if ($fHours): ?><li><i class="bi bi-clock"></i> <?= e($fHours) ?></li><?php endif; ?>
        </ul>
      </div>

    </div>
  </div>

  <div class="footer-bottom">
    <div class="container py-3 d-flex flex-column flex-md-row justify-content-between gap-1 text-center text-md-start">
      <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.</span>
      <?php if ($fSecp): ?>
        <span>SECP Registration No.: <?= e($fSecp) ?></span>
      <?php endif; ?>
    </div>
  </div>
</footer>

<?php if ($fWa): ?>
  <a class="wa-float" href="https://wa.me/<?= e($fWa) ?>?text=<?= urlencode('Hello, I would like to ask about your services.') ?>"
     target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp">
    <i class="bi bi-whatsapp"></i>
  </a>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= (int) (@filemtime(__DIR__ . '/../assets/js/main.js') ?: 1) ?>"></script>
</body>
</html>