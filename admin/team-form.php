<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

$member = [
    'full_name' => '', 'role_title' => '', 'bio' => '', 'photo' => null,
    'linkedin_url' => '', 'sort_order' => 0, 'is_active' => 1,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM team_members WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', 'Team member not found.');
        header('Location: team.php');
        exit;
    }
    $member = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        $member['full_name']    = trim($_POST['full_name'] ?? '');
        $member['role_title']   = trim($_POST['role_title'] ?? '');
        $member['bio']          = trim($_POST['bio'] ?? '');
        $member['linkedin_url'] = trim($_POST['linkedin_url'] ?? '');
        $member['sort_order']   = (int) ($_POST['sort_order'] ?? 0);
        $member['is_active']    = isset($_POST['is_active']) ? 1 : 0;

        if ($member['full_name'] === '' || mb_strlen($member['full_name']) > 120) {
            $errors[] = 'Full name is required (maximum 120 characters).';
        }
        if ($member['role_title'] === '' || mb_strlen($member['role_title']) > 150) {
            $errors[] = 'Role is required (maximum 150 characters).';
        }
        if (mb_strlen($member['bio']) > 1500 ) {
            $errors[] = 'Biography must be 1500 characters or fewer.';
        }
        if ($member['linkedin_url'] !== '' && (!is_valid_url($member['linkedin_url']) || mb_strlen($member['linkedin_url']) > 255)) {
            $errors[] = 'LinkedIn link must be a full web address starting with https://';
        }

        $newPhoto = null;
        if (!$errors) {
            [$newPhoto, $uploadError] = upload_image($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'team');
            if ($uploadError) {
                $errors[] = $uploadError;
            }
        }

        if (!$errors) {
            $bio      = $member['bio'] !== '' ? $member['bio'] : null;
            $linkedin = $member['linkedin_url'] !== '' ? $member['linkedin_url'] : null;

            if ($id > 0) {
                $oldPhoto = $member['photo'];
                if ($newPhoto) {
                    $photo = $newPhoto;
                } elseif (isset($_POST['remove_photo'])) {
                    $photo = null;
                } else {
                    $photo = $oldPhoto;
                }

                $stmt = $pdo->prepare(
                    'UPDATE team_members SET full_name=?, role_title=?, bio=?, photo=?, linkedin_url=?,
                     sort_order=?, is_active=? WHERE id=?'
                );
                $stmt->execute([
                    $member['full_name'], $member['role_title'], $bio, $photo, $linkedin,
                    $member['sort_order'], $member['is_active'], $id,
                ]);

                if ($oldPhoto && $photo !== $oldPhoto) {
                    delete_upload($oldPhoto);
                }
                flash_set('success', 'Team member updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO team_members (full_name, role_title, bio, photo, linkedin_url, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $member['full_name'], $member['role_title'], $bio, $newPhoto, $linkedin,
                    $member['sort_order'], $member['is_active'],
                ]);
                flash_set('success', 'Team member added.');
            }

            header('Location: team.php');
            exit;
        }
    }
}

$adminPageTitle = $id > 0 ? 'Edit Team Member' : 'Add Team Member';
$adminCurrent   = 'team';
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
          <label class="form-label" for="full_name">Full name</label>
          <input type="text" class="form-control" id="full_name" name="full_name" maxlength="120"
                 value="<?= e($member['full_name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="role_title">Role / position</label>
          <input type="text" class="form-control" id="role_title" name="role_title" maxlength="150"
                 value="<?= e($member['role_title']) ?>" required>
        </div>
      </div>

      <div class="mb-3">
       <label class="form-label" for="bio">Biography (optional, maximum 1500 characters)</label>
<textarea class="form-control" id="bio" name="bio" rows="7" maxlength="1500"><?= e($member['bio']) ?></textarea>
<div class="form-text">Press Enter for a new paragraph.</div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="linkedin_url">LinkedIn link (optional)</label>
        <input type="url" class="form-control" id="linkedin_url" name="linkedin_url" maxlength="255"
               placeholder="https://www.linkedin.com/in/..." value="<?= e($member['linkedin_url']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label" for="photo">Photo (optional, JPG/PNG/WEBP, maximum 2 MB)</label>
        <input type="file" class="form-control" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($member['photo'])): ?>
          <div class="mt-2">
            <img src="<?= BASE_URL ?>/<?= e($member['photo']) ?>" alt="Current photo" style="max-height:120px;border-radius:8px;">
            <div class="form-text">Current photo. Choose a new file only if you want to replace it.</div>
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
          <input type="number" class="form-control" id="sort_order" name="sort_order" value="<?= (int) $member['sort_order'] ?>">
          <div class="form-text">Smaller numbers appear first.</div>
        </div>
      </div>

      <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" <?= $member['is_active'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="is_active">Published (visible on the website)</label>
      </div>

      <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg"></i> Save</button>
      <a href="team.php" class="btn btn-outline-secondary">Cancel</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>