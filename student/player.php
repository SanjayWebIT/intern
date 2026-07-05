<?php
// student/player.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('auth/login.php');
}

$course_id = $_GET['course_id'] ?? null;
if (!$course_id) {
    redirect('student/index.php');
}

// Verify enrollment constraint
$stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$_SESSION['user_id'], $course_id]);
$enrollment = $stmt->fetch();

if (!$enrollment) {
    die("You are not enrolled in this course.");
}

// Fetch course details
$stmt = $pdo->prepare("SELECT title, teaching_mode FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

// If it's a task-based course, redirect to the simple tasks page
if ($course && $course['teaching_mode'] === 'task') {
    redirect("student/tasks.php?course_id=$course_id");
}

// Fetch modules
$stmt = $pdo->prepare("SELECT * FROM modules WHERE course_id = ? ORDER BY order_index ASC, id ASC");
$stmt->execute([$course_id]);
$modules = $stmt->fetchAll();

if (empty($modules)) {
    die("<div class='container py-5'><h3>This course has no modules yet.</h3><a href='index.php' class='btn btn-primary'>Back</a></div>");
}

// Determine active module
$active_index = isset($_GET['module']) ? (int)$_GET['module'] : 0;
if (!isset($modules[$active_index])) {
    $active_index = 0;
}
$active_module = $modules[$active_index];

// Calculate current progress to see if certificate should be enabled
$progress_percent = $enrollment['progress_percent'];

// Fetch project for this course
$stmt = $pdo->prepare("SELECT * FROM projects WHERE course_id = ?");
$stmt->execute([$course_id]);
$course_project = $stmt->fetch();

$project_submission = null;
if ($course_project) {
    $stmt = $pdo->prepare("SELECT * FROM project_submissions WHERE project_id = ? AND user_id = ?");
    $stmt->execute([$course_project['id'], $_SESSION['user_id']]);
    $project_submission = $stmt->fetch();
}

$project_error = '';
$project_success = '';

// Handle Project Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_project'])) {
    if (isset($_FILES['project_zip']) && $_FILES['project_zip']['error'] === UPLOAD_ERR_OK) {
        $file_info = pathinfo($_FILES['project_zip']['name']);
        $extension = strtolower($file_info['extension']);
        
        if ($extension === 'zip') {
            $upload_dir = __DIR__ . '/../uploads/projects/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $new_name = 'project_' . $course_project['id'] . '_' . $_SESSION['user_id'] . '_' . time() . '.zip';
            if (move_uploaded_file($_FILES['project_zip']['tmp_name'], $upload_dir . $new_name)) {
                $file_path = 'uploads/projects/' . $new_name;
                
                if ($project_submission) {
                    $stmt = $pdo->prepare("UPDATE project_submissions SET zip_file = ?, status = 'submitted', submitted_at = NOW() WHERE id = ?");
                    $stmt->execute([$file_path, $project_submission['id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO project_submissions (project_id, user_id, zip_file) VALUES (?, ?, ?)");
                    $stmt->execute([$course_project['id'], $_SESSION['user_id'], $file_path]);
                }

                // Trigger certificate check
                checkAndGenerateCertificate($_SESSION['user_id'], $course_id);

                $project_success = 'Project uploaded successfully! An instructor will review it soon.';
                // Refresh status
                $stmt = $pdo->prepare("SELECT * FROM project_submissions WHERE project_id = ? AND user_id = ?");
                $stmt->execute([$course_project['id'], $_SESSION['user_id']]);
                $project_submission = $stmt->fetch();
            } else {
                $project_error = 'Failed to save the file.';
            }
        } else {
            $project_error = 'Only ZIP files are allowed.';
        }
    } else {
        $project_error = 'Please select a valid ZIP file.';
    }
}
?>

<!-- YouTube IFrame Player API -->
<script src="https://www.youtube.com/iframe_api"></script>

<div class="container-fluid py-4 min-vh-100">
    <div class="row h-100">
        <!-- Main Player Area -->
        <div class="col-lg-8 col-xl-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold mb-0"><?= htmlspecialchars($course['title']) ?></h4>
                <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-left me-1"></i> Back to Dashboard</a>
            </div>

            <div class="card card-glass border-0 shadow-lg overflow-hidden position-relative">
                <div class="ratio ratio-16x9 bg-black">
                    <!-- YouTube iframe placeholder -->
                    <div id="player"></div>
                </div>
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="fw-bold mb-0">Module <?= $active_index + 1 ?>: <?= htmlspecialchars($active_module['title']) ?></h3>
                        <?php if ($progress_percent == 100 && (!$course_project || ($project_submission && $project_submission['status'] === 'completed'))): ?>
                            <a href="view_certificate.php?course_id=<?= $course_id ?>" class="btn btn-success rounded-pill px-4 animate__animated animate__pulse animate__infinite">
                    <i class="bi bi-award-fill me-2"></i>Download Your Certificate
                </a>
        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($course_project): ?>
            <div id="projectSection" class="mt-5">
                <div class="card card-glass border-0 shadow-lg p-4 p-md-5 rounded-4">
                    <div class="row">
                        <div class="col-md-7">
                            <h4 class="fw-bold mb-3"><i class="bi bi-journal-check text-primary me-2"></i>Project Assignment</h4>
                            <p class="text-secondary"><?= nl2br(htmlspecialchars($course_project['title'])) ?></p>
                            <div class="bg-light p-3 rounded-3 mb-4 small">
                                <strong>Instructions:</strong><br>
                                <?= nl2br(htmlspecialchars($course_project['description'])) ?>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="card bg-surface border-0 p-4 h-100">
                                <h5 class="fw-bold mb-3">Your Submission</h5>
                                
                                <?php if ($project_success): ?>
                                    <div class="alert alert-success small"><?= $project_success ?></div>
                                <?php endif; ?>
                                <?php if ($project_error): ?>
                                    <div class="alert alert-danger small"><?= $project_error ?></div>
                                <?php endif; ?>

                                <?php if (!$project_submission): ?>
                                    <div class="text-center py-3">
                                        <i class="bi bi-cloud-arrow-up text-primary" style="font-size: 3rem;"></i>
                                        <p class="small text-muted mb-4">Complete all modules and upload your project zip here.</p>
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="file" name="project_zip" class="form-control form-control-sm mb-3" accept=".zip" required>
                                            <button type="submit" name="submit_project" class="btn btn-primary btn-sm w-100 rounded-pill">Upload Project (.ZIP)</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="me-3 fs-2 text-warning"><i class="bi bi-file-earmark-zip-fill"></i></div>
                                        <div>
                                            <div class="fw-bold small">Project_Submission.zip</div>
                                            <div class="small text-muted">Submitted on <?= date('d M Y', strtotime($project_submission['submitted_at'])) ?></div>
                                        </div>
                                    </div>
                                    
                                    <?php
                                    $status_class = 'bg-warning';
                                    if($project_submission['status'] === 'completed') $status_class = 'bg-success';
                                    if($project_submission['status'] === 'reviewed') $status_class = 'bg-info';
                                    ?>
                                    <div class="alert <?= $status_class ?> bg-opacity-10 border-0 d-flex align-items-center mb-4">
                                        <div class="me-3">
                                            <?php if($project_submission['status'] === 'completed'): ?>
                                                <i class="bi bi-check-circle-fill text-success fs-4"></i>
                                            <?php else: ?>
                                                <i class="bi bi-clock-history text-warning fs-4"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold small text-dark">Status: <?= ucfirst($project_submission['status'] == 'completed' ? 'Approved' : $project_submission['status']) ?></div>
                                            <div class="small text-secondary">
                                                <?php if($project_submission['status'] === 'completed'): ?>
                                                    Congratulations! Your project has been approved. You can now download your certificate.
                                                <?php else: ?>
                                                    Your project is under review. You'll receive your certificate once it's approved.
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if($project_submission['status'] !== 'completed'): ?>
                                        <p class="small text-muted mb-2">Need to update your submission?</p>
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="file" name="project_zip" class="form-control form-control-sm mb-2" accept=".zip" required>
                                            <button type="submit" name="submit_project" class="btn btn-outline-primary btn-sm w-100 rounded-pill">Re-upload Project</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="mt-4 row align-items-center">
                <div class="col-md-6 mb-3 mb-md-0">
                    <?php if ($active_index > 0): ?>
                        <a href="?course_id=<?= $course_id ?>&module=<?= $active_index - 1 ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-2"></i> Previous Module</a>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 text-md-end">
                    <?php if ($active_index < count($modules) - 1): ?>
                        <button id="nextModuleBtn" class="btn btn-primary-custom" onclick="window.location.href='?course_id=<?= $course_id ?>&module=<?= $active_index + 1 ?>'">Next Module <i class="bi bi-arrow-right ms-2"></i></button>
                    <?php else: ?>
                        <div id="courseCompleteMsg" class="d-none text-success fw-bold"><i class="bi bi-check-circle-fill me-2"></i> Course Completed!</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar Modules List -->
        <div class="col-lg-4 col-xl-3 mt-4 mt-lg-0">
            <div class="card card-glass h-100 border-0 flex-column d-flex">
                <div class="p-4 border-bottom bg-surface position-sticky top-0 z-1" style="border-radius: var(--border-radius) var(--border-radius) 0 0;">
                    <h5 class="fw-bold mb-3">Course Content</h5>
                    <div class="d-flex justify-content-between align-items-center mb-1 small text-secondary">
                        <span>Progress</span>
                        <span id="progressText" class="fw-bold text-primary"><?= $progress_percent ?>%</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div id="progressBar" class="progress-bar bg-primary" role="progressbar" style="width: <?= $progress_percent ?>%;"></div>
                    </div>
                </div>
                
                <div class="list-group list-group-flush flex-grow-1 overflow-auto" style="max-height: calc(100vh - 200px);">
                    <?php foreach ($modules as $index => $module): ?>
                        <a href="?course_id=<?= $course_id ?>&module=<?= $index ?>" class="list-group-item list-group-item-action p-4 border-start border-4 <?= $index === $active_index ? 'bg-primary bg-opacity-10 border-primary' : 'bg-transparent border-transparent' ?>">
                            <div class="d-flex w-100 align-items-center">
                                <div class="me-3">
                                    <?php if ($index < $active_index || ($progress_percent == 100)): ?>
                                        <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                                    <?php elseif ($index === $active_index): ?>
                                        <i class="bi bi-play-circle-fill fs-5 text-primary"></i>
                                    <?php else: ?>
                                        <i class="bi bi-lock-fill fs-5 text-secondary"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h6 class="mb-1 text-dark fw-medium" style="font-size: 0.95rem;"><?= htmlspecialchars($module['title']) ?></h6>
                                    <small class="text-secondary">Module <?= $index + 1 ?></small>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let player;
    let videoCompleted = false;
    const totalModules = <?= count($modules) ?>;
    const activeIndex = <?= $active_index ?>;
    const courseId = <?= $course_id ?>;
    let currentProgress = <?= $progress_percent ?>;

    function onYouTubeIframeAPIReady() {
        player = new YT.Player('player', {
            videoId: '<?= addslashes($active_module['video_url']) ?>',
            playerVars: {
                'playsinline': 1,
                'rel': 0
            },
            events: {
                'onReady': onPlayerReady,
                'onStateChange': onPlayerStateChange
            }
        });
    }

    function onPlayerReady(event) {
        // Optional: event.target.playVideo();
    }

    function onPlayerStateChange(event) {
        // YT.PlayerState.ENDED = 0
        if (event.data == YT.PlayerState.ENDED && !videoCompleted) {
            videoCompleted = true;
            markModuleComplete();
        }
    }

    function markModuleComplete() {
        // Calculate new progress conceptually. (activeIndex + 1) / totalModules
        // Just send the new index completion to the server
        const targetPercent = Math.round(((activeIndex + 1) / totalModules) * 100);
        
        if (targetPercent > currentProgress) {
            updateProgress(targetPercent);
        } else {
            // Already tracked
            showCompletionUI();
        }
    }

    function updateProgress(percent) {
        fetch('../api/progress.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                course_id: courseId,
                progress: percent
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI visually
                document.getElementById('progressText').innerText = percent + '%';
                document.getElementById('progressBar').style.width = percent + '%';
                currentProgress = percent;
                showCompletionUI();
            }
        })
        .catch(error => console.error('Error:', error));
    }

    function showCompletionUI() {
        const nextBtn = document.getElementById('nextModuleBtn');
        const courseCompleteMsg = document.getElementById('courseCompleteMsg');
        
        if (nextBtn) {
            nextBtn.classList.remove('btn-primary-custom');
            nextBtn.classList.add('btn-success');
            nextBtn.innerHTML = 'Module Complete! Next <i class="bi bi-arrow-right ms-2"></i>';
        }
        
        if (activeIndex === totalModules - 1 && currentProgress === 100) {
            if (courseCompleteMsg) courseCompleteMsg.classList.remove('d-none');
            
            // Check if project is NOT required OR already completed
            // (We handle the server-side logic in view_certificate.php, but for UI:)
            const hasProject = <?= $course_project ? 'true' : 'false' ?>;
            const projectDone = <?= ($project_submission && $project_submission['status'] === 'completed') ? 'true' : 'false' ?>;
            
            if (!hasProject || projectDone) {
                // Show floating success alert or button
                const playerBody = document.querySelector('.card-body .d-flex');
                if (playerBody && !document.getElementById('dynCertBtn')) {
                    const btn = document.createElement('a');
                    btn.id = 'dynCertBtn';
                    btn.href = 'view_certificate.php?course_id=' + courseId;
                    btn.className = 'btn btn-success rounded-pill px-4 animate__animated animate__bounceIn ms-3';
                    btn.innerHTML = '<i class="bi bi-award-fill me-2"></i>Get Certificate';
                    playerBody.appendChild(btn);
                }
            }
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
