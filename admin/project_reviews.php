<?php
// admin/project_reviews.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

// Handle Evaluation
$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $sub_id = (int)$_POST['submission_id'];
    $status = $_POST['status']; // completed, reviewed, submitted

    $stmt = $pdo->prepare("UPDATE project_submissions SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $sub_id])) {
        // Notify Student
        $row = $pdo->prepare("
            SELECT u.name, u.email, p.title as proj_title, c.title as course_title
            FROM project_submissions ps
            JOIN projects p ON ps.project_id = p.id
            JOIN courses c ON p.course_id = c.id
            JOIN users u ON ps.user_id = u.id
            WHERE ps.id = ?
        ");
        $row->execute([$sub_id]);
        $info = $row->fetch();
        if ($info) {
            $sub = "Project Update: " . $info['proj_title'];
            $msg = "Hello " . $info['name'] . ",\n\nYour final project submission for '" . $info['course_title'] . "' has been marked as " . $status . " by the administrator.\n\nRegards,\n" . SITE_NAME;
            sendEmail($info['email'], $sub, $msg);
        }

        // If approved, ensure cert exists as pending
        if ($status === 'completed') {
             $p_stmt = $pdo->prepare("SELECT ps.user_id, p.course_id FROM project_submissions ps JOIN projects p ON ps.project_id = p.id WHERE ps.id = ?");
             $p_stmt->execute([$sub_id]);
             $sub_data = $p_stmt->fetch();
             if ($sub_data) {
                 checkAndGenerateCertificate($sub_data['user_id'], $sub_data['course_id']);
             }
        }
        $success_msg = "Project status updated to " . ucfirst($status) . "!";
    }
}

// Fetch all project submissions globally
$stmt = $pdo->query("
    SELECT ps.*, u.name as student_name, u.email as student_email, c.title as course_title, p.title as project_title, c.id as course_id
    FROM project_submissions ps
    JOIN projects p ON ps.project_id = p.id
    JOIN users u ON ps.user_id = u.id
    JOIN courses c ON p.course_id = c.id
    ORDER BY ps.submitted_at DESC
");
$submissions = $stmt->fetchAll();

?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <h3 class="fw-bold mb-4">Global Project Submissions</h3>

        <?php if ($success_msg): ?>
            <div class="alert alert-success shadow-sm"><i class="bi bi-check-circle-fill me-2"></i><?= $success_msg ?></div>
        <?php endif; ?>

        <div class="card card-glass border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Course / Project</th>
                            <th>Submission</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($submissions)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">No projects submitted yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($submissions as $sub): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold"><?= htmlspecialchars($sub['student_name']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($sub['student_email']) ?></div>
                                    </td>
                                    <td>
                                        <div class="small text-primary fw-bold"><?= htmlspecialchars($sub['course_title']) ?></div>
                                        <div class="small fw-medium"><?= htmlspecialchars($sub['project_title']) ?></div>
                                    </td>
                                    <td>
                                        <a href="../<?= htmlspecialchars($sub['zip_file']) ?>" class="btn btn-sm btn-outline-warning" download><i class="bi bi-file-zip me-1"></i>Download ZIP</a>
                                        <div class="small text-muted mt-1"><?= date('M d, Y', strtotime($sub['submitted_at'])) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $sub['status'] === 'completed' ? 'success' : 'warning' ?> bg-opacity-10 text-<?= $sub['status'] === 'completed' ? 'success' : 'warning' ?>">
                                            <?= ucfirst($sub['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <form method="POST" class="d-inline-block">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                                            <div class="input-group input-group-sm" style="width: 200px;">
                                                <select name="status" class="form-select">
                                                    <option value="submitted" <?= $sub['status'] == 'submitted' ? 'selected' : '' ?>>Submitted</option>
                                                    <option value="reviewed" <?= $sub['status'] == 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                                    <option value="completed" <?= $sub['status'] == 'completed' ? 'selected' : '' ?>>Completed (Pass)</option>
                                                </select>
                                                <button type="submit" class="btn btn-dark">Update</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
