<?php
declare(strict_types=1);

/* ================= การตั้งค่าหลัก ================= */
define('APP_NAME', 'DBT Shop');

// 🔴 แก้ไขจุดนี้: ต้องใส่ :8080 ด้วย เพราะคุณรัน Apache บน Port 8080
define('APP_URL',  'http://localhost:8080/dbt-shop');   
define('APP_ENV',  'development');                 

/* ================= ฐานข้อมูล ================= */
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'dbt_shop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/* ================= อัปโหลด ================= */
define('UPLOAD_DIR',  dirname(__DIR__) . '/assets/uploads/products/');
define('UPLOAD_URL',  APP_URL . '/assets/uploads/products/');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);                 
define('ALLOWED_EXT', ['jpg', 'jpeg', 'png', 'webp', 'gif']);

/* ================= Session ================= */
define('SESSION_NAME', 'DBTSHOP_SESSID');
define('SESSION_IDLE_TIMEOUT', 1800);  

/* ================= Error Reporting ================= */
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

date_default_timezone_set('Asia/Bangkok');

/* ================= เริ่ม Session อย่างปลอดภัย ================= */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_IDLE_TIMEOUT);

    session_name(SESSION_NAME);
    
    // 🔴 แก้ไขจุดนี้: รองรับทั้ง PHP 7.2 และ 7.3+
    if (PHP_VERSION_ID >= 70300) {
        // สำหรับ PHP 7.3 ขึ้นไป
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        // สำหรับ PHP 7.2 ลงมา (ใช้พารามิเตอร์แบบเก่า)
        session_set_cookie_params(
            0,
            '/; samesite=Lax', // Workaround การใส่ SameSite สำหรับ PHP 7.2
            '',
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            true
        );
    }
    
    session_start();
}

/* Security Headers พื้นฐาน */
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}