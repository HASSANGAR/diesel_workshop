<?php
/*
 * Printable invoice view
 *
 * This script fetches an invoice along with its client details and invoice
 * items and renders a simple, printable page in Arabic.  It uses the
 * workshop settings defined in config.php (centre name and manager name) at
 * the top of the document.  A print button calls window.print() to allow
 * easy printing from the browser.  Access to this page requires a valid
 * login (either admin or employee).
 */
require_once 'config.php';
ensure_logged_in();

// Get invoice ID from query
$invoiceId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$invoiceId) {
    die('معرّف الفاتورة غير صالح');
}

// Fetch invoice and client details
$stmt = $pdo->prepare(
    "SELECT i.*, c.name AS client_name, c.phone AS client_phone, c.address AS client_address
     FROM invoices i
     JOIN clients c ON i.client_id = c.id
     WHERE i.id = ?"
);
$stmt->execute([$invoiceId]);
$invoice = $stmt->fetch();
if (!$invoice) {
    die('لم يتم العثور على الفاتورة.');
}

// Fetch items (products/services) associated with invoice
$itemsStmt = $pdo->prepare(
    "SELECT ii.quantity, ii.price, p.name, p.type
     FROM invoice_items ii
     JOIN products p ON ii.product_id = p.id
     WHERE ii.invoice_id = ?"
);
$itemsStmt->execute([$invoiceId]);
$items = $itemsStmt->fetchAll();

// Compute subtotal and discount
$subtotal = 0;
foreach ($items as $it) {
    $subtotal += $it['price'] * $it['quantity'];
}
$discount = (float)($invoice['discount'] ?? 0);
$totalAfterDiscount = $invoice['total'];
$paid = $invoice['paid_amount'];
$due = $totalAfterDiscount - $paid;

?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طباعة الفاتورة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <style>
        body {
            padding: 2rem;
            background: #fff;
        }
        .invoice-header {
            text-align: center;
            margin-bottom: 1rem;
        }
        .invoice-header h2 {
            margin: 0;
        }
        .table td, .table th {
            vertical-align: middle;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-header">
        <h2><?php echo e($centerName); ?></h2>
        <p><?php echo e($managerName); ?></p>
        <p>الهاتف: <?php echo e($centerPhone); ?></p>
        <hr>
    </div>
    <div class="row mb-3">
        <div class="col-md-6">
            <strong>رقم الفاتورة:</strong> <?php echo e($invoice['id']); ?><br>
            <strong>التاريخ:</strong> <?php echo e($invoice['invoice_date']); ?><br>
        </div>
        <div class="col-md-6">
            <strong>العميل:</strong> <?php echo e($invoice['client_name']); ?><br>
            <strong>الهاتف:</strong> <?php echo e($invoice['client_phone']); ?><br>
            <strong>العنوان:</strong> <?php echo e($invoice['client_address']); ?><br>
        </div>
    </div>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>المنتج / الخدمة</th>
                <th>النوع</th>
                <th>الكمية</th>
                <th>السعر للوحدة (ج.م)</th>
                <th>الإجمالي (ج.م)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?php echo e($it['name']); ?></td>
                    <td><?php echo e($it['type']); ?></td>
                    <td><?php echo e($it['quantity']); ?></td>
                    <td><?php echo number_format($it['price'], 2); ?></td>
                    <td><?php echo number_format($it['price'] * $it['quantity'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="row justify-content-end">
        <div class="col-md-6">
            <table class="table">
                <tbody>
                    <tr>
                        <th>المجموع الفرعي</th>
                        <td><?php echo number_format($subtotal, 2); ?> ج.م</td>
                    </tr>
                    <tr>
                        <th>الخصم</th>
                        <td><?php echo number_format($discount, 2); ?> ج.م</td>
                    </tr>
                    <tr>
                        <th>الإجمالي بعد الخصم</th>
                        <td><?php echo number_format($totalAfterDiscount, 2); ?> ج.م</td>
                    </tr>
                    <tr>
                        <th>المدفوع</th>
                        <td><?php echo number_format($paid, 2); ?> ج.م</td>
                    </tr>
                    <tr>
                        <th>المستحق</th>
                        <td><?php echo number_format($due, 2); ?> ج.م</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="text-center no-print mt-4">
        <button class="btn btn-primary" onclick="window.print()">طباعة</button>
    </div>
</body>
</html>