<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

$categories = $pdo->query('SELECT id, name FROM blog_categories ORDER BY name ASC')->fetchAll();
$validCats  = array_map('intval', array_column($categories, 'id'));

$post = [
    'title' => '', 'category_id' => null, 'excerpt' => '', 'content' => '',
    'featured_image' => null, 'author_name' => $_SESSION['admin_name'] ?? '',
    'status' => 'draft', 'published_at' => null, 'is_featured' => 0,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM blog_posts WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash_set('danger', 'Post not found.');
        header('Location: blog.php');
        exit;
    }
    $post = $found;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';
    } else {
        $catId = (int) ($_POST['category_id'] ?? 0);

        $post['title']       = trim($_POST['title'] ?? '');
        $post['category_id'] = in_array($catId, $validCats, true) ? $catId : null;
        $post['excerpt']     = trim($_POST['excerpt'] ?? '');
        $post['content']     = sanitize_html($_POST['content'] ?? '');
        $post['author_name'] = trim($_POST['author_name'] ?? '');
        $post['status']      = $_POST['status'] ?? '';
        $post['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;

        $publishInput = trim($_POST['published_at'] ?? '');
        $publishedAt  = null;

        if ($post['title'] === '' || mb_strlen($post['title']) > 180) {
            $errors[] = 'Title is required (maximum 180 characters).';
        }
        if ($post['excerpt'] === '' || mb_strlen($post['excerpt']) > 300) {
            $errors[] = 'Excerpt is required (maximum 300 characters).';
        }
        if (trim(strip_tags($post['content'])) === '') {
            $errors[] = 'Content is required.';
        }
        if (mb_strlen($post['author_name']) > 100) {
            $errors[] = 'Author name must be 100 characters or fewer.';
        }
        if (!in_array($post['status'], ['draft', 'published'], true)) {
            $errors[] = 'Please choose a valid status.';
        }

        if ($publishInput !== '') {
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $publishInput);
            if ($dt) {
                $publishedAt = $dt->format('Y-m-d H:i:s');
            } else {
                $errors[] = 'Publish date is not valid.';
            }
        }
        if ($post['status'] === 'published' && $publishedAt === null) {
            $publishedAt = date('Y-m-d H:i:s'); // publish now
        }
        $post['published_at'] = $publishedAt;

        $newImage = null;
        if (!$errors) {
            [$newImage, $uploadError] = upload_image($_FILES['featured_image'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'blog');
            if ($uploadError) {
                $errors[] = $uploadError;
            }
        }

        if (!$errors) {
            $slug   = unique_slug($pdo, 'blog_posts', slugify($post['title']), $id);
            $author = $post['author_name'] !== '' ? $post['author_name'] : null;

            if ($id > 0) {
                $oldImage = $post['featured_image'];
                if ($newImage) {
                    $image = $newImage;
                } elseif (isset($_POST['remove_image'])) {
                    $image = null;
                } else {
                    $image = $oldImage;
                }

                $stmt = $pdo->prepare(
                    'UPDATE blog_posts SET category_id=?, title=?, slug=?, excerpt=?, content=?, featured_image=?,
                     author_name=?, status=?, published_at=?, is_featured=? WHERE id=?'
                );
                $stmt->execute([
                    $post['category_id'], $post['title'], $slug, $post['excerpt'], $post['content'], $image,
                    $author, $post['status'], $post['published_at'], $post['is_featured'], $id,
                ]);

                if ($oldImage && $image !== $oldImage) {
                    delete_upload($oldImage);
                }
                flash_set('success', 'Post updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO blog_posts (category_id, title, slug, excerpt, content, featured_image,
                     author_name, status, published_at, is_featured)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $post['category_id'], $post['title'], $slug, $post['excerpt'], $post['content'], $newImage,
                    $author, $post['status'], $post['published_at'], $post['is_featured'],
                ]);
                flash_set('success', 'Post saved.');
            }

            header('Location: blog.php');
            exit;
        }
    }
}

$publishValue = $post['published_at'] ? date('Y-m-d\TH:i', strtotime($post['published_at'])) : '';

$adminPageTitle = $id > 0 ? 'Edit Post' : 'New Post';
$adminCurrent   = 'blog';
require __DIR__ . '/includes/admin-header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" id="postForm">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="content" id="content" value="<?= e($post['content']) ?>">

  <div class="row g-4">

    <!-- Main column -->
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

          <div class="mb-3">
            <label class="form-label" for="title">Title</label>
            <input type="text" class="form-control form-control-lg" id="title" name="title" maxlength="180"
                   value="<?= e($post['title']) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label" for="excerpt">Excerpt (short summary shown on the blog list and in Google)</label>
            <textarea class="form-control" id="excerpt" name="excerpt" rows="3" maxlength="300" required><?= e($post['excerpt']) ?></textarea>
          </div>

          <div class="mb-2">
            <label class="form-label">Content</label>
            <div id="editor" style="min-height:300px;background:#fff;font-size:1rem;"></div>
          </div>

        </div>
      </div>
    </div>

    <!-- Side column -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
          <h6 class="mb-3">Publishing</h6>

          <div class="mb-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="draft"     <?= $post['status'] === 'draft'     ? 'selected' : '' ?>>Draft (not visible)</option>
              <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>Published</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="published_at">Publish date and time</label>
            <input type="datetime-local" class="form-control" id="published_at" name="published_at" value="<?= e($publishValue) ?>">
            <div class="form-text">Leave empty to publish now. A future date schedules the post.</div>
          </div>

          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" <?= $post['is_featured'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_featured">Featured post</label>
          </div>

          <button type="submit" class="btn btn-brand w-100 mb-2"><i class="bi bi-check-lg"></i> Save</button>
          <a href="blog.php" class="btn btn-outline-secondary w-100">Cancel</a>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h6 class="mb-3">Details</h6>

          <div class="mb-3">
            <label class="form-label" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id">
              <option value="0">Uncategorized</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) $post['category_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                  <?= e($c['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="author_name">Author name</label>
            <input type="text" class="form-control" id="author_name" name="author_name" maxlength="100"
                   value="<?= e($post['author_name']) ?>">
          </div>

          <div class="mb-0">
            <label class="form-label" for="featured_image">Featured image (JPG/PNG/WEBP, maximum 2 MB)</label>
            <input type="file" class="form-control" id="featured_image" name="featured_image" accept=".jpg,.jpeg,.png,.webp">
            <?php if (!empty($post['featured_image'])): ?>
              <div class="mt-2">
                <img src="<?= BASE_URL ?>/<?= e($post['featured_image']) ?>" alt="Current image" class="img-fluid rounded">
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                  <label class="form-check-label" for="remove_image">Remove current image</label>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

  </div>
</form>

<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
  var quill = new Quill('#editor', {
    theme: 'snow',
    placeholder: 'Write your article here...',
    modules: {
      toolbar: [
        [{ header: [2, 3, false] }],
        ['bold', 'italic', 'underline'],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['blockquote', 'link'],
        ['clean']
      ]
    }
  });

  var hidden = document.getElementById('content');
  if (hidden.value) {
    quill.clipboard.dangerouslyPasteHTML(hidden.value);
  }

  document.getElementById('postForm').addEventListener('submit', function () {
    hidden.value = quill.getSemanticHTML().replace(/&nbsp;/g, ' ');
  });
</script>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>