<?php
require_once 'config.php';
ensure_logged_in('admin');

// Fetch counts and sums
$totalClients = $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
$totalRepairs = $pdo->query('SELECT COUNT(*) FROM repairs')->fetchColumn();
$totalInvoices = $pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn();
$totalPaidAmount = $pdo->query('SELECT IFNULL(SUM(paid_amount),0) FROM invoices')->fetchColumn();
$sumIncome = $pdo->query("SELECT IFNULL(SUM(amount),0) FROM income_expenses WHERE type='income'")->fetchColumn();
$sumExpense = $pdo->query("SELECT IFNULL(SUM(amount),0) FROM income_expenses WHERE type='expense'")->fetchColumn();

// اجمالي الإيرادات في لوحة التحكم ينبغي أن يعكس المدفوعات من الفواتير فقط.
// لا نضيف الإيرادات المسجلة في صفحة الإيرادات/المصروفات إلى هذا المجموع لأن ذلك يتم احتسابه هناك.
// ومع ذلك، يبقى صافي الربح شاملاً لكل الإيرادات (مدفوعات العملاء + إيرادات أخرى) مطروحاً منها المصروفات.
$totalIncome = $totalPaidAmount;
$netProfit = ($totalPaidAmount + $sumIncome) - $sumExpense;

// Most used products
$mostUsedStmt = $pdo->query(
    "SELECT p.name, SUM(ii.quantity) AS total_used
     FROM invoice_items ii
     JOIN products p ON ii.product_id = p.id
     GROUP BY ii.product_id
     ORDER BY total_used DESC
     LIMIT 5"
);
$mostUsed = $mostUsedStmt->fetchAll();

$lowStockStmt = $pdo->prepare('SELECT * FROM products WHERE stock <= ? ORDER BY stock ASC LIMIT 5');
// threshold of 8 or less is considered low stock
$lowStockStmt->execute([8]);
$lowStocks = $lowStockStmt->fetchAll();

// Profit analysis: daily (last 7 days), weekly (last 4 weeks), monthly (last 3 months)

// Daily
$dailyStmt = $pdo->query(
    "SELECT date, 
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS expense
     FROM income_expenses
     WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
     GROUP BY date ORDER BY date DESC"
);
$dailyStats = $dailyStmt->fetchAll();

// Weekly (group by year and week number)
$weeklyStmt = $pdo->query(
    "SELECT YEAR(date) AS year, WEEK(date, 1) AS week,
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS expense
     FROM income_expenses
     WHERE date >= DATE_SUB(CURDATE(), INTERVAL 28 DAY)
     GROUP BY year, week ORDER BY year DESC, week DESC"
);
$weeklyStats = $weeklyStmt->fetchAll();

// Monthly (group by year and month)
$monthlyStmt = $pdo->query(
    "SELECT YEAR(date) AS year, MONTH(date) AS month,
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS expense
     FROM income_expenses
     WHERE date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
     GROUP BY year, month ORDER BY year DESC, month DESC"
);
$monthlyStats = $monthlyStmt->fetchAll();

include 'header.php';
?>
<h1 class="mt-2">لوحة تحكم المدير</h1>

