<?php
// admin/edit_course.php — Detailed course editing
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$course_id = (int)($_GET['id'] ?? 0);
if (!$course_id) { redirect('courses.php'); }

$success = '';
$error   = '';

// ── Update Course ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price       = (float)($_POST['price'] ?? 0);
    $difficulty  = $_POST['difficulty'] ?? 'Beginner';
    $status      = $_POST['status']     ?? 'draft';
    $description = trim($_POST['description'] ?? '');
    $skills      = trim($_POST['skills'] ?? '');
    $instructor_id = (int)($_POST['instructor_id'] ?? 0);
    $required_tasks = (int)($_POST['required_tasks'] ?? 3);

    $teaching_mode = $_POST['teaching_mode'] ?? 'video';
    $show_offer      = isset($_POST['show_offer_letter']) ? 1 : 0;
    $show_tasks      = isset($_POST['show_tasks']) ? 1 : 0;
    $show_eval       = isset($_POST['show_evaluation']) ? 1 : 0;
    $show_cert       = isset($_POST['show_certificate']) ? 1 : 0;
    $show_lessons    = isset($_POST['show_lessons']) ? 1 : 0;

    if (empty($title)) {
        $error = 'Course title is required.';
    } else {
        $upd = $pdo->prepare("
            UPDATE courses 
            SET title = ?, category_id = ?, instructor_id = ?, price = ?, difficulty = ?, status = ?, description = ?, skills = ?,
                teaching_mode = ?, show_offer_letter = ?, show_tasks = ?, show_evaluation = ?, show_certificate = ?, show_lessons = ?,
                required_tasks = ?
            WHERE id = ?
        ");
        if ($upd->execute([
            $title, $category_id, $instructor_id, $price, $difficulty, $status, $description, $skills,
            $teaching_mode, $show_offer, $show_tasks, $show_eval, $show_cert, $show_lessons,
            $required_tasks,
            $course_id
        ])) {
            $success = 'Course details updated successfully!';
            $course = array_merge($course, [
                'title'=>$title, 'category_id'=>$category_id, 'price'=>$price, 'difficulty'=>$difficulty, 'status'=>$status, 
                'description'=>$description, 'skills'=>$skills, 'teaching_mode'=>$teaching_mode, 
                'show_offer_letter'=>$show_offer, 'show_tasks'=>$show_tasks, 'show_evaluation'=>$show_eval, 
                'show_certificate'=>$show_cert, 'show_lessons'=>$show_lessons
            ]);
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'generate_curriculum') {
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
    }

    if (isset($_POST['action']) && $_POST['action'] === 'remove_student') {
        $student_id = (int)$_POST['student_id'];
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE user_id = ? AND course_id = ?");
        if ($stmt->execute([$student_id, $course_id])) {
            $success = 'Student enrollment removed.';
        }
    }
}

// ── Fetch current data ────────────────────────────────────────────────
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) { redirect('courses.php'); }

// Fetch categories for dropdown
$cats = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
// Fetch instructors for dropdown
$instructors = $pdo->query("SELECT id, name FROM users WHERE role = 'instructor' ORDER BY name")->fetchAll();
?>

