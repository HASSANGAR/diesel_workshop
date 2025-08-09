<?php
require_once 'config.php';
ensure_logged_in();

// Fetch repairs available for invoicing (those not yet invoiced)
$repairsForInvoice = $pdo->query(
    "SELECT r.id, c.name AS client_name, r.machine_type, r.receive_date
     FROM repairs r
     JOIN clients c ON r.client_id = c.id
     WHERE r.id NOT IN (SELECT repair_id FROM invoices)
     ORDER BY r.receive_date DESC"
)->fetchAll();

// Fetch all products for selection (services and parts)
$allProducts = $pdo->query('SELECT id, name, type, price, stock FROM products ORDER BY name')->fetchAll();

// Handle invoice creation (admin only)
$msg = '';
// Handle invoice deletion (admin only)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id']) && $_SESSION['role'] === 'admin') {
    $delId = (int)$_GET['id'];
    // Fetch invoice and items
    $invStmtDel = $pdo->prepare('SELECT repair_id FROM invoices WHERE id=?');
    $invStmtDel->execute([$delId]);
    $invRow = $invStmtDel->fetch();
    if ($invRow) {
        // Fetch invoice items
        $itemsStmtDel = $pdo->prepare('SELECT product_id, quantity FROM invoice_items WHERE invoice_id=?');
        $itemsStmtDel->execute([$delId]);
        $itemsDel = $itemsStmtDel->fetchAll();
        // Revert stock for each item
        foreach ($itemsDel as $it) {
            $upd = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            $upd->execute([$it['quantity'], $it['product_id']]);
        }
        // Delete invoice items
        $delItems = $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = ?');
        $delItems->execute([$delId]);
        // Delete payments related to invoice
        $delPays = $pdo->prepare('DELETE FROM payments WHERE invoice_id = ?');
        $delPays->execute([$delId]);
        // Delete invoice
        $delInv = $pdo->prepare('DELETE FROM invoices WHERE id = ?');
        $delInv->execute([$delId]);
        $msg = 'تم حذف الفاتورة بنجاح';
    }
    // Redirect back to invoices list (preserve client_id filter if exists)
    $redirectUrl = 'invoices.php';
    if (isset($_GET['client_id'])) {
        $redirectUrl .= '?client_id=' . (int)$_GET['client_id'];
    }
    header('Location: ' . $redirectUrl);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_invoice' && $_SESSION['role'] === 'admin') {
    $repair_id = $_POST['repair_id'] ?? '';
    if ($repair_id) {
        // Determine client id from repair
        $stmt = $pdo->prepare('SELECT client_id FROM repairs WHERE id=?');
        $stmt->execute([$repair_id]);
        $row = $stmt->fetch();
        if ($row) {
            $client_id = $row['client_id'];
            $invoice_date = date('Y-m-d');
            // Create invoice row first with total=0
            $invStmt = $pdo->prepare('INSERT INTO invoices (repair_id, client_id, invoice_date, total, paid_amount) VALUES (?, ?, ?, 0, 0)');
            $invStmt->execute([$repair_id, $client_id, $invoice_date]);
            $invoice_id = $pdo->lastInsertId();
            $total = 0;
            // handle items arrays
            if (!empty($_POST['product_id']) && is_array($_POST['product_id'])) {
                $product_ids = $_POST['product_id'];
                $quantities = $_POST['quantity'];
                foreach ($product_ids as $idx => $pid) {
                    $qty = (int)$quantities[$idx];
                    if ($pid && $qty > 0) {
                        // fetch price and check stock
                        $prodStmt = $pdo->prepare('SELECT price, stock FROM products WHERE id=?');
                        $prodStmt->execute([$pid]);
                        $prod = $prodStmt->fetch();
                        if ($prod) {
                            $price = $prod['price'];
                            // Insert invoice item
                            $itemStmt = $pdo->prepare('INSERT INTO invoice_items (invoice_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
                            $itemStmt->execute([$invoice_id, $pid, $qty, $price]);
                            $total += $price * $qty;
                            // Update product stock (for parts only)
                            $upd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id=?');
                            $upd->execute([$qty, $pid]);
                        }
                    }
                }
            }
            // Add items from repair_parts automatically (if any)
            $repairParts = $pdo->prepare('SELECT rp.product_id, rp.quantity, p.price FROM repair_parts rp JOIN products p ON rp.product_id = p.id WHERE rp.repair_id=?');
            $repairParts->execute([$repair_id]);
            foreach ($repairParts as $part) {
                // Insert into invoice_items; price from product
                $itemStmt = $pdo->prepare('INSERT INTO invoice_items (invoice_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
                $itemStmt->execute([$invoice_id, $part['product_id'], $part['quantity'], $part['price']]);
                $total += $part['price'] * $part['quantity'];
            }
            // Apply discount if provided
            $discount = 0;
            if (isset($_POST['discount']) && is_numeric($_POST['discount'])) {
                $discount = (float)$_POST['discount'];
                if ($discount < 0) {
                    $discount = 0;
                }
            }
            // Final total after discount (ensure not negative)
            $finalTotal = $total - $discount;
            if ($finalTotal < 0) {
                $finalTotal = 0;
            }
            // Update invoice total and discount columns
            $updInv = $pdo->prepare('UPDATE invoices SET total=?, discount=? WHERE id=?');
            $updInv->execute([$finalTotal, $discount, $invoice_id]);
            $msg = 'تم إنشاء الفاتورة بنجاح (رقم #' . $invoice_id . ')';
        } else {
            $msg = 'الرجاء اختيار إصلاح صالح.';
        }
    } else {
        $msg = 'يرجى اختيار إصلاح لإصدار الفاتورة.';
    }
}

// Determine if filtering by client
$clientFilter = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;
if ($clientFilter) {
    $stmtInv = $pdo->prepare(
        "SELECT i.id, i.invoice_date, i.total, i.paid_amount, c.name AS client_name, r.id AS repair_id
         FROM invoices i
         JOIN clients c ON i.client_id = c.id
         JOIN repairs r ON i.repair_id = r.id
         WHERE i.client_id = ?
         ORDER BY i.invoice_date DESC"
    );
    $stmtInv->execute([$clientFilter]);
    $invoices = $stmtInv->fetchAll();
} else {
    $invoices = $pdo->query(
        "SELECT i.id, i.invoice_date, i.total, i.paid_amount, c.name AS client_name, r.id AS repair_id
         FROM invoices i
         JOIN clients c ON i.client_id = c.id
         JOIN repairs r ON i.repair_id = r.id
         ORDER BY i.invoice_date DESC"
    )->fetchAll();
}

include 'header.php';
?>
<h2 class="mt-2">الفواتير</h2>

<?php if ($msg): ?>
    <div class="alert alert-info"><?php echo e($msg); ?></div>
<?php endif; ?>

<?php if ($_SESSION['role'] === 'admin'): ?>
<div class="card mt-3">
    <div class="card-header">إنشاء فاتورة جديدة</div>
    <div class="card-body">
        <form method="post" action="">
            <input type="hidden" name="action" value="create_invoice">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">اختيار إصلاح</label>
                    <select name="repair_id" class="form-select" required>
                        <option value="">-- اختر إصلاحاً --</option>
                        <?php foreach ($repairsForInvoice as $rep): ?>
                            <option value="<?php echo e($rep['id']); ?>">#<?php echo e($rep['id']); ?> - <?php echo e($rep['client_name']); ?> (<?php echo e($rep['machine_type']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <hr>
            <h5>إضافة قطع / خدمات</h5>
            <div id="productRows">
                <div class="row g-3 mb-2 product-row">
                    <div class="col-md-6">
                        <select name="product_id[]" class="form-select">
                            <option value="">-- اختر منتجاً أو خدمة --</option>
                            <?php foreach ($allProducts as $p): ?>
                                <option value="<?php echo e($p['id']); ?>"><?php echo e($p['name']); ?> (<?php echo e($p['type']); ?> | <?php echo number_format($p['price'],2); ?> ج.م)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="quantity[]" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-md-2 d-flex align-items-center">
                        <button type="button" class="btn btn-danger btn-sm remove-row">حذف</button>
                    </div>
                </div>
            </div>
            <button type="button" id="addRow" class="btn btn-secondary btn-sm">إضافة منتج آخر</button>

            <!-- Discount input -->
            <div class="row g-3 mt-3">
                <div class="col-md-4">
                    <label class="form-label">خصم (جنيه مصري)</label>
                    <input type="number" name="discount" class="form-control" min="0" step="0.01" value="0">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">إنشاء الفاتورة</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card mt-4">
    <div class="card-header">قائمة الفواتير</div>
    <div class="card-body p-0">
        <table class="table mb-0 table-striped table-hover">
            <thead>
                <tr>
                    <th>رقم</th>
                    <th>التاريخ</th>
                    <th>العميل</th>
                    <th>رقم الإصلاح</th>
                    <th>الإجمالي</th>
                    <th>المدفوع</th>
                    <th>المستحق</th>
                    <th>طباعة</th>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <th>تعديل</th>
                        <th>حذف</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td><?php echo e($inv['id']); ?></td>
                        <td><?php echo e($inv['invoice_date']); ?></td>
                        <td><?php echo e($inv['client_name']); ?></td>
                        <td><?php echo e($inv['repair_id']); ?></td>
                        <td><?php echo number_format($inv['total'], 2); ?></td>
                        <td><?php echo number_format($inv['paid_amount'], 2); ?></td>
                        <td><?php echo number_format($inv['total'] - $inv['paid_amount'], 2); ?></td>
                        <td><a href="invoice_print.php?id=<?php echo e($inv['id']); ?>" target="_blank" class="btn btn-sm btn-secondary">طباعة</a></td>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <td><a href="invoice_edit.php?id=<?php echo e($inv['id']); ?>" class="btn btn-sm btn-warning">تعديل</a></td>
                            <td><a href="invoices.php?action=delete&id=<?php echo e($inv['id']); ?><?php echo isset($clientFilter) && $clientFilter ? '&client_id=' . $clientFilter : ''; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف الفاتورة؟');">حذف</a></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($invoices)): ?>
                    <tr>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <td colspan="9" class="text-center">لا توجد فواتير</td>
                        <?php else: ?>
                            <td colspan="8" class="text-center">لا توجد فواتير</td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
echo "</div>\n";
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// JavaScript for dynamically adding/removing product rows
document.getElementById('addRow').addEventListener('click', function() {
    const container = document.getElementById('productRows');
    const newRow = container.querySelector('.product-row').cloneNode(true);
    // Reset values
    newRow.querySelector('select').selectedIndex = 0;
    newRow.querySelector('input[type="number"]').value = 1;
    container.appendChild(newRow);
});
// Event delegation for removing rows
document.getElementById('productRows').addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-row')) {
        const rows = document.querySelectorAll('.product-row');
        if (rows.length > 1) {
            e.target.closest('.product-row').remove();
        }
    }
});
</script>
</body>
</html>