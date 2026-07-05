<?php
// student/offer_letter.php — Official Internship Offer Letter
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn()) { redirect('../auth/login.php'); }

$course_id = $_GET['course_id'] ?? null;
if (!$course_id) { redirect('index.php'); }

// Fetch details
$stmt = $pdo->prepare("
    SELECT c.*, e.enrolled_at, u.name as student_name, u.email as student_email
    FROM courses c
    JOIN enrollments e ON c.id = e.course_id
    JOIN users u ON e.user_id = u.id
    WHERE c.id = ? AND e.user_id = ?
");
$stmt->execute([$course_id, $_SESSION['user_id']]);
$data = $stmt->fetch();

if (!$data || !$data['show_offer_letter']) {
    die("Offer letter not available for this track.");
}

$ref_id = strtoupper('INT-' . substr(md5($_SESSION['user_id'] . $course_id), 0, 8));
?>

<div class="offer-letter-viewer py-5 px-3">
    <div class="container d-flex flex-column align-items-center">
        
        <div class="mb-4 w-100 d-flex justify-content-between align-items-center d-print-none" style="max-width: 800px;">
            <a href="internship.php?course_id=<?= $course_id ?>&tab=offer" class="btn btn-outline-secondary rounded-pill px-4">
                <i class="bi bi-arrow-left me-2"></i>Back to Workspace
            </a>
            <button onclick="window.print()" class="btn btn-primary-custom rounded-pill px-4 shadow">
                <i class="bi bi-printer me-2"></i>Print / Download PDF
            </button>
        </div>

        <div class="offer-letter-canvas bg-white shadow-lg p-5 mb-5" id="offerLetterArea">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center border-bottom pb-4 mb-5">
                <div>
                    <h2 class="fw-bold text-primary mb-0" style="letter-spacing: 2px;"><?= strtoupper(SITE_NAME) ?></h2>
                    <p class="text-muted small mb-0">Innovation | Learning | Excellence</p>
                </div>
                <div class="text-end">
                    <p class="mb-0 fw-bold">Date: <?= date('F j, Y', strtotime($data['enrolled_at'])) ?></p>
                    <p class="mb-0 small text-muted">Ref: <?= $ref_id ?></p>
                </div>
            </div>

            <!-- Body -->
            <div class="letter-body py-4" style="font-family: 'Georgia', serif; line-height: 1.8; color: #1e293b; font-size: 1.1rem;">
                <p><strong>To,</strong></p>
                <p class="mb-4">
                    <strong><?= htmlspecialchars($data['student_name']) ?></strong><br>
                    <?= htmlspecialchars($data['student_email']) ?>
                </p>

                <h4 class="text-center fw-bold mb-5 mt-5 text-decoration-underline">Subject: Offer of Internship for <?= htmlspecialchars($data['title']) ?></h4>

                <p>Dear <strong><?= htmlspecialchars($data['student_name']) ?></strong>,</p>

                <p>We are pleased to offer you an internship position at <strong><?= SITE_NAME ?></strong> as a <strong><?= htmlspecialchars($data['title']) ?> Intern</strong>. We were impressed with your enthusiasm and potential to grow within our ecosystem.</p>

                <p>Your internship will be a task-based program where you will be expected to complete industry-standard deliverables under the guidance of our mentors. Upon successful completion of all assigned tasks and the final capstone project, you will be eligible for a professional certificate of completion.</p>

                <p><strong>Key Terms of Internship:</strong></p>
                <ul>
                    <li><strong>Position:</strong> <?= htmlspecialchars($data['title']) ?> Intern</li>
                    <li><strong>Mode:</strong> Remote / Task-Based</li>
                    <li><strong>Duration:</strong> As per the course curriculum (approx. <?= $data['duration_weeks'] ?? '6' ?> weeks)</li>
                    <li><strong>Deliverables:</strong> Weekly tasks and a Final Capstone Project</li>
                </ul>

                <p><strong>Program Journey:</strong></p>
                <ul>
                    <li><strong>Apply and Get Hired:</strong> Browse internships, submit your application, and receive an instant offer letter without waiting.</li>
                    <li><strong>Submit Your Tasks:</strong> Receive weekly tasks that simulate real-world job duties and complete them from home.</li>
                    <li><strong>Get Evaluated:</strong> Our mentors review your submissions and provide personalized feedback.</li>
                    <li><strong>Earn Your Certificate:</strong> Complete all tasks and receive a certificate backed by the <strong>National Skill Development Corporation (NSDC)</strong>.</li>
                </ul>

                <p class="mt-4">We are excited to have you on board and look forward to seeing your contributions to the projects.</p>

                <p>Sincerely,</p>
                
                <div class="signature-section mt-5 pt-4">
                    <div class="signature-img-container" style="height: 60px;">
                        <?php if (!empty($settings['ceo_sig_path'])): ?>
                            <img src="../<?= $settings['ceo_sig_path'] ?>" alt="Signature" height="60">
                        <?php else: ?>
                            <div class="fst-italic fs-3" style="font-family: 'Great Vibes', cursive;"><?= $settings['ceo_name'] ?? 'SkillGrow Team' ?></div>
                        <?php endif; ?>
                    </div>
                    <div style="height: 2px; width: 200px; background: #e2e8f0; margin-bottom: 5px;"></div>
                    <p class="fw-bold mb-0 text-uppercase" style="font-size: 0.8rem; letter-spacing: 1px;">Authorized Signatory</p>
                    <p class="small text-muted"><?= SITE_NAME ?> Academy</p>
                </div>
            </div>

            <!-- Watermark -->
            <div class="watermark position-absolute top-50 start-50 translate-middle opacity-5" style="pointer-events: none; z-index: 0;">
                <i class="bi bi-award" style="font-size: 20rem;"></i>
            </div>
        </div>
    </div>
</div>

<link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Inter:wght@400;700&display=swap" rel="stylesheet">
<style>
    .offer-letter-canvas {
        width: 100%;
        max-width: 800px;
        min-height: 1050px;
        position: relative;
        overflow: hidden;
        border-radius: 0;
    }
    @media print {
        body { background: white; }
        .navbar, .footer, .d-print-none { display: none !important; }
        .offer-letter-canvas { box-shadow: none !important; border: none !important; margin: 0 !important; width: 100% !important; max-width: none !important; }
        .container { width: 100% !important; max-width: none !important; }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
