<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

$service = [
    'title' => '', 'short_description' => '', 'description' => '',
    'icon' => 'bi-tree', 'image' => null, 'sort_order' => 0, 'is_active' => 1,
];

// Edit mode: load the existing service
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', 'Service not found.');
        header('Location: services.php');
        exit;
    }
    $service = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        $service['title']             = trim($_POST['title'] ?? '');
        $service['short_description'] = trim($_POST['short_description'] ?? '');
        $service['description']       = trim($_POST['description'] ?? '');
        $service['icon']              = trim($_POST['icon'] ?? '');
        $service['sort_order']        = (int) ($_POST['sort_order'] ?? 0);
        $service['is_active']         = isset($_POST['is_active']) ? 1 : 0;

        if ($service['title'] === '' || mb_strlen($service['title']) > 150) {
            $errors[] = 'Title is required (maximum 150 characters).';
        }
        if ($service['short_description'] === '' || mb_strlen($service['short_description']) > 300) {
            $errors[] = 'Short description is required (maximum 300 characters).';
        }
        if ($service['description'] === '') {
            $errors[] = 'Description is required.';
        }
        if (!preg_match('/^bi-[a-z0-9-]+$/', $service['icon'])) {
            $errors[] = 'Icon must look like bi-droplet (letters, numbers and dashes only).';
        }

        $newImage = null;
        if (!$errors) {
            [$newImage, $uploadError] = upload_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'services');
            if ($uploadError) {
                $errors[] = $uploadError;
            }
        }

        if (!$errors) {
            $slug = unique_slug($pdo, 'services', slugify($service['title']), $id);

            if ($id > 0) {
                $oldImage = $service['image'];

if ($newImage) {
    $image = $newImage;          // a new file was uploaded
} elseif (isset($_POST['remove_image'])) {
    $image = null;               // the admin ticked "Remove"
} else {
    $image = $oldImage;          // keep the old image
}

                $stmt = $pdo->prepare(
                    'UPDATE services SET title=?, slug=?, short_description=?, description=?,
                     icon=?, image=?, sort_order=?, is_active=? WHERE id=?'
                );
                $stmt->execute([
                    $service['title'], $slug, $service['short_description'], $service['description'],
                    $service['icon'], $image, $service['sort_order'], $service['is_active'], $id,
                ]);

                if ($oldImage && $image !== $oldImage) {
    delete_upload($oldImage);    // old file is deleted when replaced OR removed
}
                flash_set('success', 'Service updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO services (title, slug, short_description, description, icon, image, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $service['title'], $slug, $service['short_description'], $service['description'],
                    $service['icon'], $newImage, $service['sort_order'], $service['is_active'],
                ]);
                flash_set('success', 'Service added.');
            }

            header('Location: services.php');
            exit;
        }
    }
}

$adminPageTitle = $id > 0 ? 'Edit Service' : 'Add Service';
$adminCurrent   = 'services';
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

      <div class="mb-3">
        <label class="form-label" for="title">Title</label>
        <input type="text" class="form-control" id="title" name="title" maxlength="150"
               value="<?= e($service['title']) ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label" for="short_description">Short description (shown on the service card)</label>
        <input type="text" class="form-control" id="short_description" name="short_description" maxlength="300"
               value="<?= e($service['short_description']) ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label" for="description">Full description</label>
        <textarea class="form-control" id="description" name="description" rows="8" required><?= e($service['description']) ?></textarea>
        <div class="form-text">Press Enter for a new line. Plain text only.</div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label" for="icon">Icon name</label>
          <input type="text" class="form-control" id="icon" name="icon" maxlength="50"
                 value="<?= e($service['icon']) ?>" required>
          <div class="form-text">
            Choose from <a href="https://icons.getbootstrap.com" target="_blank" rel="noopener">icons.getbootstrap.com</a>,
            for example <code>bi-droplet</code>.
          </div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="sort_order">Display order</label>
          <input type="number" class="form-control" id="sort_order" name="sort_order"
                 value="<?= (int) $service['sort_order'] ?>">
          <div class="form-text">Smaller numbers appear first.</div>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="image">Image (optional, JPG/PNG/WEBP, maximum 2 MB)</label>
        <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">

        <?php if (!empty($service['image'])): ?>
          <div class="mt-2">
            <img src="<?= BASE_URL ?>/<?= e($service['image']) ?>" alt="Current image" style="max-height:120px;border-radius:8px;">
            <div class="form-text">Current image. Choose a new file only if you want to replace it.</div>
            <div class="form-check mt-2">
      <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
      <label class="form-check-label" for="remove_image">Remove current image</label>
     </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $service['is_active'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Published (visible on the website)</label>
      </div>

      <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg"></i> Save</button>
      <a href="services.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>