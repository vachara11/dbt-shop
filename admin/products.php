<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$adminTitle = 'จัดการสินค้า';
$adminPage  = 'products';

$pdo     = db();
$q       = trim((string) ($_GET['q'] ?? ''));
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

/* ---------- ลบสินค้า ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $st = $pdo->prepare('SELECT image FROM products WHERE id = :id');
        $st->execute([':id' => $id]);
        $img = $st->fetchColumn();

        $pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $id]);
        if ($img) {
            delete_product_image((string) $img);
        }
        flash('success', 'ลบสินค้าเรียบร้อยแล้ว');
    }
    redirect(APP_URL . '/admin/products.php' . ($q !== '' ? '?q=' . urlencode($q) : ''));
}

/* ---------- รายการสินค้า ---------- */
$where  = 'WHERE 1=1';
$params = [];
if ($q !== '') {
    $where .= ' AND (p.name LIKE :q OR c.name LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

$st = $pdo->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id {$where}");
$st->execute($params);
$total      = (int) $st->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$sql = "SELECT p.*, c.name AS category_name
        FROM products p LEFT JOIN categories c ON c.id = p.category_id
        {$where} ORDER BY p.created_at DESC, p.id DESC
        LIMIT :lim OFFSET :off";
$st = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $st->bindValue($k, $v, PDO::PARAM_STR);
}
$st->bindValue(':lim', $perPage, PDO::PARAM_INT);
$st->bindValue(':off', $offset, PDO::PARAM_INT);
$st->execute();
$products = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <h1 class="h3 fw-bold mb-0">จัดการสินค้า</h1>
  <a class="btn btn-navy" href="<?= e(APP_URL) ?>/admin/product-form.php">+ เพิ่มสินค้าใหม่</a>
</div>

<form method="get" action="<?= e(APP_URL) ?>/admin/products.php" class="row g-2 mb-3" style="max-width:520px;">
  <div class="col">
    <label for="q" class="visually-hidden">ค้นหาสินค้า</label>
    <input type="search" class="form-control" id="q" name="q" placeholder="ค้นหาชื่อสินค้า / หมวดหมู่"
           value="<?= e($q) ?>">
  </div>
  <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">ค้นหา</button></div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th scope="col" style="width:70px">รูป</th>
          <th scope="col">ชื่อสินค้า</th>
          <th scope="col">หมวดหมู่</th>
          <th scope="col" class="text-end">ราคา</th>
          <th scope="col" class="text-end">คลิก</th>
          <th scope="col" class="text-center">สถานะ</th>
          <th scope="col" class="text-end">จัดการ</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$products): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">ไม่พบสินค้า</td></tr>
      <?php else: foreach ($products as $p): ?>
        <tr>
          <td>
            <img src="<?= e(product_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>"
                 width="56" height="56" class="rounded object-fit-cover" loading="lazy">
          </td>
          <td class="fw-semibold"><?= e($p['name']) ?></td>
          <td class="text-muted small"><?= e($p['category_name'] ?? 'ไม่ระบุ') ?></td>
          <td class="text-end"><?= e(format_price($p['price'])) ?></td>
          <td class="text-end"><?= number_format((int) $p['click_count']) ?></td>
          <td class="text-center">
            <?php if ((int) $p['is_active'] === 1): ?>
              <span class="badge bg-success">เผยแพร่</span>
            <?php else: ?>
              <span class="badge bg-secondary">ซ่อน</span>
            <?php endif; ?>
          </td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-primary"
               href="<?= e(APP_URL) ?>/admin/product-form.php?id=<?= (int) $p['id'] ?>">แก้ไข</a>
            <form method="post" action="<?= e(APP_URL) ?>/admin/products.php" class="d-inline"
                  onsubmit="return confirm('ยืนยันการลบสินค้านี้?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger">ลบ</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPages > 1): ?>
  <nav class="mt-3" aria-label="แบ่งหน้า">
    <ul class="pagination justify-content-center flex-wrap">
      <?php for ($i = 1; $i <= $totalPages; $i++):
          $qs = http_build_query(array_filter(['q' => $q, 'page' => $i])); ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="<?= e(APP_URL) ?>/admin/products.php?<?= e($qs) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>