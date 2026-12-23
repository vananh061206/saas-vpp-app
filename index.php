<?php
require_once __DIR__ . '/config.php';

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$hasBarcode = hasColumn($pdo, 'products', 'barcode');
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name       = trim($_POST['name'] ?? '');
    $categoryId = ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null;
    $price      = max(0, (int)($_POST['price'] ?? 0));
    $stock      = max(0, (int)($_POST['stock'] ?? 0));
    $barcode    = trim($_POST['barcode'] ?? '');
    $imageName  = null;

    if ($name === '') {
        $error = 'Vui lòng nhập tên sản phẩm.';
    } else {
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $usedBytes = getDbSizeBytes($pdo) + getFolderSizeBytes($uploadDir);
            $newBytes  = (int)$_FILES['image']['size'];
            $limitBytes = $STORAGE_LIMIT_MB * 1048576;

            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $error = 'Chỉ cho phép ảnh JPG, PNG hoặc WEBP.';
            } elseif ($usedBytes + $newBytes > $limitBytes) {
                $error = 'Đã vượt hạn mức dung lượng gói (' . $STORAGE_LIMIT_MB . ' MB). Vui lòng nâng cấp gói trên trang SaaS!';
            } else {
                $imageName = uniqid('sp_', true) . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . '/' . $imageName);
            }
        }

        if ($error === '') {
            if ($hasBarcode) {
                $stmt = $pdo->prepare("INSERT INTO products (category_id, name, barcode, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$categoryId, $name, $barcode !== '' ? $barcode : null, $price, $stock, $imageName]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (category_id, name, price, stock, image) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$categoryId, $name, $price, $stock, $imageName]);
            }
            $message = 'Đã thêm sản phẩm thành công!';
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $oldImg = $stmt->fetchColumn();
    if ($oldImg && file_exists($uploadDir . '/' . $oldImg)) @unlink($uploadDir . '/' . $oldImg);

    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
    header('Location: index.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();
$sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id";
$params = [];
if ($search !== '') {
    $sql .= " WHERE p.name LIKE ?";
    $params[] = "%{$search}%";
}
$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$dbMb    = round(getDbSizeBytes($pdo) / 1048576, 3);
$filesMb = round(getFolderSizeBytes($uploadDir) / 1048576, 3);
$usedMb  = round($dbMb + $filesMb, 3);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($TENANT_NAME) ?> - Quản lý văn phòng phẩm</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 0; background: #f4f6f9; color: #222; }
    header { background: #1d4ed8; color: #fff; padding: 18px 32px; display: flex; justify-content: space-between; align-items: center; }
    .container { max-width: 1100px; margin: 24px auto; padding: 0 16px; }
    .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.08); margin-bottom: 20px; }
    .badge { background: rgba(255,255,255,.2); padding: 4px 10px; border-radius: 99px; font-size: 13px; }
    .msg { background: #dcfce7; color: #166534; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
    .err { background: #fee2e2; color: #991b1b; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
    form.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; }
    input, select, button { padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px; }
    button { background: #1d4ed8; color: #fff; border: none; cursor: pointer; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border-bottom: 1px solid #e2e8f0; padding: 10px; text-align: left; }
    th { background: #f8fafc; }
    img.thumb { width: 52px; height: 52px; object-fit: cover; border-radius: 4px; }
    .del { color: #dc2626; text-decoration: none; font-weight: bold; }
  </style>
</head>
<body>
<header>
  <div>
    <h2 style="margin:0"><?= htmlspecialchars($TENANT_NAME) ?></h2>
    <small>Database: <?= htmlspecialchars($DB_NAME) ?> | Dung lượng: <?= $usedMb ?> / <?= $STORAGE_LIMIT_MB ?> MB</small>
  </div>
  <span class="badge">Phiên bản: <?= htmlspecialchars($APP_VERSION) ?> (DB v<?= getSchemaVersion($pdo) ?>)</span>
</header>

<div class="container">
  <?php if ($message): ?><div class="msg"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="card">
    <h3 style="margin-top:0">Thêm sản phẩm văn phòng phẩm</h3>
    <form class="grid" method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="add">
      <input type="text" name="name" placeholder="Tên sản phẩm (vd: Bút bi xanh)" required>
      <?php if ($hasBarcode): ?>
        <input type="text" name="barcode" placeholder="Mã vạch (v2.0)">
      <?php endif; ?>
      <select name="category_id">
        <option value="">-- Danh mục --</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="number" name="price" placeholder="Giá bán (VNĐ)" min="0" required>
      <input type="number" name="stock" placeholder="Tồn kho" min="0" required>
      <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
      <button type="submit">+ Thêm mới</button>
    </form>
  </div>

  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
      <h3 style="margin:0">Danh sách sản phẩm (<?= count($products) ?>)</h3>
      <form method="get" style="display:flex; gap:6px;">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm sản phẩm...">
        <button type="submit">Tìm</button>
      </form>
    </div>

    <table>
      <thead>
        <tr>
          <th>Ảnh</th>
          <th>Tên sản phẩm</th>
          <?php if ($hasBarcode): ?><th>Mã vạch</th><?php endif; ?>
          <th>Danh mục</th>
          <th>Giá bán</th>
          <th>Tồn kho</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <?php if ($p['image']): ?>
                <img class="thumb" src="uploads/<?= htmlspecialchars($p['image']) ?>" alt="">
              <?php else: ?>
                <small style="color:#94a3b8">Chưa có</small>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <?php if ($hasBarcode): ?><td><?= htmlspecialchars($p['barcode'] ?? '-') ?></td><?php endif; ?>
            <td><?= htmlspecialchars($p['category_name'] ?? 'Khác') ?></td>
            <td><?= number_format($p['price']) ?> đ</td>
            <td><?= (int)$p['stock'] ?></td>
            <td><a class="del" href="?delete=<?= $p['id'] ?>" onclick="return confirm('Xóa sản phẩm này?')">Xóa</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>