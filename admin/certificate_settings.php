<?php
// admin/certificate_settings.php — High-end Certificate Customization
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings['certificate_text'] = $_POST['certificate_text'] ?? '';
    $settings['internship_offer_template'] = $_POST['internship_offer_template'] ?? '';
    $settings['ceo_name'] = $_POST['ceo_name'] ?? '';
    $settings['director_name'] = $_POST['director_name'] ?? '';
    
    $up_dir = __DIR__ . '/../uploads/branding/';
    if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);

    // Handle CEO Signature
    if (isset($_FILES['ceo_sig']) && $_FILES['ceo_sig']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['ceo_sig']['name'], PATHINFO_EXTENSION);
        $filename = 'sig_ceo_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['ceo_sig']['tmp_name'], $up_dir . $filename)) {
            $settings['ceo_sig_path'] = 'uploads/branding/' . $filename;
        }
    }

    // Handle Director Signature
    if (isset($_FILES['director_sig']) && $_FILES['director_sig']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['director_sig']['name'], PATHINFO_EXTENSION);
        $filename = 'sig_dir_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['director_sig']['tmp_name'], $up_dir . $filename)) {
            $settings['director_sig_path'] = 'uploads/branding/' . $filename;
        }
    }
    
    // Handle background image upload
    if (isset($_FILES['cert_bg']) && $_FILES['cert_bg']['error'] === UPLOAD_ERR_OK) {
        $up_dir = __DIR__ . '/../uploads/branding/';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        $ext = pathinfo($_FILES['cert_bg']['name'], PATHINFO_EXTENSION);
        $filename = 'cert_bg_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['cert_bg']['tmp_name'], $up_dir . $filename)) {
            $settings['cert_bg_path'] = 'uploads/branding/' . $filename;
        }
    }

    file_put_contents(__DIR__ . '/../includes/platform_settings.json', json_encode($settings, JSON_PRETTY_PRINT));
    $success = 'Certificate settings updated successfully!';
    clearSystemCache();
}

$cert_bg = $settings['cert_bg_path'] ?? 'assets/img/cert-bg-default.jpg';
?>

<div class="row g-0">
    <?php include 'sidebar.php'; ?>
    
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0">Certificate Designer</h3>
                <p class="text-muted">Customize the appearance of issued credentials</p>
            </div>
            <a href="../student/view_certificate.php?id=1" target="_blank" class="btn btn-outline-primary rounded-pill px-4">Preview Live</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4"><?= $success ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card card-glass border-0 p-4 rounded-4 shadow-sm">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Certificate Main Text</label>
                            <textarea name="certificate_text" class="form-control" rows="4"><?= htmlspecialchars($settings['certificate_text'] ?? 'Has successfully fulfilled all requirements and demonstrated exceptional mastery during the') ?></textarea>
                            <div class="form-text small">Use variables like {{name}} and {{course}} in your logic.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Internship Offer Letter Template</label>
                            <textarea name="internship_offer_template" class="form-control" rows="6" placeholder="Dear [STUDENT_NAME], We are pleased to offer you..."><?= htmlspecialchars($settings['internship_offer_template'] ?? "Dear [STUDENT_NAME],\n\nWe are pleased to offer you an internship for the course [COURSE_TITLE]. This internship is designed to give you hands-on experience in the field.\n\nStep 1: Apply and Get Hired - Browse available internships, submit your application, and receive an instant offer letter without waiting.\n\nStep 2: Submit Your Tasks - Receive weekly tasks that simulate real-world job duties, work at your own pace from home, and submit your work on time.\n\nStep 3: Get Evaluated - Our team reviews your submissions and provides personalized feedback to help you improve.\n\nStep 4: Earn Your Certificate - Once you successfully complete all tasks, you receive a certificate of completion backed by the National Skill Development Corporation (NSDC).\n\nWe look forward to your contributions.\n\nBest regards,\nThe [SITE_NAME] Team") ?></textarea>
                            <div class="form-text small">Use placeholders: [STUDENT_NAME], [COURSE_TITLE], [SITE_NAME]</div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">CEO / Founder Name</label>
                                <input type="text" name="ceo_name" class="form-control rounded-pill mb-2" value="<?= htmlspecialchars($settings['ceo_name'] ?? 'Nitin Sir') ?>">
                                <input type="file" name="ceo_sig" class="form-control form-control-sm rounded-pill" title="Upload CEO Signature">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Academic Director Name</label>
                                <input type="text" name="director_name" class="form-control rounded-pill mb-2" value="<?= htmlspecialchars($settings['director_name'] ?? 'Sanjay Choudhary') ?>">
                                <input type="file" name="director_sig" class="form-control form-control-sm rounded-pill" title="Upload Director Signature">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Custom Background Image</label>
                            <input type="file" name="cert_bg" class="form-control rounded-pill">
                            <div class="form-text small">Recommended size: 2000x1414px (A4 Landscape)</div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-pill fw-bold">Save Certificate Design</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-glass border-0 overflow-hidden rounded-4 shadow-sm h-100">
                    <div class="p-3 bg-light border-bottom">
                        <h6 class="fw-bold mb-0">Template Preview</h6>
                    </div>
                    <div class="p-4 bg-dark d-flex align-items-center justify-content-center" style="min-height: 300px;">
                        <div class="position-relative shadow-lg" style="width: 100%; aspect-ratio: 1.414/1; background: #064e3b; overflow: hidden; border-radius: 4px;">
                             <!-- Minimal CSS preview -->
                             <div class="p-3 text-white" style="font-size: 8px;">
                                <div class="fw-bold mb-2">SKILLGROW ACADEMY</div>
                                <div style="font-size: 14px; color: #d4af37;" class="fw-bold">COMPLETION</div>
                                <div class="mt-4 opacity-50">This is to certify that</div>
                                <div class="fw-bold mt-1" style="font-size: 16px; color: #d4af37;">STUDENT NAME</div>
                                <div class="mt-2 opacity-75"><?= substr($settings['certificate_text'] ?? 'Has successfully fulfilled...', 0, 60) ?>...</div>
                             </div>
                             <div class="position-absolute bottom-0 start-0 p-3 w-100 d-flex justify-content-between align-items-end" style="font-size: 6px;">
                                <div class="text-white opacity-50">_________________<br><?= $settings['ceo_name'] ?? 'CEO' ?></div>
                                <div class="text-white opacity-50">_________________<br><?= $settings['director_name'] ?? 'Director' ?></div>
                             </div>
                        </div>
                    </div>
                    <div class="p-3 bg-light">
                        <small class="text-muted"><i class="bi bi-info-circle me-1"></i> This is a simplified preview. Click "Preview Live" to see the full high-resolution rendering.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
