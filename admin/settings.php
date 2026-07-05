<?php
// admin/settings.php — Platform Settings
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$success = '';
$error   = '';

// ── Settings file path (stored as JSON) ──────────────────────────────
$settings_file = __DIR__ . '/../includes/platform_settings.json';

// Load existing settings
$defaults = [
    'site_name'          => 'SkillPremium',
    'site_tagline'       => 'Learn Anything, Anytime',
    'site_url'           => 'http://localhost/intern',
    'contact_email'      => 'admin@skillpremium.com',
    'support_email'      => 'support@skillpremium.com',
    'currency'           => 'INR',
    'currency_symbol'    => '&#8377;',
    'razorpay_key'       => '',
    'razorpay_secret'    => '',
    'maintenance_mode'   => false,
    'allow_registration' => true,
    'max_file_size_mb'   => 50,
    'default_role'       => 'student',
    'smtp_host'          => '',
    'smtp_port'          => 587,
    'smtp_user'          => '',
    'smtp_pass'          => '',
    'terms_url'          => '',
    'privacy_url'        => '',
    'facebook_url'       => '',
    'twitter_url'        => '',
    'linkedin_url'       => '',
    'youtube_url'        => '',
    'enable_certificates'=> true,
    'cert_footer_text'   => 'This certifies successful completion of the course.',
    'internship_offer_template' => "Dear [STUDENT_NAME],\n\nWe are pleased to offer you a task-based internship for the course [COURSE_TITLE]. This internship is designed to give you hands-on experience in the field.\n\nStep 1: Apply and Get Hired - Browse available internships, submit your application, and receive an instant offer letter without waiting.\n\nStep 2: Submit Your Tasks - Receive weekly tasks that simulate real-world job duties, work at your own pace from home, and submit your work on time.\n\nStep 3: Get Evaluated - Our team reviews your submissions and provides personalized feedback to help you improve.\n\nStep 4: Earn Your Certificate - Once you successfully complete all tasks, you receive a certificate of completion backed by the National Skill Development Corporation (NSDC).\n\nWe look forward to your contributions.\n\nBest regards,\nThe [SITE_NAME] Team",
    'google_analytics_id'=> '',
    'cert_bg_path'       => 'assets/images/cert_bg_creative.png',
];

$settings = $defaults;
if (file_exists($settings_file)) {
    $loaded = json_decode(file_get_contents($settings_file), true);
    if (is_array($loaded)) {
        $settings = array_merge($defaults, $loaded);
    }
}

// ── Active tab ────────────────────────────────────────────────────────
$tab = $_GET['tab'] ?? 'general';

// ── POST Save ─────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $section = $_POST['section'] ?? '';

    // Merge posted fields into settings
    $fillable = match($section) {
        'general'  => ['site_name','site_tagline','site_url','contact_email','support_email',
                       'currency','currency_symbol','default_role','allow_registration','maintenance_mode',
                       'terms_url','privacy_url'],
        'payment'  => ['razorpay_key','razorpay_secret'],
        'smtp'     => ['smtp_host','smtp_port','smtp_user','smtp_pass'],
        'social'   => ['facebook_url','twitter_url','linkedin_url','youtube_url'],
        'certs'    => ['enable_certificates','cert_footer_text','internship_offer_template'],
        'advanced' => ['max_file_size_mb','google_analytics_id'],
        default    => [],
    };

    foreach ($fillable as $key) {
        if (in_array($key, ['allow_registration','maintenance_mode','enable_certificates'])) {
            $settings[$key] = isset($_POST[$key]);
        } else {
            $settings[$key] = trim($_POST[$key] ?? $settings[$key]);
        }
    }

    // Handle Certificate Background Upload
    if ($section === 'certs' && isset($_FILES['cert_bg_file']) && $_FILES['cert_bg_file']['error'] === UPLOAD_ERR_OK) {
        $up_dir = __DIR__ . '/../uploads/certs/';
        if (!is_dir($up_dir)) mkdir($up_dir, 0777, true);
        
        $file_info = pathinfo($_FILES['cert_bg_file']['name']);
        $ext = strtolower($file_info['extension']);
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'])) {
            $filename = 'cert_template_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['cert_bg_file']['tmp_name'], $up_dir . $filename)) {
                $settings['cert_bg_path'] = 'uploads/certs/' . $filename;
            }
        } else {
            $error = 'Invalid image format for certificate background.';
        }
    }

    if (file_put_contents($settings_file, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        $success = 'Settings saved successfully!';
    } else {
        $error = 'Failed to save settings — check file permissions on includes/platform_settings.json';
    }
    $tab = $section;
}

