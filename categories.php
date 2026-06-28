<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pdo = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name === '') {
            $error = 'Category name is required.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                $stmt->execute([$name, $desc]);
                flashMessage('success', 'Category added.');
                redirectTo('/admin/categories.php');
            } catch (Exception $e) {
                $error = 'A category with this name may already exist.';
            }
        }
    } elseif ($action === 'delete') {
        $cid = (int)($_POST['category_id'] ?? 0);
        if ($cid > 0) {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
            $stmt->execute([$cid]);
            flashMessage('success', 'Category removed.');
            redirectTo('/admin/categories.php');
        }
    }
}

$pageTitle = 'Categories';
$activeNav = 'categories';
require_once __DIR__ . '/_layout_top.php';

$categories = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM seminars s WHERE s.category_id = c.category_id) AS seminar_count
    FROM categories c ORDER BY c.name ASC
")->fetchAll();
?>

<div class="panel" style="max-width:600px;margin-bottom:24px;">
  <div class="panel-head"><h3>Add Category</h3></div>
  <div class="panel-body">
    <?php if ($error): ?><div class="form-error"><?= sanitize($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= BASE_URL ?>/admin/categories.php" class="flex gap-12" style="align-items:flex-end;flex-wrap:wrap;">
      <input type="hidden" name="action" value="add">
      <div class="form-group" style="flex:1;min-width:160px;margin-bottom:0;">
        <label>Name</label>
        <input type="text" name="name" class="form-control" required>
      </div>
      <div class="form-group" style="flex:2;min-width:200px;margin-bottom:0;">
        <label>Description</label>
        <input type="text" name="description" class="form-control">
      </div>
      <button type="submit" class="btn btn-primary">Add</button>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-body no-pad">
    <div class="table-scroll">
      <table class="data-table">
        <thead><tr><th>Name</th><th>Description</th><th>Seminars</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td><?= sanitize($c['name']) ?></td>
              <td class="muted"><?= sanitize($c['description'] ?? '') ?></td>
              <td><?= $c['seminar_count'] ?></td>
              <td>
                <form method="POST" action="<?= BASE_URL ?>/admin/categories.php" onsubmit="return confirm('Delete this category?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="category_id" value="<?= $c['category_id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm" <?= $c['seminar_count'] > 0 ? 'disabled title="Cannot delete a category in use"' : '' ?>>Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
