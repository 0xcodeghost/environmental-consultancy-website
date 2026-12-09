<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id         = (int) ($_GET['id'] ?? 0);
$categories = project_categories();

$project = [
    'title' => '', 'category' => $categories[0], 'status' => 'ongoing',
    'client_name' => '', 'show_client' => 0, 'location' => '',
    'summary' => '', 'description' => '', 'image' => null,
    'is_featured' => 0, 'sort_order' => 0, 'is_active' => 1,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', 'Project not found.');
        header('Location: projects.php');
        exit;
    }
    $project = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        $project['title']       = trim($_POST['title'] ?? '');
        $project['category']    = $_POST['category'] ?? '';
        $project['status']      = $_POST['status'] ?? '';
        $project['client_name'] = trim($_POST['client_name'] ?? '');
        $project['show_client'] = isset($_POST['show_client']) ? 1 : 0;
        $project['location']    = trim($_POST['location'] ?? '');
        $project['summary']     = trim($_POST['summary'] ?? '');
        $project['description'] = trim($_POST['description'] ?? '');
        $project['sort_order']  = (int) ($_POST['sort_order'] ?? 0);
        $project['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
        $project['is_active']   = isset($_POST['is_active']) ? 1 : 0;

        if ($project['title'] === '' || mb_strlen($project['title']) > 150) {
            $errors[] = 'Title is required (maximum 150 characters).';
        }
        if (!in_array($project['category'], $categories, true)) {
            $errors[] = 'Please choose a valid category.';
        }
        if (!in_array($project['status'], ['ongoing', 'completed'], true)) {
            $errors[] = 'Please choose a valid status.';
        }
        if (mb_strlen($project['client_name']) > 150 || mb_strlen($project['location']) > 150) {
            $errors[] = 'Client name and location must be 150 characters or fewer.';
        }
        if ($project['summary'] === '' || mb_strlen($project['summary']) > 300) {
            $errors[] = 'Summary is required (maximum 300 characters).';
        }
        if ($project['description'] === '') {
            $errors[] = 'Description is required.';
        }
        if ($project['client_name'] === '') {
            $project['show_client'] = 0; // nothing to show
        }

        $newImage = null;
        if (!$errors) {
            [$newImage, $uploadError] = upload_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'projects');
            if ($uploadError) {
                $errors[] = $uploadError;
            }
        }

        if (!$errors) {
            $slug   = unique_slug($pdo, 'projects', slugify($project['title']), $id);
            $client = $project['client_name'] !== '' ? $project['client_name'] : null;
            $place  = $project['location'] !== '' ? $project['location'] : null;

            if ($id > 0) {
                $oldImage = $project['image'];

                if ($newImage) {
                    $image = $newImage;
                } elseif (isset($_POST['remove_image'])) {
                    $image = null;
                } else {
                    $image = $oldImage;
                }

                $stmt = $pdo->prepare(
                    'UPDATE projects SET title=?, slug=?, category=?, status=?, client_name=?, show_client=?,
                     location=?, summary=?, description=?, image=?, is_featured=?, sort_order=?, is_active=?
                     WHERE id=?'
                );
                $stmt->execute([
                    $project['title'], $slug, $project['category'], $project['status'], $client, $project['show_client'],
                    $place, $project['summary'], $project['description'], $image, $project['is_featured'],
                    $project['sort_order'], $project['is_active'], $id,
                ]);

                if ($oldImage && $image !== $oldImage) {
                    delete_upload($oldImage);
                }
                flash_set('success', 'Project updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO projects (title, slug, category, status, client_name, show_client, location,
                     summary, description, image, is_featured, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $project['title'], $slug, $project['category'], $project['status'], $client, $project['show_client'],
                    $place, $project['summary'], $project['description'], $newImage, $project['is_featured'],
                    $project['sort_order'], $project['is_active'],
                ]);
                flash_set('success', 'Project added.');
            }

            header('Location: projects.php');
            exit;
        }
    }
}

$adminPageTitle = $id > 0 ? 'Edit Project' : 'Add Project';
$adminCurrent   = 'projects';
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
        <label class="form-label" for="title">Project title</label>
        <input type="text" class="form-control" id="title" name="title" maxlength="150"
               value="<?= e($project['title']) ?>" required>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label" for="category">Category</label>
          <select class="form-select" id="category" name="category">
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat) ?>" <?= $project['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="status">Status</label>
          <select class="form-select" id="status" name="status">
            <option value="ongoing"   <?= $project['status'] === 'ongoing'   ? 'selected' : '' ?>>Ongoing</option>
            <option value="completed" <?= $project['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
          </select>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label" for="client_name">Client name (optional)</label>
          <input type="text" class="form-control" id="client_name" name="client_name" maxlength="150"
                 value="<?= e($project['client_name']) ?>">
          <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" id="show_client" name="show_client" <?= $project['show_client'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="show_client">The client has authorized showing this name publicly</label>
          </div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="location">Location (optional)</label>
          <input type="text" class="form-control" id="location" name="location" maxlength="150"
                 value="<?= e($project['location']) ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="summary">Short summary (shown on the project card)</label>
        <input type="text" class="form-control" id="summary" name="summary" maxlength="300"
               value="<?= e($project['summary']) ?>" required>
      </div>

      <div class="mb-3">
        <label class="form-label" for="description">Full description</label>
        <textarea class="form-control" id="description" name="description" rows="8" required><?= e($project['description']) ?></textarea>
        <div class="form-text">Press Enter for a new line. Plain text only.</div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="image">Project image (optional, JPG/PNG/WEBP, maximum 2 MB)</label>
        <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($project['image'])): ?>
          <div class="mt-2">
            <img src="<?= BASE_URL ?>/<?= e($project['image']) ?>" alt="Current image" style="max-height:120px;border-radius:8px;">
            <div class="form-text">Current image. Choose a new file only if you want to replace it.</div>
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
              <label class="form-check-label" for="remove_image">Remove current image</label>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label" for="sort_order">Display order</label>
          <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $project['sort_order'] ?>">
          <div class="form-text">Smaller numbers appear first.</div>
        </div>
      </div>

      <div class="form-check form-switch mb-2">
        <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" <?= $project['is_featured'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_featured">Featured (shown on the Home page)</label>
      </div>
      <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $project['is_active'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Published (visible on the website)</label>
      </div>

      <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg"></i> Save</button>
      <a href="projects.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>