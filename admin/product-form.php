<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$adminTitle = 'ฟอร์มสินค้า';
$adminPage  = 'products';

$pdo    = db();
$id     = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];

$product = [
    'id' => 0, 'category_id' => '', 'name' => '', 'description' => '',
    'price' => '', 'image' => null, 'shopee_url' => '', 'is_active' => 1,
];

if ($isEdit) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $st->execute([':id' => $id]);
    $row = $st->fetch();
    if (!$row) {
        flash('danger', 'ไม่พบสินค้าที่ต้องการแก้ไข');
        redirect(APP_URL . '/admin/products.php');
    }
    $product = $row;
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

/* ================= POST ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $product['category_id'] = (int) ($_POST['category_id'] ?? 0) ?: null;
    $product['name']        = trim((string) ($_POST['name'] ?? ''));
    $product['description'] = trim((string) ($_POST['description'] ?? ''));
    $product['price']       = trim((string) ($_POST['price'] ?? ''));
    $product['shopee_url']  = trim((string) ($_POST['shopee_url'] ?? ''));
    $product['is_active']   = isset($_POST['is_active']) ? 1 : 0;

    /* --- Validate --- */
    if ($product['name'] === '' || mb_strlen($product['name']) > 200) {
        $errors[] = 'กรุณากรอกชื่อสินค้า (1–200 ตัวอักษร)';
    }
    if (!is_numeric($product['price']) || (float) $product['price'] < 0) {
        $errors[] = 'ราคาต้องเป็นตัวเลขและไม่ติดลบ';
    }
    if ($product['shopee_url'] === ''
        || !filter_var($product['shopee_url'], FILTER_VALIDATE_URL)
        || !preg_match('#^https?://#i', $product['shopee_url'])) {
        $errors[] = 'กรุณากรอกลิงก์ Shopee ที่ถูกต้อง (ขึ้นต้นด้วย http:// หรือ https://)';
    }
    if ($product['category_id'] !== null) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = :id');
        $chk->execute([':id' => $product['category_id']]);
        if ((int) $chk->fetchColumn() === 0) {
            $errors[] = 'ไม่พบหมวดหมู่ที่เลือก';
            $product['category_id'] = null;
        }
    }

    /* --- Upload รูปใหม่ --- */
    $uploadError = null;
    $newImage    = upload_product_image($_FILES['image'] ?? [], $uploadError);
    if ($uploadError !== null) {
        $errors[] = $uploadError;
    }

    if (!$errors) {
        $slug = unique_slug('products', slugify($product['name']), $isEdit ? $id : null);

        if ($isEdit) {
            $oldImage = $product['image'];
            $image    = $newImage ?? $oldImage;

            $sql = 'UPDATE products SET category_id = :cid, name = :n, slug = :s,
                        description = :d, price = :p, image = :img, shopee_url = :u, is_active = :a
                    WHERE id = :id';
            $pdo->prepare($sql)->execute([
                ':cid' => $product['category_id'],
                ':n'   => $product['name'],
                ':s'   => $slug,
                ':d'   => $product['description'] !== '' ? $product['description'] : null,
                ':p'   => (float) $product['price'],
                ':img' => $image,
                ':u'   => $product['shopee_url'],
                ':a'   => (int) $product['is_active'],
                ':id'  => $id,
            ]);

            if ($newImage && $oldImage) {
                delete_product_image((string) $oldImage);
            }
            flash('success', 'แก้ไขสินค้าเรียบร้อยแล้ว');
        } else {
            $sql = 'INSERT INTO products
                      (category_id, name, slug, description, price, image, shopee_url, is_active)
                    VALUES (:cid, :n, :s, :d, :p, :img, :u, :a)';
            $pdo->prepare($sql)->execute([
                ':cid' => $product['category_id'],
                ':n'   => $product['name'],
                ':s'   => $slug,
                ':d'   => $product['description'] !== '' ? $product['description'] : null,
                ':p'   => (float) $product['price'],
                ':img' => $newImage,
                ':u'   => $product['shopee_url'],
                ':a'   => (int) $product['is_active'],
            ]);
            flash('success', 'เพิ่มสินค้าเรียบร้อยแล้ว');
        }
        redirect(APP_URL . '/admin/products.php');
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 fw-bold mb-0"><?= $isEdit ? 'แก้ไขสินค้า' : 'เพิ่มสินค้าใหม่' ?></h1>
  <a class="btn btn-outline-secondary" href="<?= e(APP_URL) ?>/admin/products.php">← กลับ</a>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0 ps-3">
      <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data"
      action="<?= e(APP_URL) ?>/admin/product-form.php<?= $isEdit ? '?id=' . $id : '' ?>">
  <?= csrf_field() ?>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-body">
          <div class="mb-3">
            <label for="name" class="form-label">ชื่อสินค้า <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" maxlength="200" required
                   value="<?= e($product['name']) ?>">
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="price" class="form-label">ราคา (บาท) <span class="text-danger">*</span></label>
              <input type="number" step="0.01" min="0" class="form-control" id="price" name="price"
                     required value="<?= e($product['price']) ?>">
            </div>
            <div class="col-md-6">
              <label for="category_id" class="form-label">หมวดหมู่</label>
              <select class="form-select" id="category_id" name="category_id">
                <option value="0">— ไม่ระบุหมวดหมู่ —</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= (int) $c['id'] ?>"
                    <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label for="shopee_url" class="form-label">ลิงก์สินค้าบน Shopee <span class="text-danger">*</span></label>
            <input type="url" class="form-control" id="shopee_url" name="shopee_url" maxlength="500" required
                   placeholder="https://shopee.co.th/product/..."
                   value="<?= e($product['shopee_url']) ?>">
          </div>

          <div class="mb-3">
            <label for="description" class="form-label">รายละเอียดสินค้า</label>
            <textarea class="form-control" id="description" name="description" rows="6"
                      maxlength="5000"><?= e($product['description']) ?></textarea>
          </div>

          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
              <?= (int) $product['is_active'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">เผยแพร่สินค้านี้บนหน้าร้าน</label>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header bg-white fw-semibold">รูปภาพสินค้า</div>
        <div class="card-body">
          <img id="imagePreview"
               src="<?= e(product_image_url($product['image'])) ?>"
               alt="ตัวอย่างรูปสินค้า" class="img-fluid rounded mb-3 d-block mx-auto"
               style="max-height:220px;object-fit:cover;">

          <input type="file" class="form-control" id="image" name="image"
                 accept=".jpg,.jpeg,.png,.webp,.gif">
          <p class="form-text mb-0">jpg, jpeg, png, webp, gif — ไม่เกิน 2 MB</p>
        </div>
      </div>

      <button type="submit" class="btn btn-navy w-100 mt-3 py-2 fw-semibold">
        <?= $isEdit ? 'บันทึกการแก้ไข' : 'เพิ่มสินค้า' ?>
      </button>
    </div>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>