<?php
// supplier_debts.php – manage debts for a specific supplier
require_once 'config.php';
ensure_logged_in('admin');

// Get supplier id from query
$supplierId = isset($_GET['supplier_id']) ? (int)$_GET['supplier_id'] : 0;
if (!$supplierId) {
    header('Location: suppliers.php');
    exit();
}
// Fetch supplier info
$stmtSup = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
$stmtSup->execute([$supplierId]);
$supplier = $stmtSup->fetch();
if (!$supplier) {
    header('Location: suppliers.php');
    exit();
}

// Determine if editing a specific debt
$isEdit = false;
$editDebt = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['debt_id'])) {
    $isEdit = true;
    $dStmt = $pdo->prepare('SELECT * FROM supplier_debts WHERE id = ? AND supplier_id = ?');
    $dStmt->execute([(int)$_GET['debt_id'], $supplierId]);
    $editDebt = $dStmt->fetch();
    if (!$editDebt) {
        $isEdit = false;
    }
}

// Handle deletion of debt
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['debt_id'])) {
    $debtIdDel = (int)$_GET['debt_id'];
    // Delete payments first (cascade also works but just in case)
    $delPay = $pdo->prepare('DELETE FROM supplier_payments WHERE supplier_debt_id = ?');
    $delPay->execute([$debtIdDel]);
    // Delete debt
    $delDebt = $pdo->prepare('DELETE FROM supplier_debts WHERE id = ? AND supplier_id = ?');
    $delDebt->execute([$debtIdDel, $supplierId]);
    header('Location: supplier_debts.php?supplier_id=' . $supplierId);
    exit();
}

// Handle add new or update debt
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'record_debt') {
        $amount = (float)($_POST['amount'] ?? 0);
        $date = $_POST['date'] ?? date('Y-m-d');
        $desc = trim($_POST['description'] ?? '');
        if ($amount > 0) {
            $ins = $pdo->prepare('INSERT INTO supplier_debts (supplier_id, amount, paid_amount, date, description) VALUES (?,?,?,?,?)');
            $ins->execute([$supplierId, $amount, 0, $date, $desc]);
        }
        header('Location: supplier_debts.php?supplier_id=' . $supplierId);
        exit();
    }
    if (isset($_POST['action']) && $_POST['action'] === 'update_debt' && isset($_POST['debt_id'])) {
        $debtId = (int)$_POST['debt_id'];
        $amount = (float)($_POST['amount'] ?? 0);
        $date = $_POST['date'] ?? date('Y-m-d');
        $desc = trim($_POST['description'] ?? '');
        if ($amount > 0) {
            // Ensure we don't set amount less than paid amount
            // Fetch current paid_amount
            $pStmt = $pdo->prepare('SELECT paid_amount FROM supplier_debts WHERE id=? AND supplier_id=?');
            $pStmt->execute([$debtId, $supplierId]);
            $curr = $pStmt->fetch();
            if ($curr) {
                $paidAmt = (float)$curr['paid_amount'];
                if ($amount < $paidAmt) {
                    $amount = $paidAmt;
                }
            }
            $upd = $pdo->prepare('UPDATE supplier_debts SET amount=?, date=?, description=? WHERE id=? AND supplier_id=?');
            $upd->execute([$amount, $date, $desc, $debtId, $supplierId]);
        }
        header('Location: supplier_debts.php?supplier_id=' . $supplierId);
        exit();
    }
    if (isset($_POST['action']) && $_POST['action'] === 'pay' && isset($_POST['debt_id'])) {
        $debtId = (int)$_POST['debt_id'];
        $amount = (float)($_POST['amount'] ?? 0);
        $date = $_POST['date'] ?? date('Y-m-d');
        if ($amount > 0) {
            // Fetch current due
            $dStmt2 = $pdo->prepare('SELECT amount, paid_amount FROM supplier_debts WHERE id=? AND supplier_id=?');
            $dStmt2->execute([$debtId, $supplierId]);
            $row = $dStmt2->fetch();
            if ($row) {
                $due = $row['amount'] - $row['paid_amount'];
                if ($amount > $due) {
                    $amount = $due;
                }
                // Insert payment
                $payIns = $pdo->prepare('INSERT INTO supplier_payments (supplier_debt_id, amount, date) VALUES (?,?,?)');
                $payIns->execute([$debtId, $amount, $date]);
                // Update paid_amount
                $updateDebt = $pdo->prepare('UPDATE supplier_debts SET paid_amount = paid_amount + ? WHERE id=?');
                $updateDebt->execute([$amount, $debtId]);
            }
        }
        header('Location: supplier_debts.php?supplier_id=' . $supplierId);
        exit();
    }
}

