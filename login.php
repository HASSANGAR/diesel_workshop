<?php
require_once 'config.php';

// If user is already logged in, redirect away from login page
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: employee_dashboard.php');
    }
    exit();
}

$error = '';

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user) {
            $valid = false;
            // Attempt to verify a hashed password
            if (password_verify($password, $user['password'])) {
                $valid = true;
            } elseif ($password === $user['password']) {
                // Fallback to plain text comparison for demo convenience
                $valid = true;
            }
            if ($valid) {
                // Valid credentials: set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                // Redirect to appropriate dashboard
                if ($user['role'] === 'admin') {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: employee_dashboard.php');
                }
                exit();
            } else {
                $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
            }
            } else {
                $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }
    } else {
        $error = 'من فضلك أدخل اسم المستخدم وكلمة المرور.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام إدارة ورشة الديزل - تسجيل الدخول</title>
    <!-- Use Bootstrap RTL for Arabic layout -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .login-container {
            max-width: 400px;
            margin: 5% auto;
            padding: 2rem;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2 class="mb-4 text-center">تسجيل الدخول</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"> <?php echo e($error); ?> </div>
        <?php endif; ?>
        <form method="post" action="">
            <div class="mb-3">
                <label for="username" class="form-label">اسم المستخدم</label>
                <input type="text" class="form-control" id="username" name="username" required autofocus>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">كلمة المرور</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <div class="d-grid">
                <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
            </div>
        </form>
    </div>
</body>
</html>