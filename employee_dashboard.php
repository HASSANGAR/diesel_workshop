<?php
require_once 'config.php';
ensure_logged_in('employee');

// Fetch counts of repairs by status
$stmtPending = $pdo->prepare("SELECT COUNT(*) FROM repairs WHERE status='pending'");
$stmtPending->execute();
$countPending = $stmtPending->fetchColumn();

$stmtCompleted = $pdo->prepare("SELECT COUNT(*) FROM repairs WHERE status='completed'");
$stmtCompleted->execute();
$countCompleted = $stmtCompleted->fetchColumn();

$stmtNotRepaired = $pdo->prepare("SELECT COUNT(*) FROM repairs WHERE status='not_repaired'");
$stmtNotRepaired->execute();
$countNotRepaired = $stmtNotRepaired->fetchColumn();

// List repairs for quick view
$repairsStmt = $pdo->query(
    "SELECT r.id, c.name as client_name, r.machine_type, r.problem, r.status, r.receive_date, r.delivery_date
     FROM repairs r
     JOIN clients c ON r.client_id = c.id
     ORDER BY r.receive_date DESC LIMIT 10"
);
$recentRepairs = $repairsStmt->fetchAll();

include 'header.php';
?>
<h1 class="mt-2">لوحة تحكم الموظف</h1>

<div class="row g-4 my-3">
    <div class="col-sm-4">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <h5 class="card-title">الإصلاحات المعلقة</h5>
                <p class="card-text fs-3"><?php echo e($countPending); ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">الإصلاحات المكتملة</h5>
                <p class="card-text fs-3"><?php echo e($countCompleted); ?></p>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <h5 class="card-title">غير مُصلحة</h5>
                <p class="card-text fs-3"><?php echo e($countNotRepaired); ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">أحدث الإصلاحات</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped">
            <thead><tr><th>رقم</th><th>العميل</th><th>الآلة</th><th>المشكلة</th><th>الحالة</th><th>تاريخ الاستلام</th><th>تاريخ التسليم</th></tr></thead>
            <tbody>
                <?php foreach ($recentRepairs as $r): ?>
                    <tr>
                        <td><?php echo e($r['id']); ?></td>
                        <td><?php echo e($r['client_name']); ?></td>
                        <td><?php echo e($r['machine_type']); ?></td>
                        <td><?php echo e($r['problem']); ?></td>
                        <td><?php echo e($r['status']); ?></td>
                        <td><?php echo e($r['receive_date']); ?></td>
                        <td><?php echo e($r['delivery_date']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recentRepairs)): ?>
                    <tr><td colspan="7" class="text-center">لا توجد إصلاحات</td></tr>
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