<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/* =========================================================
 *  XSS Escape
 * ========================================================= */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* =========================================================
 *  Redirect
 * ========================================================= */
function redirect(string $url): void
{
    header('Location: ' . $url, true, 302);
    exit;
}

/* =========================================================
 *  CSRF Protection
 * ========================================================= */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf($token): bool
{
    return is_string($token)
        && $token !== ''
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        exit('CSRF token ไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง');
    }
}

/* =========================================================
 *  Flash Messages
 * ========================================================= */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* =========================================================
 *  Admin Authentication
 * ========================================================= */
function admin_fingerprint(): string
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return hash('sha256', $ua . '|' . $ip);
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

/**
 * Guard หลังบ้าน: ตรวจ login + fingerprint + idle timeout
 */
function require_admin(): void
{
    if (!is_admin_logged_in()) {
        redirect(APP_URL . '/admin/login.php');
    }

    // ตรวจ Session Hijacking (User-Agent / IP เปลี่ยน)
    if (!hash_equals($_SESSION['fp'] ?? '', admin_fingerprint())) {
        session_unset();
        session_destroy();
        redirect(APP_URL . '/admin/login.php?err=session');
    }

    // ตรวจ Idle Timeout
    $last = (int) ($_SESSION['last_activity'] ?? 0);
    if ($last > 0 && (time() - $last) > SESSION_IDLE_TIMEOUT) {
        session_unset();
        session_destroy();
        redirect(APP_URL . '/admin/login.php?err=timeout');
    }
    $_SESSION['last_activity'] = time();
}

function current_admin(): array
{
    return [
        'id'       => (int) ($_SESSION['admin_id'] ?? 0),
        'username' => (string) ($_SESSION['admin_username'] ?? ''),
    ];
}

/* =========================================================
 *  Slug Generator (รองรับภาษาไทย)
 * ========================================================= */
function slugify(string $text): string
{
    $text = trim(mb_strtolower($text, 'UTF-8'));
    $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(3));
}

function unique_slug(string $table, string $base, ?int $ignoreId = null): string
{
    // Whitelist ตาราง ป้องกัน SQL Injection จากการ interpolate
    if (!in_array($table, ['products', 'categories'], true)) {
        throw new InvalidArgumentException('Invalid table');
    }

    $pdo  = db();
    $slug = $base;
    $i    = 2;

    while (true) {
        $sql = "SELECT COUNT(*) FROM `{$table}` WHERE `slug` = :s";
        if ($ignoreId !== null) {
            $sql .= ' AND `id` <> :id';
        }
        $st = $pdo->prepare($sql);
        $st->bindValue(':s', $slug, PDO::PARAM_STR);
        if ($ignoreId !== null) {
            $st->bindValue(':id', $ignoreId, PDO::PARAM_INT);
        }
        $st->execute();

        if ((int) $st->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

/* =========================================================
 *  Image Upload (ตรวจสอบนามสกุล + MIME จริง)
 * ========================================================= */
function upload_product_image(array $file, ?string &$error = null): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // ไม่ได้อัปโหลด
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'อัปโหลดไม่สำเร็จ (error code: ' . (int) $file['error'] . ')';
        return null;
    }
    if (($file['size'] ?? 0) > MAX_UPLOAD_SIZE) {
        $error = 'ไฟล์มีขนาดใหญ่เกิน 2 MB';
        return null;
    }

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT, true)) {
        $error = 'นามสกุลไฟล์ไม่ได้รับอนุญาต (รับเฉพาะ jpg, jpeg, png, webp, gif)';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']) ?: '';
    $map   = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($map[$mime])) {
        $error = 'เนื้อหาไฟล์ไม่ใช่รูปภาพที่ถูกต้อง';
        return null;
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        $error = 'ไม่สามารถสร้างโฟลเดอร์อัปโหลดได้';
        return null;
    }

    $newName = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $map[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
        $error = 'ไม่สามารถบันทึกไฟล์ได้';
        return null;
    }
    return $newName;
}

function delete_product_image(?string $filename): void
{
    if (!$filename) {
        return;
    }
    $path = UPLOAD_DIR . basename($filename);
    if (is_file($path)) {
        @unlink($path);
    }
}

/* =========================================================
 *  Helpers
 * ========================================================= */
function format_price($price): string
{
    return '฿' . number_format((float) $price, 2);
}

function product_image_url(?string $image): string
{
    return $image
        ? UPLOAD_URL . rawurlencode($image)
        : APP_URL . '/assets/img/placeholder.svg';
}

function paginate_url(int $page, array $params): string
{
    $params['page'] = $page;
    return '?' . http_build_query($params);
}

function truncate(string $text, int $limit = 110): string
{
    $text = trim(strip_tags($text));
    if (mb_strlen($text, 'UTF-8') <= $limit) {
        return $text;
    }
    return mb_substr($text, 0, $limit, 'UTF-8') . '…';
}