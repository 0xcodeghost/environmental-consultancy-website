<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id    = (int) ($_GET['id'] ?? 0);
$types = partner_types();

$partner = [
    'name' => '', 'type' => 'partner', 'description' => '', 'logo' => null,
    'website_url' => '', 'sort_order' => 0, 'is_active' => 1,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM partners WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', 'Entry not found.');
        header('Location: partners.php');
        exit;
    }
    $partner = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        $partner['name']        = trim($_POST['name'] ?? '');
        $partner['type']        = $_POST['type'] ?? '';
        $partner['description'] = trim($_POST['description'] ?? '');
        $partner['website_url'] = trim($_POST['website_url'] ?? '');
        $partner['sort_order']  = (int) ($_POST['sort_order'] ?? 0);
        $partner['is_active']   = isset($_POST['is_active']) ? 1 : 0;

        if ($partner['name'] === '' || mb_strlen($partner['name']) > 150) {
            $errors[] = 'Name is required (maximum 150 characters).';
        }
        if (!array_key_exists($partner['type'], $types)) {
            $errors[] = 'Please choose a valid type.';
        }
        if (mb_strlen($partner['description']) > 400) {
            $errors[] = 'Description must be 400 characters or fewer.';
        }
        if ($partner['website_url'] !== '' && (!is_valid_url($partner['website_url']) || mb_strlen($partner['website_url']) > 255)) {
            $errors[] = 'Website must be a full web address starting with https://';
        }

        $newLogo = null;
        if (!$errors) {
            [$newLogo, $uploadError] = upload_image($_FILES['logo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'partners');
            if ($uploadError) {
                $errors[] = $uploadError;
            }
        }

        if (!$errors) {
            $desc = $partner['description'] !== '' ? $partner['description'] : null;
            $site = $partner['website_url'] !== '' ? $partner['website_url'] : null;

            if ($id > 0) {
                $oldLogo = $partner['logo'];
                if ($newLogo) {
                    $logo = $newLogo;
                } elseif (isset($_POST['remove_logo'])) {
                    $logo = null;
                } else {
                    $logo = $oldLogo;
                }

                $stmt = $pdo->prepare(
                    'UPDATE partners SET name=?, type=?, description=?, logo=?, website_url=?,
                     sort_order=?, is_active=? WHERE id=?'
                );
                $stmt->execute([
                    $partner['name'], $partner['type'], $desc, $logo, $site,
                    $partner['sort_order'], $partner['is_active'], $id,
                ]);

                if ($oldLogo && $logo !== $oldLogo) {
                    delete_upload($oldLogo);
                }
                flash_set('success', 'Entry updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO partners (name, type, description, logo, website_url, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $partner['name'], $partner['type'], $desc, $newLogo, $site,
                    $partner['sort_order'], $partner['is_active'],
                ]);
                flash_set('success', 'Entry added.');
            }

            header('Location: partners.php');
            exit;
        }
    }
}

$adminPageTitle = $id > 0 ? 'Edit Entry' : 'Add Partner / Certification';
$adminCurrent   = 'partners';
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
        <div class="col-md-8">
          <label class="form-label" for="name">Name</label>
          <input type="text" class="form-control" id="name" name="name" maxlength="150"
                 value="<?= e($partner['name']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="type">Type</label>
          <select class="form-select" id="type" name="type">
            <?php foreach ($types as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= $partner['type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="description">Description (optional, maximum 400 characters)</label>
        <textarea class="form-control" id="description" name="description" rows="3" maxlength="400"><?= e($partner['description']) ?></textarea>
      </div>

      <div class="mb-3">
        <label class="form-label" for="website_url">Website (optional)</label>
        <input type="url" class="form-control" id="website_url" name="website_url" maxlength="255"
               placeholder="https://..." value="<?= e($partner['website_url']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label" for="logo">Logo (optional, JPG/PNG/WEBP, maximum 2 MB)</label>
        <input type="file" class="form-control" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($partner['logo'])): ?>
          <div class="mt-2">
            <img src="<?= BASE_URL ?>/<?= e($partner['logo']) ?>" alt="Current logo" style="max-height:80px;">
            <div class="form-text">Current logo. Choose a new file only if you want to replace it.</div>
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1">
              <label class="form-check-label" for="remove_logo">Remove current logo</label>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label" for="sort_order">Display order</label>
          <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $partner['sort_order'] ?>">
          <div class="form-text">Smaller numbers appear first.</div>
        </div>
      </div>

      <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $partner['is_active'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Published (visible on the website)</label>
      </div>

      <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg"></i> Save</button>
      <a href="partners.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>