<?php
// repair_edit.php – page for editing an existing repair
require_once 'config.php';
// Only administrators can edit repairs
ensure_logged_in('admin');

// Get repair id from query
$repairId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$repairId) {
    header('Location: repairs.php');
    exit();
}

// Fetch repair record
$stmt = $pdo->prepare('SELECT * FROM repairs WHERE id = ?');
$stmt->execute([$repairId]);
$repair = $stmt->fetch();
if (!$repair) {
    header('Location: repairs.php');
    exit();
}

// Fetch list of clients for selection
$clientsList = $pdo->query('SELECT id, name FROM clients ORDER BY name')->fetchAll();

// Handle update submission
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_repair') {
    $client_id = $_POST['client_id'] ?? $repair['client_id'];
    $machine_type = $_POST['machine_type'] ?? $repair['machine_type'];
    $problem = trim($_POST['problem'] ?? '');
    $status = $_POST['status'] ?? $repair['status'];
    $receive_date = $_POST['receive_date'] ?? $repair['receive_date'];
    $delivery_date = $_POST['delivery_date'] ?? $repair['delivery_date'];
    if ($client_id && $problem) {
        $upd = $pdo->prepare('UPDATE repairs SET client_id=?, machine_type=?, problem=?, status=?, receive_date=?, delivery_date=? WHERE id=?');
        $upd->execute([$client_id, $machine_type, $problem, $status, $receive_date, $delivery_date, $repairId]);
        $msg = 'تم تحديث طلب الإصلاح بنجاح';
        // refresh record
        $stmt->execute([$repairId]);
        $repair = $stmt->fetch();
    } else {
        $msg = 'يرجى تحديد عميل وشرح المشكلة';
    }
}

include 'header.php';
?>
<h2 class="mt-2">تعديل طلب الإصلاح رقم <?php echo e($repairId); ?></h2>

<?php if ($msg): ?>
    <div class="alert alert-info"><?php echo e($msg); ?></div>
<?php endif; ?>

<div class="card mt-3">
    <div class="card-header">بيانات الإصلاح</div>
    <div class="card-body">
        <form method="post" action="">
            <input type="hidden" name="action" value="update_repair">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">العميل</label>
                    <select name="client_id" class="form-select" required>
                        <?php foreach ($clientsList as $c): ?>
                            <option value="<?php echo e($c['id']); ?>" <?php echo $c['id'] == $repair['client_id'] ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">نوع الآلة</label>
                    <select name="machine_type" class="form-select" required>
                        <option value="pump" <?php echo $repair['machine_type']=='pump'?'selected':''; ?>>طرمبة</option>
                        <option value="injector" <?php echo $repair['machine_type']=='injector'?'selected':''; ?>>رشاش</option>
                        <option value="other" <?php echo $repair['machine_type']=='other'?'selected':''; ?>>أخرى</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-select" required>
                        <option value="pending" <?php echo $repair['status']=='pending'?'selected':''; ?>>قيد الانتظار</option>
                        <option value="completed" <?php echo $repair['status']=='completed'?'selected':''; ?>>مكتمل</option>
                        <option value="not repaired" <?php echo $repair['status']=='not repaired'?'selected':''; ?>>غير قابل للإصلاح</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">تاريخ الاستلام</label>
                    <input type="date" name="receive_date" class="form-control" value="<?php echo e($repair['receive_date']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">تاريخ التسليم (اختياري)</label>
                    <input type="date" name="delivery_date" class="form-control" value="<?php echo e($repair['delivery_date']); ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">وصف المشكلة</label>
                    <textarea name="problem" class="form-control" rows="3" required><?php echo e($repair['problem']); ?></textarea>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">تحديث</button>
                <a href="repairs.php" class="btn btn-secondary">عودة</a>
            </div>
        </form>
    </div>
</div>

<?php
echo "</div>\n";
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>