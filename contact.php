<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$errors  = [];
$success = false;
$old     = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

/* Time-trap: ต้องใช้เวลากรอกอย่างน้อย 3 วินาที */
$_SESSION['contact_form_time'] = $_SESSION['contact_form_time'] ?? time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old = [
        'name'    => trim((string) ($_POST['name'] ?? '')),
        'email'   => trim((string) ($_POST['email'] ?? '')),
        'phone'   => trim((string) ($_POST['phone'] ?? '')),
        'subject' => trim((string) ($_POST['subject'] ?? '')),
        'message' => trim((string) ($_POST['message'] ?? '')),
    ];
    $honeypot  = trim((string) ($_POST['website'] ?? ''));
    $elapsed   = time() - (int) ($_SESSION['contact_form_time'] ?? time());
    $rateCount = (int) ($_SESSION['contact_rate'] ?? 0);

    if ($honeypot !== '' || $elapsed < 3) {
        // ตรวจพบ Bot → ตอบเหมือนสำเร็จเพื่อไม่ให้บอทรู้ตัว
        $success = true;
    } elseif ($rateCount >= 3) {
        $errors[] = 'คุณส่งข้อความบ่อยเกินไป กรุณารอสักครู่แล้วลองใหม่';
    } else {
        if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
            $errors[] = 'กรุณากรอกชื่อ (ไม่เกิน 100 ตัวอักษร)';
        }
        if ($old['email'] === '' && $old['phone'] === '') {
            $errors[] = 'กรุณากรอกอีเมลหรือเบอร์โทรศัพท์อย่างน้อย 1 ช่องทาง';
        }
        if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'รูปแบบอีเมลไม่ถูกต้อง';
        }
        if ($old['subject'] === '' || mb_strlen($old['subject']) > 200) {
            $errors[] = 'กรุณากรอกหัวข้อ (ไม่เกิน 200 ตัวอักษร)';
        }
        if (mb_strlen($old['message']) < 10) {
            $errors[] = 'กรุณากรอกรายละเอียดอย่างน้อย 10 ตัวอักษร';
        }

        if (!$errors) {
            $st = db()->prepare(
                'INSERT INTO contacts (name, email, phone, subject, message, ip_address)
                 VALUES (:n, :e, :p, :s, :m, :ip)'
            );
            $st->execute([
                ':n'  => $old['name'],
                ':e'  => $old['email'] !== '' ? $old['email'] : null,
                ':p'  => $old['phone'] !== '' ? $old['phone'] : null,
                ':s'  => $old['subject'],
                ':m'  => $old['message'],
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);

            $_SESSION['contact_rate']      = $rateCount + 1;
            $_SESSION['contact_form_time'] = time();
            $success = true;
            $old     = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
        }
    }
}

$pageTitle       = 'ติดต่อเรา | ' . APP_NAME;
$pageDescription = 'ติดต่อทีมงาน DBT Shop สอบถามสินค้า แจ้งปัญหา หรือข้อเสนอแนะ เราพร้อมตอบทุกข้อสงสัย';
require __DIR__ . '/includes/header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">

        <h1 class="h2 fw-bold mb-2">ติดต่อเรา</h1>
        <p class="text-muted mb-4">
          มีคำถามเกี่ยวกับสินค้า หรือต้องการให้เราช่วยแนะนำ? กรอกแบบฟอร์มด้านล่างได้เลย
          ทีมงานจะติดต่อกลับภายใน 1–2 วันทำการ
        </p>

        <?php if ($success): ?>
          <div class="alert alert-success" role="status">
            <strong>ส่งข้อความเรียบร้อยแล้ว</strong> — ขอบคุณที่ติดต่อเรา ทีมงานจะรีบตอบกลับโดยเร็วที่สุด
          </div>
        <?php endif; ?>

        <?php if ($errors): ?>
          <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= e(APP_URL) ?>/contact.php" class="card dbt-card p-4 p-md-5" novalidate>
          <?= csrf_field() ?>

          <!-- Honeypot: ซ่อนจากผู้ใช้จริง -->
          <div class="d-none" aria-hidden="true">
            <label for="website">Website</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
          </div>

          <div class="row g-3">
            <div class="col-md-6">
              <label for="name" class="form-label">ชื่อ <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="name" name="name" maxlength="100"
                     value="<?= e($old['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label">อีเมล</label>
              <input type="email" class="form-control" id="email" name="email" maxlength="150"
                     value="<?= e($old['email']) ?>">
            </div>
            <div class="col-md-6">
              <label for="phone" class="form-label">เบอร์โทรศัพท์</label>
              <input type="tel" class="form-control" id="phone" name="phone" maxlength="30"
                     value="<?= e($old['phone']) ?>">
            </div>
            <div class="col-md-6">
              <label for="subject" class="form-label">หัวข้อ <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="subject" name="subject" maxlength="200"
                     value="<?= e($old['subject']) ?>" required>
            </div>
            <div class="col-12">
              <label for="message" class="form-label">รายละเอียด <span class="text-danger">*</span></label>
              <textarea class="form-control" id="message" name="message" rows="6"
                        maxlength="5000" required><?= e($old['message']) ?></textarea>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-navy px-4">ส่งข้อความ</button>
            </div>
          </div>
        </form>

      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>