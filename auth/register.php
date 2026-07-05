<?php
// auth/register.php
require_once __DIR__ . '/../includes/config.php';

if (isLoggedIn()) { redirect('index.php'); }

$error   = '';
$success = '';
$old     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $confirm  = $_POST['confirm']       ?? '';
    $role     = isset($_POST['role']) && $_POST['role'] === 'instructor' ? 'instructor' : 'student';
    $old      = compact('name', 'email', 'role');

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'This email is already registered. Try logging in.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt   = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $hashed, $role])) {
                $uid = $pdo->lastInsertId();
                addNotification($uid, "Welcome to " . SITE_NAME . "! 🎉 Start by browsing our internship tracks.", "success");
                $sub = "Welcome to " . SITE_NAME;
                $msg = "Hello $name,\n\nWelcome to " . SITE_NAME . "! Your account has been created as a $role.\n\nStart your journey today.\n\n— " . SITE_NAME . " Team";
                sendEmail($email, $sub, $msg);
                $success = "Account created successfully! You can now sign in.";
                $old = [];
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
.auth-wrapper { min-height: calc(100vh - 70px); display: flex; align-items: stretch; }
.auth-left {
    background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #312e81 100%);
    position: relative; overflow: hidden;
    display: flex; align-items: center; justify-content: center;
    flex-direction: column; padding: 3rem;
    color: white;
}
.auth-left::before {
    content: ''; position: absolute; inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}
.auth-orb { position: absolute; border-radius: 50%; background: radial-gradient(circle, rgba(99,102,241,0.4), transparent 70%); filter: blur(40px); pointer-events: none; }
.auth-right { display: flex; align-items: center; justify-content: center; padding: 3rem 2rem; background: var(--bg-color); }
.auth-card  { width: 100%; max-width: 460px; }
.role-card  { cursor: pointer; border: 2px solid var(--border-color); border-radius: 12px; padding: 14px 16px; transition: all 0.2s; }
.role-card:hover { border-color: var(--primary-color); background: var(--primary-light); }
.role-card.selected { border-color: var(--primary-color); background: var(--primary-light); box-shadow: 0 0 0 3px rgba(99,102,241,0.15); }
.pw-strength-bar { height: 4px; border-radius: 2px; background: var(--border-color); overflow: hidden; }
.pw-strength-fill { height: 100%; width: 0; border-radius: 2px; transition: all 0.3s; }
.input-password-wrapper { position: relative; }
.input-password-wrapper .toggle-pw { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-muted); cursor: pointer; z-index: 5; }
.feature-item { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 1.5rem; }
.feature-icon { width: 40px; height: 40px; border-radius: 12px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.1rem; }
</style>

