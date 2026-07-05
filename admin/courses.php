<?php
// admin/courses.php — Manage All Courses
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$success = '';
$error   = '';

// ── POST Actions ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action']    ?? '';
    $course_id = (int)($_POST['course_id'] ?? 0);

    if ($action === 'change_status' && $course_id) {
        $new_status = $_POST['new_status'] ?? '';
        if (in_array($new_status, ['published', 'draft', 'archived'])) {
            $pdo->prepare("UPDATE courses SET status = ? WHERE id = ?")->execute([$new_status, $course_id]);
            $success = 'Course status updated.';
        }
    }

    if ($action === 'delete_course' && $course_id) {
        $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$course_id]);
        $success = 'Course deleted successfully.';
    }

    if ($action === 'change_featured' && $course_id) {
        $val = (int)($_POST['featured'] ?? 0);
        $pdo->prepare("UPDATE courses SET is_featured = ? WHERE id = ?")->execute([$val, $course_id]);
        $success = 'Featured status updated.';
    }

    if ($action === 'reassign_admin' && $course_id) {
        // Find admin user id
        $admin_id = $pdo->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn();
        if ($admin_id) {
            $pdo->prepare("UPDATE courses SET instructor_id = ? WHERE id = ?")->execute([$admin_id, $course_id]);
            $success = 'Course reassigned to Administrator.';
        }
    }
}

// ── Filters & Sorting ───────────────────────────────────────────────────
$search      = trim($_GET['search'] ?? '');
$filter_cat  = (int)($_GET['cat'] ?? 0);
$filter_diff = $_GET['diff'] ?? '';
$filter_stat = $_GET['status'] ?? '';
$filter_inst = (int)($_GET['inst'] ?? 0);
$sort        = $_GET['sort'] ?? 'newest';

$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]      = '(c.title LIKE :s OR c.description LIKE :s)';
    $params[':s'] = "%$search%";
}
if ($filter_cat > 0) {
    $where[]         = 'c.category_id = :cat';
    $params[':cat']  = $filter_cat;
}
if ($filter_inst > 0) {
    $where[]         = 'c.instructor_id = :inst';
    $params[':inst'] = $filter_inst;
}
if ($filter_diff !== '') {
    $where[]          = 'c.difficulty = :diff';
    $params[':diff']  = $filter_diff;
}
if ($filter_stat !== '') {
    $where[]          = 'c.status = :stat';
    $params[':stat']  = $filter_stat;
}

$order = match($sort) {
    'price_asc'  => 'c.price ASC',
    'price_desc' => 'c.price DESC',
    'title_asc'  => 'c.title ASC',
    'enrollments'=> 'enr_count DESC',
    default      => 'c.created_at DESC',
};

$sql = "
    SELECT c.*,
           u.name   AS instructor_name,
           cat.name AS category_name,
           cat.icon AS category_icon,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enr_count
    FROM courses c
    JOIN users u         ON c.instructor_id = u.id
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY $order
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

// ── Category list for filter ──────────────────────────────────────────
$cats = $pdo->query("SELECT id, name, icon FROM categories ORDER BY name")->fetchAll();

// ── Summary counts ────────────────────────────────────────────────────
$cnt_all       = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$cnt_pub       = $pdo->query("SELECT COUNT(*) FROM courses WHERE status='published'")->fetchColumn();
$cnt_draft     = $pdo->query("SELECT COUNT(*) FROM courses WHERE status='draft'")->fetchColumn();
$cnt_featured  = $pdo->query("SELECT COUNT(*) FROM courses WHERE is_featured=1")->fetchColumn();
$total_revenue = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='successful'")->fetchColumn();

$status_cfg = [
    'published' => ['color' => 'success', 'icon' => 'bi-check-circle-fill'],
    'draft'     => ['color' => 'warning', 'icon' => 'bi-pencil-fill'],
    'archived'  => ['color' => 'secondary','icon'=> 'bi-archive-fill'],
];
$diff_colors = [
    'Beginner'              => 'success',
    'Intermediate'          => 'warning',
    'Advanced'              => 'danger',
    'Beginner → Advanced'   => 'primary',
    'Intermediate → Advanced'=> 'primary',
];

