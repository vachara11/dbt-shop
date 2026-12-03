<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

if (is_admin_logged_in()) {
    redirect(APP_URL . '/admin/login.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'CSRF token ไม่ถูกต้อง กรุณาลองใหม่';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);

        if ($lockedUntil > time()) {
            $error = 'คุณล็อกอินผิดหลายครั้งเกินไป กรุณารอ ' . ($lockedUntil - time()) . ' วินาที';
        } elseif ($username === '' || $password === '') {
            $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
        } else {
            $st = db()->prepare('SELECT * FROM admins WHERE username = :u LIMIT 1');
            $st->execute([':u' => $username]);
            $admin = $st->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                // อัปเกรด hash อัตโนมัติถ้า algorithm เปลี่ยน
                if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $up = db()->prepare('UPDATE admins SET password_hash = :h WHERE id = :id');
                    $up->execute([':h' => $newHash, ':id' => $admin['id']]);
                }

                session_regenerate_id(true);          // ป้องกัน Session Fixation
                $_SESSION['admin_id']       = (int) $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['fp']             = admin_fingerprint();
                $_SESSION['last_activity']  = time();
                $_SESSION['login_attempts'] = 0;
                unset($_SESSION['csrf_token']);

                db()->prepare('UPDATE admins SET last_login = NOW() WHERE id = :id')
                    ->execute([':id' => $admin['id']]);

                redirect(APP_URL . '/admin/index.php');
            }

            // นับครั้งที่ล้มเหลว
            $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_locked_until'] = time() + 60;
                $_SESSION['login_attempts']     = 0;
            }
            usleep(400000); // หน่วงเวลาเล็กน้อยเพื่อชะลอ brute-force
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}

if (isset($_GET['err'])) {
    $error = $_GET['err'] === 'timeout'
        ? 'Session หมดอายุ กรุณาเข้าสู่ระบบใหม่'
        : 'Session ไม่ถูกต้อง กรุณาเข้าสู่ระบบใหม่';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>เข้าสู่ระบบผู้ดูแล | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(APP_URL) ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body class="admin-login-bg d-flex align-items-center min-vh-100">
<main class="container" style="max-width: 420px;">
  <div class="card shadow-lg border-0 rounded-4">
    <div class="card-body p-4 p-md-5">
      <h1 class="h4 fw-bold text-center mb-1">DBT Shop Admin</h1>
      <p class="text-center text-muted small mb-4">เข้าสู่ระบบเพื่อจัดการร้านค้า</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= e(APP_URL) ?>/admin/login.php" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label for="username" class="form-label">ชื่อผู้ใช้</label>
          <input type="text" class="form-control" id="username" name="username"
                 maxlength="50" required autofocus>
        </div>
        <div class="mb-4">
          <label for="password" class="form-label">รหัสผ่าน</label>
          <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-navy w-100">เข้าสู่ระบบ</button>
      </form>

      <p class="text-center mt-4 mb-0 small">
        <a href="<?= e(APP_URL) ?>/index.php" class="text-decoration-none">← กลับสู่หน้าร้าน</a>
      </p>
    </div>
  </div>
</main>
</body>
</html>