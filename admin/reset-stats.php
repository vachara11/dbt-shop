<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/index.php');
}
require_csrf();

db()->exec('UPDATE site_stats SET page_views = 0, product_clicks = 0');
db()->exec('UPDATE products SET view_count = 0, click_count = 0');

flash('success', 'รีเซ็ตสถิติทั้งหมดเรียบร้อยแล้ว');
redirect(APP_URL . '/admin/index.php');