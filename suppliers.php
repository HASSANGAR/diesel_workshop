<?php
// suppliers.php – manage suppliers and view their debts
require_once 'config.php';
ensure_logged_in('admin');

// Determine if editing
$isEdit = false;
$editSupplier = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $isEdit = true;
    $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
    $stmt->execute([(int)$_GET['id']]);
    $editSupplier = $stmt->fetch();
    if (!$editSupplier) {
        $isEdit = false;
    }
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delStmt = $pdo->prepare('DELETE FROM suppliers WHERE id = ?');
    $delStmt->execute([(int)$_GET['id']]);
    header('Location: suppliers.php');
    exit();
}

// Handle form submission (create or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    if ($name) {
        if (isset($_POST['supplier_id']) && $_POST['supplier_id']) {
            // update existing
            $upStmt = $pdo->prepare('UPDATE suppliers SET name=?, phone=?, address=? WHERE id=?');
            $upStmt->execute([$name, $phone, $address, (int)$_POST['supplier_id']]);
        } else {
            // insert new
            $insStmt = $pdo->prepare('INSERT INTO suppliers (name, phone, address) VALUES (?,?,?)');
            $insStmt->execute([$name, $phone, $address]);
        }
        header('Location: suppliers.php');
        exit();
    }
}

// Fetch suppliers with debt counts and totals
$supStmt = $pdo->query(
    "SELECT s.id, s.name, s.phone, s.address, 
            COUNT(sd.id) AS debt_count, 
            IFNULL(SUM(sd.amount - sd.paid_amount),0) AS total_due
     FROM suppliers s
     LEFT JOIN supplier_debts sd ON s.id = sd.supplier_id
     GROUP BY s.id ORDER BY s.name"
);
$suppliers = $supStmt->fetchAll();

include 'header.php';
?>
<h2 class="mt-2">الموردون</h2>

<div class="card mt-3">
    <div class="card-header">
        <?php echo $isEdit ? 'تعديل مورد' : 'إضافة مورد جديد'; ?>
    </div>
    <div class="card-body">
        <form method="post" action="">
            <?php if ($isEdit): ?>
                <input type="hidden" name="supplier_id" value="<?php echo e($editSupplier['id']); ?>">
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">الاسم</label>
                    <input type="text" name="name" class="form-control" required value="<?php echo e($isEdit ? $editSupplier['name'] : ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">الهاتف</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo e($isEdit ? $editSupplier['phone'] : ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">العنوان</label>
                    <input type="text" name="address" class="form-control" value="<?php echo e($isEdit ? $editSupplier['address'] : ''); ?>">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'تحديث' : 'إضافة'; ?></button>
                <?php if ($isEdit): ?>
                    <a href="suppliers.php" class="btn btn-secondary ms-2">إلغاء</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">قائمة الموردين</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped table-hover">
            <thead>
                <tr><th>الاسم</th><th>الهاتف</th><th>العنوان</th><th>عدد الديون</th><th>المستحق (ج.م)</th><th>الإجراءات</th></tr>
            </thead>
            <tbody>
                <?php foreach ($suppliers as $sup): ?>
                    <tr>
                        <td><?php echo e($sup['name']); ?></td>
                        <td><?php echo e($sup['phone']); ?></td>
                        <td><?php echo e($sup['address']); ?></td>
                        <td><?php echo e($sup['debt_count']); ?></td>
                        <td><?php echo number_format($sup['total_due'],2); ?></td>
                        <td>
                            <a href="supplier_debts.php?supplier_id=<?php echo e($sup['id']); ?>" class="btn btn-sm btn-info">الديون</a>
                            <a href="suppliers.php?action=edit&id=<?php echo e($sup['id']); ?>" class="btn btn-sm btn-warning">تعديل</a>
                            <a href="suppliers.php?action=delete&id=<?php echo e($sup['id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من الحذف؟');">حذف</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($suppliers)): ?>
                    <tr><td colspan="6" class="text-center">لا يوجد موردون</td></tr>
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