<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/media.php';

admin_require_auth();

function go_through_validate_url(string $url): ?string
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 1000) {
        return null;
    }
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }

    return $url;
}

$action = (string) ($_GET['action'] ?? 'list');
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $postAction = (string) ($_POST['action'] ?? '');
    $postId = (int) ($_POST['id'] ?? $id);

    if ($postAction === 'delete' && $postId > 0) {
        $stmt = $pdo->prepare('SELECT title FROM go_through_projects WHERE id = ? LIMIT 1');
        $stmt->execute([$postId]);
        $rowTitle = (string) ($stmt->fetchColumn() ?: 'Go Through project');
        $pdo->prepare('DELETE FROM go_through_projects WHERE id = ?')->execute([$postId]);
        admin_log_activity($pdo, 'delete', 'go_through_project', $postId, 'Deleted Go Through: ' . $rowTitle);
        admin_flash_set('success', 'Go Through project deleted.');
        redirect('go-through.php');
    }

    if ($postAction === 'save') {
        $editId = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $tourUrlRaw = trim((string) ($_POST['tour_url'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $errors = [];
        if ($title === '') {
            $errors[] = 'Project title is required.';
        }
        $tourUrl = go_through_validate_url($tourUrlRaw);
        if ($tourUrl === null) {
            $errors[] = 'A valid HTTP or HTTPS 360° Tour URL is required.';
        }

        $existingCover = null;
        if ($editId > 0) {
            $stmt = $pdo->prepare('SELECT cover_image FROM go_through_projects WHERE id = ? LIMIT 1');
            $stmt->execute([$editId]);
            $existingCover = $stmt->fetchColumn();
            if ($existingCover === false) {
                admin_flash_set('error', 'Go Through project not found.');
                redirect('go-through.php');
            }
            $existingCover = $existingCover !== null ? (string) $existingCover : null;
        }

        $coverPath = $existingCover;
        if (!empty($_FILES['cover_image']['name'])) {
            $up = Upload::image($appConfig, 'general', $_FILES['cover_image']);
            if ($up['ok']) {
                $coverPath = $up['path'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $abs = SPANGLE_ROOT . '/' . $coverPath;
                $mime = is_file($abs) ? ($finfo->file($abs) ?: null) : null;
                $size = is_file($abs) ? (filesize($abs) ?: null) : null;
                media_register($pdo, $coverPath, basename($coverPath), $mime, $size);
            } else {
                $errors[] = $up['error'] ?? 'Could not upload cover image.';
            }
        }

        if ($errors !== []) {
            admin_flash_set('error', implode(' ', $errors));
            $action = $editId > 0 ? 'edit' : 'new';
            $id = $editId;
        } else {
            $slug = admin_unique_slug($pdo, $rawSlug !== '' ? $rawSlug : $title, 'go_through_projects', $editId);

            if ($editId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE go_through_projects
                     SET title = ?, slug = ?, category = ?, location = ?, description = ?, cover_image = ?, tour_url = ?, sort_order = ?, is_active = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $title,
                    $slug,
                    $category !== '' ? $category : null,
                    $location !== '' ? $location : null,
                    $description !== '' ? $description : null,
                    $coverPath,
                    $tourUrl,
                    $sortOrder,
                    $isActive,
                    $editId,
                ]);
                admin_log_activity($pdo, 'update', 'go_through_project', $editId, 'Updated Go Through: ' . $title);
                admin_flash_set('success', 'Go Through project updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO go_through_projects (title, slug, category, location, description, cover_image, tour_url, sort_order, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $title,
                    $slug,
                    $category !== '' ? $category : null,
                    $location !== '' ? $location : null,
                    $description !== '' ? $description : null,
                    $coverPath,
                    $tourUrl,
                    $sortOrder,
                    $isActive,
                ]);
                $newId = (int) $pdo->lastInsertId();
                admin_log_activity($pdo, 'create', 'go_through_project', $newId, 'Created Go Through: ' . $title);
                admin_flash_set('success', 'Go Through project created.');
            }
            redirect('go-through.php');
        }
    }
}

$pageTitle = 'Go Through (360° Tours)';
$pageDescription = 'Manage external 360° virtual tours shown on the public Go Through page.';
$activeNav = 'go-through';
require __DIR__ . '/includes/layout.php';

