<?php
// student/view_certificate.php — High-end course completion certificate
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) { redirect('../auth/login.php'); }

$enrollment_id = $_GET['id'] ?? null;
$course_id     = $_GET['course_id'] ?? null;
$view_user_id  = $_GET['student_id'] ?? $_SESSION['user_id'];
$current_user_id = $_SESSION['user_id'];

// Authorization: If viewing someone else, must be admin or instructor
if ($view_user_id != $current_user_id && !hasRole('admin') && !hasRole('instructor')) {
    redirect('index.php');
}

// Validation Logic
$query = "
    SELECT e.*, c.title AS course_title, c.duration_weeks, u.name AS student_name,
           DATE_FORMAT(LEAST(COALESCE(e.completed_at, NOW()), NOW()), '%M %D, %Y') AS completion_date,
           c.category_id, c.teaching_mode, c.id AS course_id, c.required_tasks, inst.name as instructor_name
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    JOIN users u   ON e.user_id = u.id
    JOIN users inst ON c.instructor_id = inst.id
    WHERE e.user_id = ? AND ";

$param = null;
if ($enrollment_id) {
    $query .= "e.id = ?";
    $param = $enrollment_id;
} else {
    $query .= "e.course_id = ?";
    $param = $course_id;
}

$stmt = $pdo->prepare($query);
$stmt->execute([$view_user_id, $param]);
$certificate = $stmt->fetch();

