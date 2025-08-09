<?php
/*
 * User management page for administrators
 *
 * Allows an admin to create new users, edit existing users (update username,
 * role and password) and delete users.  Passwords are hashed using
 * PHP's password_hash() for security.  Only administrators can access this
 * page; employees will be redirected away by ensure_logged_in().
 */
require_once 'config.php';
ensure_logged_in('admin');

// Determine if editing an existing user
$isEdit = false;
$editUser = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $isEdit = true;
    $stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
    $stmt->execute([$_GET['id']]);
    $editUser = $stmt->fetch();
    if (!$editUser) {
        $isEdit = false;
    }
}

// Handle deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    // Prevent deleting self
    if ($_GET['id'] == $_SESSION['user_id']) {
        // Do nothing or display message; for simplicity we ignore deletion of self
    } else {
        $delStmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $delStmt->execute([$_GET['id']]);
    }
    header('Location: users.php');
    exit();
}

// Handle form submission for adding/updating
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_user') {
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? 'employee';
    $password = $_POST['password'] ?? '';
    if ($username) {
        if (isset($_POST['user_id']) && $_POST['user_id']) {
            // update existing user
            $id = (int)$_POST['user_id'];
            if ($password) {
                // update password and other fields
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare('UPDATE users SET username=?, role=?, password=? WHERE id=?');
                $updateStmt->execute([$username, $role, $hash, $id]);
            } else {
                // update username and role only
                $updateStmt = $pdo->prepare('UPDATE users SET username=?, role=? WHERE id=?');
                $updateStmt->execute([$username, $role, $id]);
            }
        } else {
            // insert new user; require password
            if ($password) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
                $insertStmt->execute([$username, $hash, $role]);
            }
        }
        header('Location: users.php');
        exit();
    }
}

// Fetch all users
$usersStmt = $pdo->query('SELECT id, username, role FROM users ORDER BY username');
$users = $usersStmt->fetchAll();

include 'header.php';
?>
<h2 class="mt-2">المستخدمون</h2>

<div class="row mt-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <?php echo $isEdit ? 'تعديل مستخدم' : 'إضافة مستخدم جديد'; ?>
            </div>
            <div class="card-body">
                <form method="post" action="">
                    <input type="hidden" name="action" value="save_user">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="user_id" value="<?php echo e($editUser['id']); ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">اسم المستخدم</label>
                        <input type="text" name="username" class="form-control" required value="<?php echo e($isEdit ? $editUser['username'] : ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">الدور</label>
                        <select name="role" class="form-select" required>
                            <option value="admin" <?php echo ($isEdit && $editUser['role']==='admin') ? 'selected' : ''; ?>>مدير</option>
                            <option value="employee" <?php echo ($isEdit && $editUser['role']==='employee') ? 'selected' : ''; ?>>موظف</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">كلمة المرور <?php echo $isEdit ? '(اتركها فارغة للإبقاء على القديمة)' : ''; ?></label>
                        <input type="password" name="password" class="form-control" <?php echo $isEdit ? '' : 'required'; ?>>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'تحديث' : 'إضافة'; ?></button>
                    <?php if ($isEdit): ?>
                        <a href="users.php" class="btn btn-secondary ms-2">إلغاء</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">قائمة المستخدمين</div>
            <div class="card-body p-0">
                <table class="table mb-0 table-striped table-hover">
                    <thead>
                        <tr><th>الاسم</th><th>الدور</th><th>الإجراءات</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo e($user['username']); ?></td>
                                <td><?php echo e($user['role'] === 'admin' ? 'مدير' : 'موظف'); ?></td>
                                <td>
                                    <a class="btn btn-sm btn-warning" href="users.php?action=edit&id=<?php echo e($user['id']); ?>">تعديل</a>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a class="btn btn-sm btn-danger" href="users.php?action=delete&id=<?php echo e($user['id']); ?>" onclick="return confirm('هل أنت متأكد من الحذف؟');">حذف</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="3" class="text-center">لا توجد حسابات مستخدمين</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// close container
echo "</div>\n";
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>