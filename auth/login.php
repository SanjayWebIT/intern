<?php
require_once __DIR__ . '/../includes/config.php';

if (isLoggedIn()) { redirect('index.php'); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role']       = $user['role'];

            if ($user['role'] === 'admin')        redirect('admin/index.php');
            elseif ($user['role'] === 'instructor') redirect('instructor/index.php');
            else                                   redirect('student/index.php');
        } else {
            $error = 'Invalid email or password. Please try again.';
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
.auth-orb {
    position: absolute; border-radius: 50%;
    background: radial-gradient(circle, rgba(99,102,241,0.4), transparent 70%);
    filter: blur(40px); pointer-events: none;
}
.auth-right { display: flex; align-items: center; justify-content: center; padding: 3rem 2rem; background: var(--bg-color); }
.auth-card  { width: 100%; max-width: 420px; }
.demo-btn   { transition: all 0.2s; font-size: 0.78rem; font-weight: 600; }
.demo-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
.input-password-wrapper { position: relative; }
.input-password-wrapper .toggle-pw { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-muted); cursor: pointer; z-index: 5; }
.feature-item { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 1.5rem; }
.feature-icon { width: 40px; height: 40px; border-radius: 12px; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 1.1rem; }
</style>

<div class="auth-wrapper">
    <!-- Left Panel -->
    <div class="col-lg-5 d-none d-lg-flex auth-left">
        <div class="auth-orb" style="width:400px;height:400px;top:-100px;right:-100px;"></div>
        <div class="auth-orb" style="width:300px;height:300px;bottom:-80px;left:-80px;background:radial-gradient(circle,rgba(168,85,247,0.3),transparent 70%);"></div>

        <div class="position-relative z-1 text-center">
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 mb-4"
                 style="width:60px;height:60px;background:rgba(255,255,255,0.12);backdrop-filter:blur(10px);">
                <i class="bi bi-graph-up-arrow fs-3 text-white"></i>
            </div>
            <h2 class="fw-bold text-white mb-2">Skill<span style="color:#818cf8;">Grow</span></h2>
            <p class="mb-5" style="color:rgba(255,255,255,0.6);font-size:0.95rem;">Your gateway to industry-ready skills &amp; certifications</p>

            <div class="text-start">
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-check-circle-fill text-emerald" style="color:#34d399;"></i></div>
                    <div>
                        <div class="fw-semibold text-white small">Task-Based Internships</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.8rem;">Complete structured tasks &amp; earn real experience</div>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-patch-check-fill" style="color:#818cf8;"></i></div>
                    <div>
                        <div class="fw-semibold text-white small">Verifiable Certificates</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.8rem;">QR-verified certificates trusted by employers</div>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-people-fill" style="color:#f59e0b;"></i></div>
                    <div>
                        <div class="fw-semibold text-white small">Expert Mentorship</div>
                        <div style="color:rgba(255,255,255,0.5);font-size:0.8rem;">Get reviewed &amp; rated by industry professionals</div>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-4 border-top border-white border-opacity-10 d-flex align-items-center gap-3">
                <div class="d-flex" style="margin-left:0;">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                    <img src="https://i.pravatar.cc/40?img=<?= $i ?>" class="rounded-circle border border-2" style="border-color:rgba(255,255,255,0.3)!important;width:32px;height:32px;margin-left:<?= $i > 1 ? '-10px' : '0' ?>;" alt="user">
                    <?php endfor; ?>
                </div>
                <div style="color:rgba(255,255,255,0.7);font-size:0.8rem;">
                    <span class="fw-bold text-white">10,000+</span> students already learning
                </div>
            </div>
        </div>
    </div>

    <!-- Right Panel: Form -->
    <div class="col-12 col-lg-7 auth-right">
        <div class="auth-card animate-fade-in">
            <div class="mb-5">
                <div class="d-flex align-items-center gap-2 mb-1 d-lg-none">
                    <div class="rounded-2 d-flex align-items-center justify-content-center text-white" style="width:32px;height:32px;background:linear-gradient(135deg,#6366f1,#4f46e5);font-size:0.9rem;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <span class="fw-bold" style="font-size:1.1rem;">Skill<span class="text-primary">Grow</span></span>
                </div>
                <h3 class="fw-bold mb-1">Welcome back</h3>
                <p class="text-muted small">Sign in to continue your learning journey</p>
            </div>

            <?php if ($error): ?>
            <div class="alert border-0 rounded-3 mb-4 d-flex align-items-center gap-2 py-3"
                 style="background:rgba(239,68,68,0.08);border-left:3px solid #ef4444!important;">
                <i class="bi bi-exclamation-circle-fill text-danger flex-shrink-0"></i>
                <span class="small fw-medium text-danger"><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" id="loginForm" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <div class="input-group">
                        <span class="input-group-text border-end-0 bg-surface" style="border-radius:10px 0 0 10px;">
                            <i class="bi bi-envelope text-muted"></i>
                        </span>
                        <input type="email" class="form-control border-start-0 ps-0" id="email" name="email"
                               placeholder="you@example.com" required autocomplete="email"
                               style="border-radius:0 10px 10px 0;"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group input-password-wrapper">
                        <span class="input-group-text border-end-0 bg-surface" style="border-radius:10px 0 0 10px;">
                            <i class="bi bi-lock text-muted"></i>
                        </span>
                        <input type="password" class="form-control border-start-0 ps-0" id="password" name="password"
                               placeholder="Your password" required autocomplete="current-password"
                               style="border-radius:0 10px 10px 0;padding-right:44px;">
                        <button type="button" class="toggle-pw" onclick="togglePassword()" tabindex="-1" title="Show/hide password">
                            <i class="bi bi-eye" id="pwEyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary-custom w-100 py-2 fw-semibold mb-4" style="font-size:1rem;" id="loginBtn">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </button>

                <!-- Demo Access -->
                <div class="rounded-3 p-3 mb-3" style="background:var(--surface-2);border:1px solid var(--border-color);">
                    <p class="x-small fw-bold text-muted text-uppercase ls-1 text-center mb-2">🔑 Quick Demo Access</p>
                    <div class="row g-2">
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-danger demo-btn w-100 rounded-pill"
                                    onclick="fillDemo('demo_admin@skillgrow.com')">
                                <i class="bi bi-shield-lock me-1"></i>Admin
                            </button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-warning demo-btn w-100 rounded-pill"
                                    onclick="fillDemo('demo_instructor@skillgrow.com')">
                                <i class="bi bi-person-workspace me-1"></i>Mentor
                            </button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-primary demo-btn w-100 rounded-pill"
                                    onclick="fillDemo('demo_student@skillgrow.com')">
                                <i class="bi bi-mortarboard me-1"></i>Student
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <div class="text-center pt-3 border-top">
                <p class="text-muted small mb-0">Don't have an account?
                    <a href="register.php" class="text-primary fw-semibold text-decoration-none">Create one free →</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(email) {
    document.getElementById('email').value    = email;
    document.getElementById('password').value = 'password123';
    document.getElementById('email').classList.add('border-primary');
    document.getElementById('password').classList.add('border-primary');
}

function togglePassword() {
    const pw   = document.getElementById('password');
    const icon = document.getElementById('pwEyeIcon');
    if (pw.type === 'password') {
        pw.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        pw.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

// Loading state on submit
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Signing in…';
    btn.disabled  = true;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
