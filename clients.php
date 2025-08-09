<?php
require_once 'config.php';
ensure_logged_in();

// Determine if editing existing client
$isEdit = false;
$editClient = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $isEdit = true;
    $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
    $stmt->execute([$_GET['id']]);
    $editClient = $stmt->fetch();
    if (!$editClient) {
        $isEdit = false;
    }
}

// Handle delete action (admin only)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id']) && $_SESSION['role'] === 'admin') {
    $delStmt = $pdo->prepare('DELETE FROM clients WHERE id = ?');
    $delStmt->execute([$_GET['id']]);
    header('Location: clients.php');
    exit();
}

// Handle form submission (create or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role'] === 'admin') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    if ($name) {
        if (isset($_POST['client_id']) && $_POST['client_id']) {
            // Update existing
            $updateStmt = $pdo->prepare('UPDATE clients SET name=?, phone=?, address=?, notes=? WHERE id=?');
            $updateStmt->execute([$name, $phone, $address, $notes, $_POST['client_id']]);
            header('Location: clients.php');
            exit();
        } else {
            // Insert new
            $insertStmt = $pdo->prepare('INSERT INTO clients (name, phone, address, notes) VALUES (?, ?, ?, ?)');
            $insertStmt->execute([$name, $phone, $address, $notes]);
            header('Location: clients.php');
            exit();
        }
    }
}

// Fetch all clients along with invoice count
$clientsStmt = $pdo->query(
    "SELECT c.*, COUNT(i.id) AS invoice_count
     FROM clients c
     LEFT JOIN invoices i ON c.id = i.client_id
     GROUP BY c.id ORDER BY c.name"
);
$clients = $clientsStmt->fetchAll();

include 'header.php';
?>
<h2 class="mt-2">العملاء</h2>

<?php if ($_SESSION['role'] === 'admin'): ?>
<div class="card mt-3">
    <div class="card-header">
        <?php echo $isEdit ? 'تعديل عميل' : 'إضافة عميل جديد'; ?>
    </div>
    <div class="card-body">
        <form method="post" action="">
            <?php if ($isEdit): ?>
                <input type="hidden" name="client_id" value="<?php echo e($editClient['id']); ?>">
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">الاسم</label>
                    <input type="text" name="name" class="form-control" required value="<?php echo e($isEdit ? $editClient['name'] : ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">الهاتف</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo e($isEdit ? $editClient['phone'] : ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">العنوان</label>
                    <input type="text" name="address" class="form-control" value="<?php echo e($isEdit ? $editClient['address'] : ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">ملاحظات</label>
                    <input type="text" name="notes" class="form-control" value="<?php echo e($isEdit ? $editClient['notes'] : ''); ?>">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'تحديث' : 'إضافة'; ?></button>
                <?php if ($isEdit): ?>
                    <a href="clients.php" class="btn btn-secondary ms-2">إلغاء</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card mt-4">
    <div class="card-header">قائمة العملاء</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped table-hover">
            <thead>
                <tr><th>الاسم</th><th>الهاتف</th><th>العنوان</th><th>عدد الفواتير</th><th>ملاحظات</th><?php if ($_SESSION['role']==='admin'): ?><th>الإجراءات</th><?php endif; ?></tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><a href="invoices.php?client_id=<?php echo e($client['id']); ?>"><?php echo e($client['name']); ?></a></td>
                        <td><?php echo e($client['phone']); ?></td>
                        <td><?php echo e($client['address']); ?></td>
                        <td><?php echo e($client['invoice_count']); ?></td>
                        <td><?php echo e($client['notes']); ?></td>
                        <?php if ($_SESSION['role']==='admin'): ?>
                            <td>
                                <a class="btn btn-sm btn-warning" href="clients.php?action=edit&id=<?php echo e($client['id']); ?>">تعديل</a>
                                <a class="btn btn-sm btn-danger" href="clients.php?action=delete&id=<?php echo e($client['id']); ?>" onclick="return confirm('هل أنت متأكد؟');">حذف</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($clients)): ?>
                    <tr>
                        <?php if ($_SESSION['role']==='admin'): ?>
                            <td colspan="7" class="text-center">لا يوجد عملاء</td>
                        <?php else: ?>
                            <td colspan="6" class="text-center">لا يوجد عملاء</td>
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