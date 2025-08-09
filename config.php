<?php
/*
 * Database connection and session initialization
 *
 * This file establishes a connection to the MySQL database using PDO and
 * starts the session used for storing user information (authentication and
 * authorization). Adjust the `$host`, `$db`, `$user` and `$pass` variables
 * according to your environment. The charset `utf8mb4` ensures proper
 * encoding for Arabic and other multi‑byte characters.
 */

$host = 'localhost';
$db   = 'diesel_workshop';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Initialize PHP session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// -----------------------------------------------------------------------------
// Application settings
//
// The following variables define general information about your workshop.  They
// are used throughout the system to display the centre name and manager on
// printed invoices and headings.  Modify these values to match your own
// workshop details.  Using UTF‑8 encoding ensures Arabic text is handled
// correctly.

// اسم المركز (Centre name)
// تم تحديث اسم المركز إلى "ورشة العالميه" بناءً على طلب العميل
$centerName  = 'ورشة العالميه';

// اسم المدير. يظهر فى أسفل الفاتورة. يمكن تعديل القيمة هنا.
// تم تحديثه إلى "بشمهندس محمود قزامل".
$managerName = 'إدارة : بشمهندس محمود قزامل';

// رقم الهاتف الخاص بالمركز لطباعته فى الفواتير.
$centerPhone = '01096822676';

/**
 * Simple function to check if a user is logged in and optionally enforce
 * role‑based access. When `$requiredRole` is provided and does not match
 * the current user’s role, the user is redirected to the login page.
 *
 * @param string|null $requiredRole Optional role to enforce (e.g. 'admin')
 */
function ensure_logged_in($requiredRole = null) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
    if ($requiredRole && (!isset($_SESSION['role']) || $_SESSION['role'] !== $requiredRole)) {
        // Redirect users without the proper role back to their own dashboard
        if ($_SESSION['role'] === 'employee') {
            header('Location: employee_dashboard.php');
        } else {
            header('Location: admin_dashboard.php');
        }
        exit();
    }
}

/**
 * Helper for escaping HTML output. Use this function when echoing user
 * controlled data to prevent cross‑site scripting attacks.
 *
 * @param string|null $string
 * @return string
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}