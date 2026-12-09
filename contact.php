<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/session.php';

$services      = $pdo->query('SELECT title, slug FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$serviceTitles = array_column($services, 'title', 'slug');   // slug => title

$form = [
    'inquiry_type' => 'general', 'name' => '', 'email' => '',
    'phone' => '', 'organization' => '', 'service' => '', 'message' => '',
];

// Links like contact.php?service=esg-consultancy or contact.php?type=consultation
$qsService = get_str('service');
if ($qsService !== '' && isset($serviceTitles[$qsService])) {
    $form['service']      = $qsService;
    $form['inquiry_type'] = 'consultation';
}
if (get_str('type') === 'consultation') {
    $form['inquiry_type'] = 'consultation';
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['name', 'email', 'phone', 'organization', 'service', 'message'] as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $form['inquiry_type'] = (($_POST['inquiry_type'] ?? '') === 'consultation') ? 'consultation' : 'general';

    $startedAt = (int) ($_SESSION['contact_form_at'] ?? 0);

    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Your session expired. Please try again.';

} elseif (trim((string) ($_POST['hp_9f3k'] ?? '')) !== '') {
    // Probably a bot. Save it as "spam" (no email, no alert) so a real person is never lost by mistake.
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE ip_address = ? AND created_at > ?');
    $stmt->execute([$ip, date('Y-m-d H:i:s', time() - 3600)]);

    if ((int) $stmt->fetchColumn() < 5) {          // do not let a bot fill the database
        $stmt = $pdo->prepare(
            "INSERT INTO inquiries (inquiry_type, name, email, message, status, ip_address, created_at)
             VALUES (?, ?, ?, ?, 'spam', ?, ?)"
        );
        $stmt->execute([
            $form['inquiry_type'],
            mb_substr($form['name'] ?: 'Unknown', 0, 120),
            mb_substr($form['email'] ?: 'unknown', 0, 150),
            mb_substr($form['message'] ?: '-', 0, 2000),
            $ip,
            date('Y-m-d H:i:s'),
        ]);
    }

    flash_set('success', 'Thank you! Your message has been sent.');
    header('Location: ' . BASE_URL . '/contact.php');
    exit;

    } elseif ($startedAt === 0 || time() - $startedAt < 3) {
        $errors[] = 'That was very fast. Please check your message and send it again.';

    } else {
        $len = mb_strlen($form['message']);

        if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) {
            $errors[] = 'Please enter your name (2 to 120 characters).';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 150) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($form['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $form['phone'])) {
            $errors[] = 'Please enter a valid phone number, or leave it empty.';
        }
        if (mb_strlen($form['organization']) > 150) {
            $errors[] = 'Organization must be 150 characters or fewer.';
        }
        if ($form['service'] !== '' && !isset($serviceTitles[$form['service']])) {
            $errors[] = 'Please choose a valid service.';
        }
        if ($len < 10 || $len > 2000) {
            $errors[] = 'Please write a message between 10 and 2000 characters.';
        }
        if (preg_match_all('#https?://|www\.#i', $form['message']) > 2) {
            $errors[] = 'Please remove extra links from your message.';
        }

        $ip = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);

        if (!$errors) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE ip_address = ? AND created_at > ?');
            $stmt->execute([$ip, date('Y-m-d H:i:s', time() - 3600)]);
            if ((int) $stmt->fetchColumn() >= 5) {
                $errors[] = 'You have sent several messages recently. Please try again later or contact us by phone.';
            }
        }

        if (!$errors) {
            $serviceTitle = $form['service'] !== '' ? $serviceTitles[$form['service']] : null;
            $phone        = $form['phone'] !== '' ? $form['phone'] : null;
            $org          = $form['organization'] !== '' ? $form['organization'] : null;

            $stmt = $pdo->prepare(
                'INSERT INTO inquiries (inquiry_type, name, email, phone, organization, service_title, message, ip_address, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $form['inquiry_type'], $form['name'], $form['email'], $phone, $org,
                $serviceTitle, $form['message'], $ip, date('Y-m-d H:i:s'),
            ]);

            send_inquiry_email([
                'inquiry_type'  => $form['inquiry_type'],
                'name'          => $form['name'],
                'email'         => $form['email'],
                'phone'         => $phone,
                'organization'  => $org,
                'service_title' => $serviceTitle,
                'message'       => $form['message'],
            ]);

            flash_set('success', 'Thank you! Your message has been sent. We will get back to you soon.');
            header('Location: ' . BASE_URL . '/contact.php');
            exit;
        }
    }
}

// Start the "human fill time" clock whenever the form is shown
$_SESSION['contact_form_at'] = time();

$cAddress = setting('address');
$cPhone   = setting('phone');
$cEmail   = setting('email');
$cHours   = setting('working_hours');
$cWa      = setting('whatsapp');
$cSocial  = social_links();
$mapUrl   = setting('google_maps_embed');
$showMap  = $mapUrl !== '' && preg_match('#^https://www\.google\.com/maps/embed#i', $mapUrl);

