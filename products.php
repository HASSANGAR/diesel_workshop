<?php
require_once 'config.php';
ensure_logged_in();

// Determine if editing a product
$isEdit = false;
$editProduct = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $isEdit = true;
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$_GET['id']]);
    $editProduct = $stmt->fetch();
    if (!$editProduct) {
        $isEdit = false;
    }
}

// Handle delete (admin only)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id']) && $_SESSION['role'] === 'admin') {
    $delStmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $delStmt->execute([$_GET['id']]);
    header('Location: products.php');
    exit();
}

// Handle form submission (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'admin') {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'part';
    $stock = (int)($_POST['stock'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    if ($name) {
        if (isset($_POST['product_id']) && $_POST['product_id']) {
            $updateStmt = $pdo->prepare('UPDATE products SET name=?, type=?, stock=?, price=? WHERE id=?');
            $updateStmt->execute([$name, $type, $stock, $price, $_POST['product_id']]);
        } else {
            $insertStmt = $pdo->prepare('INSERT INTO products (name, type, stock, price) VALUES (?, ?, ?, ?)');
            $insertStmt->execute([$name, $type, $stock, $price]);
        }
        header('Location: products.php');
        exit();
    }
}

// Fetch products list
$products = $pdo->query('SELECT * FROM products ORDER BY name')->fetchAll();

include 'header.php';
?>
<h2 class="mt-2">المنتجات</h2>

<?php if ($_SESSION['role'] === 'admin'): ?>
<div class="card mt-3">
    <div class="card-header">
        <?php echo $isEdit ? 'تعديل منتج' : 'إضافة منتج جديد'; ?>
    </div>
    <div class="card-body">
        <form method="post" action="">
            <?php if ($isEdit): ?>
                <input type="hidden" name="product_id" value="<?php echo e($editProduct['id']); ?>">
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">الاسم</label>
                    <input type="text" name="name" class="form-control" required value="<?php echo e($isEdit ? $editProduct['name'] : ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">النوع</label>
                    <select name="type" class="form-select" required>
                        <option value="part"<?php echo ($isEdit && $editProduct['type']=='part') ? ' selected' : ''; ?>>قطعة</option>
                        <option value="service"<?php echo ($isEdit && $editProduct['type']=='service') ? ' selected' : ''; ?>>خدمة</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">المخزون</label>
                    <input type="number" name="stock" class="form-control" min="0" value="<?php echo e($isEdit ? $editProduct['stock'] : 0); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">السعر</label>
                    <input type="number" step="0.01" name="price" class="form-control" min="0" value="<?php echo e($isEdit ? $editProduct['price'] : 0); ?>">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'تحديث' : 'إضافة'; ?></button>
                <?php if ($isEdit): ?>
                    <a href="products.php" class="btn btn-secondary ms-2">إلغاء</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card mt-4">
    <div class="card-header">قائمة المنتجات</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped table-hover">
            <thead>
                <tr><th>الاسم</th><th>النوع</th><th>المخزون</th><th>السعر (ج.م)</th><?php if ($_SESSION['role']==='admin'): ?><th>الإجراءات</th><?php endif; ?></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $prod): ?>
                    <tr>
                        <td><?php echo e($prod['name']); ?></td>
                        <td><?php echo e($prod['type']); ?></td>
                        <td><?php echo e($prod['stock']); ?></td>
                        <td><?php echo number_format($prod['price'], 2); ?></td>
                        <?php if ($_SESSION['role']==='admin'): ?>
                            <td>
                                <a class="btn btn-sm btn-warning" href="products.php?action=edit&id=<?php echo e($prod['id']); ?>">تعديل</a>
                                <a class="btn btn-sm btn-danger" href="products.php?action=delete&id=<?php echo e($prod['id']); ?>" onclick="return confirm('هل تريد حذف هذا المنتج؟');">حذف</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                    <tr><td colspan="5" class="text-center">لا توجد منتجات</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
echo "</div>\n";
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>