<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$username = 'admin';
$password = 'Admin@1234';
$email    = 'admin@dbtshop.com';

$pdo = db();

$st = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE username = :u');
$st->execute([':u' => $username]);

if ((int) $st->fetchColumn() > 0) {
    exit('บัญชี admin มีอยู่แล้ว — กรุณาลบไฟล์ setup-admin.php ทิ้ง');
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$pdo->prepare('INSERT INTO admins (username, password_hash, email) VALUES (:u, :h, :e)')
    ->execute([':u' => $username, ':h' => $hash, ':e' => $email]);

echo '<pre style="font-family:monospace;padding:20px">';
echo "สร้างบัญชีผู้ดูแลระบบสำเร็จ!\n\n";
echo "Username: {$username}\n";
echo "Password: {$password}\n\n";
echo "⚠️  กรุณาเปลี่ยนรหัสผ่านทันทีหลังเข้าสู่ระบบครั้งแรก\n";
echo "⚠️  และลบไฟล์ setup-admin.php ออกจากเซิร์ฟเวอร์\n";
echo '</pre>';