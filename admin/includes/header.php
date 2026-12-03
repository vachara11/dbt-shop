<?php
if (!function_exists('e')) {
    // 🔴 แก้ไขจุดนี้: เปลี่ยนวิธีหา Path ให้兼容 กับ PHP 7.2 บน Windows
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}
require_admin();
$adminPage = $adminPage ?? '';
$admin     = current_admin();
$unreadCount = (int) db()->query('SELECT COUNT(*) FROM contacts WHERE is_read = 0')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($adminTitle ?? 'Dashboard') ?> | DBT Shop Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(APP_URL) ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<nav class="navbar navbar-expand-lg navbar-dark admin-navbar sticky-top">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= e(APP_URL) ?>/admin/index.php">DBT Admin</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav"
            aria-label="เปิด/ปิดเมนู"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="adminNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link <?= $adminPage === 'dashboard' ? 'active' : '' ?>"
             href="<?= e(APP_URL) ?>/admin/index.php">แดชบอร์ด</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminPage === 'categories' ? 'active' : '' ?>"
             href="<?= e(APP_URL) ?>/admin/categories.php">หมวดหมู่</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminPage === 'products' ? 'active' : '' ?>"
             href="<?= e(APP_URL) ?>/admin/products.php">สินค้า</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminPage === 'contacts' ? 'active' : '' ?>"
             href="<?= e(APP_URL) ?>/admin/contacts.php">
            ข้อความติดต่อ
            <?php if ($unreadCount > 0): ?>
              <span class="badge bg-danger rounded-pill"><?= $unreadCount ?></span>
            <?php endif; ?>
          </a>
        </li>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <span class="text-white-50 small"><?= e($admin['username']) ?></span>
        <a class="btn btn-outline-light btn-sm" href="<?= e(APP_URL) ?>/index.php" target="_blank" rel="noopener">ดูหน้าร้าน</a>
        <a class="btn btn-light btn-sm" href="<?= e(APP_URL) ?>/admin/logout.php">ออกจากระบบ</a>
      </div>
    </div>
  </div>
</nav>

<main class="container-fluid py-4 px-3 px-md-4">
<?php foreach (get_flashes() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
    <?= e($f['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="ปิด"></button>
  </div>
<?php endforeach; ?>