// Platform stats for the "Danger Zone" section
$total_users   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_courses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$total_enr     = $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
$total_pay     = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='successful'")->fetchColumn();

// Tabs config
$tabs = [
    'general'  => ['icon' => 'bi-sliders',          'label' => 'General'],
    'payment'  => ['icon' => 'bi-credit-card-fill',  'label' => 'Payment'],
    'smtp'     => ['icon' => 'bi-envelope-fill',     'label' => 'Email / SMTP'],
    'social'   => ['icon' => 'bi-share-fill',        'label' => 'Social Links'],
    'certs'    => ['icon' => 'bi-patch-check-fill',  'label' => 'Certificates'],
    'advanced' => ['icon' => 'bi-tools',             'label' => 'Advanced'],
];
?>

<div class="row g-0">
<!-- ── Sidebar ──────────────────────────────────────────────────────── -->
<?php include 'sidebar.php'; ?>

<!-- ── Main Content ──────────────────────────────────────────────────── -->
<div class="col-lg-10 p-4 min-vh-100">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-0"><i class="bi bi-gear-fill text-primary me-2"></i>Platform Settings</h3>
            <small class="text-muted">Configure all aspects of your LMS platform</small>
        </div>
        <?php if ($settings['maintenance_mode']): ?>
        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fs-sm">
            <i class="bi bi-cone-striped me-1"></i>Maintenance Mode ON
        </span>
        <?php endif; ?>
    </div>

    <!-- Flash -->
    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 shadow-sm mb-4">
        <i class="bi bi-check-circle-fill fs-5"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible d-flex align-items-center gap-2 shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Left: settings tabs nav -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="list-group list-group-flush rounded-4">
                    <?php foreach ($tabs as $key => $cfg): ?>
                    <a href="settings.php?tab=<?= $key ?>"
                       class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 fw-semibold <?= $tab === $key ? 'active text-white' : '' ?>"
                       style="<?= $tab === $key ? 'background:#4f46e5;border-color:#4f46e5;' : '' ?>">
                        <i class="bi <?= $cfg['icon'] ?> <?= $tab === $key ? 'text-white' : 'text-primary' ?>"></i>
                        <?= $cfg['label'] ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Platform info card -->
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="fw-bold mb-3 text-muted text-uppercase" style="font-size:.72rem;letter-spacing:.06em;">Platform Stats</h6>
                <?php foreach ([
                    ['Users',       $total_users,   'primary'],
                    ['Courses',     $total_courses, 'success'],
                    ['Enrollments', $total_enr,     'info'],
                    ['Payments',    $total_pay,     'warning'],
                ] as [$lbl, $val, $clr]): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small"><?= $lbl ?></span>
                    <span class="badge bg-<?= $clr ?>-subtle text-<?= $clr ?>-emphasis fw-bold"><?= $val ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right: settings panel -->
        <div class="col-lg-9">

            <!-- ════ GENERAL ════ -->
            <?php if ($tab === 'general'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h5 class="fw-bold mb-1"><i class="bi bi-sliders text-primary me-2"></i>General Settings</h5>
                <p class="text-muted mb-4">Core platform identity and behaviour.</p>
                <form method="POST" action="settings.php?tab=general">
                    <input type="hidden" name="save_settings" value="1">
                    <input type="hidden" name="section" value="general">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Platform Name</label>
                            <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($settings['site_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tagline</label>
                            <input type="text" name="site_tagline" class="form-control" value="<?= htmlspecialchars($settings['site_tagline']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Site URL</label>
                            <input type="url" name="site_url" class="form-control" value="<?= htmlspecialchars($settings['site_url']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Contact Email</label>
                            <input type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars($settings['contact_email']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Support Email</label>
                            <input type="email" name="support_email" class="form-control" value="<?= htmlspecialchars($settings['support_email']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Currency</label>
                            <select name="currency" class="form-select">
                                <option value="INR" <?= $settings['currency'] === 'INR' ? 'selected' : '' ?>>INR — Indian Rupee</option>
                                <option value="USD" <?= $settings['currency'] === 'USD' ? 'selected' : '' ?>>USD — US Dollar</option>
                                <option value="EUR" <?= $settings['currency'] === 'EUR' ? 'selected' : '' ?>>EUR — Euro</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Currency Symbol</label>
                            <input type="text" name="currency_symbol" class="form-control" value="<?= htmlspecialchars($settings['currency_symbol']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Default Role on Register</label>
                            <select name="default_role" class="form-select">
                                <option value="student"    <?= $settings['default_role'] === 'student'    ? 'selected' : '' ?>>Student</option>
                                <option value="instructor" <?= $settings['default_role'] === 'instructor' ? 'selected' : '' ?>>Instructor</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Terms of Service URL</label>
                            <input type="url" name="terms_url" class="form-control" placeholder="https://…" value="<?= htmlspecialchars($settings['terms_url']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Privacy Policy URL</label>
                            <input type="url" name="privacy_url" class="form-control" placeholder="https://…" value="<?= htmlspecialchars($settings['privacy_url']) ?>">
                        </div>
                        <div class="col-12">
                            <div class="settings-toggle-group p-4 rounded-3 border">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <div class="fw-semibold">Allow New Registrations</div>
                                        <small class="text-muted">When disabled, new users cannot register.</small>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="allow_registration" id="allowReg"
                                               <?= $settings['allow_registration'] ? 'checked' : '' ?> style="width:3rem;height:1.5rem;">
                                    </div>
                                </div>
                                <hr class="my-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold text-warning">Maintenance Mode</div>
                                        <small class="text-muted">Show a maintenance page to non-admin visitors.</small>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintMode"
                                               <?= $settings['maintenance_mode'] ? 'checked' : '' ?> style="width:3rem;height:1.5rem;">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary-custom px-5">
                            <i class="bi bi-save me-2"></i>Save General Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- ════ PAYMENT ════ -->
            <?php elseif ($tab === 'payment'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h5 class="fw-bold mb-1"><i class="bi bi-credit-card-fill text-primary me-2"></i>Payment Settings</h5>
                <p class="text-muted mb-4">Razorpay integration for INR payments.</p>
                <form method="POST" action="settings.php?tab=payment">
                    <input type="hidden" name="save_settings" value="1">
                    <input type="hidden" name="section" value="payment">
                    <div class="alert alert-info d-flex gap-3 align-items-start mb-4">
                        <i class="bi bi-info-circle-fill text-info mt-1"></i>
                        <div class="small">Get your Razorpay API keys from
                            <a href="https://dashboard.razorpay.com/app/website-app-settings/api-keys" target="_blank" class="fw-bold">dashboard.razorpay.com</a>.
                            Use <strong>Test Keys</strong> during development.
                        </div>
                    </div>
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Razorpay Key ID</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="text" name="razorpay_key" class="form-control font-monospace"
                                       placeholder="rzp_test_…" value="<?= htmlspecialchars($settings['razorpay_key']) ?>">
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Razorpay Secret Key</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="razorpay_secret" class="form-control font-monospace"
                                       placeholder="Your secret key" value="<?= htmlspecialchars($settings['razorpay_secret']) ?>">
                                <button type="button" class="btn btn-outline-secondary toggle-pass" data-target="razorpay_secret_inp" id="showSecretBtn">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Never share your secret key publicly.</div>
                        </div>
                        <div class="col-12">
                            <div class="p-4 rounded-3 border settings-toggle-group">
                                <div class="fw-semibold mb-1">Current Status</div>
                                <?php if (empty($settings['razorpay_key'])): ?>
                                <span class="badge bg-danger px-3 py-2"><i class="bi bi-x-circle me-1"></i>Not Configured</span>
                                <?php else: ?>
                                <span class="badge bg-success px-3 py-2"><i class="bi bi-check-circle me-1"></i>Razorpay Configured</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary-custom px-5">
                            <i class="bi bi-save me-2"></i>Save Payment Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- ════ SMTP ════ -->
            <?php elseif ($tab === 'smtp'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h5 class="fw-bold mb-1"><i class="bi bi-envelope-fill text-primary me-2"></i>Email / SMTP Settings</h5>
                <p class="text-muted mb-4">Configure outgoing email for notifications and certificates.</p>
                <form method="POST" action="settings.php?tab=smtp">
                    <input type="hidden" name="save_settings" value="1">
                    <input type="hidden" name="section" value="smtp">
                    <div class="row g-4">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">SMTP Host</label>
                            <input type="text" name="smtp_host" class="form-control" placeholder="smtp.gmail.com" value="<?= htmlspecialchars($settings['smtp_host']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">SMTP Port</label>
                            <input type="number" name="smtp_port" class="form-control" placeholder="587" value="<?= htmlspecialchars($settings['smtp_port']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">SMTP Username</label>
                            <input type="email" name="smtp_user" class="form-control" placeholder="you@gmail.com" value="<?= htmlspecialchars($settings['smtp_user']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">SMTP Password / App Password</label>
                            <input type="password" name="smtp_pass" class="form-control" placeholder="••••••••" value="<?= htmlspecialchars($settings['smtp_pass']) ?>">
                        </div>
                        <div class="col-12">
                            <div class="alert alert-warning d-flex gap-2">
                                <i class="bi bi-lightbulb-fill mt-1"></i>
                                <div class="small">For Gmail, use an <strong>App Password</strong> (not your login password).
                                Enable 2FA first, then generate an App Password from your Google Account security settings.</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary-custom px-5">
                            <i class="bi bi-save me-2"></i>Save SMTP Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- ════ SOCIAL ════ -->
            <?php elseif ($tab === 'social'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h5 class="fw-bold mb-1"><i class="bi bi-share-fill text-primary me-2"></i>Social Media Links</h5>
                <p class="text-muted mb-4">These appear in the site footer and profile pages.</p>
                <form method="POST" action="settings.php?tab=social">
                    <input type="hidden" name="save_settings" value="1">
                    <input type="hidden" name="section" value="social">
                    <div class="row g-4">
                        <?php foreach ([
                            ['facebook_url', 'bi-facebook',  'Facebook',  'https://facebook.com/yourpage'],
                            ['twitter_url',  'bi-twitter-x', 'Twitter/X', 'https://twitter.com/yourhandle'],
                            ['linkedin_url', 'bi-linkedin',  'LinkedIn',  'https://linkedin.com/company/…'],
                            ['youtube_url',  'bi-youtube',   'YouTube',   'https://youtube.com/@channel'],
                        ] as [$key, $ico, $lbl, $ph]): ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold"><i class="bi <?= $ico ?> me-2 text-primary"></i><?= $lbl ?></label>
                            <input type="url" name="<?= $key ?>" class="form-control"
                                   placeholder="<?= $ph ?>" value="<?= htmlspecialchars($settings[$key]) ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary-custom px-5">
                            <i class="bi bi-save me-2"></i>Save Social Links
                        </button>
                    </div>
                </form>
            </div>

            <!-- ════ CERTIFICATES ════ -->
            <?php elseif ($tab === 'certs'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h5 class="fw-bold mb-1"><i class="bi bi-patch-check-fill text-primary me-2"></i>Certificate Settings</h5>
                <p class="text-muted mb-4">Customize auto-generated certificates for course completions.</p>
                <form method="POST" action="settings.php?tab=certs" enctype="multipart/form-data">
                    <input type="hidden" name="save_settings" value="1">
                    <input type="hidden" name="section" value="certs">
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="settings-toggle-group p-4 rounded-3 border d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">Enable Auto-Certificate Generation</div>
                                    <small class="text-muted">Students get a certificate when they reach 100% progress.</small>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="enable_certificates" id="certToggle"
                                           <?= $settings['enable_certificates'] ? 'checked' : '' ?> style="width:3rem;height:1.5rem;">
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Certificate Footer Text</label>
                            <textarea name="cert_footer_text" class="form-control" rows="2"
                                      placeholder="This certifies…"><?= htmlspecialchars($settings['cert_footer_text']) ?></textarea>
                            <div class="form-text">Shown at the bottom of every generated certificate.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Internship Offer Letter Template</label>
                            <textarea name="internship_offer_template" class="form-control" rows="8"
                                      placeholder="Dear [STUDENT_NAME]…"><?= htmlspecialchars($settings['internship_offer_template'] ?? '') ?></textarea>
                            <div class="form-text small">
                                Available placeholders: <strong>[STUDENT_NAME]</strong>, <strong>[COURSE_TITLE]</strong>, <strong>[SITE_NAME]</strong>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">Certificate Background (Creative Sample)</label>
                            <div class="input-group">
                                <input type="file" name="cert_bg_file" class="form-control">
                                <span class="input-group-text"><i class="bi bi-image"></i></span>
                            </div>
                            <div class="form-text">Upload a 1000x707px image (PNG/JPG/WEBP). Leave empty to keep current.</div>
                        </div>
                        <div class="col-12">
                            <div class="cert-preview-box p-4 rounded-4 border-dashed" style="background: url('../<?= $settings['cert_bg_path'] ?>') no-repeat center center; background-size: cover; min-height: 250px; position: relative;">
                                <div class="bg-white bg-opacity-75 p-3 rounded-3 text-center shadow-sm" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); border: 1px solid rgba(212, 175, 55, 0.5);">
                                    <h6 class="fw-bold text-dark mb-0"><i class="bi bi-eye-fill me-2"></i>Live Template Preview</h6>
                                    <small class="text-muted">The background is currently set to your uploaded file.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary-custom px-5">
                            <i class="bi bi-save me-2"></i>Save Certificate Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- ════ ADVANCED ════ -->
            <?php elseif ($tab === 'advanced'): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h5 class="fw-bold mb-1"><i class="bi bi-tools text-primary me-2"></i>Advanced Settings</h5>
                <p class="text-muted mb-4">Technical configuration and integrations.</p>
                <form method="POST" action="settings.php?tab=advanced">
                    <input type="hidden" name="save_settings" value="1">
                    <input type="hidden" name="section" value="advanced">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Max Upload File Size (MB)</label>
                            <input type="number" name="max_file_size_mb" class="form-control" min="1" max="500"
                                   value="<?= htmlspecialchars($settings['max_file_size_mb']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Google Analytics ID</label>
                            <input type="text" name="google_analytics_id" class="form-control"
                                   placeholder="G-XXXXXXXXXX" value="<?= htmlspecialchars($settings['google_analytics_id']) ?>">
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-primary-custom px-5">
                            <i class="bi bi-save me-2"></i>Save Advanced Settings
                        </button>
                    </div>
                </form>

                <!-- Danger Zone -->
                <div class="mt-5">
                    <h6 class="fw-bold text-danger mb-3"><i class="bi bi-exclamation-octagon-fill me-2"></i>Danger Zone</h6>
                    <div class="border border-danger rounded-3 p-4">
                        <div class="row g-3">
                            <div class="col-md-6 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">Clear All Enrollments</div>
                                    <small class="text-muted">Removes all student enrollment records.</small>
                                </div>
                                <button class="btn btn-outline-danger btn-sm" onclick="return confirm('This will DELETE all enrollment records! Are you sure?')" disabled>
                                    Clear
                                </button>
                            </div>
                            <div class="col-md-6 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">Export All Data</div>
                                    <small class="text-muted">Download platform data as JSON.</small>
                                </div>
                                <a href="#" class="btn btn-outline-secondary btn-sm" onclick="alert('Feature coming soon.')">
                                    Export
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- /col right -->
    </div><!-- /row -->
</div><!-- /col main -->
</div><!-- /row g-0 -->

<style>
.settings-toggle-group { background: var(--bs-tertiary-bg, #f8f9fa); }
.cert-preview-box {
    background: linear-gradient(135deg, #fefce8, #fef9c3);
    border: 2px dashed #eab308;
}
</style>

<script>
// Password show/hide for Razorpay secret
document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
        const tgt = document.querySelector('input[name="razorpay_secret"]');
        if (!tgt) return;
        tgt.type = tgt.type === 'password' ? 'text' : 'password';
        btn.querySelector('i').className = tgt.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
