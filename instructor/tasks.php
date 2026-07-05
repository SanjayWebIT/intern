<?php
// instructor/tasks.php — Manage Internship Tasks across all courses
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

// Ensure columns exist to prevent SQL errors
try {
    $pdo->exec("ALTER TABLE internship_tasks ADD COLUMN status ENUM('draft', 'published') DEFAULT 'draft'");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE internship_tasks ADD COLUMN objectives TEXT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE internship_tasks ADD COLUMN deliverables TEXT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE internship_tasks ADD COLUMN deadline DATETIME NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE internship_tasks ADD COLUMN reference_file VARCHAR(255) NULL");
} catch (Exception $e) {}

$instructor_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle Task Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_task') {
    $course_id = (int)$_POST['course_id'];
    
    // Verify ownership
    $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
    $stmt->execute([$course_id, $instructor_id]);
    if ($stmt->fetch()) {
        // Check count
        $t_stmt = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ?");
        $t_stmt->execute([$course_id]);
        if ($t_stmt->fetchColumn() >= 12) {
            $error = 'Maximum 12 tasks reached for this course.';
        } else {
            $week = (int)$_POST['week_number'];
            $title = trim($_POST['task_title']);
            $desc = trim($_POST['task_desc']);
            $deadline = $_POST['deadline'] ?: null;
            
            $ref_file = '';
            if (isset($_FILES['reference_file']) && $_FILES['reference_file']['error'] === UPLOAD_ERR_OK) {
                $up_dir = __DIR__ . '/../uploads/tasks/';
                if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
                $fn = uniqid('ref_') . '_' . basename($_FILES['reference_file']['name']);
                if (move_uploaded_file($_FILES['reference_file']['tmp_name'], $up_dir . $fn)) {
                    $ref_file = 'uploads/tasks/' . $fn;
                }
            }

            $obj = trim($_POST['objectives'] ?? '');
            $del = trim($_POST['deliverables'] ?? '');
            
            try {
                $stmt = $pdo->prepare("INSERT INTO internship_tasks (course_id, week_number, title, description, objectives, deliverables, deadline, reference_file, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft')");
                if ($stmt->execute([$course_id, $week, $title, $desc, $obj, $del, $deadline, $ref_file])) {
                    $success = 'Task added successfully! It is saved as a Draft.';
                }
            } catch (Exception $e) {
                $error = 'Error adding task: ' . $e->getMessage();
            }
        }
    }
}

// Handle Task Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_task') {
    $task_id = (int)$_POST['task_id'];
    $title = trim($_POST['task_title']);
    $desc = trim($_POST['task_desc']);
    $week = (int)$_POST['week_number'];
    $deadline = $_POST['deadline'] ?: null;

    // Verify ownership via course
    $stmt = $pdo->prepare("
        SELECT t.id FROM internship_tasks t 
        JOIN courses c ON t.course_id = c.id 
        WHERE t.id = ? AND c.instructor_id = ?
    ");
    $stmt->execute([$task_id, $instructor_id]);
    
    if ($stmt->fetch()) {
        $obj = trim($_POST['objectives'] ?? '');
        $del = trim($_POST['deliverables'] ?? '');
        $sql = "UPDATE internship_tasks SET title = ?, description = ?, objectives = ?, deliverables = ?, week_number = ?, deadline = ?";
        $params = [$title, $desc, $obj, $del, $week, $deadline];

        if (isset($_FILES['reference_file']) && $_FILES['reference_file']['error'] === UPLOAD_ERR_OK) {
            $up_dir = __DIR__ . '/../uploads/tasks/';
            if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
            $fn = uniqid('ref_') . '_' . basename($_FILES['reference_file']['name']);
            if (move_uploaded_file($_FILES['reference_file']['tmp_name'], $up_dir . $fn)) {
                $sql .= ", reference_file = ?";
                $params[] = 'uploads/tasks/' . $fn;
            }
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $task_id;
        
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            $success = 'Task updated successfully!';
        }
    }
}// Handle Task Deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_task') {
    $task_id = (int)$_POST['task_id'];
    
    // Verify ownership
    $stmt = $pdo->prepare("
        SELECT t.id FROM internship_tasks t 
        JOIN courses c ON t.course_id = c.id 
        WHERE t.id = ? AND c.instructor_id = ?
    ");
    $stmt->execute([$task_id, $instructor_id]);
    
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("DELETE FROM internship_tasks WHERE id = ?");
        if ($stmt->execute([$task_id])) {
            $success = 'Task deleted successfully!';
        }
    }
}

