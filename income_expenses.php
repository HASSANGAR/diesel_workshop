<?php
require_once 'config.php';
ensure_logged_in('admin');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record') {
    $type = $_POST['type'] ?? 'expense';
    $amount = (float)($_POST['amount'] ?? 0);
    // تمت إزالة خانة الفئة؛ نتركها فارغة عند الإدخال
    $category = '';
    $description = trim($_POST['description'] ?? '');
    $date = $_POST['date'] ?? date('Y-m-d');
    if ($amount > 0) {
        $stmt = $pdo->prepare('INSERT INTO income_expenses (type, amount, category, description, date) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$type, $amount, $category, $description, $date]);
        header('Location: income_expenses.php');
        exit();
    }
}

// Fetch records
$records = $pdo->query('SELECT * FROM income_expenses ORDER BY date DESC')->fetchAll();

// Totals
$totalInc = $pdo->query("SELECT IFNULL(SUM(amount),0) FROM income_expenses WHERE type='income'")->fetchColumn();
$totalExp = $pdo->query("SELECT IFNULL(SUM(amount),0) FROM income_expenses WHERE type='expense'")->fetchColumn();
$net = $totalInc - $totalExp;

include 'header.php';
?>
<h2 class="mt-2">الإيرادات والمصروفات</h2>

<div class="row g-4 my-3">
    <div class="col-sm-4">
    <div class="card bg-success text-white">
            <div class="card-body">
            <h5>إجمالي الإيرادات</h5>
                <p class="fs-3"><?php echo number_format($totalInc,2); ?> ج.م</p>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <h5>إجمالي المصروفات</h5>
                <p class="fs-3"><?php echo number_format($totalExp,2); ?> ج.م</p>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5>صافي الربح</h5>
                <p class="fs-3"><?php echo number_format($net,2); ?> ج.م</p>
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">تسجيل إيراد/مصروف</div>
    <div class="card-body">
        <form method="post" action="">
            <input type="hidden" name="action" value="record">
            <div class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">النوع</label>
                    <select name="type" class="form-select">
                        <option value="income">إيراد</option>
                        <option value="expense">مصروف</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">المبلغ</label>
                    <input type="number" step="0.01" min="0" name="amount" class="form-control" required>
                </div>
                <!-- تمت إزالة خانة الفئة -->
                <div class="col-md-3">
                    <label class="form-label">التاريخ</label>
                    <input type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-10">
                    <label class="form-label">الوصف</label>
                    <input type="text" name="description" class="form-control">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">تسجيل</button>
            </div>
        </form>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">سجلات الإيرادات والمصروفات</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped table-hover">
            <thead>
                <tr><th>التاريخ</th><th>النوع</th><th>المبلغ</th><th>الوصف</th></tr>
            </thead>
            <tbody>
                <?php foreach ($records as $rec): ?>
                    <tr>
                        <td><?php echo e($rec['date']); ?></td>
                        <td><?php echo e($rec['type']); ?></td>
                        <td><?php echo number_format($rec['amount'],2); ?></td>
                        <td><?php echo e($rec['description']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($records)): ?>
                    <tr><td colspan="4" class="text-center">لا توجد سجلات</td></tr>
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