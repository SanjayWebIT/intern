<?php
// instructor/manage_course.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

$course_id = $_GET['id'] ?? null;
if (!$course_id) {
    redirect('instructor/index.php');
}

// Instructors have global access to manage any course
$stmt = $pdo->prepare("
    SELECT c.*, cat.name AS category_name, cat.icon AS category_icon
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE c.id = ?
");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
if (!$course) {
    redirect('instructor/index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'update_thumbnail') {
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads/thumbnails/';
            $file_info = pathinfo($_FILES['thumbnail']['name']);
            $extension = strtolower($file_info['extension']);
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($extension, $allowed)) {
                $new_name = uniqid('thumb_') . '.' . $extension;
                if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $upload_dir . $new_name)) {
                    $new_path = 'uploads/thumbnails/' . $new_name;
                    $pdo->prepare("UPDATE courses SET thumbnail = ? WHERE id = ?")->execute([$new_path, $course_id]);
                    $success = 'Thumbnail updated successfully!';
                    // Refresh course data
                    $course['thumbnail'] = $new_path;
                }
            } else {
                $error = 'Invalid file type. Please use JPG, PNG, or WEBP.';
            }
        }
    }

    if ($_POST['action'] === 'add_module') {
        $title     = trim($_POST['title']     ?? '');
        $video_url = trim($_POST['video_url'] ?? '');

        // Extract YouTube ID if it's a full URL
        if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $video_url, $match)) {
            $video_url = $match[1];
        }

        if (empty($title) || empty($video_url)) {
            $error = 'Title and YouTube URL are required.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO modules (course_id, title, video_url) VALUES (?, ?, ?)");
            if ($stmt->execute([$course_id, $title, $video_url])) {
                $success = 'Module added successfully!';
            } else {
                $error = 'Failed to add module.';
            }
        }
    }

    if ($_POST['action'] === 'delete_module') {
        $module_id = (int)($_POST['module_id'] ?? 0);
        if ($module_id > 0) {
            // Ensure module belongs to this course
            $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ? AND course_id = ?");
            if ($stmt->execute([$module_id, $course_id])) {
                $success = 'Module deleted successfully.';
            } else {
                $error = 'Failed to delete module.';
            }
        }
    }

    if ($_POST['action'] === 'add_project') {
        $title = trim($_POST['project_title'] ?? '');
        $desc  = trim($_POST['project_desc'] ?? '');
        if (!empty($title) && !empty($desc)) {
            $stmt = $pdo->prepare("INSERT INTO projects (course_id, title, description) VALUES (?, ?, ?)");
            if ($stmt->execute([$course_id, $title, $desc])) {
                $success = 'Project task added successfully!';
            }
        }
    }

    if ($_POST['action'] === 'update_project') {
        $title = trim($_POST['project_title'] ?? '');
        $desc  = trim($_POST['project_desc'] ?? '');
        if (!empty($title) && !empty($desc)) {
            $stmt = $pdo->prepare("UPDATE projects SET title = ?, description = ? WHERE course_id = ?");
            if ($stmt->execute([$title, $desc, $course_id])) {
                $success = 'Project task updated successfully!';
            }
        }
    }
    if ($_POST['action'] === 'update_settings') {
        $teaching_mode = $_POST['teaching_mode'] ?? 'video';
        $show_offer_letter = isset($_POST['show_offer_letter']) ? 1 : 0;
        $show_tasks = isset($_POST['show_tasks']) ? 1 : 0;
        $show_evaluation = isset($_POST['show_evaluation']) ? 1 : 0;
        $show_certificate = isset($_POST['show_certificate']) ? 1 : 0;
        $show_lessons = isset($_POST['show_lessons']) ? 1 : 0;
        $required_tasks = (int)($_POST['required_tasks'] ?? 3);

        $sql = "UPDATE courses SET teaching_mode = ?, show_offer_letter = ?, show_tasks = ?, show_evaluation = ?, show_certificate = ?, show_lessons = ?, required_tasks = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$teaching_mode, $show_offer_letter, $show_tasks, $show_evaluation, $show_certificate, $show_lessons, $required_tasks, $course_id])) {
            $success = 'Settings updated successfully!';
            // Refresh course data
            $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
            $stmt->execute([$course_id]);
            $course = array_merge($course, $stmt->fetch());
        }
    }

    if ($_POST['action'] === 'add_task') {
        // Fetch current count
        $t_stmt = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ?");
        $t_stmt->execute([$course_id]);
        $existing_task_count = (int)$t_stmt->fetchColumn();

        $max_tasks = (int)($course['required_tasks'] ?? 3);

        // Enforce max tasks per course
        if ($existing_task_count >= $max_tasks) {
            $error = "Maximum $max_tasks tasks reached for this internship. You cannot add more.";
        } else {
            $week = (int)$_POST['week_number'];
            $title = trim($_POST['task_title']);
            $desc = trim($_POST['task_desc']);
            $obj = trim($_POST['objectives'] ?? '');
            $del = trim($_POST['deliverables'] ?? '');
            $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;
            
            $ref_path = null;
            if (isset($_FILES['reference_file']) && $_FILES['reference_file']['error'] === UPLOAD_ERR_OK) {
                $up_dir = __DIR__ . '/../uploads/tasks/';
                if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
                $filename = time() . '_' . $_FILES['reference_file']['name'];
                if (move_uploaded_file($_FILES['reference_file']['tmp_name'], $up_dir . $filename)) {
                    $ref_path = 'uploads/tasks/' . $filename;
                }
            }

            $stmt = $pdo->prepare("INSERT INTO internship_tasks (course_id, week_number, title, description, objectives, deliverables, deadline, reference_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$course_id, $week, $title, $desc, $obj, $del, $deadline, $ref_path])) {
                $success = 'Task added successfully! (' . ($existing_task_count + 1) . '/' . $max_tasks . ')';
            } else {
                $error = 'Task title is required.';
            }
        }
    }

    if ($_POST['action'] === 'update_task') {
        $task_id = (int)$_POST['task_id'];
        $week = (int)$_POST['week_number'];
        $title = trim($_POST['task_title']);
        $desc = trim($_POST['task_desc']);
        $obj = trim($_POST['objectives'] ?? '');
        $del = trim($_POST['deliverables'] ?? '');
        $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

        $stmt = $pdo->prepare("UPDATE internship_tasks SET week_number = ?, title = ?, description = ?, objectives = ?, deliverables = ?, deadline = ? WHERE id = ? AND course_id = ?");
        if ($stmt->execute([$week, $title, $desc, $obj, $del, $deadline, $task_id, $course_id])) {
            $success = 'Task updated successfully!';
        }
    }

    if ($_POST['action'] === 'delete_task') {
        $task_id = (int)($_POST['task_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM internship_tasks WHERE id = ? AND course_id = ?");
        if ($stmt->execute([$task_id, $course_id])) {
            $success = 'Task deleted successfully.';
        }
    }

    if ($_POST['action'] === 'remove_student') {
        $student_id = (int)$_POST['student_id'];
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE user_id = ? AND course_id = ?");
        if ($stmt->execute([$student_id, $course_id])) {
            $success = 'Student enrollment removed.';
        }
    }

    if ($_POST['action'] === 'generate_curriculum') {
        $track = $_POST['track'] ?? 'web';
        $curriculums = [
            'web' => [
                ['week' => 1, 'title' => 'HTML5 & Semantic Structure', 'desc' => 'Master the art of semantic HTML. Build a well-structured document using modern tags. Objective: Accessibility and SEO.'],
                ['week' => 2, 'title' => 'CSS3 & Responsive Design', 'desc' => 'Create a fully responsive landing page using Flexbox and Grid. Ensure cross-device compatibility.'],
                ['week' => 3, 'title' => 'JavaScript & DOM Manipulation', 'desc' => 'Build an interactive dashboard that fetches real-time data using Fetch API and updates the UI dynamically.'],
                ['week' => 4, 'title' => 'Frontend Framework Basics', 'desc' => 'Introduction to component-based architecture. Build a simple reusable UI library.'],
                ['week' => 5, 'title' => 'Backend API Integration', 'desc' => 'Connect your frontend to a RESTful API. Handle authentication and secure data transmission.'],
                ['week' => 6, 'title' => 'Deployment & Final Audit', 'desc' => 'Deploy your project to a cloud platform. Optimize performance and perform security checks.'],
            ],
            'design' => [
                ['week' => 1, 'title' => 'UI Fundamentals & Layouts', 'desc' => 'Learn typography, color theory, and grid systems in UI design.'],
                ['week' => 2, 'title' => 'User Research & Wireframing', 'desc' => 'Create user personas and map out the user journey. Build low-fidelity wireframes.'],
                ['week' => 3, 'title' => 'High-Fidelity Prototyping', 'desc' => 'Turn wireframes into high-fidelity designs using modern design tools.'],
                ['week' => 4, 'title' => 'Interactive Components', 'desc' => 'Add animations and transitions to your prototype to simulate real-world usage.'],
                ['week' => 5, 'title' => 'Design System Creation', 'desc' => 'Build a scalable design system with buttons, inputs, and tokens.'],
                ['week' => 6, 'title' => 'Final Presentation & Portfolio', 'desc' => 'Finalize your case study and prepare for final mentor review.'],
            ]
        ];

        $data = $curriculums[$track] ?? $curriculums['web'];
        $pdo->prepare("DELETE FROM internship_tasks WHERE course_id = ?")->execute([$course_id]);
        $stmt = $pdo->prepare("INSERT INTO internship_tasks (course_id, week_number, title, description) VALUES (?, ?, ?, ?)");
        foreach($data as $item) {
            $stmt->execute([$course_id, $item['week'], $item['title'], $item['desc']]);
        }
        $success = "Professional " . ucfirst($track) . " curriculum generated successfully!";
        // Refresh tasks
        $stmt = $pdo->prepare("SELECT * FROM internship_tasks WHERE course_id = ? ORDER BY week_number ASC");
        $stmt->execute([$course_id]);
        $tasks = $stmt->fetchAll();
    }
}

// Fetch modules
$stmt = $pdo->prepare("SELECT * FROM modules WHERE course_id = ? ORDER BY order_index ASC, id ASC");
$stmt->execute([$course_id]);
$modules = $stmt->fetchAll();

// Fetch internship tasks
$stmt = $pdo->prepare("SELECT * FROM internship_tasks WHERE course_id = ? ORDER BY week_number ASC, created_at ASC");
$stmt->execute([$course_id]);
$tasks = $stmt->fetchAll();
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <h3 class="fw-bold mb-1">Manage: <span class="text-primary"><?= htmlspecialchars($course['title']) ?></span></h3>
                <div class="d-flex gap-2 align-items-center">
                    <small class="text-muted"><?= $course['category_icon'] ?? '' ?> <?= htmlspecialchars($course['category_name'] ?? '') ?></small>
                    <?php if(!empty($course['difficulty'])): ?>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size:.72rem;"><?= htmlspecialchars($course['difficulty']) ?></span>
                    <?php endif; ?>
                    <?php if(!empty($course['duration_weeks'])): ?>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size:.72rem;"><i class="bi bi-clock me-1"></i><?= $course['duration_weeks'] ?> Weeks</span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="../course.php?id=<?= $course['id'] ?>" class="btn btn-outline-primary" target="_blank"><i class="bi bi-eye me-2"></i>Preview Course</a>
        </div>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'created'): ?>
            <div class="alert alert-success shadow-sm"><i class="bi bi-check-circle-fill me-2"></i>Course created successfully! Now add some modules.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success shadow-sm"><i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Sidebar Controls -->
            <div class="col-lg-4">
                
                <!-- Course Mode & Features -->
                <div class="card card-glass p-4 border-0 mb-4">
                    <h5 class="fw-bold mb-3">Course Mode & Features</h5>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_settings">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Course Type</label>
                            <select name="teaching_mode" class="form-select form-select-sm">
                                <option value="video" <?= $course['teaching_mode'] === 'video' ? 'selected' : '' ?>>Video Course</option>
                                <option value="task" <?= $course['teaching_mode'] === 'task' ? 'selected' : '' ?>>Task-Based Course</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <p class="small fw-bold text-muted mb-2">Enabled Steps:</p>
                            <div class="col-md-12">
                                <label class="form-label fw-bold small">Enable Features</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="form-check form-switch mb-1">
                                            <input class="form-check-input" type="checkbox" name="show_offer_letter" id="swOffer" <?= $course['show_offer_letter'] ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="swOffer">Offer Letter</label>
                                        </div>
                                        <div class="form-check form-switch mb-1">
                                            <input class="form-check-input" type="checkbox" name="show_tasks" id="swTasks" <?= $course['show_tasks'] ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="swTasks">Tasks</label>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-check form-switch mb-1">
                                            <input class="form-check-input" type="checkbox" name="show_certificate" id="swCert" <?= $course['show_certificate'] ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="swCert">Certificate</label>
                                        </div>
                                        <div class="form-check form-switch mb-1">
                                            <input class="form-check-input" type="checkbox" name="show_lessons" id="sw5" <?= $course['show_lessons'] ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="sw5">Lessons</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12 mt-3">
                                <div class="alert alert-info py-2 px-3 mb-0 x-small border-0 shadow-none">
                                    <i class="bi bi-info-circle me-1"></i> Standard 3-Task internship model active.
                                </div>
                                <input type="hidden" name="required_tasks" value="3">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 rounded-pill">Update Settings</button>
                    </form>
                </div>

                <!-- Thumbnail Settings -->
                <div class="card card-glass p-4 border-0 mb-4">
                    <h5 class="fw-bold mb-3">Course Thumbnail</h5>
                    <div class="mb-3 text-center">
                        <?php if(!empty($course['thumbnail'])): ?>
                            <img src="../<?= htmlspecialchars($course['thumbnail']) ?>" class="rounded-3 shadow-sm w-100" style="height:150px; object-fit:cover;">
                        <?php else: ?>
                            <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center" style="height:150px; font-size:3rem;">
                                <?= $course['category_icon'] ?? '📚' ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_thumbnail">
                        <div class="mb-3">
                            <input type="file" name="thumbnail" class="form-control form-control-sm" required accept="image/*">
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm w-100 rounded-pill">Update Image</button>
                    </form>
                </div>

                <!-- Add Module Form (Only for Video/Hybrid) -->
                <?php if ($course['show_lessons']): ?>
                <div class="card card-glass p-4 border-0 mb-4">
                    <h5 class="fw-bold mb-4">Add New Module</h5>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="add_module">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Module Title</label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g., Introduction to the Course">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-medium">YouTube URL / Video ID</label>
                            <input type="text" name="video_url" class="form-control" required placeholder="e.g., https://youtube.com/watch?v=XYZ">
                        </div>
                        <button type="submit" class="btn btn-primary-custom w-100">Add Module</button>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Add Internship Task Form -->
                <?php if ($course['teaching_mode'] === 'task'): ?>
                <div class="card card-glass p-4 border-0 sticky-top" style="top: 100px;">
                    <?php
                    $task_count_check = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ?");
                    $task_count_check->execute([$course_id]);
                    $current_task_count = (int)$task_count_check->fetchColumn();
                    $max_tasks = (int)($course['required_tasks'] ?? 3);
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">Add Task</h5>
                        <span class="badge <?= $current_task_count >= $max_tasks ? 'bg-danger' : 'bg-primary' ?> rounded-pill"><?= $current_task_count ?>/<?= $max_tasks ?></span>
                    </div>
                    <?php if ($current_task_count >= $max_tasks): ?>
                    <div class="alert alert-warning border-0 rounded-3 small">
                        <i class="bi bi-info-circle me-1"></i>
                        Maximum <?= $max_tasks ?> tasks reached. Delete an existing task to add a new one.
                    </div>
                    <?php else: ?>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="add_task">
                        <div class="mb-3">
                            <label class="form-label fw-medium small">Week Number</label>
                            <input type="number" name="week_number" class="form-control" required value="<?= count($tasks) + 1 ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium small">Task Title</label>
                            <input type="text" name="task_title" class="form-control" required placeholder="e.g., Design Social Media Posts">
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-medium small mb-0">Description</label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none x-small" onclick="applyTaskTemplate('taskDescSidebar')">
                                    <i class="bi bi-magic me-1"></i> Template
                                </button>
                            </div>
                            <textarea name="task_desc" id="taskDescSidebar" class="form-control" rows="5"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium small">Deadline</label>
                            <input type="datetime-local" name="deadline" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium small">Learning Objectives</label>
                            <textarea name="objectives" class="form-control" rows="2" placeholder="What should they learn?"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium small">Required Deliverables</label>
                            <textarea name="deliverables" class="form-control" rows="2" placeholder="e.g. GitHub Link, PDF"></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-medium small">Reference File (Optional)</label>
                            <input type="file" name="reference_file" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-warning w-100">Add Task (<?= $current_task_count ?>/<?= $max_tasks ?>)</button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Course Project (New Section) -->
                <?php
                $stmt = $pdo->prepare("SELECT * FROM projects WHERE course_id = ?");
                $stmt->execute([$course_id]);
                $project = $stmt->fetch();
                ?>
                <div class="card card-glass p-4 border-0 mt-4">
                    <h5 class="fw-bold mb-3"><?= $project ? 'Manage' : 'Add' ?> Project Submission Task</h5>
                    <p class="small text-muted mb-3">Add a mandatory project task that students must submit (zip file) to receive the certificate.</p>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="<?= $project ? 'update_project' : 'add_project' ?>">
                        <div class="mb-3">
                            <label class="form-label fw-medium small">Project Title</label>
                            <input type="text" name="project_title" class="form-control form-control-sm" required value="<?= htmlspecialchars($project['title'] ?? 'Final Capstone Project') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium small">Instructions / Requirements</label>
                            <textarea name="project_desc" class="form-control form-control-sm" rows="4" required placeholder="Describe what the student needs to build..."><?= htmlspecialchars($project['description'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-<?= $project ? 'success' : 'primary' ?> btn-sm w-100 rounded-pill">
                            <?= $project ? 'Update Project' : 'Add Project Task' ?>
                        </button>
                    </form>

                    <?php if($project): ?>
                        <div class="mt-3 pt-3 border-top">
                            <h6 class="fw-bold small mb-2">Submissions: 
                                <span class="badge bg-primary">
                                    <?php
                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM project_submissions WHERE project_id = ?");
                                    $stmt->execute([$project['id']]);
                                    echo $stmt->fetchColumn();
                                    ?>
                                </span>
                            </h6>
                            <a href="project_submissions.php?id=<?= $project['id'] ?>" class="btn btn-outline-dark btn-sm w-100 rounded-pill">View Submissions</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Lists Section -->
            <div class="col-lg-8">
                
                <!-- Internship Tasks List -->
                <?php if ($course['teaching_mode'] === 'task'): ?>
                <div class="card card-glass p-0 border-0 mb-4">
                    <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Internship Tasks (<span class="text-warning"><?= count($tasks) ?></span>)</h5>
                        <div class="d-flex gap-2">
                            <a href="evaluate_tasks.php?id=<?= $course_id ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-star me-2"></i>Evaluate</a>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#genModal">
                                <i class="bi bi-magic me-1"></i> Auto-Gen
                            </button>
                            <button class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                                <i class="bi bi-plus-lg me-1"></i>Add Task
                            </button>
                        </div>
                    </div>
                    <?php if (empty($tasks)): ?>
                        <div class="p-5 text-center">
                            <i class="bi bi-list-check text-secondary mb-3" style="font-size: 3rem;"></i>
                            <h5 class="text-secondary">No tasks added yet.</h5>
                            <p class="text-muted">Students will see these tasks in the dashboard.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($tasks as $task): ?>
                                <div class="list-group-item p-4 bg-transparent">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <span class="badge bg-warning text-dark mb-2">Week <?= $task['week_number'] ?></span>
                                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($task['title']) ?></h6>
                                            <p class="small text-muted mb-2"><?= nl2br(htmlspecialchars($task['description'])) ?></p>
                                            <?php if($task['deadline']): ?>
                                                <small class="text-danger d-block mb-1"><i class="bi bi-clock-history me-1"></i>Deadline: <?= date('M d, Y H:i', strtotime($task['deadline'])) ?></small>
                                            <?php endif; ?>
                                            <?php if($task['reference_file']): ?>
                                                <a href="../<?= $task['reference_file'] ?>" class="btn btn-link btn-sm p-0 text-decoration-none" download><i class="bi bi-file-earmark-arrow-down me-1"></i>Reference File</a>
                                            <?php endif; ?>
                                        </div>
                                        <form method="POST" onsubmit="return confirm('Delete this task?')">
                                            <input type="hidden" name="action" value="delete_task">
                                            <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Module List -->
                <?php if ($course['show_lessons']): ?>
                <div class="card card-glass p-0 border-0">
                    <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Video Lessons (<span class="text-primary"><?= count($modules) ?></span>)</h5>
                    </div>
                    <?php if (empty($modules)): ?>
                        <div class="p-5 text-center">
                            <i class="bi bi-camera-video text-secondary mb-3" style="font-size: 3rem;"></i>
                            <h5 class="text-secondary">No lessons added yet.</h5>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush rounded-bottom">
                                <?php foreach ($modules as $index => $module): ?>
                                <div class="list-group-item p-3 d-flex align-items-center bg-transparent">
                                    <div class="me-3 fw-bold text-secondary fs-6" style="min-width:2rem;">
                                        <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="fw-bold mb-1"><?= htmlspecialchars($module['title']) ?></h6>
                                        <small class="text-secondary">
                                            <i class="bi bi-youtube text-danger me-1"></i>ID: <?= htmlspecialchars($module['video_url']) ?>
                                        </small>
                                    </div>
                                    <form method="POST" class="ms-3" onsubmit="return confirm('Delete this module?')">
                                        <input type="hidden" name="action" value="delete_module">
                                        <input type="hidden" name="module_id" value="<?= $module['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                                <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <!-- Enrolled Students List -->
                <div class="card card-glass p-0 border-0 mt-4">
                    <?php
                    $stmt = $pdo->prepare("
                        SELECT u.id, u.name, u.email, e.enrolled_at, e.progress_percent
                        FROM enrollments e
                        JOIN users u ON e.user_id = u.id
                        WHERE e.course_id = ?
                        ORDER BY e.enrolled_at DESC
                    ");
                    $stmt->execute([$course_id]);
                    $enrolled_students = $stmt->fetchAll();
                    ?>
                    <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0">Enrolled Students (<span class="text-primary"><?= count($enrolled_students) ?></span>)</h5>
                    </div>
                    <?php if (empty($enrolled_students)): ?>
                        <div class="p-5 text-center">
                            <i class="bi bi-people text-secondary mb-3" style="font-size: 3rem;"></i>
                            <h5 class="text-secondary">No students enrolled yet.</h5>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr class="x-small text-uppercase text-muted">
                                        <th class="ps-4">Student</th>
                                        <th>Enrolled On</th>
                                        <th>Progress</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrolled_students as $s): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold small"><?= htmlspecialchars($s['name']) ?></div>
                                            <div class="x-small text-muted"><?= htmlspecialchars($s['email']) ?></div>
                                        </td>
                                        <td><span class="x-small text-muted"><?= date('M j, Y', strtotime($s['enrolled_at'])) ?></span></td>
                                        <td>
                                            <div class="progress" style="height: 4px; width: 60px;">
                                                <div class="progress-bar bg-primary" style="width: <?= $s['progress_percent'] ?>%"></div>
                                            </div>
                                            <small class="x-small"><?= $s['progress_percent'] ?>%</small>
                                        </td>
                                        <td class="text-end pe-4">
                                            <form method="POST" onsubmit="return confirm('Unenroll this student? This will delete their progress!')">
                                                <input type="hidden" name="action" value="remove_student">
                                                <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger border-0">
                                                    <i class="bi bi-person-x fs-5"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Task Modal -->
<div class="modal fade" id="addTaskModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add Internship Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add_task">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Week No.</label>
                            <input type="number" name="week_number" class="form-control" value="<?= count($tasks) + 1 ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Task Title</label>
                            <input type="text" name="task_title" class="form-control" placeholder="e.g. Portfolio Website" required>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-bold mb-0">Description / Instructions</label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none x-small" onclick="applyTaskTemplate('taskDescModal')">
                                    <i class="bi bi-magic me-1"></i> Use Pro Template
                                </button>
                            </div>
                            <textarea name="task_desc" id="taskDescModal" class="form-control mb-3" rows="4" placeholder="Detail the requirements..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Learning Objectives</label>
                            <textarea name="objectives" class="form-control mb-3" rows="2" placeholder="What should they learn?"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Required Deliverables</label>
                            <textarea name="deliverables" class="form-control" rows="2" placeholder="e.g., GitHub Link, PDF Report"></textarea>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Deadline (Optional)</label>
                            <input type="datetime-local" name="deadline" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Reference File (.pdf, .zip, etc.)</label>
                            <input type="file" name="reference_file" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Create Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Auto Gen Modal -->
<div class="modal fade" id="genModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Curriculum Auto-Generator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="generate_curriculum">
                    <p class="text-muted small mb-4">Choose a track to automatically generate a professional 6-week curriculum. <br><strong class="text-danger">Warning: This will delete existing tasks for this course.</strong></p>
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="form-check card p-3 mb-2">
                                <input class="form-check-input ms-0 me-3 mt-1" type="radio" name="track" value="web" id="trWeb" checked>
                                <label class="form-check-label ps-4" for="trWeb">
                                    <span class="fw-bold d-block">Web Development Track</span>
                                    <span class="small text-muted">HTML, CSS, JS, Frameworks, API Integration & Deployment.</span>
                                </label>
                            </div>
                            <div class="form-check card p-3 mb-2">
                                <input class="form-check-input ms-0 me-3 mt-1" type="radio" name="track" value="design" id="trDesign">
                                <label class="form-check-label ps-4" for="trDesign">
                                    <span class="fw-bold d-block">UI/UX Design Track</span>
                                    <span class="small text-muted">Typography, Research, Prototyping & Design Systems.</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Generate 6-Week Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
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
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
