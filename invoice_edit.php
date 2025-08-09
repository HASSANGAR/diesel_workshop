<?php
// invoice_edit.php - allows admin to edit an existing invoice
require_once 'config.php';
// Only admins can access this page
ensure_logged_in('admin');

// Get invoice ID from query parameters
$invoice_id = $_GET['id'] ?? '';
if (!$invoice_id) {
    // No invoice specified, redirect back to invoices list
    header('Location: invoices.php');
    exit();
}

// Fetch the invoice record
$stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ?');
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();
if (!$invoice) {
    // Invoice not found
    header('Location: invoices.php');
    exit();
}

// Fetch all products for dropdown options (name, type, price, stock)
$allProducts = $pdo->query('SELECT id, name, type, price, stock FROM products ORDER BY name')->fetchAll();

// Fetch current invoice items along with product details
$itemsStmt = $pdo->prepare('SELECT ii.id AS item_id, ii.product_id, ii.quantity, ii.price, p.name, p.type
                            FROM invoice_items ii
                            JOIN products p ON ii.product_id = p.id
                            WHERE ii.invoice_id = ?');
$itemsStmt->execute([$invoice_id]);
$invoiceItems = $itemsStmt->fetchAll();

// Handle update submission
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_invoice') {
    // Sanitize discount value
    $discount = 0;
    if (isset($_POST['discount']) && is_numeric($_POST['discount'])) {
        $discount = (float)$_POST['discount'];
        if ($discount < 0) {
            $discount = 0;
        }
    }

    // Revert stock for all existing invoice items
    foreach ($invoiceItems as $oldItem) {
        $revertStmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
        $revertStmt->execute([$oldItem['quantity'], $oldItem['product_id']]);
    }
    // Delete old invoice items
    $delStmt = $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = ?');
    $delStmt->execute([$invoice_id]);

    // Now process new items from the form
    $total = 0;
    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    // We assume both arrays are aligned
    foreach ($product_ids as $idx => $pid) {
        $pid = (int)$pid;
        $qty = isset($quantities[$idx]) ? (int)$quantities[$idx] : 0;
        if ($pid > 0 && $qty > 0) {
            // Fetch current price and stock
            $pStmt = $pdo->prepare('SELECT price, stock FROM products WHERE id = ?');
            $pStmt->execute([$pid]);
            $prod = $pStmt->fetch();
            if ($prod) {
                $price = $prod['price'];
                // Insert new item
                $itemIns = $pdo->prepare('INSERT INTO invoice_items (invoice_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
                $itemIns->execute([$invoice_id, $pid, $qty, $price]);
                // Decrease stock by quantity
                $updateStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
                $updateStock->execute([$qty, $pid]);
                $total += $price * $qty;
            }
        }
    }
    // Apply discount
    $finalTotal = $total - $discount;
    if ($finalTotal < 0) {
        $finalTotal = 0;
    }
    // Update invoice record
    $updateInvoice = $pdo->prepare('UPDATE invoices SET total = ?, discount = ? WHERE id = ?');
    $updateInvoice->execute([$finalTotal, $discount, $invoice_id]);
    // Set success message and refresh invoice items
    $msg = 'تم تحديث الفاتورة بنجاح';
    // Refresh invoice and items after update
    // Fetch updated invoice
    $stmt->execute([$invoice_id]);
    $invoice = $stmt->fetch();
    // Fetch updated items
    $itemsStmt->execute([$invoice_id]);
    $invoiceItems = $itemsStmt->fetchAll();
}

include 'header.php';
?>
<h2 class="mt-2">تعديل الفاتورة رقم <?php echo e($invoice_id); ?></h2>

<?php if ($msg): ?>
    <div class="alert alert-success"><?php echo e($msg); ?></div>
<?php endif; ?>

<div class="card mt-3">
    <div class="card-header">تفاصيل الفاتورة</div>
    <div class="card-body">
        <form method="post" action="">
            <input type="hidden" name="action" value="update_invoice">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">العميل</label>
                    <input type="text" class="form-control" value="<?php echo e($invoice['client_id']); ?>" disabled>
                </div>
                <div class="col-md-4">
                    <label class="form-label">رقم الإصلاح</label>
                    <input type="text" class="form-control" value="<?php echo e($invoice['repair_id']); ?>" disabled>
                </div>
                <div class="col-md-4">
                    <label class="form-label">التاريخ</label>
                    <input type="text" class="form-control" value="<?php echo e($invoice['invoice_date']); ?>" disabled>
                </div>
            </div>
            <hr>
            <h5>العناصر الحالية</h5>
            <div id="itemRows">
                <?php if (!empty($invoiceItems)): ?>
                    <?php foreach ($invoiceItems as $itIndex => $item): ?>
                        <div class="row g-3 mb-2 item-row">
                            <div class="col-md-6">
                                <select name="product_id[]" class="form-select" required>
                                    <option value="">-- اختر منتجاً أو خدمة --</option>
                                    <?php foreach ($allProducts as $p): ?>
                                        <option value="<?php echo e($p['id']); ?>" <?php echo $p['id'] == $item['product_id'] ? 'selected' : ''; ?>><?php echo e($p['name']); ?> (<?php echo e($p['type']); ?> | <?php echo number_format($p['price'],2); ?> ج.م)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="number" name="quantity[]" class="form-control" min="1" value="<?php echo e($item['quantity']); ?>" required>
                            </div>
                            <div class="col-md-2 d-flex align-items-center">
                                <button type="button" class="btn btn-danger btn-sm remove-row">حذف</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- If no items exist, provide one empty row -->
                    <div class="row g-3 mb-2 item-row">
                        <div class="col-md-6">
                            <select name="product_id[]" class="form-select" required>
                                <option value="">-- اختر منتجاً أو خدمة --</option>
                                <?php foreach ($allProducts as $p): ?>
                                    <option value="<?php echo e($p['id']); ?>"><?php echo e($p['name']); ?> (<?php echo e($p['type']); ?> | <?php echo number_format($p['price'],2); ?> ج.م)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="number" name="quantity[]" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-md-2 d-flex align-items-center">
                            <button type="button" class="btn btn-danger btn-sm remove-row">حذف</button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <button type="button" id="addRow" class="btn btn-secondary btn-sm">إضافة عنصر آخر</button>
            <div class="row g-3 mt-3">
                <div class="col-md-4">
                    <label class="form-label">الخصم (جنيه مصري)</label>
                    <input type="number" name="discount" class="form-control" min="0" step="0.01" value="<?php echo e($invoice['discount']); ?>">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary">تحديث الفاتورة</button>
                <a href="invoices.php" class="btn btn-secondary">العودة لقائمة الفواتير</a>
            </div>
        </form>
    </div>
</div>

<?php
echo "</div>\n";
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// JavaScript for dynamically adding/removing item rows on edit page
document.getElementById('addRow').addEventListener('click', function() {
    const container = document.getElementById('itemRows');
    const template = container.querySelector('.item-row');
    const newRow = template.cloneNode(true);
    // Reset selection and quantity
    const select = newRow.querySelector('select');
    select.selectedIndex = 0;
    const qtyInput = newRow.querySelector('input[type="number"]');
    qtyInput.value = 1;
    container.appendChild(newRow);
});
// Event delegation to remove rows
document.getElementById('itemRows').addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-row')) {
        const rows = document.querySelectorAll('.item-row');
        if (rows.length > 1) {
            e.target.closest('.item-row').remove();
        }
    }
});
</script>
</body>
</html>