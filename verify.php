<?php
// verify.php — Public Certificate Verification Page
require_once __DIR__ . '/includes/config.php';

$cert_id = $_GET['id'] ?? null;
$cert_code = $_GET['code'] ?? null;

$certificate = null;
if ($cert_id) {
    $stmt = $pdo->prepare("
        SELECT cert.*, u.name as student_name, c.title as course_title, c.teaching_mode,
               inst.name as instructor_name, e.completed_at
        FROM certificates cert
        JOIN users u ON cert.user_id = u.id
        JOIN courses c ON cert.course_id = c.id
        JOIN users inst ON c.instructor_id = inst.id
        LEFT JOIN enrollments e ON cert.user_id = e.user_id AND cert.course_id = e.course_id
        WHERE cert.id = ? AND cert.status = 'approved'
    ");
    $stmt->execute([$cert_id]);
    $certificate = $stmt->fetch();
} elseif ($cert_code) {
    $stmt = $pdo->prepare("
        SELECT cert.*, u.name as student_name, c.title as course_title, c.teaching_mode,
               inst.name as instructor_name, e.completed_at
        FROM certificates cert
        JOIN users u ON cert.user_id = u.id
        JOIN courses c ON cert.course_id = c.id
        JOIN users inst ON c.instructor_id = inst.id
        LEFT JOIN enrollments e ON cert.user_id = e.user_id AND cert.course_id = e.course_id
        WHERE cert.unique_code = ? AND cert.status = 'approved'
    ");
    $stmt->execute([$cert_code]);
    $certificate = $stmt->fetch();
}

// Reuse the header for styles but hide navbar for a clean "Verification" view
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Verification | <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background: #f8fafc; }
        .verify-card {
            max-width: 600px;
            margin: 60px auto;
            border: none;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .verify-header {
            background: #0f172a;
            color: white;
            padding: 40px;
            text-align: center;
        }
        .status-badge {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: -40px auto 20px;
            background: white;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            position: relative;
            z-index: 2;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="verify-card bg-white">
        <div class="verify-header">
            <h4 class="fw-bold mb-0"><?= SITE_NAME ?> ACADEMY</h4>
            <p class="small opacity-50 text-uppercase tracking-widest mt-2">Credential Verification</p>
        </div>
        
        <div class="p-4 p-md-5 pt-0">
            <?php if ($certificate): ?>
                <div class="status-badge">
                    <i class="bi bi-patch-check-fill text-success fs-1"></i>
                </div>
                
                <div class="text-center mb-5">
                    <h2 class="fw-bold text-success mb-2">Verified Certificate</h2>
                    <p class="text-muted">This credential is authentic and was issued by <?= SITE_NAME ?>.</p>
                </div>

                <div class="row g-4">
                    <div class="col-sm-6">
                        <label class="smaller text-muted text-uppercase fw-bold ls-1 d-block mb-1">Student Name</label>
                        <div class="fw-bold fs-5"><?= htmlspecialchars($certificate['student_name']) ?></div>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <label class="smaller text-muted text-uppercase fw-bold ls-1 d-block mb-1">Verification ID</label>
                        <div class="fw-medium text-primary"><?= htmlspecialchars($certificate['unique_code']) ?></div>
                    </div>
                    
                    <div class="col-12 border-top pt-4">
                        <label class="smaller text-muted text-uppercase fw-bold ls-1 d-block mb-1">Course / Program</label>
                        <div class="fw-bold fs-4"><?= htmlspecialchars($certificate['course_title']) ?></div>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill mt-1">
                            <?= $certificate['teaching_mode'] === 'task' ? 'Internship Program' : 'Certification Course' ?>
                        </span>
                    </div>

                    <div class="col-sm-6 pt-2">
                        <label class="smaller text-muted text-uppercase fw-bold ls-1 d-block mb-1">Issued Date</label>
                        <div class="fw-medium"><?= date('M d, Y', strtotime($certificate['completed_at'] ?? $certificate['id'] * 86400)) ?></div>
                    </div>
                    <div class="col-sm-6 text-sm-end pt-2">
                        <label class="smaller text-muted text-uppercase fw-bold ls-1 d-block mb-1">Mentor / Instructor</label>
                        <div class="fw-medium"><?= htmlspecialchars($certificate['instructor_name']) ?></div>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-top text-center">
                    <p class="small text-muted mb-4">You are viewing a secure digital credential. For any queries, please contact our support team.</p>
                    <a href="index.php" class="btn btn-dark rounded-pill px-5">Visit SkillGrow</a>
                </div>

            <?php else: ?>
                <div class="status-badge">
                    <i class="bi bi-x-circle-fill text-danger fs-1"></i>
                </div>
                
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-danger mb-2">Invalid Credential</h2>
                    <p class="text-muted">The certificate you are looking for could not be found or is not yet approved.</p>
                </div>

                <form action="verify.php" method="GET" class="mt-5">
                    <label class="form-label small fw-bold">Manual Search</label>
                    <div class="input-group">
                        <input type="text" name="code" class="form-control rounded-start-pill ps-4" placeholder="Enter Certificate Code (e.g. CERT-XXXX)" required>
                        <button type="submit" class="btn btn-primary rounded-end-pill px-4">Verify</button>
                    </div>
                </form>

                <div class="mt-5 text-center">
                    <a href="index.php" class="text-decoration-none small"><i class="bi bi-arrow-left me-1"></i> Back to Homepage</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
