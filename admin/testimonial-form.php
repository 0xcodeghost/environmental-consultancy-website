<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

$item = [
    'client_name' => '', 'client_role' => '', 'quote' => '',
    'photo' => null, 'sort_order' => 0, 'is_active' => 0,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM testimonials WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', 'Testimonial not found.');
        header('Location: testimonials.php');
        exit;
    }
    $item = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        $item['client_name'] = trim($_POST['client_name'] ?? '');
        $item['client_role'] = trim($_POST['client_role'] ?? '');
        $item['quote']       = trim($_POST['quote'] ?? '');
        $item['sort_order']  = (int) ($_POST['sort_order'] ?? 0);
        $item['is_active']   = isset($_POST['is_active']) ? 1 : 0;

        if ($item['client_name'] === '' || mb_strlen($item['client_name']) > 120) {
            $errors[] = 'Client name is required (maximum 120 characters).';
        }
        if (mb_strlen($item['client_role']) > 150) {
            $errors[] = 'Role / company must be 150 characters or fewer.';
        }
        if ($item['quote'] === '' || mb_strlen($item['quote']) > 600) {
            $errors[] = 'The testimonial text is required (maximum 600 characters).';
        }

        $newPhoto = null;
        if (!$errors) {
            [$newPhoto, $uploadError] = upload_image($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'testimonials');
            if ($uploadError) {
                $errors[] = $uploadError;
            }
        }

        if (!$errors) {
            $role = $item['client_role'] !== '' ? $item['client_role'] : null;

            if ($id > 0) {
                $oldPhoto = $item['photo'];
                if ($newPhoto) {
                    $photo = $newPhoto;
                } elseif (isset($_POST['remove_photo'])) {
                    $photo = null;
                } else {
                    $photo = $oldPhoto;
                }

                $stmt = $pdo->prepare(
                    'UPDATE testimonials SET client_name=?, client_role=?, quote=?, photo=?, sort_order=?, is_active=? WHERE id=?'
                );
                $stmt->execute([$item['client_name'], $role, $item['quote'], $photo, $item['sort_order'], $item['is_active'], $id]);

                if ($oldPhoto && $photo !== $oldPhoto) {
                    delete_upload($oldPhoto);
                }
                flash_set('success', 'Testimonial updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO testimonials (client_name, client_role, quote, photo, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$item['client_name'], $role, $item['quote'], $newPhoto, $item['sort_order'], $item['is_active']]);
                flash_set('success', 'Testimonial added.');
            }

            header('Location: testimonials.php');
            exit;
        }
    }
}

$adminPageTitle = $id > 0 ? 'Edit Testimonial' : 'Add Testimonial';
$adminCurrent   = 'testimonials';
require __DIR__ . '/includes/admin-header.php';
?>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label" for="client_name">Client name</label>
          <input type="text" class="form-control" id="client_name" name="client_name" maxlength="120"
                 value="<?= e($item['client_name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="client_role">Role and company (optional)</label>
          <input type="text" class="form-control" id="client_role" name="client_role" maxlength="150"
                 value="<?= e($item['client_role']) ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="quote">Testimonial (maximum 600 characters)</label>
        <textarea class="form-control" id="quote" name="quote" rows="5" maxlength="600" required><?= e($item['quote']) ?></textarea>
      </div>

      <div class="mb-3">
        <label class="form-label" for="photo">Photo or logo (optional, JPG/PNG/WEBP, maximum 2 MB)</label>
        <input type="file" class="form-control" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($item['photo'])): ?>
          <div class="mt-2">
            <img src="<?= BASE_URL ?>/<?= e($item['photo']) ?>" alt="Current photo" style="max-height:100px;border-radius:8px;">
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
              <label class="form-check-label" for="remove_photo">Remove current photo</label>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label" for="sort_order">Display order</label>
          <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $item['sort_order'] ?>">
        </div>
      </div>

      <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $item['is_active'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">
          Published. I confirm this is a real testimonial and the client allowed us to publish it.
        </label>
      </div>

      <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg"></i> Save</button>
      <a href="testimonials.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>