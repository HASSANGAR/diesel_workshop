<?php
require_once 'config.php';
ensure_logged_in();

// Fetch clients and products for dropdowns
$clientsList = $pdo->query('SELECT id, name FROM clients ORDER BY name')->fetchAll();
$productsList = $pdo->query("SELECT id, name, stock FROM products WHERE type='part' ORDER BY name")->fetchAll();

// Handle form submission for new repair (accessible for both admin and employee)
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_repair') {
    $client_id = $_POST['client_id'] ?? '';
    $machine_type = $_POST['machine_type'] ?? 'other';
    $problem = trim($_POST['problem'] ?? '');
    $receive_date = $_POST['receive_date'] ?? date('Y-m-d');
    $delivery_date = $_POST['delivery_date'] ?? null;
    $status = 'pending';
    $product_id = $_POST['part_id'] ?? null;
    $quantity = (int)($_POST['part_qty'] ?? 0);
    if ($client_id && $problem) {
        // Insert repair record
        $stmt = $pdo->prepare('INSERT INTO repairs (client_id, machine_type, problem, status, receive_date, delivery_date) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$client_id, $machine_type, $problem, $status, $receive_date, $delivery_date]);
        $repair_id = $pdo->lastInsertId();
        // If part selected, insert into repair_parts and decrease stock
        if ($product_id && $quantity > 0) {
            $stmt2 = $pdo->prepare('INSERT INTO repair_parts (repair_id, product_id, quantity) VALUES (?,?,?)');
            $stmt2->execute([$repair_id, $product_id, $quantity]);
            // Decrease stock
            $stmt3 = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            $stmt3->execute([$quantity, $product_id]);
        }
        $message = 'Repair created successfully';
    } else {
        $message = 'Please select a client and describe the problem.';
    }
}

// Handle deletion (admin only)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id']) && $_SESSION['role'] === 'admin') {
    $repairIdDel = (int)$_GET['id'];
    // Check if there is an invoice referencing this repair
    $invCheck = $pdo->prepare('SELECT id FROM invoices WHERE repair_id = ?');
    $invCheck->execute([$repairIdDel]);
    if ($invCheck->fetch()) {
        // Cannot delete repair if invoice exists
        $message = 'لا يمكن حذف هذا الإصلاح لأنه مرتبط بفاتورة.';
    } else {
        // Revert stock for parts used in this repair
        $parts = $pdo->prepare('SELECT product_id, quantity FROM repair_parts WHERE repair_id = ?');
        $parts->execute([$repairIdDel]);
        foreach ($parts as $pr) {
            $update = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            $update->execute([$pr['quantity'], $pr['product_id']]);
        }
        // Delete parts entries
        $delParts = $pdo->prepare('DELETE FROM repair_parts WHERE repair_id = ?');
        $delParts->execute([$repairIdDel]);
        // Delete repair
        $delRepair = $pdo->prepare('DELETE FROM repairs WHERE id = ?');
        $delRepair->execute([$repairIdDel]);
        $message = 'تم حذف الإصلاح بنجاح';
    }
}
// Fetch repairs list
$repairsStmt = $pdo->query(
    "SELECT r.id, c.name AS client_name, r.machine_type, r.problem, r.status, r.receive_date, r.delivery_date
     FROM repairs r
     JOIN clients c ON r.client_id = c.id
     ORDER BY r.receive_date DESC"
);
$repairs = $repairsStmt->fetchAll();

include 'header.php';
?>
<h2 class="mt-2">الإصلاحات</h2>

<?php if ($message): ?>
    <div class="alert alert-info"><?php echo e($message); ?></div>
<?php endif; ?>

<div class="card mt-3">
    <div class="card-header">إنشاء طلب إصلاح</div>
    <div class="card-body">
        <form method="post" action="">
            <input type="hidden" name="action" value="create_repair">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">العميل</label>
                    <select name="client_id" class="form-select" required>
                        <option value="">اختر عميلًا</option>
                        <?php foreach ($clientsList as $c): ?>
                            <option value="<?php echo e($c['id']); ?>"><?php echo e($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">نوع الآلة</label>
                    <select name="machine_type" class="form-select" required>
                        <option value="pump">طرمبة</option>
                        <option value="injector">رشاش</option>
                        <option value="other">أخرى</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">تاريخ الاستلام</label>
                    <input type="date" name="receive_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">تاريخ التسليم (اختياري)</label>
                    <input type="date" name="delivery_date" class="form-control">
                </div>
                <div class="col-md-8">
                    <label class="form-label">وصف المشكلة</label>
                    <textarea name="problem" class="form-control" rows="3" required></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">الجزء المستخدم (اختياري)</label>
                    <select name="part_id" class="form-select">
                        <option value="">-- اختر قطعة --</option>
                        <?php foreach ($productsList as $p): ?>
                            <option value="<?php echo e($p['id']); ?>"><?php echo e($p['name']); ?> (المخزون: <?php echo e($p['stock']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">الكمية</label>
                    <input type="number" name="part_qty" class="form-control" min="1" value="1">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">إنشاء إصلاح</button>
            </div>
        </form>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">قائمة الإصلاحات</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped table-hover">
            <thead>
                <tr>
                    <th>رقم</th>
                    <th>العميل</th>
                    <th>الآلة</th>
                    <th>المشكلة</th>
                    <th>الحالة</th>
                    <th>تاريخ الاستلام</th>
                    <th>تاريخ التسليم</th>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <th>الإجراءات</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($repairs as $r): ?>
                    <tr>
                        <td><?php echo e($r['id']); ?></td>
                        <td><?php echo e($r['client_name']); ?></td>
                        <td>
                            <?php
                            // ترجمة نوع الآلة إلى العربية لعرضها في الجدول
                            $typeLabel = '';
                            switch ($r['machine_type']) {
                                case 'pump':
                                    $typeLabel = 'طرمبة';
                                    break;
                                case 'injector':
                                    $typeLabel = 'رشاش';
                                    break;
                                default:
                                    $typeLabel = 'أخرى';
                            }
                            echo e($typeLabel);
                            ?>
                        </td>
                        <td><?php echo e($r['problem']); ?></td>
                        <td><?php echo e($r['status']); ?></td>
                        <td><?php echo e($r['receive_date']); ?></td>
                        <td><?php echo e($r['delivery_date']); ?></td>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <td>
                                <a href="repair_edit.php?id=<?php echo e($r['id']); ?>" class="btn btn-sm btn-warning">تعديل</a>
                                <a href="repairs.php?action=delete&id=<?php echo e($r['id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا الإصلاح؟');">حذف</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($repairs)): ?>
                    <tr>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <td colspan="8" class="text-center">لا توجد إصلاحات مسجلة</td>
                        <?php else: ?>
                            <td colspan="7" class="text-center">لا توجد إصلاحات مسجلة</td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Close container and load scripts
echo "</div>\n";
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>