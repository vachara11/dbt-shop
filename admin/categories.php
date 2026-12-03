<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$adminTitle = 'จัดการหมวดหมู่';
$adminPage  = 'categories';

$pdo    = db();
$errors = [];
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;

/* ---------- POST: Add / Update / Delete ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM categories WHERE id = :id')->execute([':id' => $id]);
            flash('success', 'ลบหมวดหมู่เรียบร้อยแล้ว (สินค้าในหมวดจะถูกตั้งเป็น "ไม่ระบุหมวด")');
        }
        redirect(APP_URL . '/admin/categories.php');
    }

    if ($action === 'save') {
        $id   = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'กรุณากรอกชื่อหมวดหมู่ (1–100 ตัวอักษร)';
        }

        if (!$errors) {
            $slug = unique_slug('categories', slugify($name), $id > 0 ? $id : null);
            if ($id > 0) {
                $pdo->prepare('UPDATE categories SET name = :n, slug = :s WHERE id = :id')
                    ->execute([':n' => $name, ':s' => $slug, ':id' => $id]);
                flash('success', 'แก้ไขหมวดหมู่เรียบร้อยแล้ว');
            } else {
                $pdo->prepare('INSERT INTO categories (name, slug) VALUES (:n, :s)')
                    ->execute([':n' => $name, ':s' => $slug]);
                flash('success', 'เพิ่มหมวดหมู่เรียบร้อยแล้ว');
            }
            redirect(APP_URL . '/admin/categories.php');
        }
        $editId = $id;
    }
}

/* ---------- โหลดข้อมูลสำหรับแก้ไข ---------- */
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $st->execute([':id' => $editId]);
    $editing = $st->fetch() ?: null;
}

$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c ORDER BY c.name ASC'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1 class="h3 fw-bold mb-4">จัดการหมวดหมู่สินค้า</h1>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header bg-white fw-semibold">
        <?= $editing ? 'แก้ไขหมวดหมู่' : 'เพิ่มหมวดหมู่ใหม่' ?>
      </div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2 small">
            <?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= e(APP_URL) ?>/admin/categories.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

          <div class="mb-3">
            <label for="name" class="form-label">ชื่อหมวดหมู่ <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" maxlength="100" required
                   value="<?= e($editing['name'] ?? '') ?>">
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-navy"><?= $editing ? 'บันทึกการแก้ไข' : 'เพิ่มหมวดหมู่' ?></button>
            <?php if ($editing): ?>
              <a href="<?= e(APP_URL) ?>/admin/categories.php" class="btn btn-outline-secondary">ยกเลิก</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header bg-white fw-semibold">หมวดหมู่ทั้งหมด (<?= count($categories) ?>)</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th scope="col">ชื่อหมวดหมู่</th>
              <th scope="col">Slug</th>
              <th scope="col" class="text-center">สินค้า</th>
              <th scope="col" class="text-end">จัดการ</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$categories): ?>
            <tr><td colspan="4" class="text-center text-muted py-4">ยังไม่มีหมวดหมู่</td></tr>
          <?php else: foreach ($categories as $c): ?>
            <tr>
              <td class="fw-semibold"><?= e($c['name']) ?></td>
              <td class="text-muted small"><?= e($c['slug']) ?></td>
              <td class="text-center"><?= (int) $c['product_count'] ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary"
                   href="<?= e(APP_URL) ?>/admin/categories.php?edit=<?= (int) $c['id'] ?>">แก้ไข</a>
                <form method="post" action="<?= e(APP_URL) ?>/admin/categories.php" class="d-inline"
                      onsubmit="return confirm('ยืนยันการลบหมวดหมู่นี้?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">ลบ</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>