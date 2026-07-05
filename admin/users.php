<?php
// admin/users.php — User Management for SaaS
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$success = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($action === 'update_role' && $user_id) {
        $new_role = $_POST['role'] ?? '';
        if (in_array($new_role, ['student', 'instructor', 'admin'])) {
            $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$new_role, $user_id]);
            $success = "User role updated to $new_role.";
        }
    }

    if ($action === 'delete_user' && $user_id && $user_id != $_SESSION['user_id']) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
        $success = "User deleted successfully.";
    }
}

// Filters
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$where = ["1=1"];
$params = [];
if ($search) {
    $where[] = "(name LIKE :s OR email LIKE :s)";
    $params[':s'] = "%$search%";
}
if ($role_filter) {
    $where[] = "role = :r";
    $params[':r'] = $role_filter;
}

$users = $pdo->prepare("SELECT * FROM users WHERE " . implode(" AND ", $where) . " ORDER BY created_at DESC");
$users->execute($params);
$user_list = $users->fetchAll();
?>

<div class="row g-0">
    <?php include 'sidebar.php'; ?>

    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0">User Management</h3>
                <p class="text-muted small">Manage students, instructors, and system administrators</p>
            </div>
            <div class="d-flex gap-2">
                <div class="input-group">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control rounded-pill px-3" placeholder="Search name/email..." value="<?= htmlspecialchars($search) ?>">
                        <select name="role" class="form-select rounded-pill" onchange="this.form.submit()">
                            <option value="">All Roles</option>
                            <option value="student" <?= $role_filter === 'student' ? 'selected' : '' ?>>Students</option>
                            <option value="instructor" <?= $role_filter === 'instructor' ? 'selected' : '' ?>>Instructors</option>
                            <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Admins</option>
                        </select>
                    </form>
                </div>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4"><?= $success ?></div>
        <?php endif; ?>

        <div class="card card-glass border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">User</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($user_list as $u): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; font-weight: bold;">
                                        <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold"><?= htmlspecialchars($u['name']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <select name="role" class="form-select form-select-sm rounded-pill w-auto" onchange="this.form.submit()">
                                        <option value="student" <?= $u['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                                        <option value="instructor" <?= $u['role'] === 'instructor' ? 'selected' : '' ?>>Instructor</option>
                                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    </select>
                                </form>
                            </td>
                            <td class="small text-muted"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">Active</span>
                            </td>
                            <td class="text-end pe-4">
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this user permanently?')">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger border-0" <?= $u['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                        <i class="bi bi-trash fs-5"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
