<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

/* ---------- รับค่า Filter ---------- */
$q        = trim((string) ($_GET['q'] ?? ''));
$catSlug  = trim((string) ($_GET['category'] ?? ''));
$sortKey  = (string) ($_GET['sort'] ?? 'newest');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 12;

$categories = db()->query("SELECT id, name, slug FROM categories ORDER BY name ASC")->fetchAll();

/* ---------- สร้าง WHERE ---------- */
$where  = ['p.is_active = 1'];
$params = [];

if ($q !== '') {
    $where[]        = '(p.name LIKE :q OR p.description LIKE :q)';
    $params[':q']   = '%' . $q . '%';
}
if ($catSlug !== '') {
    $where[]        = 'c.slug = :cat';
    $params[':cat'] = $catSlug;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$orderMap = [
    'newest'     => 'p.created_at DESC, p.id DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'popular'    => 'p.click_count DESC, p.view_count DESC',
];
$orderBy = $orderMap[$sortKey] ?? $orderMap['newest'];

/* ---------- นับจำนวนทั้งหมด ---------- */
$countSql = "SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id {$whereSql}";
$st = db()->prepare($countSql);
$st->execute($params);
$total      = (int) $st->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

/* ---------- ดึงสินค้า ---------- */
$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        {$whereSql}
        ORDER BY {$orderBy}
        LIMIT :lim OFFSET :off";
$st = db()->prepare($sql);
foreach ($params as $k => $v) {
    $st->bindValue($k, $v, PDO::PARAM_STR);
}
$st->bindValue(':lim', $perPage, PDO::PARAM_INT);
$st->bindValue(':off', $offset, PDO::PARAM_INT);
$st->execute();
$products = $st->fetchAll();

/* ---------- ตั้งค่า SEO ---------- */
$catName = '';
if ($catSlug !== '') {
    foreach ($categories as $c) {
        if ($c['slug'] === $catSlug) { $catName = $c['name']; break; }
    }
}
$pageTitle = $catName !== ''
    ? "{$catName} | " . APP_NAME
    : APP_NAME . ' | ของใช้ในบ้านคุณภาพ คัดสรรจาก Shopee';
$pageDescription = $catName !== ''
    ? "รวม{$catName}คุณภาพดี ราคาคุ้มค่า คัดสรรจาก Shopee ที่ " . APP_NAME
    : 'DBT Shop รวมของใช้ในบ้าน ของใช้ในครัว อุปกรณ์ทำความสะอาด คุณภาพดี ราคาคุ้มค่า สั่งซื้อผ่าน Shopee ได้ทันที';

// 🔴 แก้ไขจุดนี้: เปลี่ยนจาก fn() เป็น function() ปกติ เพื่อให้ PHP 7.2 ทำงานได้
$queryBase = array_filter([
    'q'        => $q,
    'category' => $catSlug,
    'sort'     => $sortKey,
], static function($v) { return $v !== ''; });

require __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="dbt-hero py-5">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <h1 class="display-6 fw-bold mb-3">ของใช้ในบ้านคุณภาพ<br>คัดสรรเพื่อทุกพื้นที่ในบ้านคุณ</h1>
        <p class="lead mb-4 text-secondary-emphasis">
          รวมสินค้ายอดนิยมจาก Shopee — กล่องเก็บของ เครื่องครัว ของใช้ห้องน้ำ
          และอุปกรณ์ทำความสะอาด สั่งซื้อได้ทันที ปลอดภัยทุกออเดอร์
        </p>
        <form class="row g-2" method="get" action="<?= e(APP_URL) ?>/index.php" role="search">
          <div class="col-12 col-sm-8">
            <label for="heroSearch" class="visually-hidden">ค้นหาสินค้า</label>
            <input id="heroSearch" type="search" name="q" class="form-control form-control-lg"
                   placeholder="ค้นหาสินค้า เช่น กล่องเก็บของ, กระทะ..."
                   value="<?= e($q) ?>" maxlength="80">
          </div>
          <div class="col-12 col-sm-4">
            <button class="btn btn-navy btn-lg w-100" type="submit">ค้นหา</button>
          </div>
        </form>
      </div>
      <div class="col-lg-5 d-none d-lg-block text-center">
        <img src="<?= e(APP_URL) ?>/assets/img/placeholder.svg" width="320" height="320"
             class="img-fluid rounded-4 shadow-sm" alt="ภาพประกอบสินค้าของใช้ในบ้าน DBT Shop">
      </div>
    </div>
  </div>
</section>

<!-- ================= PRODUCTS ================= -->
<section id="products" class="py-5">
  <div class="container">

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <h2 class="h3 fw-bold mb-1">สินค้าทั้งหมด</h2>
        <p class="text-muted mb-0 small">
          พบทั้งหมด <?= number_format($total) ?> รายการ<?= $catName ? ' ในหมวด “' . e($catName) . '”' : '' ?>
        </p>
      </div>

      <form method="get" action="<?= e(APP_URL) ?>/index.php" class="d-flex gap-2">
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <label for="sortSelect" class="visually-hidden">เรียงลำดับ</label>
        <select id="sortSelect" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="newest"     <?= $sortKey === 'newest' ? 'selected' : '' ?>>ใหม่ล่าสุด</option>
          <option value="popular"    <?= $sortKey === 'popular' ? 'selected' : '' ?>>ยอดนิยม</option>
          <option value="price_asc"  <?= $sortKey === 'price_asc' ? 'selected' : '' ?>>ราคา: ต่ำ → สูง</option>
          <option value="price_desc" <?= $sortKey === 'price_desc' ? 'selected' : '' ?>>ราคา: สูง → ต่ำ</option>
        </select>
        <label for="catSelect" class="visually-hidden">หมวดหมู่</label>
        <select id="catSelect" name="category" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">ทุกหมวดหมู่</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= e($c['slug']) ?>" <?= $catSlug === $c['slug'] ? 'selected' : '' ?>>
              <?= e($c['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-sm btn-navy" type="submit">กรอง</button></noscript>
      </form>
    </div>

    <?php if (!$products): ?>
      <div class="alert alert-light border text-center py-5">
        <p class="mb-1 fw-semibold">ไม่พบสินค้าที่ตรงกับเงื่อนไข</p>
        <p class="mb-0 small text-muted">ลองเปลี่ยนคำค้นหาหรือเลือกหมวดหมู่อื่น</p>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($products as $p): ?>
          <div class="col-6 col-md-4 col-lg-3">
            <article class="card dbt-card h-100">
              <a href="<?= e($p['shopee_url']) ?>" target="_blank" rel="noopener nofollow sponsored"
                 data-track-click data-product-id="<?= (int) $p['id'] ?>"
                 aria-label="ดู <?= e($p['name']) ?> บน Shopee">
                <img src="<?= e(product_image_url($p['image'])) ?>"
                     class="card-img-top dbt-card-img"
                     alt="<?= e($p['name']) ?>" loading="lazy" width="400" height="400">
              </a>
              <div class="card-body d-flex flex-column">
                <?php if ($p['category_name']): ?>
                  <span class="badge dbt-badge mb-2 align-self-start"><?= e($p['category_name']) ?></span>
                <?php endif; ?>
                <h3 class="h6 card-title dbt-card-title"><?= e($p['name']) ?></h3>
                <p class="small text-muted mb-2 flex-grow-1"><?= e(truncate((string) $p['description'], 70)) ?></p>
                <p class="dbt-price mb-3"><?= e(format_price($p['price'])) ?></p>
                <a class="btn btn-shopee w-100 mt-auto"
                   href="<?= e($p['shopee_url']) ?>" target="_blank" rel="noopener nofollow sponsored"
                   data-track-click data-product-id="<?= (int) $p['id'] ?>">
                  สั่งซื้อผ่าน Shopee
                </a>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <nav class="mt-5" aria-label="แบ่งหน้า">
          <ul class="pagination justify-content-center flex-wrap">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e(paginate_url(max(1, $page - 1), $queryBase)) ?>">ก่อนหน้า</a>
            </li>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= e(paginate_url($i, $queryBase)) ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e(paginate_url(min($totalPages, $page + 1), $queryBase)) ?>">ถัดไป</a>
            </li>
          </ul>
        </nav>
      <?php endif; ?>
    <?php endif; ?>

  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>