if (!$certificate) {
    echo '<div class="container py-5 text-center px-4"><div class="card card-glass p-5 border-0 shadow-sm">';
    echo '<i class="bi bi-shield-lock text-warning" style="font-size: 5rem;"></i>';
    echo '<h1 class="mt-4 fw-bold">Certificate Locked</h1>';
    echo '<p class="text-secondary lead">You need to complete this track to unlock your official certification.</p>';
    echo '<hr class="my-4"><div class="d-flex justify-content-center gap-3">';
    echo '<a href="index.php" class="btn btn-outline-primary px-4 rounded-pill">My Dashboard</a>';
    echo '</div></div></div>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Logic for task-based courses
if ($certificate['teaching_mode'] === 'task') {
    $s_stmt = $pdo->prepare("SELECT COUNT(*) FROM internship_tasks WHERE course_id = ?");
    $s_stmt->execute([$certificate['course_id']]);
    $total_tasks = $s_stmt->fetchColumn();

    if ($total_tasks > 0) {
        $a_stmt = $pdo->prepare("
            SELECT COUNT(*) FROM task_submissions ts
            JOIN internship_tasks it ON ts.task_id = it.id
            WHERE ts.user_id = ? AND it.course_id = ? AND ts.status = 'approved'
        ");
        $a_stmt->execute([$view_user_id, $certificate['course_id']]);
        $approved_tasks = $a_stmt->fetchColumn();

        $req_tasks = (int)($certificate['required_tasks'] ?? 3);
        if ($approved_tasks < $req_tasks) {
            echo '<div class="container py-5 text-center px-4"><div class="card card-glass p-5 border-0 shadow-sm">';
            echo '<i class="bi bi-clock-history text-primary" style="font-size: 5rem;"></i>';
            echo '<h1 class="mt-4 fw-bold">Internship in Progress</h1>';
            echo '<p class="text-secondary lead">Student has completed '.$approved_tasks.' out of '.$req_tasks.' required tasks. Revisit tasks to finish the program.</p>';
            echo '<hr class="my-4"><div class="d-flex justify-content-center gap-3">';
            echo '<a href="index.php" class="btn btn-outline-primary px-4 rounded-pill">Back</a>';
            echo '</div></div></div>';
            require_once __DIR__ . '/../includes/footer.php';
            exit;
        }
    }

    // Check Project for Internship mode too
    $p_stmt = $pdo->prepare("SELECT id FROM projects WHERE course_id = ?");
    $p_stmt->execute([$certificate['course_id']]);
    $proj = $p_stmt->fetch();
    if ($proj) {
        $ps_stmt = $pdo->prepare("SELECT status FROM project_submissions WHERE project_id = ? AND user_id = ?");
        $ps_stmt->execute([$proj['id'], $view_user_id]);
        $sub = $ps_stmt->fetch();
        if (!$sub || $sub['status'] !== 'completed') {
            echo '<div class="container py-5 text-center px-4"><div class="card card-glass p-5 border-0 shadow-sm">';
            echo '<i class="bi bi-journal-check text-warning" style="font-size: 5rem;"></i>';
            echo '<h1 class="mt-4 fw-bold">Capstone Project Pending</h1>';
            echo '<p class="text-secondary lead">The final capstone project must be submitted and approved before receiving the certificate.</p>';
            echo '<hr class="my-4"><div class="d-flex justify-content-center gap-3">';
            echo '<a href="tasks.php?course_id='.$certificate['course_id'].'" class="btn btn-primary px-4 rounded-pill">Go to Tasks</a>';
            echo '</div></div></div>';
            require_once __DIR__ . '/../includes/footer.php';
            exit;
        }
    }
} else {
    // For video courses
    if ($certificate['progress_percent'] < 100) {
        echo '<div class="container py-5 text-center px-4"><div class="card card-glass p-5 border-0 shadow-sm">';
        echo '<i class="bi bi-graph-up-arrow text-primary" style="font-size: 5rem;"></i>';
        echo '<h1 class="mt-4 fw-bold">Course Not Completed</h1>';
        echo '<p class="text-secondary lead">Progress is at '.$certificate['progress_percent'].'% completion. Finish all lessons to earn the certificate.</p>';
        echo '<hr class="my-4"><div class="d-flex justify-content-center gap-3">';
        echo '<a href="index.php" class="btn btn-outline-primary px-4 rounded-pill">Back</a>';
        echo '</div></div></div>';
        require_once __DIR__ . '/../includes/footer.php';
        exit;
    }
}

// Fetch certificate record
$stmt = $pdo->prepare("SELECT id, unique_code, status FROM certificates WHERE user_id = ? AND course_id = ?");
$stmt->execute([$view_user_id, $certificate['course_id']]);
$cert_db = $stmt->fetch();

if (!$cert_db) {
    // Earned but record not yet created? Auto-generate it as pending.
    checkAndGenerateCertificate($view_user_id, $certificate['course_id']);
    
    // Re-fetch
    $stmt = $pdo->prepare("SELECT unique_code, status FROM certificates WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$view_user_id, $certificate['course_id']]);
    $cert_db = $stmt->fetch();
}

if ($cert_db) {
    $cert_internal_id = $cert_db['id'];
    $cert_hash = $cert_db['unique_code'];
    $cert_status = $cert_db['status'];
} else {
    // This shouldn't happen if the previous logic passed, but just in case
    die("Certificate not found and could not be generated.");
}

// Settings are already loaded in includes/config.php into $settings
$cert_site_name = $settings['site_name'] ?? SITE_NAME;
$cert_ceo_name = $settings['ceo_name'] ?? 'Nitin Sir';
$cert_director_name = $settings['director_name'] ?? 'Sanjay Choudhary';
$cert_text = $settings['certificate_text'] ?? 'Has successfully fulfilled all requirements and demonstrated exceptional mastery during the';
?>

<div class="certificate-viewer py-5 px-3 no-print">
    <div class="container d-flex flex-column align-items-center">
        
        <div class="mb-4 w-100 d-flex justify-content-between align-items-center" style="max-width: 1000px;">
            <a href="certificates.php" class="btn btn-outline-secondary rounded-pill px-4 shadow-sm border-0 bg-white">
                <i class="bi bi-arrow-left me-2"></i>Close preview
            </a>
            <div class="d-flex gap-2">
                <?php if ($cert_status === 'approved'): ?>
                <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode(SITE_URL . '/verify.php?code=' . $cert_hash) ?>" 
                   target="_blank" class="btn btn-outline-primary rounded-pill px-4 shadow-sm bg-white">
                    <i class="bi bi-linkedin me-2"></i>Share on LinkedIn
                </a>
                <button onclick="window.print()" class="btn btn-dark rounded-pill px-4 shadow-lg border-0">
                    <i class="bi bi-printer me-2"></i>Print Certificate
                </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($cert_status !== 'approved' && !hasRole('admin')): ?>
            <div class="card card-glass p-5 text-center shadow-lg border-0 rounded-4" style="max-width: 1000px; width: 100%;">
                <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-inline-flex align-items-center justify-content-center mb-4" style="width: 100px; height: 100px;">
                    <i class="bi bi-hourglass-split" style="font-size: 3.5rem;"></i>
                </div>
                <h2 class="fw-bold">Verification Pending</h2>
                <p class="text-secondary lead mx-auto" style="max-width: 600px;">
                    Your certificate has been generated and sent to the administrator for a final verification check. 
                    You will be able to view and download it once it is approved (usually within 24-48 hours).
                </p>
                <div class="mt-4">
                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fs-6">Status: <?= ucfirst($cert_status) ?></span>
                </div>
                <hr class="my-5 opacity-10">
                <a href="index.php" class="btn btn-primary-custom rounded-pill px-5 py-3 fs-5 shadow">Back to Dashboard</a>
            </div>
        <?php else: ?>
        <!-- Even if pending, Admin can see the preview -->
        <div class="certificate-canvas" id="certificateArea">
            <div class="cert-decoration-circle"></div>
            
            <div class="cert-left-strip">
                <div class="cert-id-badge">VERIFIED ID: <?= $cert_hash ?></div>
            </div>

            <div class="cert-main-content">
                <div class="cert-header">
                    <div class="cert-brand-logo"><?= htmlspecialchars($cert_site_name) ?> ACADEMY</div>
                    <h1 class="cert-title"><?= ($certificate['teaching_mode'] === 'task') ? 'INTERNSHIP' : 'COMPLETION' ?></h1>
                    <div class="cert-subtitle">PROFESSIONAL CERTIFICATION</div>
                </div>

                <div class="cert-body">
                    <div class="cert-recipient-label">Recognizing the Excellence of</div>
                    <h2 class="cert-student-name"><?= htmlspecialchars($certificate['student_name'] ?? 'Valued Student') ?></h2>
                    <?php
                        $display_text = $cert_text;
                        $display_text = str_replace('{{name}}', htmlspecialchars($certificate['student_name']), $display_text);
                        $display_text = str_replace('{{course}}', htmlspecialchars($certificate['course_title']), $display_text);
                        $display_text = str_replace('{{date}}', $certificate['completion_date'], $display_text);
                    ?>
                    <p class="cert-text"><?= nl2br($display_text) ?></p>
                    <h3 class="cert-course-title"><?= htmlspecialchars($certificate['course_title'] ?? 'Course') ?></h3>
                    <p class="text-white-50 small mb-3" style="letter-spacing: 0.12em;">Backed by the National Skill Development Corporation (NSDC).</p>
                    
                    <div class="cert-meta mt-4 text-uppercase fw-bold" style="font-size: 0.7rem; color: rgba(255,255,255,0.4); letter-spacing: 2px;">
                        <span><i class="bi bi-calendar3 me-1 text-gold"></i> COMPLETED: <?= $certificate['completion_date'] ?? 'N/A' ?></span>
                        <span class="ms-4"><i class="bi bi-shield-check me-1 text-gold"></i> AUTHENTICITY: 100% VERIFIED</span>
                    </div>
                </div>

                <div class="cert-footer">
                    <div class="cert-signature">
                        <div class="signature-img">
                            <?php if (!empty($settings['ceo_sig_path'])): ?>
                                <img src="../<?= $settings['ceo_sig_path'] ?>" alt="Signature" height="50">
                            <?php else: ?>
                                SkillGrow Team
                            <?php endif; ?>
                        </div>
                        <div class="signature-line"></div>
                        <div class="signature-label"><?= htmlspecialchars($cert_ceo_name) ?></div>
                        <div class="signature-title">CEO & Founder</div>
                    </div>
                    
                    <div class="cert-qr">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= urlencode(SITE_URL . '/verify.php?id=' . $cert_internal_id) ?>" alt="QR" width="80">
                        <div class="text-white opacity-25 mt-1" style="font-size: 8px; letter-spacing: 1px;">VERIFY ID: <?= $cert_hash ?></div>
                    </div>

                    <div class="cert-signature text-end">
                        <div class="signature-img">
                            <?php if (!empty($settings['director_sig_path'])): ?>
                                <img src="../<?= $settings['director_sig_path'] ?>" alt="Signature" height="50">
                            <?php else: ?>
                                Academic Dept.
                            <?php endif; ?>
                        </div>
                        <div class="signature-line ms-auto"></div>
                        <div class="signature-label"><?= htmlspecialchars($cert_director_name) ?></div>
                        <div class="signature-title">Academic Director</div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Playfair+Display:wght@700;800&family=Great+Vibes&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    :root {
        --cert-emerald: #064e3b;
        --cert-gold: #d4af37;
        --cert-accent: #10b981;
        --cert-text: #f8fafc;
    }
    
    .certificate-canvas {
        width: 1000px;
        height: 707px;
        background: var(--cert-emerald);
        position: relative;
        padding: 0;
        box-shadow: 0 50px 100px rgba(0,0,0,0.4);
        border: none;
        overflow: hidden;
        background-image: url('../<?= $settings['cert_bg_path'] ?>');
        background-size: cover;
        background-position: center;
        display: flex;
    }
    
    .cert-left-strip {
        width: 120px;
        height: 100%;
        background: rgba(0,0,0,0.2);
        backdrop-filter: blur(10px);
        border-right: 1px solid rgba(212, 175, 55, 0.3);
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 40px 0;
        position: relative;
        z-index: 10;
    }

    .cert-main-content {
        flex-grow: 1;
        padding: 60px 80px;
        position: relative;
        z-index: 5;
        display: flex;
        flex-direction: column;
    }

    .cert-header { margin-bottom: 50px; }
    .cert-brand-logo { 
        font-family: 'Inter', sans-serif; font-weight: 900; color: var(--cert-gold); 
        letter-spacing: 5px; font-size: 0.9rem; text-transform: uppercase;
        margin-bottom: 10px;
    }
    
    .cert-title { 
        font-family: 'Playfair Display', serif; font-size: 4.5rem; color: #fff; 
        font-weight: 800; line-height: 0.9; letter-spacing: -2px; margin-bottom: 5px;
    }
    .cert-subtitle { 
        font-size: 0.8rem; letter-spacing: 8px; color: var(--cert-gold); 
        font-weight: 800; text-transform: uppercase; margin-bottom: 40px;
        opacity: 0.9;
    }
    
    .cert-recipient-label { font-size: 1rem; color: rgba(255,255,255,0.6); letter-spacing: 2px; text-transform: uppercase; margin-bottom: 15px; font-weight: 600; }
    .cert-student-name { 
        font-family: 'Great Vibes', cursive; font-size: 5.5rem; color: var(--cert-gold); 
        margin-bottom: 20px; text-shadow: 0 10px 20px rgba(0,0,0,0.3);
    }
    .cert-text { font-size: 1.1rem; line-height: 1.7; color: rgba(255,255,255,0.85); margin-bottom: 10px; font-family: 'Inter', sans-serif; max-width: 600px; }
    .cert-course-title { font-size: 2.5rem; font-weight: 800; color: #fff; margin: 10px 0; font-family: 'Playfair Display', serif; }
    
    .cert-footer { margin-top: auto; display: flex; justify-content: space-between; align-items: flex-end; position: relative; z-index: 5; }
    .cert-signature { text-align: left; }
    .signature-img { font-family: 'Great Vibes', cursive; font-size: 2.2rem; color: #fff; margin-bottom: -5px; }
    .signature-line { height: 2px; background: var(--cert-gold); width: 200px; margin-bottom: 10px; opacity: 0.6; }
    .signature-label { font-size: 0.75rem; font-weight: 800; color: #fff; text-transform: uppercase; letter-spacing: 2px; }
    .signature-title { font-size: 0.6rem; color: rgba(255,255,255,0.5); text-transform: uppercase; }
    
    .cert-qr {
        background: #fff; padding: 6px; border-radius: 8px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }

    .cert-id-badge {
        position: absolute; top: 40px; right: 40px;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        padding: 8px 15px; border-radius: 100px;
        font-family: monospace; font-size: 0.7rem; color: rgba(255,255,255,0.5);
    }

    .cert-decoration-circle {
        position: absolute;
        width: 400px; height: 400px;
        border: 1px solid rgba(212, 175, 55, 0.1);
        border-radius: 50%;
        top: -100px; right: -100px;
        z-index: 1;
    }

    @media print {
        @page { size: landscape; margin: 0; }
        body { background: white; padding: 0; margin: 0; }
        .no-print, .navbar, footer { display: none !important; }
        .certificate-canvas { 
            margin: 0 auto; border:none; box-shadow: none; transform: scale(1); 
            width: 100vw; height: 100vh; border-radius: 0;
            -webkit-print-color-adjust: exact; 
            print-color-adjust: exact;
        }
    }

    .cert-seal {
        position: absolute; bottom: 70px; right: 70px; width: 130px; height: 130px;
        background: url('https://cdn-icons-png.flaticon.com/512/5916/5916299.png');
        background-size: contain; background-repeat: no-repeat;
        opacity: 0.12; filter: grayscale(1);
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
<script>
window.addEventListener('load', function() {
    // Only fire confetti if it's a student viewing their own newly approved cert
    <?php if ($cert_status === 'approved' && !isset($_GET['student_id'])): ?>
    var duration = 5 * 1000;
    var animationEnd = Date.now() + duration;
    var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 9999 };

    function randomInRange(min, max) {
      return Math.random() * (max - min) + min;
    }

    var interval = setInterval(function() {
      var timeLeft = animationEnd - Date.now();

      if (timeLeft <= 0) {
        return clearInterval(interval);
      }

      var particleCount = 50 * (timeLeft / duration);
      confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
      confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
    }, 250);
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
