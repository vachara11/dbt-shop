<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$type      = (string) ($_POST['type'] ?? '');
$productId = (int) ($_POST['product_id'] ?? 0);
$now       = time();

/* ---------- Rate Limit ฝั่ง Session ---------- */
$_SESSION['track'] = $_SESSION['track'] ?? [];

try {
    if ($type === 'view') {
        // 1 view / 30 นาที ต่อ session
        if (($now - (int) ($_SESSION['track']['view'] ?? 0)) < 1800) {
            echo json_encode(['ok' => true, 'skipped' => true]);
            exit;
        }
        $_SESSION['track']['view'] = $now;

        db()->exec(
            "INSERT INTO site_stats (stat_date, page_views, product_clicks)
             VALUES (CURDATE(), 1, 0)
             ON DUPLICATE KEY UPDATE page_views = page_views + 1"
        );

        echo json_encode(['ok' => true]);
        exit;
    }

    if ($type === 'click') {
        if ($productId <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Invalid product']);
            exit;
        }
        // 1 click / 3 วินาที ต่อสินค้า
        $key = 'click_' . $productId;
        if (($now - (int) ($_SESSION['track'][$key] ?? 0)) < 3) {
            echo json_encode(['ok' => true, 'skipped' => true]);
            exit;
        }
        $_SESSION['track'][$key] = $now;

        $pdo = db();
        $pdo->beginTransaction();

        $st = $pdo->prepare('UPDATE products SET click_count = click_count + 1
                             WHERE id = :id AND is_active = 1');
        $st->execute([':id' => $productId]);

        if ($st->rowCount() === 0) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Product not found']);
            exit;
        }

        $pdo->exec(
            "INSERT INTO site_stats (stat_date, page_views, product_clicks)
             VALUES (CURDATE(), 0, 1)
             ON DUPLICATE KEY UPDATE product_clicks = product_clicks + 1"
        );

        $pdo->commit();
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Unknown type']);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error']);
}