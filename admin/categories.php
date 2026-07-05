<?php
// admin/categories.php — Manage Course Categories
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$success = '';
$error   = '';

// ── Actions ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? '📚');
        if (!empty($name)) {
            $stmt = $pdo->prepare("INSERT INTO categories (name, icon) VALUES (?, ?)");
            $stmt->execute([$name, $icon]);
            $success = 'Category added successfully!';
        }
    }

    if ($action === 'update_category') {
        $id = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? '📚');
        if ($id && !empty($name)) {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, icon = ? WHERE id = ?");
            $stmt->execute([$name, $icon, $id]);
            $success = 'Category updated successfully!';
        }
    }

    if ($action === 'delete_category') {
        $id = (int)($_POST['category_id'] ?? 0);
        if ($id) {
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            $success = 'Category removed.';
        }
    }
}

// Fetch all categories
$categories = $pdo->query("
    SELECT cat.*, (SELECT COUNT(*) FROM courses WHERE category_id = cat.id) as course_count 
    FROM categories cat 
    ORDER BY name ASC
")->fetchAll();
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0">Course Categories</h3>
                <small class="text-muted">Organize your courses into searchable topics</small>
            </div>
            <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addCatModal">
                <i class="bi bi-plus-circle-fill me-2"></i> Add Topic
            </button>
        </div>

        <!-- Flash -->
        <?php if ($success): ?>
            <div class="alert alert-success d-flex align-items-center gap-2 mb-4 border-0 shadow-sm rounded-4">
                <i class="bi bi-check-circle-fill fs-5"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <!-- Categories Grid -->
        <div class="row g-4">
            <?php foreach ($categories as $cat): ?>
            <div class="col-md-4 col-xl-3">
                <div class="card card-glass border-0 shadow-sm rounded-4 h-100 overflow-hidden group position-relative">
                    <div class="p-4 text-center">
                        <div class="fs-1 mb-2 filter-icon-shadow"><?= $cat['icon'] ?></div>
                        <h5 class="fw-bold mb-1"><?= htmlspecialchars($cat['name']) ?></h5>
                        <p class="text-secondary small mb-3"><?= $cat['course_count'] ?> Courses</p>
                        
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" 
                                    onclick="editCat(<?= $cat['id'] ?>, '<?= addslashes($cat['name']) ?>', '<?= addslashes($cat['icon']) ?>')">
                                <i class="bi bi-pencil me-1"></i> Edit
                            </button>
                            <form method="POST" onsubmit="return confirm('Delete this category? This might leave courses uncategorized.')">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                    <i class="bi bi-trash me-1"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_category">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Name</label>
                        <input type="text" name="name" class="form-control rounded-pill" placeholder="e.g. Data Science" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Emoji/Icon</label>
                        <input type="text" name="icon" class="form-control rounded-pill" placeholder="e.g. 📊" value="📚">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 justify-content-center">
                    <button type="submit" class="btn btn-primary-custom w-75 rounded-pill py-2 shadow-sm">Create Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">Edit Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_category">
                <input type="hidden" name="category_id" id="edit_cat_id">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Name</label>
                        <input type="text" name="name" id="edit_cat_name" class="form-control rounded-pill" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Emoji/Icon</label>
                        <input type="text" name="icon" id="edit_cat_icon" class="form-control rounded-pill">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 justify-content-center">
                    <button type="submit" class="btn btn-primary-custom w-75 rounded-pill py-2 shadow-sm">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCat(id, name, icon) {
    document.getElementById('edit_cat_id').value = id;
    document.getElementById('edit_cat_name').value = name;
    document.getElementById('edit_cat_icon').value = icon;
    new bootstrap.Modal(document.getElementById('editCatModal')).show();
}
</script>

<style>
.filter-icon-shadow { filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1)); }
.sidebar { background: #f8fafc; border-right: 1px solid #e2e8f0; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
