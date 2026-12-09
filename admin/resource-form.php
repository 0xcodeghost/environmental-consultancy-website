<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id    = (int) ($_GET['id'] ?? 0);
$types = resource_types();

$resource = [
    'title' => '', 'resource_type' => 'guide', 'description' => '',
    'file_path' => null, 'file_size' => null, 'external_url' => '',
    'cover_image' => null, 'sort_order' => 0, 'is_active' => 1,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM resources WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', 'Resource not found.');
        header('Location: resources.php');
        exit;
    }
    $resource = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. If you uploaded a big file, it may be larger than the server allows.';
    } else {
        $resource['title']         = trim($_POST['title'] ?? '');
        $resource['resource_type'] = $_POST['resource_type'] ?? '';
        $resource['description']   = trim($_POST['description'] ?? '');
        $resource['external_url']  = trim($_POST['external_url'] ?? '');
        $resource['sort_order']    = (int) ($_POST['sort_order'] ?? 0);
        $resource['is_active']     = isset($_POST['is_active']) ? 1 : 0;

        $removePdf   = isset($_POST['remove_pdf']);
        $removeCover = isset($_POST['remove_cover']);

        if ($resource['title'] === '' || mb_strlen($resource['title']) > 180) {
            $errors[] = 'Title is required (maximum 180 characters).';
        }
        if (!array_key_exists($resource['resource_type'], $types)) {
            $errors[] = 'Please choose a valid type.';
        }
        if ($resource['description'] === '' || mb_strlen($resource['description']) > 500) {
            $errors[] = 'Description is required (maximum 500 characters).';
        }
        if ($resource['external_url'] !== '' && (!is_valid_url($resource['external_url']) || mb_strlen($resource['external_url']) > 255)) {
            $errors[] = 'The link must be a full web address starting with https://';
        }

        // A resource needs a PDF, a link, or both
        $pdfChosen   = isset($_FILES['pdf']) && $_FILES['pdf']['error'] !== UPLOAD_ERR_NO_FILE;
        $willHavePdf = $pdfChosen || (!empty($resource['file_path']) && !$removePdf);
        if (!$willHavePdf && $resource['external_url'] === '') {
            $errors[] = 'Please upload a PDF or add an external link.';
        }

        $newPdf = $newCover = $pdfSize = null;

        if (!$errors) {
            [$newPdf, $pdfError, $pdfSize] = upload_pdf($_FILES['pdf'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'resources');
            if ($pdfError) {
                $errors[] = $pdfError;
            }
        }
        if (!$errors) {
            [$newCover, $coverError] = upload_image($_FILES['cover_image'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'resources');
            if ($coverError) {
                $errors[] = $coverError;
                delete_storage_file($newPdf); // clean up: do not leave an orphan PDF
            }
        }

        if (!$errors) {
            $oldPdf   = $resource['file_path'];
            $oldCover = $resource['cover_image'];

            if ($newPdf) {
                $pdf  = $newPdf;
                $size = $pdfSize;
            } elseif ($removePdf) {
                $pdf  = null;
                $size = null;
            } else {
                $pdf  = $oldPdf;
                $size = $resource['file_size'];
            }

            if ($newCover) {
                $cover = $newCover;
            } elseif ($removeCover) {
                $cover = null;
            } else {
                $cover = $oldCover;
            }

            $url = $resource['external_url'] !== '' ? $resource['external_url'] : null;

            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE resources SET title=?, resource_type=?, description=?, file_path=?, file_size=?,
                     external_url=?, cover_image=?, sort_order=?, is_active=? WHERE id=?'
                );
                $stmt->execute([
                    $resource['title'], $resource['resource_type'], $resource['description'], $pdf, $size,
                    $url, $cover, $resource['sort_order'], $resource['is_active'], $id,
                ]);

                if ($oldPdf && $pdf !== $oldPdf) {
                    delete_storage_file($oldPdf);
                }
                if ($oldCover && $cover !== $oldCover) {
                    delete_upload($oldCover);
                }
                flash_set('success', 'Resource updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO resources (title, resource_type, description, file_path, file_size,
                     external_url, cover_image, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $resource['title'], $resource['resource_type'], $resource['description'], $pdf, $size,
                    $url, $cover, $resource['sort_order'], $resource['is_active'],
                ]);
                flash_set('success', 'Resource added.');
            }

            header('Location: resources.php');
            exit;
        }
    }
}

$adminPageTitle = $id > 0 ? 'Edit Resource' : 'Add Resource';
$adminCurrent   = 'resources';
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
          <label class="form-label" for="title">Title</label>
          <input type="text" class="form-control" id="title" name="title" maxlength="180"
                 value="<?= e($resource['title']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="resource_type">Type</label>
          <select class="form-select" id="resource_type" name="resource_type">
            <?php foreach ($types as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= $resource['resource_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="description">Description (maximum 500 characters)</label>
        <textarea class="form-control" id="description" name="description" rows="3" maxlength="500" required><?= e($resource['description']) ?></textarea>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label" for="pdf">PDF file (maximum 10 MB)</label>
          <input type="file" class="form-control" id="pdf" name="pdf" accept=".pdf,application/pdf">
          <?php if (!empty($resource['file_path'])): ?>
            <div class="mt-2 small">
              <i class="bi bi-file-earmark-pdf text-danger"></i>
              A PDF is attached (<?= e(format_bytes($resource['file_size'])) ?>). Choose a new file only to replace it.
              <div class="form-check mt-1">
                <input class="form-check-input" type="checkbox" id="remove_pdf" name="remove_pdf" value="1">
                <label class="form-check-label" for="remove_pdf">Remove the PDF</label>
              </div>
            </div>
          <?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="external_url">External link (optional)</label>
          <input type="url" class="form-control" id="external_url" name="external_url" maxlength="255"
                 placeholder="https://..." value="<?= e($resource['external_url']) ?>">
          <div class="form-text">For videos, web articles or other pages. A resource needs a PDF, a link, or both.</div>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="cover_image">Cover image (optional, JPG/PNG/WEBP, maximum 2 MB)</label>
        <input type="file" class="form-control" id="cover_image" name="cover_image" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($resource['cover_image'])): ?>
          <div class="mt-2">
            <img src="<?= BASE_URL ?>/<?= e($resource['cover_image']) ?>" alt="Current cover" style="max-height:120px;border-radius:8px;">
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="remove_cover" name="remove_cover" value="1">
              <label class="form-check-label" for="remove_cover">Remove current cover image</label>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label" for="sort_order">Display order</label>
          <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $resource['sort_order'] ?>">
          <div class="form-text">Smaller numbers appear first.</div>
        </div>
      </div>

      <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $resource['is_active'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Published (visible on the website)</label>
      </div>

      <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg"></i> Save</button>
      <a href="resources.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>