if ($action === 'new' || ($action === 'edit' && $id > 0)):
    $item = [
        'id' => 0,
        'title' => '',
        'slug' => '',
        'category' => 'Residential',
        'location' => '',
        'description' => '',
        'cover_image' => '',
        'tour_url' => '',
        'sort_order' => 0,
        'is_active' => 1,
    ];
    if ($action === 'edit') {
        $stmt = $pdo->prepare('SELECT * FROM go_through_projects WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $found = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$found) {
            echo '<div class="adm-alert adm-alert-error">Go Through project not found.</div>';
            require __DIR__ . '/includes/layout-end.php';
            exit;
        }
        $item = $found;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
        $item['title'] = trim((string) ($_POST['title'] ?? $item['title']));
        $item['slug'] = trim((string) ($_POST['slug'] ?? $item['slug']));
        $item['category'] = trim((string) ($_POST['category'] ?? $item['category']));
        $item['location'] = trim((string) ($_POST['location'] ?? $item['location']));
        $item['description'] = trim((string) ($_POST['description'] ?? $item['description']));
        $item['tour_url'] = trim((string) ($_POST['tour_url'] ?? $item['tour_url']));
        $item['sort_order'] = (int) ($_POST['sort_order'] ?? $item['sort_order']);
        $item['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    }
    ?>
  <div class="adm-toolbar">
    <a href="go-through.php" class="adm-btn adm-btn-ghost"><i class="fa-solid fa-arrow-left"></i> Back to Go Through</a>
    <?php if (!empty($item['tour_url'])): ?>
      <a href="<?= e((string) $item['tour_url']) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn-ghost">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview 360° Tour
      </a>
    <?php endif; ?>
  </div>

  <div class="adm-card adm-glass">
    <h2><?= $action === 'edit' ? 'Edit Go Through Project' : 'Add Go Through Project' ?></h2>
    <form method="post" enctype="multipart/form-data" class="adm-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save" />
      <input type="hidden" name="id" value="<?= (int) $item['id'] ?>" />

      <div class="adm-grid-2">
        <div class="adm-field">
          <label for="gt-title">Project title <span aria-hidden="true">*</span></label>
          <input type="text" id="gt-title" name="title" required maxlength="200" value="<?= e((string) $item['title']) ?>" />
        </div>
        <div class="adm-field">
          <label for="gt-slug">Slug <?= admin_tooltip('Auto-generated from title if left blank. Must be unique.') ?></label>
          <input type="text" id="gt-slug" name="slug" maxlength="180" value="<?= e((string) $item['slug']) ?>" placeholder="auto-generated-from-title" />
        </div>
      </div>

      <div class="adm-grid-2">
        <div class="adm-field">
          <label for="gt-category">Category</label>
          <input type="text" id="gt-category" name="category" list="gt-category-list" maxlength="100" value="<?= e((string) ($item['category'] ?? '')) ?>" placeholder="e.g. Residential" />
          <datalist id="gt-category-list">
            <option value="Residential" />
            <option value="Commercial" />
            <option value="Hospitality" />
            <option value="Retail" />
            <option value="Office" />
            <option value="Interior" />
          </datalist>
        </div>
        <div class="adm-field">
          <label for="gt-location">Location</label>
          <input type="text" id="gt-location" name="location" maxlength="200" value="<?= e((string) ($item['location'] ?? '')) ?>" placeholder="e.g. Ahmedabad, Gujarat" />
        </div>
      </div>

      <div class="adm-field">
        <label for="gt-tour-url">External 360° Tour URL <span aria-hidden="true">*</span> <?= admin_tooltip('Only http:// or https:// URLs are permitted.') ?></label>
        <input type="url" id="gt-tour-url" name="tour_url" required maxlength="1000" value="<?= e((string) $item['tour_url']) ?>" placeholder="https://..." />
      </div>

      <div class="adm-field">
        <label for="gt-description">Short description</label>
        <textarea id="gt-description" name="description" rows="3" placeholder="Brief description of the 360° virtual experience..."><?= e((string) ($item['description'] ?? '')) ?></textarea>
      </div>

      <div class="adm-grid-2">
        <div class="adm-field">
          <label for="gt-cover">Cover image</label>
          <input type="file" id="gt-cover" name="cover_image" accept="image/jpeg,image/png,image/webp,image/gif" />
          <?php if (!empty($item['cover_image'])): ?>
            <div style="margin-top:0.6rem;">
              <img src="../<?= e((string) $item['cover_image']) ?>" alt="" style="max-width:220px;max-height:140px;border-radius:8px;object-fit:cover;" />
              <p class="adm-hint">Current image is preserved if no replacement is uploaded.</p>
            </div>
          <?php else: ?>
            <p class="adm-hint">JPG, PNG, WEBP or GIF. Leave empty if not yet available.</p>
          <?php endif; ?>
        </div>

        <div class="adm-field">
          <label for="gt-sort">Display order</label>
          <input type="number" id="gt-sort" name="sort_order" value="<?= (int) $item['sort_order'] ?>" />
          <label class="adm-check" style="margin-top:1rem;">
            <input type="checkbox" name="is_active" value="1" <?= !empty($item['is_active']) ? 'checked' : '' ?> />
            <span>Published (visible on public Go Through page)</span>
          </label>
        </div>
      </div>

      <div class="adm-form-actions">
        <button type="submit" class="adm-btn adm-btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Go Through Project</button>
        <a href="go-through.php" class="adm-btn adm-btn-ghost">Cancel</a>
      </div>
    </form>
  </div>

  <script>
    (function () {
      var titleInput = document.getElementById('gt-title');
      var slugInput = document.getElementById('gt-slug');
      if (!titleInput || !slugInput) return;
      var slugTouched = slugInput.value.trim() !== '';
      slugInput.addEventListener('input', function () {
        slugTouched = slugInput.value.trim() !== '';
      });
      titleInput.addEventListener('input', function () {
        if (slugTouched) return;
        slugInput.value = titleInput.value
          .toLowerCase()
          .trim()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-+|-+$/g, '');
      });
    })();
  </script>
<?php else:
    $rows = $pdo->query('SELECT * FROM go_through_projects ORDER BY sort_order ASC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
    ?>
  <div class="adm-toolbar">
    <a href="go-through.php?action=new" class="adm-btn adm-btn-primary"><i class="fa-solid fa-plus"></i> Add Go Through Project</a>
    <a href="../go-through.php" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn-ghost"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Public Page</a>
  </div>

  <div class="adm-card adm-glass">
    <?php if ($rows === []): ?>
      <p class="adm-hint">No Go Through projects yet. Click <strong>Add Go Through Project</strong> to create your first 360° virtual tour.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Cover</th>
              <th>Title</th>
              <th>Category</th>
              <th>Location</th>
              <th>Status</th>
              <th>Order</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <tr>
                <td>
                  <?php if (!empty($row['cover_image'])): ?>
                    <img src="../<?= e((string) $row['cover_image']) ?>" alt="" style="width:64px;height:44px;object-fit:cover;border-radius:6px;" />
                  <?php else: ?>
                    <span class="adm-hint">No image</span>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= e((string) $row['title']) ?></strong>
                  <div class="adm-hint" style="font-size:0.8rem;"><?= e((string) $row['slug']) ?></div>
                </td>
                <td><?= e((string) ($row['category'] ?: '—')) ?></td>
                <td><?= e((string) ($row['location'] ?: '—')) ?></td>
                <td>
                  <?php if (!empty($row['is_active'])): ?>
                    <span class="adm-badge adm-badge--contacted">Published</span>
                  <?php else: ?>
                    <span class="adm-badge">Draft</span>
                  <?php endif; ?>
                </td>
                <td><?= (int) $row['sort_order'] ?></td>
                <td>
                  <div class="adm-actions" style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                    <a href="<?= e((string) $row['tour_url']) ?>" target="_blank" rel="noopener noreferrer" class="adm-btn adm-btn-ghost adm-btn-sm" title="Preview 360° Tour">
                      <i class="fa-solid fa-vr-cardboard"></i> Preview
                    </a>
                    <a href="go-through.php?action=edit&id=<?= (int) $row['id'] ?>" class="adm-btn adm-btn-ghost adm-btn-sm">
                      <i class="fa-solid fa-pen"></i> Edit
                    </a>
                    <form method="post" onsubmit="return confirm('Delete this Go Through project?');" style="display:inline;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete" />
                      <input type="hidden" name="id" value="<?= (int) $row['id'] ?>" />
                      <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">
                        <i class="fa-solid fa-trash"></i> Delete
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout-end.php'; ?>
