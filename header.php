<?php
// header.php - contains navigation bar and start of HTML document
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diesel Workshop Management</title>
    <!-- Use Bootstrap RTL build for proper right‑to‑left layout -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <style>
    /* Custom styles for the navigation */
    .navbar-brand {
        font-weight: bold;
    }
    body {
        padding-top: 70px;
    }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">ورشة الديزل</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='admin_dashboard.php'?' active':''; ?>" href="admin_dashboard.php">لوحة التحكم</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='clients.php'?' active':''; ?>" href="clients.php">العملاء</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='repairs.php'?' active':''; ?>" href="repairs.php">الإصلاحات</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='products.php'?' active':''; ?>" href="products.php">المنتجات</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='invoices.php'?' active':''; ?>" href="invoices.php">الفواتير</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='income_expenses.php'?' active':''; ?>" href="income_expenses.php">الإيرادات/المصروفات</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='debts.php'?' active':''; ?>" href="debts.php">ديون العملاء</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='suppliers.php'?' active':''; ?>" href="suppliers.php">الموردون</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='users.php'?' active':''; ?>" href="users.php">المستخدمون</a></li>
        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'employee'): ?>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='employee_dashboard.php'?' active':''; ?>" href="employee_dashboard.php">لوحة التحكم</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='clients.php'?' active':''; ?>" href="clients.php">العملاء</a></li>
            <li class="nav-item"><a class="nav-link<?php echo basename($_SERVER['PHP_SELF'])==='repairs.php'?' active':''; ?>" href="repairs.php">الإصلاحات</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php if (isset($_SESSION['username'])): ?>
            <li class="nav-item"><span class="navbar-text me-3">مرحبًا، <?php echo e($_SESSION['username']); ?></span></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">تسجيل الخروج</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="container-fluid">