// Handle Bulk Publish
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'publish_curriculum') {
    $course_id = (int)$_POST['course_id'];
    $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
    $stmt->execute([$course_id, $instructor_id]);
    if ($stmt->fetch()) {
        $pdo->prepare("UPDATE internship_tasks SET status = 'published' WHERE course_id = ?")->execute([$course_id]);
        $success = 'Curriculum published! Students can now see all tasks.';
    }
}

// Handle Clear All Tasks
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_tasks') {
    $course_id = (int)$_POST['course_id'];
    $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
    $stmt->execute([$course_id, $instructor_id]);
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM internship_tasks WHERE course_id = ?")->execute([$course_id]);
        $success = 'All tasks cleared for this course.';
    }
}

// Handle Individual Task Status Toggle (publish/unpublish)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_task_status') {
    $task_id    = (int)$_POST['task_id'];
    $new_status = $_POST['new_status'] === 'published' ? 'published' : 'draft';
    $stmt = $pdo->prepare("
        SELECT t.id FROM internship_tasks t
        JOIN courses c ON t.course_id = c.id
        WHERE t.id = ? AND c.instructor_id = ?
    ");
    $stmt->execute([$task_id, $instructor_id]);
    if ($stmt->fetch()) {
        $pdo->prepare("UPDATE internship_tasks SET status = ? WHERE id = ?")->execute([$new_status, $task_id]);
        $success = 'Task status updated to ' . ucfirst($new_status) . '.';
    }
}

// Fetch ALL instructor courses (not limited by teaching_mode)
$stmt = $pdo->prepare("
    SELECT c.id, c.title, c.thumbnail, c.teaching_mode, c.status,
    (SELECT COUNT(*) FROM internship_tasks WHERE course_id = c.id) as task_count,
    (SELECT COUNT(*) FROM internship_tasks WHERE course_id = c.id AND status = 'draft') as draft_count,
    (SELECT COUNT(*) FROM internship_tasks WHERE course_id = c.id AND status = 'published') as published_count,
    (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
    FROM courses c
    WHERE c.instructor_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$instructor_id]);
$courses = $stmt->fetchAll();

