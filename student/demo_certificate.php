<?php
// student/demo_certificate.php — A standalone demo to preview the certificate design
require_once __DIR__ . '/../includes/header.php'; // Use header to get PDO and settings

// Force admin/instructor view for demo
if (!isLoggedIn() || (!hasRole('admin') && !hasRole('instructor'))) {
    redirect('auth/login.php');
}

// Fetch global certificate settings
$settings = $pdo->query("SELECT * FROM certificate_settings WHERE id = 1")->fetch();
if (!$settings) {
    $settings = [
        'site_name' => SITE_NAME,
        'ceo_name' => 'Nitin Sir',
        'director_name' => 'Sanjay Choudhary',
        'certificate_text' => 'Has successfully fulfilled all requirements and demonstrated exceptional mastery during the'
    ];
}

// Mock Data for Demo
$certificate = [
    'student_name' => 'John Doe',
    'course_title' => 'Advanced Full Stack Web Development Internship',
    'completion_date' => date('F j, Y'),
    'teaching_mode' => 'task', 
];
$cert_hash = 'DEMO-8899-2026';
?>

<div class="certificate-viewer py-5 px-3 no-print">
    <div class="container d-flex flex-column align-items-center">
        
        <div class="mb-4 w-100 d-flex justify-content-between align-items-center" style="max-width: 1000px;">
            <div>
                 <h4 class="fw-bold mb-0">Design Preview</h4>
                 <p class="text-muted small">This reflects your current settings & custom background.</p>
            </div>
            <div class="d-flex gap-2">
                <button onclick="window.print()" class="btn btn-dark rounded-pill px-4 shadow-lg border-0">
                    <i class="bi bi-printer me-2"></i>Print Preview
                </button>
            </div>
        </div>

        <div class="certificate-canvas" id="certificateArea">
            <div class="cert-inner-border"></div>
            <div class="cert-seal"></div>
            
            <div class="cert-header">
                <div class="cert-brand text-uppercase"><?= htmlspecialchars($settings['site_name']) ?> ACADEMY</div>
                <div class="cert-brand-line"></div>
                <h1 class="cert-title">INTERNSHIP</h1>
                <div class="cert-subtitle">CERTIFICATE OF RECOGNITION</div>
            </div>

            <div class="cert-body">
                <div class="cert-recipient-label">This certificate is proudly presented to</div>
                <h2 class="cert-student-name">Student Name</h2>
                <p class="cert-text"><?= htmlspecialchars($settings['certificate_text']) ?></p>
                <h3 class="cert-course-title">Master Professional Course Title</h3>
                <p class="cert-text">Successfully validated on <strong><?= date('M d, Y') ?></strong></p>
            </div>

            <div class="cert-footer">
                <div class="cert-signature">
                    <?php if (!empty($settings['ceo_signature'])): ?>
                        <div class="signature-line-img"><img src="../<?= $settings['ceo_signature'] ?>" style="max-height: 55px;"></div>
                    <?php else: ?>
                        <div class="signature-img"><?= htmlspecialchars($settings['ceo_name']) ?></div>
                    <?php endif; ?>
                    <div class="signature-line"></div>
                    <div class="signature-label"><?= htmlspecialchars($settings['ceo_name']) ?></div>
                    <div class="signature-title">CEO, <?= htmlspecialchars($settings['site_name']) ?></div>
                </div>
                <div class="cert-signature">
                    <?php if (!empty($settings['director_signature'])): ?>
                        <div class="signature-line-img"><img src="../<?= $settings['director_signature'] ?>" style="max-height: 55px;"></div>
                    <?php else: ?>
                        <div class="signature-img"><?= htmlspecialchars($settings['director_name']) ?></div>
                    <?php endif; ?>
                    <div class="signature-line"></div>
                    <div class="signature-label"><?= htmlspecialchars($settings['director_name']) ?></div>
                    <div class="signature-title">Academic Director</div>
                </div>
            </div>

            <div class="cert-qr">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=DEMO" alt="QR" width="70">
                <div class="text-center mt-1" style="font-size: 0.5rem; font-weight: 800; color: #10b981; letter-spacing: 1px;">VERIFIED</div>
            </div>
            
            <div class="cert-id-box">
                <span>VERIFICATION ID: <?= $cert_hash ?></span>
                <span>AUTHENTICITY GUARANTEED</span>
            </div>
        </div>
    </div>
