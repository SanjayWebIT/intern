</main>

<footer class="bg-surface border-top py-5 mt-auto">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-4 col-md-6">
                <h5 class="fw-bold mb-3">
                    <span class="text-primary">Skill</span>Grow
                </h5>
                <p class="text-secondary small">Empowering learners globally with premium internship programs, industry-ready tasks, and recognized certifications.</p>
                <div class="d-flex gap-3 mt-3">
                    <a href="#" class="text-muted fs-5 hover-primary"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="text-muted fs-5 hover-primary"><i class="bi bi-linkedin"></i></a>
                    <a href="#" class="text-muted fs-5 hover-primary"><i class="bi bi-youtube"></i></a>
                    <a href="#" class="text-muted fs-5 hover-primary"><i class="bi bi-twitter-x"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="fw-bold mb-3">Explore</h6>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><a href="<?= SITE_URL ?>/courses.php" class="text-secondary text-decoration-none small">All Courses</a></li>
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none small">Certifications</a></li>
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none small">Internships</a></li>
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none small">Pricing</a></li>
                </ul>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <h6 class="fw-bold mb-3">Company</h6>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none small">About Us</a></li>
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none small">Contact</a></li>
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none small">Blog</a></li>
                    <li class="mb-2"><a href="#" class="text-secondary text-decoration-none small">Careers</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-6">
                <h6 class="fw-bold mb-3">Stay Updated</h6>
                <p class="text-secondary small">Get notified about new courses, offers, and internship openings.</p>
                <form class="d-flex gap-2" onsubmit="return false;">
                    <input type="email" class="form-control form-control-sm" placeholder="Enter your email" style="border-radius:10px;">
                    <button class="btn btn-primary-custom btn-sm px-3 flex-shrink-0" type="submit">Subscribe</button>
                </form>
            </div>
        </div>
        <div class="border-top mt-4 pt-4 d-flex flex-wrap justify-content-between align-items-center text-secondary" style="font-size:0.8rem;">
            <span>&copy; <?= date('Y') ?> SkillGrow Academy. All rights reserved.</span>
            <div class="d-flex gap-3 mt-2 mt-md-0">
                <a href="#" class="text-secondary text-decoration-none">Privacy Policy</a>
                <a href="#" class="text-secondary text-decoration-none">Terms of Service</a>
                <a href="http://skillgrow.in" class="text-secondary text-decoration-none" target="_blank">skillgrow.in</a>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ── Page Progress Bar ────────────────────────────────────────────────────
(function() {
    const bar = document.getElementById('page-progress');
    if (!bar) return;
    let w = 0;
    bar.style.width = '30%';
    const t = setInterval(() => {
        w = Math.min(w + Math.random() * 15, 85);
        bar.style.width = w + '%';
    }, 200);
    window.addEventListener('load', () => {
        clearInterval(t);
        bar.style.width = '100%';
        setTimeout(() => { bar.style.opacity = '0'; }, 400);
    });
})();

// ── Theme Toggle ─────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const themeBtn  = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const htmlEl    = document.documentElement;

    const savedTheme = localStorage.getItem('theme') || 'light';
    htmlEl.setAttribute('data-theme', savedTheme);
    applyThemeIcon(savedTheme);

    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            const cur = htmlEl.getAttribute('data-theme');
            const next = cur === 'light' ? 'dark' : 'light';
            htmlEl.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            applyThemeIcon(next);
        });
    }

    function applyThemeIcon(theme) {
        if (!themeIcon) return;
        if (theme === 'dark') {
            themeIcon.className = 'bi bi-sun-fill';
            themeIcon.style.color = '#facc15';
        } else {
            themeIcon.className = 'bi bi-moon-fill';
            themeIcon.style.color = '';
        }
    }
});

// ── Toast Notification System ────────────────────────────────────────────
function showToast(message, type = 'info', duration = 3500) {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
    const toast = document.createElement('div');
    toast.className = `sg-toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon"><i class="bi ${icons[type] || icons.info}"></i></div>
        <span>${message}</span>
        <button class="toast-close" onclick="this.closest('.sg-toast').remove()"><i class="bi bi-x"></i></button>
    `;
    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('out');
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

// ── Mobile Sidebar Toggle ────────────────────────────────────────────────
function toggleSidebar() {
    const sidebar  = document.querySelector('.sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    if (!sidebar) return;
    sidebar.classList.toggle('show');
    if (overlay) overlay.classList.toggle('show');
}
function closeSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar) sidebar.classList.remove('show');
    if (overlay) overlay.classList.remove('show');
}
// Show mobile menu button on small screens
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('mobileMenuBtn');
    if (btn) btn.style.removeProperty('display');
});

// ── Clear System Cache ───────────────────────────────────────────────────
function clearSystemCache(btn) {
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-arrow-repeat spin me-2"></i>Clearing…';
    btn.disabled = true;

    fetch('<?= SITE_URL ?>/api/clear_cache.php')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('Cache cleared successfully!', 'success');
            } else {
                showToast('Cache clear failed: ' + data.message, 'error');
            }
        })
        .catch(() => showToast('An error occurred while clearing cache.', 'error'))
        .finally(() => {
            btn.innerHTML = orig;
            btn.disabled = false;
        });
}

// ── Flash existing PHP alert messages as toasts ──────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert[data-toast]').forEach(el => {
        const type = el.dataset.toast || 'info';
        showToast(el.innerText.trim(), type);
        el.remove();
    });
});
</script>

</body>
</html>