<div class="row g-4 my-3">
    <div class="col-sm-6 col-lg-4">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title">إجمالي الإيرادات</h5>
                <p class="card-text fs-3"><?php echo number_format($totalIncome, 2); ?> ج.م</p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title">إجمالي العملاء</h5>
                <p class="card-text fs-3"><?php echo e($totalClients); ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title">إجمالي الإصلاحات</h5>
                <p class="card-text fs-3"><?php echo e($totalRepairs); ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h5 class="card-title">إجمالي الفواتير</h5>
                <p class="card-text fs-3"><?php echo e($totalInvoices); ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card text-white bg-danger">
            <div class="card-body">
                <h5 class="card-title">صافي الربح</h5>
                <p class="card-text fs-3"><?php echo number_format($netProfit, 2); ?> ج.م</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
    <div class="card">
            <div class="card-header">أكثر المنتجات استخداماً</div>
            <div class="card-body p-0">
                <table class="table mb-0 table-striped">
                    <thead><tr><th>المنتج</th><th>الكمية المستخدمة</th></tr></thead>
                    <tbody>
                        <?php foreach ($mostUsed as $p): ?>
                            <tr><td><?php echo e($p['name']); ?></td><td><?php echo e($p['total_used']); ?></td></tr>
                        <?php endforeach; ?>
                <?php if (empty($mostUsed)): ?>
                            <tr><td colspan="2" class="text-center">لا توجد بيانات</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">تنبيه انخفاض المخزون (8 أو أقل)</div>
            <div class="card-body p-0">
                <table class="table mb-0 table-striped">
                    <thead><tr><th>المنتج</th><th>المخزون</th></tr></thead>
                    <tbody>
                        <?php foreach ($lowStocks as $p): ?>
                            <tr><td><?php echo e($p['name']); ?></td><td><?php echo e($p['stock']); ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (empty($lowStocks)): ?>
                            <tr><td colspan="2" class="text-center">لا توجد منتجات منخفضة</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 my-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">الإيرادات والمصروفات اليومية (آخر 7 أيام)</div>
            <div class="card-body p-0">
                <table class="table mb-0 table-striped">
                    <thead><tr><th>التاريخ</th><th>الإيرادات</th><th>المصروفات</th><th>الصافي</th></tr></thead>
                    <tbody>
                        <?php foreach ($dailyStats as $row): ?>
                            <?php $net = ($row['income'] ?? 0) - ($row['expense'] ?? 0); ?>
                            <tr>
                                <td><?php echo e($row['date']); ?></td>
                                <td><?php echo number_format($row['income'] ?? 0, 2); ?></td>
                                <td><?php echo number_format($row['expense'] ?? 0, 2); ?></td>
                                <td><?php echo number_format($net, 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                            <?php if (empty($dailyStats)): ?>
                            <tr><td colspan="4" class="text-center">لا توجد بيانات</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">الإيرادات والمصروفات الأسبوعية (آخر 4 أسابيع)</div>
            <div class="card-body p-0">
                <table class="table mb-0 table-striped">
                    <thead><tr><th>السنة</th><th>الأسبوع</th><th>الإيرادات</th><th>المصروفات</th><th>الصافي</th></tr></thead>
                    <tbody>
                        <?php foreach ($weeklyStats as $row): ?>
                            <?php $net = ($row['income'] ?? 0) - ($row['expense'] ?? 0); ?>
                            <tr>
                                <td><?php echo e($row['year']); ?></td>
                                <td><?php echo e($row['week']); ?></td>
                                <td><?php echo number_format($row['income'] ?? 0, 2); ?></td>
                                <td><?php echo number_format($row['expense'] ?? 0, 2); ?></td>
                                <td><?php echo number_format($net, 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($weeklyStats)): ?>
                            <tr><td colspan="5" class="text-center">لا توجد بيانات</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">الإيرادات والمصروفات الشهرية (آخر 3 أشهر)</div>
            <div class="card-body p-0">
                <table class="table mb-0 table-striped">
                    <thead><tr><th>السنة</th><th>الشهر</th><th>الإيرادات</th><th>المصروفات</th><th>الصافي</th></tr></thead>
                    <tbody>
                        <?php foreach ($monthlyStats as $row): ?>
                            <?php $net = ($row['income'] ?? 0) - ($row['expense'] ?? 0); ?>
                            <tr>
                                <td><?php echo e($row['year']); ?></td>
                                <td><?php echo e($row['month']); ?></td>
                                <td><?php echo number_format($row['income'] ?? 0, 2); ?></td>
                                <td><?php echo number_format($row['expense'] ?? 0, 2); ?></td>
                                <td><?php echo number_format($net, 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($monthlyStats)): ?>
                            <tr><td colspan="5" class="text-center">لا توجد بيانات</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Close container and body tags
echo "</div>\n";
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>