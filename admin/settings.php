<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$groups = settings_fields();

// Current values
$values = [];
foreach ($groups as $fields) {
    foreach ($fields as $key => $f) {
        $values[$key] = setting($key);
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        foreach ($groups as $fields) {
            foreach ($fields as $key => [$label, $type, $max]) {
                $val = trim($_POST[$key] ?? '');

                if ($type === 'whatsapp') {
                    $val = preg_replace('/\D+/', '', $val); // keep digits only
                }

                if (mb_strlen($val) > $max) {
                    $errors[] = $label . ' is too long (maximum ' . $max . ' characters).';
                } elseif ($val !== '') {
                    if ($type === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = $label . ' is not a valid email address.';
                    }
                    if ($type === 'url' && !is_valid_url($val)) {
                        $errors[] = $label . ' must be a full web address starting with https://';
                    }
                    if ($type === 'whatsapp' && !preg_match('/^[1-9]\d{9,14}$/', $val)) {
                        $errors[] = $label . ' must be digits with the country code, for example 923001234567.';
                    }
                    if ($type === 'maps' && (!is_valid_url($val) || !preg_match('#^https://www\.google\.com/maps/embed#i', $val))) {
                        $errors[] = $label . ' must be the embed link from Google Maps (it starts with https://www.google.com/maps/embed).';
                    }
                }

                $values[$key] = $val;
            }
        }

        if ($values['company_name'] === '') {
            $errors[] = 'Company name is required.';
        }

        if (!$errors) {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            foreach ($values as $key => $val) {
                $stmt->execute([$key, $val]);
            }
            $pdo->commit();

            flash_set('success', 'Settings saved.');
            header('Location: settings.php');
            exit;
        }
    }
}

$adminPageTitle = 'Settings';
$adminCurrent   = 'settings';
require __DIR__ . '/includes/admin-header.php';
?>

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

<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <?php foreach ($groups as $groupName => $fields): ?>
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4">
        <h5 class="mb-4"><?= e($groupName) ?></h5>

        <?php foreach ($fields as $key => [$label, $type, $max, $help]): ?>
          <div class="mb-3">
            <label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label>

            <?php if ($type === 'textarea'): ?>
              <textarea class="form-control" id="<?= e($key) ?>" name="<?= e($key) ?>" rows="3"
                        maxlength="<?= (int) $max ?>"><?= e($values[$key]) ?></textarea>
            <?php else: ?>
              <input class="form-control" id="<?= e($key) ?>" name="<?= e($key) ?>"
                     type="<?= in_array($type, ['email', 'url'], true) ? $type : ($type === 'maps' ? 'url' : 'text') ?>"
                     maxlength="<?= (int) $max ?>" value="<?= e($values[$key]) ?>"
                     <?= $key === 'company_name' ? 'required' : '' ?>>
            <?php endif; ?>

            <?php if ($help): ?>
              <div class="form-text"><?= e($help) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg"></i> Save Settings</button>
</form>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>