</div>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Playfair+Display:wght@700;800&family=Great+Vibes&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
    :root {
        --cert-gold: #c5a059;
        --cert-gold-light: #e6d5b8;
        --cert-bg: #fff;
        --cert-border: #0f172a; 
    }
    
    .certificate-canvas {
        width: 1000px;
        height: 707px;
        background: var(--cert-bg);
        position: relative;
        padding: 40px;
        box-shadow: 0 40px 100px rgba(0,0,0,0.15);
        border: 22px solid var(--cert-border);
        overflow: hidden;
        background-image: 
            <?php if ($settings['template_bg']): ?>
                url('../<?= $settings['template_bg'] ?>'),
            <?php endif; ?>
            radial-gradient(circle at 100% 100%, rgba(197, 160, 89, 0.08) 0%, transparent 40%),
            radial-gradient(circle at 0% 0%, rgba(197, 160, 89, 0.08) 0%, transparent 40%);
        background-size: cover;
        background-position: center;
    }
    
    .cert-inner-border {
        position: absolute;
        inset: 15px;
        border: 2px solid var(--cert-gold);
        pointer-events: none;
    }

    .cert-header { text-align: center; margin-bottom: 50px; position: relative; z-index: 5; }
    .cert-brand { font-family: 'Inter', sans-serif; letter-spacing: 3px; font-weight: 800; color: var(--cert-border); margin-bottom: 5px; font-size: 0.9rem; }
    .cert-brand-line { height: 2px; width: 40px; background: var(--cert-gold); margin: 6px auto; }
    
    .cert-title { font-family: 'Playfair Display', serif; font-size: 3.5rem; color: var(--cert-border); font-weight: 800; margin-top: 10px; line-height: 1; }
    .cert-subtitle { font-size: 1rem; letter-spacing: 5px; color: var(--cert-gold); font-weight: 700; margin-bottom: 30px; text-transform: uppercase; }
    
    .cert-body { text-align: center; max-width: 820px; margin: 0 auto; position: relative; z-index: 5; }
    .cert-recipient-label { font-size: 1.1rem; font-style: italic; color: #64748b; margin-bottom: 15px; }
    .cert-student-name { 
        font-family: 'Playfair Display', serif; font-size: 3.4rem; color: var(--cert-border); 
        margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; display: inline-block; padding: 0 50px;
        background: linear-gradient(135deg, #0f172a 0%, #334155 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .cert-text { font-size: 1.1rem; line-height: 1.5; color: #475569; margin-bottom: 15px; }
    .cert-course-title { font-size: 1.8rem; font-weight: 800; color: #0f172a; margin: 10px 0; }
    
    .cert-footer { margin-top: 50px; display: flex; justify-content: space-between; align-items: flex-end; padding: 0 60px; position: relative; z-index: 5; }
    .cert-signature { text-align: center; min-width: 220px; }
    .signature-line { height: 1px; background: #cbd5e1; width: 100%; margin-bottom: 10px; }
    .signature-line-img { height: 50px; margin-bottom: -5px; }
    .signature-line-img img { max-height: 100%; filter: contrast(110%); }
    .signature-img { 
        height: 50px; margin-bottom: -10px; font-family: 'Great Vibes', cursive; font-size: 2.1rem; 
        color: #1e293b; opacity: 0.9;
    }
    .signature-label { font-size: 0.8rem; font-weight: 800; color: var(--cert-border); text-transform: uppercase; letter-spacing: 1px; }
    .signature-title { font-size: 0.7rem; color: #64748b; margin-top: 2px; }
    
    .cert-id-box { 
        position: absolute; bottom: 35px; left: 50%; transform: translateX(-50%); 
        font-size: 0.65rem; color: #94a3b8; font-family: monospace;
        display: flex; gap: 30px; letter-spacing: 1px;
    }
    
    .cert-qr {
        position: absolute; bottom: 50px; left: 60px; padding: 8px; background: white; border: 1px solid #f1f5f9;
        box-shadow: 0 5px 15px rgba(0,0,0,0.03);
    }

    .cert-seal {
        position: absolute; bottom: 70px; right: 70px; width: 130px; height: 130px;
        background: url('https://cdn-icons-png.flaticon.com/512/5916/5916299.png');
        background-size: contain; background-repeat: no-repeat;
        opacity: 0.12; filter: grayscale(1);
    }

    @media print {
        @page { size: landscape; margin: 0; }
        body { background: white; padding: 0; margin: 0; }
        .no-print, .navbar, footer { display: none !important; }
        .certificate-canvas { margin: 0 auto; border:none; box-shadow: none; transform: scale(1); width: 100vw; height: 100vh; border-radius: 0; }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