<div class="auth-wrapper">
    <!-- Left Panel -->
    <div class="col-lg-5 d-none d-lg-flex auth-left flex-column justify-content-center">
        <div class="auth-orb" style="width:400px;height:400px;top:-100px;right:-100px;"></div>
        <div class="auth-orb" style="width:300px;height:300px;bottom:-80px;left:-80px;background:radial-gradient(circle,rgba(168,85,247,0.3),transparent 70%);"></div>

        <div class="position-relative z-1 text-center">
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 mb-4"
                 style="width:60px;height:60px;background:rgba(255,255,255,0.12);backdrop-filter:blur(10px);">
                <i class="bi bi-rocket-takeoff fs-3 text-white"></i>
            </div>
            <h2 class="fw-bold text-white mb-2">Start Your Journey</h2>
            <p class="mb-5" style="color:rgba(255,255,255,0.6);font-size:0.95rem;">Join 10,000+ learners building real-world skills</p>

            <div class="text-start">
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-mortarboard-fill" style="color:#818cf8;"></i></div>
                    <div>
                        <div class="fw-semibold text-white small">Structured Learning Tracks</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.8rem;">Weekly tasks designed by industry experts</div>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-patch-check-fill" style="color:#34d399;"></i></div>
                    <div>
                        <div class="fw-semibold text-white small">Earn Real Certificates</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.8rem;">QR-verified, shareable on LinkedIn &amp; resume</div>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-briefcase-fill" style="color:#f59e0b;"></i></div>
                    <div>
                        <div class="fw-semibold text-white small">Capstone Projects</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.8rem;">Build a portfolio of evaluated, real projects</div>
                    </div>
                </div>
            </div>

            <!-- Social proof -->
            <div class="mt-4 pt-4 border-top border-white border-opacity-10">
                <div class="row g-3 text-center">
                    <div class="col-4">
                        <div class="fw-bold text-white fs-5">10k+</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.75rem;">Students</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-white fs-5">50+</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.75rem;">Courses</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-white fs-5">4.9★</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.75rem;">Rating</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel -->
    <div class="col-12 col-lg-7 auth-right">
        <div class="auth-card animate-fade-in">
            <div class="mb-4">
                <div class="d-flex align-items-center gap-2 mb-1 d-lg-none">
                    <div class="rounded-2 d-flex align-items-center justify-content-center text-white" style="width:32px;height:32px;background:linear-gradient(135deg,#6366f1,#4f46e5);font-size:0.9rem;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <span class="fw-bold" style="font-size:1.1rem;">Skill<span class="text-primary">Grow</span></span>
                </div>
                <h3 class="fw-bold mb-1">Create your account</h3>
                <p class="text-muted small">Free forever. No credit card required.</p>
            </div>

            <?php if ($error): ?>
            <div class="alert border-0 rounded-3 mb-4 d-flex align-items-center gap-2 py-3"
                 style="background:rgba(239,68,68,0.08);border-left:3px solid #ef4444!important;">
                <i class="bi bi-exclamation-circle-fill text-danger flex-shrink-0"></i>
                <span class="small fw-medium text-danger"><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert border-0 rounded-3 mb-4 p-4" style="background:rgba(16,185,129,0.08);border-left:3px solid #10b981!important;">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                    <span class="fw-bold text-success">Account Created!</span>
                </div>
                <p class="small text-muted mb-2"><?= htmlspecialchars($success) ?></p>
                <a href="login.php" class="btn btn-success btn-sm rounded-pill px-4">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Sign In Now
                </a>
            </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="POST" id="regForm" novalidate>
                <!-- Full Name -->
                <div class="mb-3">
                    <label for="name" class="form-label">Full Name</label>
                    <div class="input-group">
                        <span class="input-group-text border-end-0 bg-surface" style="border-radius:10px 0 0 10px;">
                            <i class="bi bi-person text-muted"></i>
                        </span>
                        <input type="text" class="form-control border-start-0 ps-0" id="name" name="name"
                               placeholder="e.g. Rahul Sharma" required autocomplete="name"
                               style="border-radius:0 10px 10px 0;"
                               value="<?= htmlspecialchars($old['name'] ?? '') ?>">
                    </div>
                </div>

                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text border-end-0 bg-surface" style="border-radius:10px 0 0 10px;">
                            <i class="bi bi-envelope text-muted"></i>
                        </span>
                        <input type="email" class="form-control border-start-0 ps-0" id="email" name="email"
                               placeholder="you@example.com" required autocomplete="email"
                               style="border-radius:0 10px 10px 0;"
                               value="<?= htmlspecialchars($old['email'] ?? '') ?>">
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group input-password-wrapper">
                        <span class="input-group-text border-end-0 bg-surface" style="border-radius:10px 0 0 10px;">
                            <i class="bi bi-lock text-muted"></i>
                        </span>
                        <input type="password" class="form-control border-start-0 ps-0" id="password" name="password"
                               placeholder="At least 6 characters" required
                               style="border-radius:0 10px 10px 0;padding-right:44px;"
                               oninput="checkStrength(this.value)">
                        <button type="button" class="toggle-pw" onclick="togglePw('password','pwIcon')" tabindex="-1">
                            <i class="bi bi-eye" id="pwIcon"></i>
                        </button>
                    </div>
                    <div class="mt-2 pw-strength-bar"><div class="pw-strength-fill" id="strengthBar"></div></div>
                    <div class="x-small mt-1" id="strengthLabel" style="color:var(--text-muted);"></div>
                </div>

                <!-- Confirm Password -->
                <div class="mb-4">
                    <label for="confirm" class="form-label">Confirm Password</label>
                    <div class="input-group input-password-wrapper">
                        <span class="input-group-text border-end-0 bg-surface" style="border-radius:10px 0 0 10px;">
                            <i class="bi bi-lock-fill text-muted"></i>
                        </span>
                        <input type="password" class="form-control border-start-0 ps-0" id="confirm" name="confirm"
                               placeholder="Re-enter password" required
                               style="border-radius:0 10px 10px 0;padding-right:44px;">
                        <button type="button" class="toggle-pw" onclick="togglePw('confirm','confirmIcon')" tabindex="-1">
                            <i class="bi bi-eye" id="confirmIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Account Type -->
                <div class="mb-4">
                    <label class="form-label">I am joining as</label>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="role-card d-flex align-items-center gap-3 <?= (($old['role'] ?? 'student') === 'student') ? 'selected' : '' ?>"
                                   id="cardStudent" onclick="selectRole('student')">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;">
                                    <i class="bi bi-mortarboard-fill"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold small">Student</div>
                                    <div class="x-small text-muted">Learn &amp; earn certs</div>
                                </div>
                            </label>
                        </div>
                        <div class="col-6">
                            <label class="role-card d-flex align-items-center gap-3 <?= (($old['role'] ?? '') === 'instructor') ? 'selected' : '' ?>"
                                   id="cardInstructor" onclick="selectRole('instructor')">
                                <div class="bg-warning bg-opacity-10 text-warning rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:38px;height:38px;">
                                    <i class="bi bi-person-workspace"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold small">Instructor</div>
                                    <div class="x-small text-muted">Teach &amp; mentor</div>
                                </div>
                            </label>
                        </div>
                    </div>
                    <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($old['role'] ?? 'student') ?>">
                </div>

                <button type="submit" class="btn btn-primary-custom w-100 py-2 fw-semibold mb-3" style="font-size:1rem;" id="regBtn">
                    <i class="bi bi-person-plus me-2"></i>Create Free Account
                </button>
            </form>
            <?php endif; ?>

            <div class="text-center pt-3 border-top">
                <p class="text-muted small mb-0">Already have an account?
                    <a href="login.php" class="text-primary fw-semibold text-decoration-none">Sign in →</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function selectRole(role) {
    document.getElementById('roleInput').value = role;
    document.getElementById('cardStudent').classList.toggle('selected', role === 'student');
    document.getElementById('cardInstructor').classList.toggle('selected', role === 'instructor');
}

function togglePw(fieldId, iconId) {
    const f = document.getElementById(fieldId);
    const i = document.getElementById(iconId);
    if (f.type === 'password') { f.type = 'text';     i.className = 'bi bi-eye-slash'; }
    else                       { f.type = 'password'; i.className = 'bi bi-eye'; }
}

function checkStrength(val) {
    const bar   = document.getElementById('strengthBar');
    const label = document.getElementById('strengthLabel');
    if (!val) { bar.style.width = '0'; label.textContent = ''; return; }
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        { w:'20%', c:'#ef4444', l:'Weak' },
        { w:'40%', c:'#f59e0b', l:'Fair' },
        { w:'60%', c:'#f59e0b', l:'Good' },
        { w:'80%', c:'#10b981', l:'Strong' },
        { w:'100%',c:'#059669', l:'Very Strong' },
    ];
    const lv = levels[Math.min(score, 4)];
    bar.style.width      = lv.w;
    bar.style.background = lv.c;
    label.textContent    = lv.l;
    label.style.color    = lv.c;
}

document.getElementById('regForm')?.addEventListener('submit', function() {
    const btn = document.getElementById('regBtn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating account…';
    btn.disabled  = true;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