// Pending action counts for sidebar badges
try {
    $sb_pending_tasks = (int)$pdo->query("SELECT COUNT(*) FROM task_submissions WHERE status='pending'")->fetchColumn();
    $sb_pending_certs = (int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE status='pending'")->fetchColumn();
} catch (Exception $e) {
    $sb_pending_tasks = 0;
    $sb_pending_certs = 0;
}
?>

<div class="row g-0">
<!-- ── Sidebar ──────────────────────────────────────────────────────── -->
<?php include 'sidebar.php'; ?>

<!-- ── Main Content ──────────────────────────────────────────────────── -->
<div class="col-lg-10 p-4 min-vh-100">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-0"><i class="bi bi-collection-play-fill text-primary me-2"></i>Course Management</h3>
            <small class="text-muted"><?= count($courses) ?> courses found</small>
        </div>
        <a href="../instructor/add_course.php" class="btn btn-primary-custom">
            <i class="bi bi-plus-circle-fill me-2"></i>Add Course
        </a>
    </div>

    <!-- Flash -->
    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 shadow-sm">
        <i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible d-flex align-items-center gap-2 shadow-sm">
        <i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Stat strip -->
    <div class="row g-3 mb-4">
        <?php foreach ([
            ['Total',     $cnt_all,      'primary', 'bi-collection-fill'],
            ['Published', $cnt_pub,      'success', 'bi-check-circle-fill'],
            ['Draft',     $cnt_draft,    'warning', 'bi-pencil-fill'],
            ['Featured',  $cnt_featured, 'info',    'bi-star-fill'],
        ] as [$lbl, $val, $clr, $ico]): ?>
        <div class="col-6 col-md-3">
            <div class="card card-glass border-0 border-start border-<?= $clr ?> border-4 p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small"><?= $lbl ?></div>
                        <div class="fw-bold fs-3 text-<?= $clr ?>"><?= $val ?></div>
                    </div>
                    <i class="bi <?= $ico ?> fs-2 text-<?= $clr ?> opacity-25"></i>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Revenue banner -->
    <div class="admin-revenue-banner mb-4 p-4 rounded-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <div class="text-white opacity-75 small fw-semibold mb-1">TOTAL PLATFORM REVENUE</div>
            <div class="fw-bold text-white" style="font-size:2rem;">&#8377;<?= number_format($total_revenue, 0) ?></div>
        </div>
        <div class="d-flex gap-3 flex-wrap">
            <div class="text-center text-white">
                <div class="fw-bold fs-5"><?= $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn() ?></div>
                <div class="opacity-75 small">Total Enrollments</div>
            </div>
            <div class="text-center text-white">
                <div class="fw-bold fs-5"><?= $pdo->query("SELECT COUNT(*) FROM payments WHERE status='successful'")->fetchColumn() ?></div>
                <div class="opacity-75 small">Paid Purchases</div>
            </div>
            <div class="text-center text-white">
                <div class="fw-bold fs-5"><?= $pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn() ?></div>
                <div class="opacity-75 small">Certificates</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card card-glass border-0 p-3 mb-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <div class="input-group" style="max-width:200px;">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search…" value="<?= htmlspecialchars($search) ?>">
            </div>
            <select name="cat" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">All Topics</option>
                <?php foreach ($cats as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $filter_cat === $cat['id'] ? 'selected' : '' ?>><?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="inst" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">All Instructors</option>
                <?php 
                $all_inst = $pdo->query("SELECT id, name FROM users WHERE role IN ('instructor', 'admin') ORDER BY name")->fetchAll();
                foreach ($all_inst as $ai): ?>
                <option value="<?= $ai['id'] ?>" <?= $filter_inst === $ai['id'] ? 'selected' : '' ?>>👤 <?= htmlspecialchars($ai['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-select w-auto" onchange="this.form.submit()">
                <option value="">Status</option>
                <option value="published" <?= $filter_stat === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="draft" <?= $filter_stat === 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
            <button type="submit" class="btn btn-primary px-3">Filter</button>
            <?php if ($search || $filter_cat || $filter_stat || $filter_inst): ?>
            <a href="courses.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle me-1"></i>Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Courses Table -->
    <div class="card card-glass border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="min-width:900px;">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Course</th>
                        <th>Category</th>
                        <th>Instructor</th>
                        <th>Price</th>
                        <th>Enrolled</th>
                        <th>Status</th>
                        <th>Featured</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($courses)): ?>
                    <tr><td colspan="9" class="text-center py-5 text-muted">No courses found.</td></tr>
                <?php endif; ?>
                <?php foreach ($courses as $i => $c):
                    $sc  = $status_cfg[$c['status']] ?? $status_cfg['draft'];
                    $dc  = $diff_colors[$c['difficulty']] ?? 'secondary';
                ?>
                <tr>
                    <td class="text-muted small"><?= $i + 1 ?></td>
                    <td style="max-width:260px;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="course-thumb-admin"><?= $c['category_icon'] ?? '📚' ?></div>
                            <div class="overflow-hidden">
                                <div class="fw-semibold text-truncate" style="max-width:200px;" title="<?= htmlspecialchars($c['title']) ?>">
                                    <?= htmlspecialchars($c['title']) ?>
                                </div>
                                <div class="d-flex gap-1 mt-1 flex-wrap">
                                    <span class="badge bg-<?= $dc ?>-subtle text-<?= $dc ?>-emphasis" style="font-size:.65rem;">
                                        <?= htmlspecialchars($c['difficulty'] ?? '—') ?>
                                    </span>
                                    <?php if(($c['teaching_mode'] ?? 'video') === 'task'): ?>
                                        <span class="badge bg-warning text-dark" style="font-size:.65rem;">Task-Based</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td><small class="text-muted"><?= htmlspecialchars($c['category_name'] ?? '—') ?></small></td>
                    <td><small><?= htmlspecialchars($c['instructor_name']) ?></small></td>
                    <td class="fw-semibold">
                        <?= $c['price'] == 0 ? '<span class="text-success">Free</span>' : '&#8377;' . number_format($c['price'], 0) ?>
                    </td>
                    <td>
                        <span class="badge bg-primary-subtle text-primary-emphasis"><?= $c['enr_count'] ?></span>
                    </td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="change_status">
                            <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                            <select name="new_status" class="form-select form-select-sm w-auto"
                                    onchange="this.form.submit()" title="Change status">
                                <option value="published" <?= $c['status'] === 'published' ? 'selected' : '' ?>>✅ Published</option>
                                <option value="draft"     <?= $c['status'] === 'draft'     ? 'selected' : '' ?>>✏️ Draft</option>
                                <option value="archived"  <?= $c['status'] === 'archived'  ? 'selected' : '' ?>>📦 Archived</option>
                            </select>
                        </form>
                    </td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="change_featured">
                            <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="featured"
                                       value="1" id="feat<?= $c['id'] ?>"
                                       <?= $c['is_featured'] ? 'checked' : '' ?>
                                       onchange="this.form.submit()">
                            </div>
                        </form>
                    </td>
                    <td class="text-end">
                        <a href="../course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary me-1" target="_blank" title="Preview">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="edit_course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-dark me-1" title="Modify Course">
                            <i class="bi bi-pencil-square"></i>
                        </a>
                        <form method="POST" class="d-inline"
                              onsubmit="return confirm('Delete course: <?= htmlspecialchars(addslashes($c['title'])) ?>? This is permanent.')">
                            <input type="hidden" name="action" value="delete_course">
                            <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </form>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Reassign this course to Administrator?')">
                            <input type="hidden" name="action" value="reassign_admin">
                            <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-info" title="Assign to Admin">
                                <i class="bi bi-person-badge"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /col-main -->
</div><!-- /row -->

<style>
.admin-revenue-banner {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 60%, #0891b2 100%);
    border: none;
}
.course-thumb-admin {
    width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0;
    background: linear-gradient(135deg, #4f46e512, #7c3aed18);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.2rem;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
