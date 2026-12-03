<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$adminTitle = 'แดชบอร์ด';
$adminPage  = 'dashboard';

$pdo = db();

$totalViews     = (int) $pdo->query('SELECT COALESCE(SUM(page_views),0) FROM site_stats')->fetchColumn();
$totalClicks    = (int) $pdo->query('SELECT COALESCE(SUM(product_clicks),0) FROM site_stats')->fetchColumn();
$productCount   = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$categoryCount  = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$contactCount   = (int) $pdo->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
$unreadCount    = (int) $pdo->query('SELECT COUNT(*) FROM contacts WHERE is_read = 0')->fetchColumn();
$todayViews     = (int) $pdo->query('SELECT COALESCE(page_views,0) FROM site_stats WHERE stat_date = CURDATE()')->fetchColumn();
$todayClicks    = (int) $pdo->query('SELECT COALESCE(product_clicks,0) FROM site_stats WHERE stat_date = CURDATE()')->fetchColumn();

$ctr = $totalViews > 0 ? round(($totalClicks / $totalViews) * 100, 2) : 0.0;

$topProducts = $pdo->query(
    'SELECT id, name, click_count, view_count
     FROM products ORDER BY click_count DESC, view_count DESC LIMIT 10'
)->fetchAll();

$daily = $pdo->query(
    'SELECT stat_date, page_views, product_clicks
     FROM site_stats ORDER BY stat_date DESC LIMIT 14'
)->fetchAll();
$daily = array_reverse($daily);

$maxViews = 1;
foreach ($daily as $d) {
    $maxViews = max($maxViews, (int) $d['page_views']);
}

require __DIR__ . '/includes/header.php';
?>

<h1 class="h3 fw-bold mb-4">ภาพรวมร้านค้า</h1>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card admin-stat h-100">
      <div class="card-body">
        <p class="admin-stat-label mb-1">ผู้เข้าชมทั้งหมด</p>
        <p class="admin-stat-value mb-0"><?= number_format($totalViews) ?></p>
        <p class="admin-stat-sub mb-0">วันนี้ <?= number_format($todayViews) ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card admin-stat h-100">
      <div class="card-body">
        <p class="admin-stat-label mb-1">คลิกไป Shopee</p>
        <p class="admin-stat-value mb-0"><?= number_format($totalClicks) ?></p>
        <p class="admin-stat-sub mb-0">วันนี้ <?= number_format($todayClicks) ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card admin-stat h-100">
      <div class="card-body">
        <p class="admin-stat-label mb-1">อัตราคลิก (CTR)</p>
        <p class="admin-stat-value mb-0"><?= e(number_format($ctr, 2)) ?>%</p>
        <p class="admin-stat-sub mb-0">คลิก ÷ ผู้เข้าชม</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card admin-stat h-100">
      <div class="card-body">
        <p class="admin-stat-label mb-1">ข้อความใหม่</p>
        <p class="admin-stat-value mb-0"><?= number_format($unreadCount) ?></p>
        <p class="admin-stat-sub mb-0">ทั้งหมด <?= number_format($contactCount) ?> ข้อความ</p>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <p class="text-muted small mb-1">สินค้าทั้งหมด</p>
      <p class="h4 fw-bold mb-0"><?= number_format($productCount) ?> รายการ</p>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body">
      <p class="text-muted small mb-1">หมวดหมู่</p>
      <p class="h4 fw-bold mb-0"><?= number_format($categoryCount) ?> หมวด</p>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card h-100"><div class="card-body d-flex flex-column justify-content-center">
      <form method="post" action="<?= e(APP_URL) ?>/admin/reset-stats.php"
            onsubmit="return confirm('ยืนยันการรีเซ็ตสถิติทั้งหมด? การกระทำนี้ไม่สามารถย้อนกลับได้');">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-danger w-100">รีเซ็ตสถิติทั้งหมด</button>
      </form>
    </div></div>
  </div>
</div>

<!-- ============ กราฟ 14 วัน ============ -->
<div class="card mb-4">
  <div class="card-header bg-white fw-semibold">ผู้เข้าชม 14 วันล่าสุด</div>
  <div class="card-body">
    <?php if (!$daily): ?>
      <p class="text-muted mb-0">ยังไม่มีข้อมูลสถิติ</p>
    <?php else: ?>
      <div class="admin-chart">
        <?php foreach ($daily as $d):
            $h = max(4, (int) round(((int) $d['page_views'] / $maxViews) * 100)); ?>
          <div class="admin-chart-col" title="<?= e($d['stat_date']) ?>: <?= (int) $d['page_views'] ?> views">
            <div class="admin-chart-bar" style="height: <?= $h ?>%"></div>
            <span class="admin-chart-label"><?= e(date('d/m', strtotime($d['stat_date']))) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- ============ Top Products ============ -->
<div class="card">
  <div class="card-header bg-white fw-semibold">อันดับสินค้าที่ถูกคลิกมากที่สุด (Top 10)</div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th scope="col" style="width:60px">อันดับ</th>
          <th scope="col">สินค้า</th>
          <th scope="col" class="text-end">เข้าชม</th>
          <th scope="col" class="text-end">คลิก</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$topProducts): ?>
        <tr><td colspan="4" class="text-center text-muted py-4">ยังไม่มีสินค้า</td></tr>
      <?php else: foreach ($topProducts as $i => $p): ?>
        <tr>
          <td><span class="badge bg-secondary">#<?= $i + 1 ?></span></td>
          <td><?= e($p['name']) ?></td>
          <td class="text-end"><?= number_format((int) $p['view_count']) ?></td>
          <td class="text-end fw-semibold"><?= number_format((int) $p['click_count']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>