<div class="row g-0">
    <!-- Sidebar -->
    <div class="col-lg-2 d-none d-lg-block sidebar">
        <div class="mb-4 text-center">
            <div class="rounded-circle bg-danger text-white d-inline-flex justify-content-center align-items-center mb-2 fs-3 fw-bold mx-auto" style="width: 80px; height: 80px;">
                <i class="bi bi-shield-lock"></i>
            </div>
            <h6 class="fw-bold mb-0"><?= htmlspecialchars($_SESSION['user_name']) ?></h6>
            <span class="badge bg-danger mt-1">Administrator</span>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link-custom" href="index.php"><i class="bi bi-pie-chart-fill me-2"></i> Dashboard</a>
            <a class="nav-link-custom active" href="courses.php"><i class="bi bi-collection-play-fill me-2"></i> All Courses</a>
            <div class="px-4 py-3 text-muted x-small text-uppercase fw-bold ls-1 border-top mt-2">Editing Mode</div>
            <a class="nav-link-custom active bg-light text-primary" href="#"><i class="bi bi-pencil-square me-2"></i> Basic Info</a>
            <a class="nav-link-custom" href="../course.php?id=<?= $course_id ?>" target="_blank"><i class="bi bi-eye me-2"></i> Live Preview</a>
            <div class="border-top mt-2 pt-2">
                <a class="nav-link-custom" href="users.php"><i class="bi bi-people-fill me-2"></i> Users</a>
                <a class="nav-link-custom" href="categories.php"><i class="bi bi-tags-fill me-2"></i> Categories</a>
                <a class="nav-link-custom" href="settings.php"><i class="bi bi-gear-fill me-2"></i> Settings</a>
                <a class="nav-link-custom text-danger mt-auto" href="../auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="col-lg-10 p-4">
        <div class="max-width-900 mx-auto">
            
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 50px; height: 50px;">
                    <i class="bi bi-pencil-fill fs-4"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0">Modify Course</h3>
                    <small class="text-muted">ID: #<?= $course_id ?> &bull; Created: <?= date('M d, Y', strtotime($course['created_at'])) ?></small>
                </div>
            </div>

            <!-- Flash -->
            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 mb-4 shadow-sm border-0 rounded-3">
                    <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4 shadow-sm border-0 rounded-3">
                    <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" class="card card-glass border-0 p-4 p-md-5 rounded-4 shadow-lg">
                <div class="row g-4">
                    
                    <!-- Title -->
                    <div class="col-12">
                        <label class="form-label fw-bold">Course Title</label>
                        <input type="text" name="title" class="form-control form-control-lg" value="<?= htmlspecialchars($course['title']) ?>" required>
                    </div>

                    <!-- Category & Instructor -->
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">No Category</option>
                            <?php foreach ($cats as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $course['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Assigned Instructor</label>
                        <select name="instructor_id" class="form-select" required>
                            <?php foreach ($instructors as $inst): ?>
                            <option value="<?= $inst['id'] ?>" <?= $course['instructor_id'] == $inst['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($inst['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">Price (&#8377;)</label>
                        <div class="input-group">
                            <span class="input-group-text">&#8377;</span>
                            <input type="number" name="price" class="form-control" value="<?= htmlspecialchars($course['price']) ?>" step="0.01">
                        </div>
                    </div>

                    <!-- Difficulty & Status -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Difficulty Level</label>
                        <select name="difficulty" class="form-select">
                            <?php foreach (['Beginner', 'Intermediate', 'Advanced', 'Beginner → Advanced'] as $lvl): ?>
                            <option value="<?= $lvl ?>" <?= $course['difficulty'] == $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Publication Status</label>
                        <select name="status" class="form-select">
                            <option value="published" <?= $course['status'] == 'published' ? 'selected' : '' ?>>✅ Published</option>
                            <option value="draft"     <?= $course['status'] == 'draft'     ? 'selected' : '' ?>>✏️ Draft</option>
                            <option value="archived"  <?= $course['status'] == 'archived'  ? 'selected' : '' ?>>📦 Archived</option>
                        </select>
                    </div>

                    <!-- Description -->
                    <div class="col-12">
                        <label class="form-label fw-bold">Course Description</label>
                        <textarea name="description" class="form-control" rows="6"><?= htmlspecialchars($course['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Skills -->
                    <div class="col-12">
                        <label class="form-label fw-bold">Skills Covered <small class="text-muted">(comma separated)</small></label>
                        <input type="text" name="skills" class="form-control" value="<?= htmlspecialchars($course['skills'] ?? '') ?>" placeholder="PHP, MySQL, Bootstrap, API Design">
                    </div>

                    <!-- Course Mode & Features -->
                    <div class="col-12 mt-4 pt-4 border-top">
                        <h6 class="fw-bold mb-3">Course Mode & Deliverables</h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold small">Teaching Mode</label>
                                <select name="teaching_mode" class="form-select">
                                    <option value="video" <?= $course['teaching_mode'] === 'video' ? 'selected' : '' ?>>Video Course</option>
                                    <option value="task" <?= $course['teaching_mode'] === 'task' ? 'selected' : '' ?>>Task-Based (Internship)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small">Req. Tasks</label>
                                <input type="number" name="required_tasks" class="form-control" value="<?= $course['required_tasks'] ?? 3 ?>" min="1" max="12">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Enable Features</label>
                                <div class="d-flex flex-wrap gap-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="show_offer_letter" id="sw1" <?= $course['show_offer_letter'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="sw1">Offer Letter</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="show_tasks" id="sw2" <?= $course['show_tasks'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="sw2">Tasks Step</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="show_evaluation" id="sw3" <?= $course['show_evaluation'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="sw3">Evaluation Step</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="show_certificate" id="sw4" <?= $course['show_certificate'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="sw4">Certificate</label>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="show_lessons" id="sw5" <?= $course['show_lessons'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="sw5">YouTube Lessons</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="col-12 pt-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary-custom px-5 rounded-pill shadow">
                                <i class="bi bi-save me-2"></i> Save Changes
                            </button>
                            <a href="courses.php" class="btn btn-outline-secondary px-4 rounded-pill">Cancel</a>
                        </div>
                    </div>

                </div>
            </form>

            <!-- Task Management Section (Admin Only) -->
            <div class="mt-5 pt-4 border-top">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Curriculum & Tasks</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#genModal">
                        <i class="bi bi-magic me-1"></i> Auto-Gen Tasks
                    </button>
                </div>
                
                <?php
                $tasks = $pdo->prepare("SELECT * FROM internship_tasks WHERE course_id = ? ORDER BY week_number ASC");
                $tasks->execute([$course_id]);
                $task_list = $tasks->fetchAll();
                ?>
                
                <?php if (empty($task_list)): ?>
                    <div class="alert alert-light border text-center py-4">
                        <p class="mb-2 text-muted">No internship tasks found for this course.</p>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#genModal">Generate Now</button>
                    </div>
                <?php else: ?>
                    <div class="list-group shadow-sm rounded-4 overflow-hidden">
                        <?php foreach ($task_list as $t): ?>
                        <div class="list-group-item p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="badge bg-warning text-dark mb-2">Week <?= $t['week_number'] ?></span>
                                    <h6 class="fw-bold mb-1"><?= htmlspecialchars($t['title']) ?></h6>
                                    <small class="text-muted d-block"><?= substr(htmlspecialchars($t['description']), 0, 100) ?>...</small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Enrollment Management Section -->
            <div class="mt-5 pt-4 border-top">
                <h5 class="fw-bold mb-4">Enrolled Students</h5>
                <?php
                $enrolled = $pdo->prepare("
                    SELECT u.id, u.name, u.email, e.enrolled_at, e.progress_percent
                    FROM enrollments e
                    JOIN users u ON e.user_id = u.id
                    WHERE e.course_id = ?
                    ORDER BY e.enrolled_at DESC
                ");
                $enrolled->execute([$course_id]);
                $students = $enrolled->fetchAll();
                ?>
                <?php if (empty($students)): ?>
                    <div class="text-center py-4 text-muted">No students enrolled.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="text-muted small">
                                <tr>
                                    <th>Student</th>
                                    <th>Enrolled</th>
                                    <th>Progress</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $s): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold small"><?= htmlspecialchars($s['name']) ?></div>
                                        <div class="x-small text-muted"><?= htmlspecialchars($s['email']) ?></div>
                                    </td>
                                    <td class="x-small"><?= date('M j, Y', strtotime($s['enrolled_at'])) ?></td>
                                    <td>
                                        <div class="progress" style="height:4px; width:50px;">
                                            <div class="progress-bar" style="width:<?= $s['progress_percent'] ?>%"></div>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Remove student?')">
                                            <input type="hidden" name="action" value="remove_student">
                                            <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                            <button class="btn btn-sm text-danger border-0"><i class="bi bi-person-x"></i></button>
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

<!-- Auto Gen Modal -->
<div class="modal fade" id="genModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Task Generator</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="generate_curriculum">
                    <p class="text-muted small mb-4">Select a track to populate the course curriculum. <br><strong class="text-danger">Existing tasks will be replaced.</strong></p>
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="form-check card p-3 mb-2 border-primary border-opacity-10">
                                <input class="form-check-input ms-0 me-3" type="radio" name="track" value="web" id="trWeb" checked>
                                <label class="form-check-label ps-4" for="trWeb">
                                    <span class="fw-bold d-block">Web Development Track</span>
                                    <span class="x-small text-muted">HTML, CSS, JS, API Integration & Deployment.</span>
                                </label>
                            </div>
                            <div class="form-check card p-3 border-secondary border-opacity-10">
                                <input class="form-check-input ms-0 me-3" type="radio" name="track" value="design" id="trDesign">
                                <label class="form-check-label ps-4" for="trDesign">
                                    <span class="fw-bold d-block">UI/UX Design Track</span>
                                    <span class="x-small text-muted">Typography, Prototyping & Design Systems.</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" class="btn btn-primary-custom w-100 rounded-pill py-2">Generate Curriculum</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.max-width-900 { max-width: 900px; }
.form-label { color: #475569; font-size: 0.9rem; }
.form-control, .form-select {
    padding: 0.75rem 1rem;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    transition: all 0.2s;
}
.form-control:focus, .form-select:focus {
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    border-color: #4f46e5;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
