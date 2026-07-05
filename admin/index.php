<?php
// admin/index.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

// ── Stats ────────────────────────────────────────────────────────
$total_users       = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_students    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$total_instructors = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='instructor'")->fetchColumn();
$total_courses     = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$published_courses = (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status='published'")->fetchColumn();
$total_enrollments = (int)$pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();

try {
    $pending_tasks    = (int)$pdo->query("SELECT COUNT(*) FROM task_submissions WHERE status = 'pending'")->fetchColumn();
    $pending_projects = (int)$pdo->query("SELECT COUNT(*) FROM project_submissions WHERE status = 'submitted'")->fetchColumn();
    $pending_certs    = (int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE status = 'pending'")->fetchColumn();
    $approved_certs   = (int)$pdo->query("SELECT COUNT(*) FROM certificates WHERE status = 'approved'")->fetchColumn();
} catch (Exception $e) {
    $pending_tasks = $pending_certs = $pending_projects = $approved_certs = 0;
}

try {
    $total_revenue  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'successful'")->fetchColumn();
    $coupon_savings = (float)$pdo->query("SELECT COALESCE(SUM(discount_amount),0) FROM payments WHERE status = 'successful'")->fetchColumn();
    $recent_sales   = $pdo->query("
        SELECT p.*, u.name AS student_name, c.title AS course_title
        FROM payments p
        JOIN users u ON p.user_id = u.id
        JOIN courses c ON p.course_id = c.id
        ORDER BY p.created_at DESC LIMIT 5
    ")->fetchAll();
} catch (Exception $e) {
    $total_revenue = $coupon_savings = 0; $recent_sales = [];
}

// Chart data
$stmt = $pdo->query("SELECT DATE(enrolled_at) as date, COUNT(*) as count FROM enrollments GROUP BY DATE(enrolled_at) ORDER BY date DESC LIMIT 7");
$dates = []; $counts = [];
while ($row = $stmt->fetch()) { $dates[] = $row['date']; $counts[] = $row['count']; }
$dates = array_reverse($dates); $counts = array_reverse($counts);
if (empty($dates)) {
    $dates  = array_map(fn($i) => date('Y-m-d', strtotime("-$i days")), range(6, 0));
    $counts = [0,0,0,0,0,0,0];
}

$total_pending = $pending_tasks + $pending_projects + $pending_certs;
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="row g-0">
    <?php include 'sidebar.php'; ?>

    <div class="col-lg-10 p-4 min-vh-100">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Admin Dashboard</h4>
                <p class="text-muted small mb-0">Platform overview — <?= date('F d, Y') ?></p>
            </div>
            <div class="d-flex gap-2">
                <a href="users.php" class="btn btn-outline-primary btn-sm rounded-pill px-3"><i class="bi bi-person-plus me-1"></i>Add User</a>
                <a href="courses.php" class="btn btn-primary-custom btn-sm rounded-pill px-3"><i class="bi bi-collection me-1"></i>Manage Courses</a>
            </div>
        </div>

        <!-- Primary Stat Cards -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6 animate-fade-in-1">
                <div class="stat-card border-start border-4 border-primary">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-secondary fw-bold x-small text-uppercase ls-1 mb-2">Total Users</p>
                            <h2 class="fw-bold mb-1 text-primary"><?= $total_users ?></h2>
                            <div class="d-flex gap-3 x-small text-muted">
                                <span><i class="bi bi-person me-1"></i><?= $total_students ?> Students</span>
                                <span><i class="bi bi-person-workspace me-1"></i><?= $total_instructors ?> Instructors</span>
                            </div>
                        </div>
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-people-fill"></i></div>
                    </div>
                    <div class="stat-badge text-primary"><i class="bi bi-people-fill"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 animate-fade-in-1">
                <div class="stat-card border-start border-4 border-success">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-secondary fw-bold x-small text-uppercase ls-1 mb-2">Revenue</p>
                            <h2 class="fw-bold mb-1 text-success">&#8377;<?= number_format($total_revenue, 0) ?></h2>
                            <p class="x-small text-muted mb-0">&#8377;<?= number_format($coupon_savings, 0) ?> in coupon savings</p>
                        </div>
                        <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-currency-rupee"></i></div>
                    </div>
                    <div class="stat-badge text-success"><i class="bi bi-currency-rupee"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 animate-fade-in-2">
                <div class="stat-card border-start border-4 border-info">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-secondary fw-bold x-small text-uppercase ls-1 mb-2">Courses</p>
                            <h2 class="fw-bold mb-1 text-info"><?= $total_courses ?></h2>
                            <p class="x-small text-muted mb-0"><?= $published_courses ?> published · <?= $total_enrollments ?> enrollments</p>
                        </div>
                        <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-collection-play-fill"></i></div>
                    </div>
                    <div class="stat-badge text-info"><i class="bi bi-collection-play-fill"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 animate-fade-in-2">
                <div class="stat-card border-start border-4 border-warning">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="text-secondary fw-bold x-small text-uppercase ls-1 mb-2">Certificates</p>
                            <h2 class="fw-bold mb-1 text-warning"><?= $approved_certs ?></h2>
                            <p class="x-small text-muted mb-0"><?= $pending_certs ?> awaiting approval</p>
                        </div>
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-patch-check-fill"></i></div>
                    </div>
                    <div class="stat-badge text-warning"><i class="bi bi-patch-check-fill"></i></div>
                </div>
            </div>
        </div>

        <!-- Action Items -->
        <?php if ($total_pending > 0): ?>
        <div class="row g-3 mb-4">
            <?php if ($pending_tasks > 0): ?>
            <div class="col-md-4">
                <a href="task_reviews.php" class="text-decoration-none">
                    <div class="action-banner" style="background:linear-gradient(135deg,#fff7ed,#fef3c7);border:1px solid rgba(245,158,11,0.2);">
                        <div class="bg-warning text-dark rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                            <i class="bi bi-list-check fs-5"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold text-dark small"><?= $pending_tasks ?> Task<?= $pending_tasks > 1 ? 's' : '' ?> Pending</div>
                            <div class="x-small text-muted">Click to review</div>
                        </div>
                        <i class="bi bi-arrow-right-circle-fill text-warning fs-5"></i>
                    </div>
                </a>
            </div>
            <?php endif; ?>
            <?php if ($pending_projects > 0): ?>
            <div class="col-md-4">
                <a href="project_reviews.php" class="text-decoration-none">
                    <div class="action-banner" style="background:linear-gradient(135deg,#eff6ff,#dbeafe);border:1px solid rgba(59,130,246,0.2);">
                        <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                            <i class="bi bi-briefcase fs-5"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold text-dark small"><?= $pending_projects ?> Project<?= $pending_projects > 1 ? 's' : '' ?> Submitted</div>
                            <div class="x-small text-muted">Awaiting evaluation</div>
                        </div>
                        <i class="bi bi-arrow-right-circle-fill text-primary fs-5"></i>
                    </div>
                </a>
            </div>
            <?php endif; ?>
            <?php if ($pending_certs > 0): ?>
            <div class="col-md-4">
                <a href="certificate_approvals.php" class="text-decoration-none">
                    <div class="action-banner" style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:1px solid rgba(16,185,129,0.2);">
                        <div class="bg-success text-white rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
                            <i class="bi bi-patch-check-fill fs-5"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold text-dark small"><?= $pending_certs ?> Certificate<?= $pending_certs > 1 ? 's' : '' ?> Awaiting</div>
                            <div class="x-small text-muted">Students waiting for certs</div>
                        </div>
                        <i class="bi bi-arrow-right-circle-fill text-success fs-5"></i>
                    </div>
                </a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Charts + Quick Actions -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card card-glass p-4 border-0 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">Enrollment Trend</h5>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill small">Last 7 Days</span>
                    </div>
                    <canvas id="enrollmentsChart" height="110"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card card-glass p-4 border-0 h-100">
                    <h5 class="fw-bold mb-4">Quick Actions</h5>
                    <div class="d-grid gap-2">
                        <a href="task_reviews.php" class="btn btn-outline-warning text-start d-flex justify-content-between align-items-center rounded-3">
                            <span><i class="bi bi-list-check me-2"></i>Review Tasks</span>
                            <?php if ($pending_tasks > 0): ?><span class="badge bg-warning text-dark rounded-pill"><?= $pending_tasks ?></span><?php endif; ?>
                        </a>
                        <a href="certificate_approvals.php" class="btn btn-outline-success text-start d-flex justify-content-between align-items-center rounded-3">
                            <span><i class="bi bi-patch-check me-2"></i>Cert Approvals</span>
                            <?php if ($pending_certs > 0): ?><span class="badge bg-success rounded-pill"><?= $pending_certs ?></span><?php endif; ?>
                        </a>
                        <a href="users.php" class="btn btn-outline-primary text-start rounded-3"><i class="bi bi-person-plus me-2"></i>Manage Users</a>
                        <a href="bulk_tasks.php" class="btn btn-outline-info text-start rounded-3"><i class="bi bi-magic me-2"></i>Bulk Task Generator</a>
                        <a href="coupons.php" class="btn btn-outline-secondary text-start rounded-3"><i class="bi bi-ticket-perforated me-2"></i>Coupon Settings</a>
                        <a href="settings.php" class="btn btn-outline-dark text-start rounded-3"><i class="bi bi-gear me-2"></i>Platform Settings</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Sales -->
        <div class="card card-glass border-0 overflow-hidden">
            <div class="d-flex justify-content-between align-items-center p-4 border-bottom">
                <h5 class="fw-bold mb-0">Recent Transactions</h5>
                <span class="badge bg-success bg-opacity-10 text-success rounded-pill small">Last 5 payments</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Course</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th class="text-end pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_sales)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-receipt fs-2 d-block mb-2 opacity-25"></i>No sales recorded yet.
                            </td></tr>
                        <?php endif; ?>
                        <?php foreach ($recent_sales as $sale): ?>
                        <tr>
                            <td class="ps-4 fw-semibold small"><?= htmlspecialchars($sale['student_name']) ?></td>
                            <td class="small text-muted"><?= htmlspecialchars($sale['course_title']) ?></td>
                            <td class="fw-bold text-success">&#8377;<?= number_format($sale['amount'], 2) ?></td>
                            <td class="small text-muted"><?= date('M j, Y', strtotime($sale['created_at'])) ?></td>
                            <td class="text-end pe-4">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill x-small">Successful</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.05)';
    const textColor = isDark ? '#94a3b8' : '#64748b';

    const ctx = document.getElementById('enrollmentsChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($dates) ?>,
            datasets: [{
                label: 'New Enrollments',
                data: <?= json_encode($counts) ?>,
                borderColor: '#6366f1',
                backgroundColor: (ctx) => {
                    const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 200);
                    g.addColorStop(0, 'rgba(99,102,241,0.2)');
                    g.addColorStop(1, 'rgba(99,102,241,0)');
                    return g;
                },
                borderWidth: 2.5,
                fill: true,
                tension: 0.45,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#6366f1',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleColor: '#94a3b8',
                    bodyColor: '#f1f5f9',
                    padding: 12,
                    cornerRadius: 10,
                }
            },
            scales: {
                x: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 11 } } },
                y: { beginAtZero: true, ticks: { stepSize: 1, color: textColor, font: { size: 11 } }, grid: { color: gridColor } }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