// Fetch debts for this supplier
$debtsStmt = $pdo->prepare('SELECT * FROM supplier_debts WHERE supplier_id = ? ORDER BY date DESC');
$debtsStmt->execute([$supplierId]);
$debts = $debtsStmt->fetchAll();

include 'header.php';
?>
<h2 class="mt-2">ديون المورد: <?php echo e($supplier['name']); ?></h2>

<!-- Form for adding or editing debt -->
<div class="card mt-3">
    <div class="card-header">
        <?php echo $isEdit ? 'تعديل دين' : 'إضافة دين جديد'; ?>
    </div>
    <div class="card-body">
        <form method="post" action="">
            <?php if ($isEdit): ?>
                <input type="hidden" name="action" value="update_debt">
                <input type="hidden" name="debt_id" value="<?php echo e($editDebt['id']); ?>">
            <?php else: ?>
                <input type="hidden" name="action" value="record_debt">
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">المبلغ (ج.م)</label>
                    <input type="number" name="amount" class="form-control" min="0" step="0.01" required value="<?php echo e($isEdit ? $editDebt['amount'] : ''); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">التاريخ</label>
                    <input type="date" name="date" class="form-control" value="<?php echo e($isEdit ? $editDebt['date'] : date('Y-m-d')); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">الوصف</label>
                    <input type="text" name="description" class="form-control" value="<?php echo e($isEdit ? $editDebt['description'] : ''); ?>">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'تحديث' : 'إضافة'; ?></button>
                <?php if ($isEdit): ?>
                    <a href="supplier_debts.php?supplier_id=<?php echo e($supplierId); ?>" class="btn btn-secondary ms-2">إلغاء</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- List of debts -->
<div class="card mt-4">
    <div class="card-header">قائمة الديون</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped table-hover">
            <thead>
                <tr><th>التاريخ</th><th>المبلغ</th><th>المدفوع</th><th>المستحق</th><th>الوصف</th><th>الإجراءات</th></tr>
            </thead>
            <tbody>
                <?php foreach ($debts as $d): ?>
                    <?php $due = $d['amount'] - $d['paid_amount']; ?>
                    <tr>
                        <td><?php echo e($d['date']); ?></td>
                        <td><?php echo number_format($d['amount'],2); ?></td>
                        <td><?php echo number_format($d['paid_amount'],2); ?></td>
                        <td><?php echo number_format($due,2); ?></td>
                        <td><?php echo e($d['description']); ?></td>
                        <td>
                            <form method="post" class="d-inline-block" style="gap:0.5rem;" action="">
                                <input type="hidden" name="action" value="pay">
                                <input type="hidden" name="debt_id" value="<?php echo e($d['id']); ?>">
                                <input type="number" step="0.01" min="0" max="<?php echo e($due); ?>" name="amount" class="form-control form-control-sm d-inline-block" style="width:80px" placeholder="المبلغ" required>
                                <input type="date" name="date" class="form-control form-control-sm d-inline-block" style="width:120px" value="<?php echo date('Y-m-d'); ?>" required>
                                <button type="submit" class="btn btn-sm btn-primary">دفع</button>
                            </form>
                            <a href="supplier_debts.php?supplier_id=<?php echo e($supplierId); ?>&action=edit&debt_id=<?php echo e($d['id']); ?>" class="btn btn-sm btn-warning">تعديل</a>
                            <a href="supplier_debts.php?supplier_id=<?php echo e($supplierId); ?>&action=delete&debt_id=<?php echo e($d['id']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من الحذف؟');">حذف</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($debts)): ?>
                    <tr><td colspan="6" class="text-center">لا توجد ديون</td></tr>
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