$pageTitle   = 'Contact Us';
$pageDesc    = 'Contact us for environmental consultancy and sustainability services, or request a consultation.';
$currentPage = 'contact';
require __DIR__ . '/includes/header.php';

$bannerTitle    = 'Contact Us';
$bannerSubtitle = 'Tell us about your project and we will get back to you.';
$crumbs         = ['Contact' => null];
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section">
  <div class="container">
    <div class="row g-4">

      <!-- Contact details -->
      <div class="col-lg-5">
        <div class="contact-card contact-info reveal">
          <h3>Get in touch</h3>

          <?php if ($cAddress): ?>
            <div class="contact-item">
              <span class="contact-icon"><i class="bi bi-geo-alt"></i></span>
              <div><small>Address</small><?= nl2br(e($cAddress)) ?></div>
            </div>
          <?php endif; ?>

          <?php if ($cPhone): ?>
            <div class="contact-item">
              <span class="contact-icon"><i class="bi bi-telephone"></i></span>
              <div><small>Phone</small><a href="<?= e(tel_href($cPhone)) ?>"><?= e($cPhone) ?></a></div>
            </div>
          <?php endif; ?>

          <?php if ($cEmail): ?>
            <div class="contact-item">
              <span class="contact-icon"><i class="bi bi-envelope"></i></span>
              <div><small>Email</small><a href="mailto:<?= e($cEmail) ?>"><?= e($cEmail) ?></a></div>
            </div>
          <?php endif; ?>

          <?php if ($cHours): ?>
            <div class="contact-item">
              <span class="contact-icon"><i class="bi bi-clock"></i></span>
              <div><small>Working hours</small><?= e($cHours) ?></div>
            </div>
          <?php endif; ?>

          <?php if ($cWa): ?>
            <a class="btn btn-whatsapp btn-lg w-100 mb-3"
               href="https://wa.me/<?= e($cWa) ?>?text=<?= urlencode('Hello, I would like to ask about your services.') ?>"
               target="_blank" rel="noopener noreferrer">
              <i class="bi bi-whatsapp"></i> Chat on WhatsApp
            </a>
          <?php endif; ?>

          <?php if ($cSocial): ?>
            <div class="footer-social">
              <?php foreach ($cSocial as [$icon, $label, $url]): ?>
                <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($label) ?>"><i class="bi <?= e($icon) ?>"></i></a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Form -->
      <div class="col-lg-7">
        <div class="contact-card reveal">
          <h3 class="h4 mb-1">Send us a message</h3>
          <p class="text-muted mb-4">Choose what you need, then fill in the form.</p>

          <?php flash_show(); ?>

          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" data-once>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div class="hp-field" aria-hidden="true">
  <label for="hp_9f3k">Extra</label>
  <input type="text" id="hp_9f3k" name="hp_9f3k" tabindex="-1" autocomplete="off" value="">
</div>

            <div class="d-flex flex-wrap gap-2 mb-4">
              <input type="radio" class="btn-check" name="inquiry_type" id="type_general" value="general"
                     <?= $form['inquiry_type'] === 'general' ? 'checked' : '' ?>>
              <label class="btn btn-outline-brand" for="type_general">General inquiry</label>

              <input type="radio" class="btn-check" name="inquiry_type" id="type_consultation" value="consultation"
                     <?= $form['inquiry_type'] === 'consultation' ? 'checked' : '' ?>>
              <label class="btn btn-outline-brand" for="type_consultation">Request a consultation</label>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label" for="name">Full name *</label>
                <input type="text" class="form-control" id="name" name="name" maxlength="120"
                       value="<?= e($form['name']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">Email *</label>
                <input type="email" class="form-control" id="email" name="email" maxlength="150"
                       value="<?= e($form['email']) ?>" required>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label" for="phone">Phone (optional)</label>
                <input type="tel" class="form-control" id="phone" name="phone" maxlength="20"
                       value="<?= e($form['phone']) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="organization">Organization (optional)</label>
                <input type="text" class="form-control" id="organization" name="organization" maxlength="150"
                       value="<?= e($form['organization']) ?>">
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label" for="service">Service you are interested in (optional)</label>
              <select class="form-select" id="service" name="service">
                <option value="">Not sure yet</option>
                <?php foreach ($services as $s): ?>
                  <option value="<?= e($s['slug']) ?>" <?= $form['service'] === $s['slug'] ? 'selected' : '' ?>>
                    <?= e($s['title']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-4">
              <label class="form-label" for="message">Your message *</label>
              <textarea class="form-control" id="message" name="message" rows="6" maxlength="2000" required><?= e($form['message']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-brand btn-lg">Send Message</button>
            <p class="small text-muted mt-3 mb-0">We use your details only to reply to your message.</p>
          </form>
        </div>
      </div>

    </div>
  </div>
</section>

<?php if ($showMap): ?>
<section class="section pt-0">
  <div class="container">
    <div class="map-wrap reveal">
      <iframe src="<?= e($mapUrl) ?>" title="Office location map" loading="lazy"
              referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>