<?php
require_once 'config.php';
ensure_logged_in('admin');

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay') {
    $invoice_id = $_POST['invoice_id'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $date = $_POST['date'] ?? date('Y-m-d');
    if ($invoice_id && $amount > 0) {
        // Get invoice and client
        $stmt = $pdo->prepare('SELECT client_id, total, paid_amount FROM invoices WHERE id=?');
        $stmt->execute([$invoice_id]);
        $inv = $stmt->fetch();
        if ($inv) {
            $client_id = $inv['client_id'];
            $due = $inv['total'] - $inv['paid_amount'];
            if ($amount > $due) {
                $amount = $due;
            }
            // Insert payment record
            $payStmt = $pdo->prepare('INSERT INTO payments (invoice_id, client_id, amount, date) VALUES (?,?,?,?)');
            $payStmt->execute([$invoice_id, $client_id, $amount, $date]);
            // Update invoice paid_amount
            $upd = $pdo->prepare('UPDATE invoices SET paid_amount = paid_amount + ? WHERE id=?');
            $upd->execute([$amount, $invoice_id]);
            header('Location: debts.php');
            exit();
        }
    }
}

// Fetch outstanding invoices (due > 0)
$debts = $pdo->query(
    "SELECT i.id, i.invoice_date, i.total, i.paid_amount, c.name AS client_name
     FROM invoices i
     JOIN clients c ON i.client_id = c.id
     WHERE i.total > i.paid_amount
     ORDER BY i.invoice_date DESC"
)->fetchAll();

include 'header.php';
?>
<h2 class="mt-2">ديون العملاء والمدفوعات المستحقة</h2>

<div class="card mt-3">
    <div class="card-header">الفواتير غير المدفوعة</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped table-hover">
            <thead><tr><th>رقم الفاتورة</th><th>التاريخ</th><th>العميل</th><th>الإجمالي</th><th>المدفوع</th><th>المستحق</th><th>دفع</th></tr></thead>
            <tbody>
                <?php foreach ($debts as $d): ?>
                    <?php $due = $d['total'] - $d['paid_amount']; ?>
                    <tr>
                        <td><?php echo e($d['id']); ?></td>
                        <td><?php echo e($d['invoice_date']); ?></td>
                        <td><?php echo e($d['client_name']); ?></td>
                        <td><?php echo number_format($d['total'],2); ?></td>
                        <td><?php echo number_format($d['paid_amount'],2); ?></td>
                        <td><?php echo number_format($due,2); ?></td>
                        <td>
                            <form method="post" class="d-flex align-items-center" style="gap:0.5rem;">
                                <input type="hidden" name="action" value="pay">
                                <input type="hidden" name="invoice_id" value="<?php echo e($d['id']); ?>">
                        <input type="number" step="0.01" min="0" max="<?php echo e($due); ?>" name="amount" class="form-control form-control-sm" placeholder="المبلغ" required>
                                <input type="date" name="date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
                        <button type="submit" class="btn btn-sm btn-primary">دفع</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($debts)): ?>
                    <tr><td colspan="7" class="text-center">لا توجد مدفوعات مستحقة</td></tr>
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