// Handle AI Bulk Task Generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ai_save_curriculum') {
    $course_id = (int)$_POST['course_id'];
    $tasks_json = $_POST['tasks_data'] ?? '[]';
    $tasks_data = json_decode($tasks_json, true);
    
    if ($course_id && !empty($tasks_data)) {
        // Verify ownership
        $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
        $stmt->execute([$course_id, $instructor_id]);
        
        if ($stmt->fetch()) {
            try {
                $pdo->prepare("DELETE FROM internship_tasks WHERE course_id = ?")->execute([$course_id]);
                foreach ($tasks_data as $t) {
                    $stmt = $pdo->prepare("INSERT INTO internship_tasks (course_id, week_number, title, description, objectives, deliverables, status) VALUES (?, ?, ?, ?, ?, ?, 'draft')");
                    $stmt->execute([$course_id, $t['week'], $t['title'], $t['description'], $t['objectives'] ?? '', $t['deliverables'] ?? '']);
                }
                $success = 'Custom AI curriculum saved as Draft!';
            } catch (Exception $e) {
                $error = 'Error saving AI curriculum: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0"><i class="bi bi-list-task me-2 text-primary"></i>Internship Task Manager</h3>
                <p class="text-muted small mt-1">Add, edit, and publish tasks for your internship courses</p>
            </div>
            <a href="add_course.php" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                <i class="bi bi-plus-circle me-1"></i>New Course
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success shadow-sm rounded-4 border-0 mb-4"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger shadow-sm rounded-4 border-0 mb-4"><?= $error ?></div>
        <?php endif; ?>        <?php if (empty($courses)): ?>
            <div class="card card-glass p-5 text-center">
                <i class="bi bi-briefcase text-secondary mb-3" style="font-size: 3rem;"></i>
                <h5>No task-based courses found.</h5>
                <p class="text-muted">Create an internship course to start adding tasks.</p>
                <a href="add_course.php" class="btn btn-primary-custom d-inline-block">Create Course</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($courses as $course): ?>
                <div class="col-md-6">
                    <div class="card card-glass h-100 border-0 shadow-lg rounded-4 overflow-hidden">
                        <div class="p-4 border-bottom bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold mb-0 text-primary"><?= htmlspecialchars($course['title']) ?></h5>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button class="btn btn-sm btn-primary rounded-pill px-3"
                                            data-bs-toggle="modal"
                                            data-bs-target="#addTaskModal"
                                            onclick="setCourseId(<?= $course['id'] ?>, '<?= htmlspecialchars(addslashes($course['title'])) ?>', <?= $course['task_count'] + 1 ?>)">
                                        <i class="bi bi-plus-lg me-1"></i>Add Task
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3"
                                            data-bs-toggle="modal"
                                            data-bs-target="#aiGenerateModal"
                                            onclick="setAiCourseId(<?= $course['id'] ?>, '<?= htmlspecialchars(addslashes($course['title'])) ?>')">
                                        <i class="bi bi-robot me-1"></i>AI Curate
                                    </button>
                                    <?php if ($course['task_count'] > 0): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Clear ALL tasks for this course? This cannot be undone.');">
                                        <input type="hidden" name="action" value="clear_tasks">
                                        <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                            <i class="bi bi-trash3 me-1"></i>Clear All
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="d-flex align-items-center gap-3">
                                <div class="progress flex-grow-1" style="height:6px;">
                                    <div class="progress-bar bg-success" style="width:<?= min(100, ($course['task_count'] / 12) * 100) ?>%"></div>
                                </div>
                                <span class="small fw-bold text-muted"><?= $course['task_count'] ?> / 12 Tasks</span>
                            </div>
                            <div class="mt-2 d-flex gap-2 flex-wrap">
                                <?php if ($course['published_count'] > 0): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill x-small">
                                        <i class="bi bi-eye me-1"></i><?= $course['published_count'] ?> published
                                    </span>
                                <?php endif; ?>
                                <?php if ($course['draft_count'] > 0): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 rounded-pill x-small">
                                        <i class="bi bi-pencil me-1"></i><?= $course['draft_count'] ?> draft
                                    </span>
                                <?php endif; ?>
                                <?php if ($course['student_count'] > 0): ?>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill x-small">
                                        <i class="bi bi-people me-1"></i><?= $course['student_count'] ?> enrolled
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if($course['draft_count'] > 0): ?>
                                <form method="POST" class="mt-3">
                                    <input type="hidden" name="action" value="publish_curriculum">
                                    <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-success w-100 rounded-pill shadow-sm">
                                        <i class="bi bi-cloud-arrow-up me-1"></i> Publish <?= $course['draft_count'] ?> Draft Tasks
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-body p-4 bg-light bg-opacity-50">
                            <h6 class="fw-bold small text-uppercase tracking-widest text-muted mb-3">Task Roadmap</h6>
                            <?php
                            $t_stmt = $pdo->prepare("SELECT * FROM internship_tasks WHERE course_id = ? ORDER BY week_number ASC");
                            $t_stmt->execute([$course['id']]);
                            $existing_tasks = $t_stmt->fetchAll();
                            ?>
                            <?php if (empty($existing_tasks)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-layout-text-sidebar mb-3 fs-2 opacity-25"></i>
                                    <p class="small text-muted italic mb-3">No tasks defined. Use the AI Curate tool or add one manually.</p>
                                    <button class="btn btn-sm btn-primary rounded-pill px-4"
                                            data-bs-toggle="modal"
                                            data-bs-target="#addTaskModal"
                                            onclick="setCourseId(<?= $course['id'] ?>, '<?= htmlspecialchars(addslashes($course['title'])) ?>', 1)">
                                        <i class="bi bi-plus-lg me-1"></i>Add First Task
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="timeline-simple">
                                    <?php foreach ($existing_tasks as $et): ?>
                                        <div class="d-flex gap-3 mb-3 pb-3 border-bottom border-white">
                                            <div class="flex-shrink-0 text-center">
                                                <div class="<?= $et['status'] === 'published' ? 'bg-success' : 'bg-secondary' ?> text-white rounded-circle d-flex align-items-center justify-content-center fw-bold small" style="width: 32px; height: 32px;">
                                                    <?= $et['week_number'] ?>
                                                </div>
                                                <div class="x-small text-muted fw-bold mt-1">WEEK</div>
                                            </div>
                                            <div class="flex-grow-1 overflow-hidden">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <h6 class="fw-bold mb-1 text-truncate" style="max-width:180px;">
                                                        <?= htmlspecialchars($et['title']) ?>
                                                        <?php if($et['status'] === 'draft'): ?>
                                                            <span class="badge bg-warning text-dark x-small rounded-pill ms-1">Draft</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-success x-small rounded-pill ms-1">Live</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <div class="d-flex gap-1 flex-shrink-0">
                                                        <!-- Publish / Unpublish toggle -->
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="action" value="toggle_task_status">
                                                            <input type="hidden" name="task_id" value="<?= $et['id'] ?>">
                                                            <input type="hidden" name="new_status" value="<?= $et['status'] === 'draft' ? 'published' : 'draft' ?>">
                                                            <button type="submit" class="btn btn-xs <?= $et['status'] === 'draft' ? 'btn-outline-success' : 'btn-outline-warning' ?> p-1 border-0" title="<?= $et['status'] === 'draft' ? 'Publish this task' : 'Unpublish (set to draft)' ?>">
                                                                <i class="bi <?= $et['status'] === 'draft' ? 'bi-eye' : 'bi-eye-slash' ?> smaller"></i>
                                                            </button>
                                                        </form>
                                                        <button class="btn btn-xs btn-outline-secondary p-1 border-0" onclick="editTask(<?= htmlspecialchars(json_encode($et)) ?>)" title="Edit task">
                                                            <i class="bi bi-pencil-fill smaller"></i>
                                                        </button>
                                                        <form method="POST" onsubmit="return confirm('Delete this task?');" class="d-inline">
                                                            <input type="hidden" name="action" value="delete_task">
                                                            <input type="hidden" name="task_id" value="<?= $et['id'] ?>">
                                                            <button type="submit" class="btn btn-xs btn-outline-danger p-1 border-0" title="Delete task">
                                                                <i class="bi bi-trash-fill smaller"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                                <p class="smaller text-muted mb-0 text-truncate-2"><?= htmlspecialchars($et['description']) ?></p>
                                                <?php if ($et['deadline']): ?>
                                                    <div class="smaller text-danger mt-1"><i class="bi bi-clock-history me-1"></i><?= date('d M Y', strtotime($et['deadline'])) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-white border-top-0 p-3 text-center">
                             <a href="evaluate_tasks.php?id=<?= $course['id'] ?>" class="btn btn-link text-decoration-none small fw-bold">
                                 Manage Submissions <i class="bi bi-arrow-right ms-1"></i>
                             </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Task Modal -->
<div class="modal fade" id="addTaskModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="fw-bold mb-0">Add Task to <span id="modalCourseTitle" class="text-primary"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add_task">
                    <input type="hidden" name="course_id" id="modalCourseId">
                    
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Week Number</label>
                            <input type="number" name="week_number" id="modalWeekNumber" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Task Title</label>
                            <input type="text" name="task_title" class="form-control rounded-3" placeholder="e.g. Market Research" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Learning Objectives</label>
                            <textarea name="objectives" class="form-control rounded-3" rows="2" placeholder="What should they learn?"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Required Deliverables</label>
                            <textarea name="deliverables" class="form-control rounded-3" rows="2" placeholder="e.g. GitHub Link, PDF"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold mb-0">Description</label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none x-small" onclick="applyTaskTemplate('taskDescMain')">
                                    <i class="bi bi-magic me-1"></i> Use Pro Template
                                </button>
                            </div>
                            <textarea name="task_desc" id="taskDescMain" class="form-control rounded-3" rows="3" placeholder="What needs to be done?"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Deadline (Optional)</label>
                            <input type="datetime-local" name="deadline" class="form-control rounded-3">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Reference File</label>
                            <input type="file" name="reference_file" class="form-control rounded-3">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-custom rounded-pill px-4">Create Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Task Modal -->
<div class="modal fade" id="editTaskModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="fw-bold mb-0">Edit Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="edit_task">
                    <input type="hidden" name="task_id" id="editTaskId">
                    
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Week Number</label>
                            <input type="number" name="week_number" id="editWeekNumber" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Task Title</label>
                            <input type="text" name="task_title" id="editTaskTitle" class="form-control rounded-3" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Learning Objectives</label>
                            <textarea name="objectives" id="editObjectives" class="form-control rounded-3" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Required Deliverables</label>
                            <textarea name="deliverables" id="editDeliverables" class="form-control rounded-3" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold mb-0">Description</label>
                            </div>
                            <textarea name="task_desc" id="editTaskDesc" class="form-control rounded-3" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Deadline (Optional)</label>
                            <input type="datetime-local" name="deadline" id="editDeadline" class="form-control rounded-3">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Update Reference File (Optional)</label>
                            <input type="file" name="reference_file" class="form-control rounded-3">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark rounded-pill px-4">Update Task</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- AI Generate Modal -->
<div class="modal fade" id="aiGenerateModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header bg-primary text-white border-0 py-4">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded-circle p-2 me-3">
                        <i class="bi bi-robot fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0">AI Curriculum Generator</h5>
                        <small class="opacity-75">Professional structured tasks in seconds</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <!-- Step 1: Selection -->
                <div id="aiStep1" class="p-4">
                    <div class="alert alert-info small border-0 bg-info bg-opacity-10 text-info rounded-3 mb-4">
                        <i class="bi bi-info-circle-fill me-2"></i> Generating a new curriculum will replace any existing tasks for this course.
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Select Internship Domain</label>
                        <select id="aiJobRole" class="form-select rounded-3 border-2 p-3" onchange="previewAiCurriculum()">
                            <option value="" disabled selected>Choose a role...</option>
                            <option value="web_dev">🌐 Full Stack Web Development (3 Weeks)</option>
                            <option value="uiux">🎨 UI/UX Design & Research (3 Weeks)</option>
                            <option value="data_science">📊 Data Science & Analytics (3 Weeks)</option>
                            <option value="digital_marketing">🚀 Digital Marketing (3 Weeks)</option>
                            <option value="business_analytics">📈 Business Analytics (3 Weeks)</option>
                        </select>
                    </div>
                    <div class="text-center py-4 text-muted" id="aiPlaceholder">
                        <i class="bi bi-stars fs-1 opacity-25"></i>
                        <p class="mt-2">Select a role above to generate a preview</p>
                    </div>
                </div>

                <!-- Step 2: Edit & Confirm -->
                <div id="aiStep2" class="p-0 d-none">
                    <div class="bg-light p-3 border-bottom d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-primary">Curriculum Preview (Editable)</span>
                        <button type="button" class="btn btn-sm btn-link text-decoration-none" onclick="resetAiModal()">Change Role</button>
                    </div>
                    <div class="p-4" style="max-height: 400px; overflow-y: auto;" id="aiTaskContainer">
                        <!-- Tasks dynamically injected here -->
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="aiSaveForm">
                    <input type="hidden" name="action" value="ai_save_curriculum">
                    <input type="hidden" name="course_id" id="aiModalCourseId">
                    <input type="hidden" name="tasks_data" id="aiModalTasksData">
                    <button type="button" id="aiSubmitBtn" class="btn btn-primary rounded-pill px-4 fw-bold shadow d-none" onclick="submitAiCurriculum()">
                        Apply Curriculum <i class="bi bi-check-all ms-1"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const AI_TEMPLATES = {
    web_dev: [
        {week: 1, title: 'Portfolio Architecture', description: 'Create a mobile-first responsive portfolio.', objectives: 'Master Flexbox/Grid layout.', deliverables: 'Source Code ZIP, Live URL'},
        {week: 2, title: 'Dynamic Components', description: 'Add interactivity using JavaScript.', objectives: 'DOM manipulation and event handling.', deliverables: 'JS modules, Testing report'},
        {week: 3, title: 'Production Deployment', description: 'Optimize and deploy the final app.', objectives: 'Performance optimization and CI/CD.', deliverables: 'Final Hosted Link'}
    ],
    uiux: [
        {week: 1, title: 'User Research', description: 'Define personas and low-fi wireframes.', objectives: 'Understand user pain points.', deliverables: 'Personas PDF, Wireframe Link'},
        {week: 2, title: 'High-Fi Prototyping', description: 'Create polished UI with interactions.', objectives: 'Master Figma components.', deliverables: 'Interactive Prototype'},
        {week: 3, title: 'Usability Testing', description: 'Refine designs based on user feedback.', objectives: 'Iterative design process.', deliverables: 'Testing Case Study'}
    ],
    data_science: [
        {week: 1, title: 'Data Cleaning', description: 'Clean a messy dataset for analysis.', objectives: 'Master Pandas/NumPy.', deliverables: 'Cleaned CSV, Notebook'},
        {week: 2, title: 'EDA & Visuals', description: 'Uncover trends using Seaborn/Plotly.', objectives: 'Storytelling with data.', deliverables: 'Dashboard Report'},
        {week: 3, title: 'Modeling', description: 'Build predictive machine learning models.', objectives: 'Understand accuracy/loss.', deliverables: 'Model evaluation PDF'}
    ],
    digital_marketing: [
        {week: 1, title: 'Brand Audit & Strategy', description: 'Audit an existing brand and define a digital marketing strategy.', objectives: 'Understand brand positioning and target audience.', deliverables: 'Brand Audit PDF, Strategy Doc'},
        {week: 2, title: 'SEO & Content Campaign', description: 'Execute an SEO-driven content campaign with keyword research.', objectives: 'Master on-page SEO and content planning.', deliverables: 'SEO Report, 3 Blog Drafts'},
        {week: 3, title: 'Paid Ads & Analytics', description: 'Run a mock Google/Meta ad campaign and analyze results.', objectives: 'Understand ROAS, CTR and conversion funnels.', deliverables: 'Campaign Report, Analytics Dashboard'}
    ],
    business_analytics: [
        {week: 1, title: 'Problem Framing & Data Collection', description: 'Define a business problem and identify relevant data sources.', objectives: 'Practice structured problem-solving frameworks.', deliverables: 'Problem Statement Doc, Data Sources List'},
        {week: 2, title: 'Dashboard & KPIs', description: 'Build a KPI dashboard using Excel or Google Data Studio.', objectives: 'Translate raw data into business insights.', deliverables: 'Dashboard File, KPI Definitions'},
        {week: 3, title: 'Recommendations Report', description: 'Present findings with actionable business recommendations.', objectives: 'Data storytelling and executive communication.', deliverables: 'Final Report PDF, Slide Deck'}
    ]
};

function previewAiCurriculum() {
    const role = document.getElementById('aiJobRole').value;
    const tasks = AI_TEMPLATES[role] || [];
    if (!tasks.length) return;

    const container = document.getElementById('aiTaskContainer');
    container.innerHTML = '';
    
    tasks.forEach((t, i) => {
        container.innerHTML += `
            <div class="ai-task-edit-item mb-4 pb-4 border-bottom">
                <div class="d-flex justify-content-between mb-2">
                    <span class="badge bg-dark">Week ${t.week}</span>
                    <span class="small text-muted">Editable Field</span>
                </div>
                <input type="text" class="form-control fw-bold mb-2 ai-task-title" value="${t.title}" data-index="${i}">
                <textarea class="form-control small mb-2 ai-task-desc" rows="2" data-index="${i}">${t.description}</textarea>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="x-small fw-bold text-muted text-uppercase">Objectives</label>
                        <input type="text" class="form-control form-control-sm ai-task-obj" value="${t.objectives}" data-index="${i}">
                    </div>
                    <div class="col-6">
                        <label class="x-small fw-bold text-muted text-uppercase">Deliverables</label>
                        <input type="text" class="form-control form-control-sm ai-task-del" value="${t.deliverables}" data-index="${i}">
                    </div>
                </div>
            </div>
        `;
    });

    document.getElementById('aiStep1').classList.add('d-none');
    document.getElementById('aiStep2').classList.remove('d-none');
    document.getElementById('aiSubmitBtn').classList.remove('d-none');
}

function resetAiModal() {
    document.getElementById('aiStep1').classList.remove('d-none');
    document.getElementById('aiStep2').classList.add('d-none');
    document.getElementById('aiSubmitBtn').classList.add('d-none');
    document.getElementById('aiJobRole').value = '';
}

function submitAiCurriculum() {
    const tasks = [];
    const titles = document.querySelectorAll('.ai-task-title');
    const descs = document.querySelectorAll('.ai-task-desc');
    const objs = document.querySelectorAll('.ai-task-obj');
    const dels = document.querySelectorAll('.ai-task-del');

    titles.forEach((el, i) => {
        tasks.push({
            week: i + 1,
            title: el.value,
            description: descs[i].value,
            objectives: objs[i].value,
            deliverables: dels[i].value
        });
    });

    document.getElementById('aiModalTasksData').value = JSON.stringify(tasks);
    document.getElementById('aiSaveForm').submit();
}

function setAiCourseId(id, title) {
    document.getElementById('aiModalCourseId').value = id;
}
function applyTaskTemplate(id) {
    const template = `Objective: [Enter the main goal of this week's task]

Deliverables:
- [Item 1, e.g., Source Code ZIP]
- [Item 2, e.g., Documentation PDF]

Key Steps:
1. [Step 1]
2. [Step 2]
3. [Step 3]

Evaluation Criteria:
- [Criteria 1, e.g., Code Quality]
- [Criteria 2, e.g., Responsive Design]`;
    
    const el = document.getElementById(id);
    if (el) {
        el.value = template;
        el.focus();
    }
}
function setCourseId(id, title, week) {
    document.getElementById('modalCourseId').value = id;
    document.getElementById('modalCourseTitle').innerText = title;
    document.getElementById('modalWeekNumber').value = week;
}
function editTask(task) {
    document.getElementById('editTaskId').value = task.id;
    document.getElementById('editTaskTitle').value = task.title;
    document.getElementById('editTaskDesc').value = task.description;
    document.getElementById('editObjectives').value = task.objectives || '';
    document.getElementById('editDeliverables').value = task.deliverables || '';
    document.getElementById('editWeekNumber').value = task.week_number;
    if (task.deadline) {
        const d = new Date(task.deadline);
        const dateStr = d.getFullYear() + '-' + 
                        String(d.getMonth() + 1).padStart(2, '0') + '-' + 
                        String(d.getDate()).padStart(2, '0') + 'T' + 
                        String(d.getHours()).padStart(2, '0') + ':' + 
                        String(d.getMinutes()).padStart(2, '0');
        document.getElementById('editDeadline').value = dateStr;
    } else {
        document.getElementById('editDeadline').value = '';
    }
    const modal = new bootstrap.Modal(document.getElementById('editTaskModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
