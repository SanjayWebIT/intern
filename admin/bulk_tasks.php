<?php
// admin/bulk_tasks.php — Bulk Curriculum Generator
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'bulk_generate') {
        $selected_courses = $_POST['course_ids'] ?? [];
        $track = $_POST['track'] ?? 'web';

        if (empty($selected_courses)) {
            $error = 'Please select at least one course.';
        } else {
            $curriculums = [
                'web' => [
                    ['week' => 1, 'title' => 'HTML5 & Semantic Structure', 'desc' => 'Master the art of semantic HTML. Build a well-structured document using modern tags.'],
                    ['week' => 2, 'title' => 'CSS3 & Responsive Design', 'desc' => 'Create a fully responsive landing page using Flexbox and Grid. Ensure cross-device compatibility.'],
                    ['week' => 3, 'title' => 'JavaScript & DOM Manipulation', 'desc' => 'Build an interactive dashboard that fetches real-time data using Fetch API.'],
                    ['week' => 4, 'title' => 'Frontend Framework Basics', 'desc' => 'Introduction to component-based architecture. Build simple reusable UI library.'],
                    ['week' => 5, 'title' => 'Backend API Integration', 'desc' => 'Connect your frontend to a RESTful API. Handle authentication.'],
                    ['week' => 6, 'title' => 'Deployment & Final Audit', 'desc' => 'Deploy your project to a cloud platform. Optimize performance.'],
                ],
                'design' => [
                    ['week' => 1, 'title' => 'UI Fundamentals & Layouts', 'desc' => 'Learn typography, color theory, and grid systems in UI design.'],
                    ['week' => 2, 'title' => 'User Research & Wireframing', 'desc' => 'Create user personas and map out the user journey.'],
                    ['week' => 3, 'title' => 'High-Fidelity Prototyping', 'desc' => 'Turn wireframes into high-fidelity designs using modern design tools.'],
                    ['week' => 4, 'title' => 'Interactive Components', 'desc' => 'Add animations and transitions to your prototype.'],
                    ['week' => 5, 'title' => 'Design System Creation', 'desc' => 'Build a scalable design system with buttons, inputs, and tokens.'],
                    ['week' => 6, 'title' => 'Final Presentation & Portfolio', 'desc' => 'Finalize your case study and prepare for final mentor review.'],
                ],
                'data' => [
                    ['week' => 1, 'title' => 'Python for Data Analysis', 'desc' => 'Introduction to Python, Pandas, and NumPy for handling large datasets.'],
                    ['week' => 2, 'title' => 'Data Visualization & Storytelling', 'desc' => 'Create compelling charts and dashboards using Matplotlib, Seaborn, and Tableau.'],
                    ['week' => 3, 'title' => 'Statistical Analysis & SQL', 'desc' => 'Master complex SQL queries and apply statistical tests to real-world data.'],
                    ['week' => 4, 'title' => 'Machine Learning Foundations', 'desc' => 'Build and train your first regression and classification models.'],
                    ['week' => 5, 'title' => 'Advanced ML Models', 'desc' => 'Implement Random Forests and Neural Networks for prediction.'],
                    ['week' => 6, 'title' => 'Capstone Data Project', 'desc' => 'Execute a full data science pipeline from raw data to insights.'],
                ],
                'marketing' => [
                    ['week' => 1, 'title' => 'SEO & Content Strategy', 'desc' => 'Optimize website content for search engines and create a content calendar.'],
                    ['week' => 2, 'title' => 'Social Media Marketing', 'desc' => 'Master Facebook, Instagram, and LinkedIn ad campaigns and analytics.'],
                    ['week' => 3, 'title' => 'Email Marketing & CRM', 'desc' => 'Build automated email sequences and manage customer relationships.'],
                    ['week' => 4, 'title' => 'Google Ads & PPC', 'desc' => 'Create and optimize paid search campaigns for maximum ROI.'],
                    ['week' => 5, 'title' => 'Influencer & Viral Marketing', 'desc' => 'Strategies for brand collaborations and organic viral growth.'],
                    ['week' => 6, 'title' => 'Marketing Analytics & ROI', 'desc' => 'Final audit of marketing performance and conversion tracking.'],
                ]
            ];

            $data = $curriculums[$track] ?? $curriculums['web'];
            
            $pdo->beginTransaction();
            try {
                $del = $pdo->prepare("DELETE FROM internship_tasks WHERE course_id = ?");
                $ins = $pdo->prepare("INSERT INTO internship_tasks (course_id, week_number, title, description) VALUES (?, ?, ?, ?)");
                
                foreach ($selected_courses as $c_id) {
                    $del->execute([$c_id]);
                    foreach ($data as $item) {
                        $ins->execute([$c_id, $item['week'], $item['title'], $item['desc']]);
                    }
                    // Force course to task mode
                    $pdo->prepare("UPDATE courses SET teaching_mode = 'task', show_tasks = 1 WHERE id = ?")->execute([$c_id]);
                }
                $pdo->commit();
                $success = "Successfully generated " . ucfirst($track) . " curriculum for " . count($selected_courses) . " courses!";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch all categories and their courses
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0"><i class="bi bi-magic text-primary me-2"></i>Bulk Task Generator</h3>
                <small class="text-muted">Select multiple courses to apply AI-generated task curriculums</small>
            </div>
            <a href="courses.php" class="btn btn-outline-secondary rounded-pill px-4">Back to Courses</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4"><i class="bi bi-check-circle-fill me-2"></i><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" onsubmit="return confirm('Applying this will DELETE existing tasks for all selected courses. Continue?')">
            <input type="hidden" name="action" value="bulk_generate">
            
            <div class="row g-4">
                <!-- Course Selection -->
                <div class="col-lg-8">
                    <div class="card card-glass border-0 p-4 rounded-4 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">Select Courses</h5>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-link btn-sm text-decoration-none" onclick="toggleAll(true)">Select All</button>
                                <button type="button" class="btn btn-link btn-sm text-decoration-none text-secondary" onclick="toggleAll(false)">Deselect All</button>
                            </div>
                        </div>
                        
                        <div class="accordion accordion-flush" id="catAccordion">
                            <?php foreach ($categories as $cat): ?>
                                <?php
                                $c_stmt = $pdo->prepare("SELECT id, title, teaching_mode FROM courses WHERE category_id = ?");
                                $c_stmt->execute([$cat['id']]);
                                $courses = $c_stmt->fetchAll();
                                if (empty($courses)) continue;
                                ?>
                                <div class="accordion-item bg-transparent">
                                    <h2 class="accordion-header">
                                        <div class="d-flex align-items-center bg-transparent pe-3">
                                            <button class="accordion-button collapsed bg-transparent fw-bold flex-grow-1" type="button" data-bs-toggle="collapse" data-bs-target="#cat<?= $cat['id'] ?>">
                                                <?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?> 
                                                <span class="badge bg-light text-dark ms-2 x-small"><?= count($courses) ?></span>
                                            </button>
                                            <input type="checkbox" class="form-check-input ms-2" onclick="toggleCat(<?= $cat['id'] ?>, this.checked)" title="Select all in category">
                                        </div>
                                    </h2>
                                    <div id="cat<?= $cat['id'] ?>" class="accordion-collapse collapse" data-bs-parent="#catAccordion">
                                        <div class="accordion-body p-0 py-2">
                                            <?php foreach ($courses as $c): ?>
                                                <div class="form-check p-3 border-bottom-dashed mx-3">
                                                    <input class="form-check-input course-check cat-check-<?= $cat['id'] ?>" type="checkbox" name="course_ids[]" value="<?= $c['id'] ?>" id="c<?= $c['id'] ?>">
                                                    <label class="form-check-label w-100 ms-2" for="c<?= $c['id'] ?>">
                                                        <div class="fw-bold small"><?= htmlspecialchars($c['title']) ?></div>
                                                        <div class="x-small text-muted">Mode: <?= ucfirst($c['teaching_mode']) ?></div>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Generator Sidebar -->
                <div class="col-lg-4">
                    <div class="card card-glass border-0 p-4 rounded-4 shadow-sm sticky-top" style="top: 100px;">
                        <h5 class="fw-bold mb-3">Generator Settings</h5>
                        
                        <div class="mb-4">
                            <label class="form-label small fw-bold">Select Curriculum Track</label>
                            <div class="form-check card p-3 mb-2 cursor-pointer" onclick="document.getElementById('trackWeb').checked=true">
                                <input class="form-check-input" type="radio" name="track" value="web" id="trackWeb" checked>
                                <label class="form-check-label fw-bold small ms-2" for="trackWeb">Web Development</label>
                                <div class="x-small text-muted ms-4">HTML, CSS, JS, API & Cloud</div>
                            </div>
                            <div class="form-check card p-3 mb-2 cursor-pointer" onclick="document.getElementById('trackDesign').checked=true">
                                <input class="form-check-input" type="radio" name="track" value="design" id="trackDesign">
                                <label class="form-check-label fw-bold small ms-2" for="trackDesign">UI/UX Design</label>
                                <div class="x-small text-muted ms-4">Research, Figma, Prototyping</div>
                            </div>
                            <div class="form-check card p-3 mb-2 cursor-pointer" onclick="document.getElementById('trackData').checked=true">
                                <input class="form-check-input" type="radio" name="track" value="data" id="trackData">
                                <label class="form-check-label fw-bold small ms-2" for="trackData">Data Science</label>
                                <div class="x-small text-muted ms-4">Python, Pandas, ML & Stats</div>
                            </div>
                            <div class="form-check card p-3 mb-2 cursor-pointer" onclick="document.getElementById('trackMarketing').checked=true">
                                <input class="form-check-input" type="radio" name="track" value="marketing" id="trackMarketing">
                                <label class="form-check-label fw-bold small ms-2" for="trackMarketing">Digital Marketing</label>
                                <div class="x-small text-muted ms-4">SEO, Social Media, Ads & ROI</div>
                            </div>
                        </div>

                        <div class="alert alert-warning x-small border-0 rounded-3 mb-4">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Applying this will <strong>delete all existing tasks</strong> for the selected courses and switch them to <strong>Task Mode</strong>.
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-pill fw-bold">
                            Generate & Apply AI Curriculum
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAll(val) {
    document.querySelectorAll('.course-check').forEach(c => c.checked = val);
}
function toggleCat(catId, val) {
    document.querySelectorAll('.cat-check-' + catId).forEach(c => c.checked = val);
}
</script>

<style>
.border-bottom-dashed { border-bottom: 1px dashed #e2e8f0; }
.border-bottom-dashed:last-child { border-bottom: none; }
.accordion-button:not(.collapsed) { color: var(--primary-color); box-shadow: none; }
.cursor-pointer { cursor: pointer; transition: all 0.2s; }
.cursor-pointer:hover { background: rgba(99, 102, 241, 0.05); border-color: var(--primary-color); }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
