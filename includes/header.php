<?php
if (!function_exists('e')) {
    require_once dirname(dirname(__DIR__)) . '/includes/functions.php';
}

$pageTitle       = $pageTitle       ?? APP_NAME . ' | ของใช้ในบ้านคุณภาพ คัดสรรจาก Shopee';
$pageDescription = $pageDescription ?? 'DBT Shop ร้านรวมของใช้ในบ้านคุณภาพ คัดสรรสินค้ายอดนิยมจาก Shopee ราคาคุ้มค่า สั่งซื้อง่าย ปลอดภัย';
$pageKeywords    = $pageKeywords    ?? 'ของใช้ในบ้าน, ของใช้ในครัว, อุปกรณ์ทำความสะอาด, Shopee, DBT Shop';
$ogImage         = $ogImage         ?? APP_URL . '/assets/img/placeholder.svg';
$canonical       = $canonical       ?? APP_URL . strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>

<meta name="description" content="<?= e($pageDescription) ?>">
<meta name="keywords"    content="<?= e($pageKeywords) ?>">
<meta name="robots"      content="index, follow">
<link rel="canonical"    href="<?= e($canonical) ?>">

<!-- Open Graph -->
<meta property="og:type"        content="website">
<meta property="og:site_name"   content="<?= e(APP_NAME) ?>">
<meta property="og:title"       content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:url"         content="<?= e($canonical) ?>">
<meta property="og:image"       content="<?= e($ogImage) ?>">
<meta property="og:locale"      content="th_TH">

<!-- Twitter Card -->
<meta name="twitter:card"        content="summary_large_image">
<meta name="twitter:title"       content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($pageDescription) ?>">
<meta name="twitter:image"       content="<?= e($ogImage) ?>">

<link rel="icon" href="<?= e(APP_URL) ?>/assets/img/placeholder.svg" type="image/svg+xml">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(APP_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body data-track-url="<?= e(APP_URL) ?>/track.php">

<header>
  <nav class="navbar navbar-expand-lg navbar-dark dbt-navbar sticky-top" aria-label="เมนูหลัก">
    <div class="container">
      <a class="navbar-brand fw-bold" href="<?= e(APP_URL) ?>/index.php">
        <span class="dbt-logo">DBT</span> Shop
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
              data-bs-target="#mainNav" aria-controls="mainNav"
              aria-expanded="false" aria-label="เปิด/ปิดเมนู">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
          <li class="nav-item"><a class="nav-link" href="<?= e(APP_URL) ?>/index.php">หน้าแรก</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(APP_URL) ?>/index.php#products">สินค้าทั้งหมด</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(APP_URL) ?>/contact.php">ติดต่อเรา</a></li>
          <li class="nav-item">
            <a class="btn btn-light btn-sm fw-semibold px-3" href="<?= e(APP_URL) ?>/admin/login.php">ผู้ดูแลระบบ</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>
</header>

<main>