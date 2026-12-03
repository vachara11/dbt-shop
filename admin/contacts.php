<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$adminTitle = 'ข้อความติดต่อ';
$adminPage  = 'contacts';

$pdo     = db();
$filter  = (string) ($_GET['filter'] ?? 'all');
$viewId  = (int) ($_GET['view'] ?? 0);
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

/* ---------- Actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id     = (int) ($_POST['id'] ?? 0);

    if ($action === 'toggle_read' && $id > 0) {
        $pdo->prepare('UPDATE contacts SET is_read = 1 - is_read WHERE id = :id')->execute([':id' => $id]);
        flash('success', 'อัปเดตสถานะข้อความเรียบร้อยแล้ว');
    } elseif ($action === 'delete' && $id > 0) {
        $pdo->prepare('DELETE FROM contacts WHERE id = :id')->execute([':id' => $id]);
        flash('success', 'ลบข้อความเรียบร้อยแล้ว');
    }
    redirect(APP_URL . '/admin/contacts.php?filter=' . urlencode($filter));
}

/* ---------- Detail View (mark as read) ---------- */
$viewing = null;
if ($viewId > 0) {
    $st = $pdo->prepare('SELECT * FROM contacts WHERE id = :id');
    $st->execute([':id' => $viewId]);
    $viewing = $st->fetch() ?: null;

    if ($viewing && (int) $viewing['is_read'] === 0) {
        $pdo->prepare('UPDATE contacts SET is_read = 1 WHERE id = :id')->execute([':id' => $viewId]);
        $viewing['is_read'] = 1;
    }
}

/* ---------- List ---------- */
$where  = '';
$params = [];
if ($filter === 'unread') {
    $where = 'WHERE is_read = 0';
} elseif ($filter === 'read') {
    $where = 'WHERE is_read = 1';
}

$st = $pdo->prepare("SELECT COUNT(*) FROM contacts {$where}");
$st->execute($params);
$total      = (int) $st->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$st = $pdo->prepare("SELECT * FROM contacts {$where} ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off");
$st->bindValue(':lim', $perPage, PDO::PARAM_INT);
$st->bindValue(':off', $offset, PDO::PARAM_INT);
$st->execute();
$messages = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<h1 class="h3 fw-bold mb-4">ข้อความติดต่อจากลูกค้า</h1>

<?php if ($viewing): ?>
  <div class="card mb-4 border-primary">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
      <span class="fw-semibold"><?= e($viewing['subject']) ?></span>
      <a class="btn btn-sm btn-outline-secondary"
         href="<?= e(APP_URL) ?>/admin/contacts.php?filter=<?= e($filter) ?>">ปิด</a>
    </div>
    <div class="card-body">
      <dl class="row mb-3 small">
        <dt class="col-sm-2">จาก</dt><dd class="col-sm-10"><?= e($viewing['name']) ?></dd>
        <dt class="col-sm-2">อีเมล</dt><dd class="col-sm-10"><?= e($viewing['email'] ?: '—') ?></dd>
        <dt class="col-sm-2">เบอร์โทร</dt><dd class="col-sm-10"><?= e($viewing['phone'] ?: '—') ?></dd>
        <dt class="col-sm-2">วันที่</dt>
        <dd class="col-sm-10"><?= e(date('d/m/Y H:i', strtotime($viewing['created_at']))) ?></dd>
        <dt class="col-sm-2">IP</dt><dd class="col-sm-10"><?= e($viewing['ip_address'] ?: '—') ?></dd>
      </dl>
      <div class="p-3 bg-light rounded" style="white-space: pre-wrap;"><?= e($viewing['message']) ?></div>
    </div>
  </div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 mb-3">
  <?php foreach (['all' => 'ทั้งหมด', 'unread' => 'ยังไม่อ่าน', 'read' => 'อ่านแล้ว'] as $k => $label): ?>
    <a class="btn btn-sm <?= $filter === $k ? 'btn-navy' : 'btn-outline-secondary' ?>"
       href="<?= e(APP_URL) ?>/admin/contacts.php?filter=<?= e($k) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th scope="col" style="width:70px">สถานะ</th>
          <th scope="col">ผู้ส่ง</th>
          <th scope="col">หัวข้อ</th>
          <th scope="col">วันที่</th>
          <th scope="col" class="text-end">จัดการ</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$messages): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">ไม่มีข้อความ</td></tr>
      <?php else: foreach ($messages as $m): ?>
        <tr class="<?= (int) $m['is_read'] === 0 ? 'table-warning' : '' ?>">
          <td>
            <?php if ((int) $m['is_read'] === 0): ?>
              <span class="badge bg-danger">ใหม่</span>
            <?php else: ?>
              <span class="badge bg-secondary">อ่านแล้ว</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="fw-semibold"><?= e($m['name']) ?></div>
            <div class="small text-muted"><?= e($m['email'] ?: ($m['phone'] ?: '—')) ?></div>
          </td>
          <td><?= e($m['subject']) ?></td>
          <td class="small text-muted"><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-primary"
               href="<?= e(APP_URL) ?>/admin/contacts.php?filter=<?= e($filter) ?>&view=<?= (int) $m['id'] ?>">ดู</a>

            <form method="post" action="<?= e(APP_URL) ?>/admin/contacts.php?filter=<?= e($filter) ?>" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_read">
              <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-secondary">
                <?= (int) $m['is_read'] === 0 ? 'ทำเป็นอ่านแล้ว' : 'ทำเป็นยังไม่อ่าน' ?>
              </button>
            </form>

            <form method="post" action="<?= e(APP_URL) ?>/admin/contacts.php?filter=<?= e($filter) ?>" class="d-inline"
                  onsubmit="return confirm('ยืนยันการลบข้อความนี้?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger">ลบ</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPages > 1): ?>
  <nav class="mt-3" aria-label="แบ่งหน้า">
    <ul class="pagination justify-content-center flex-wrap">
      <?php for ($i = 1; $i <= $totalPages; $i++):
          $qs = http_build_query(['filter' => $filter, 'page' => $i]); ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="<?= e(APP_URL) ?>/admin/contacts.php?<?= e($qs) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>