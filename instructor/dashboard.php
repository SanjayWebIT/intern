<?php
/**
 * ADVANCED: Instructor Revenue Dashboard
 * Real-time analytics for course sales, revenue, and student engagement
 * Place in instructor/dashboard.php
 */

require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

$instructor_id = $_SESSION['user_id'];

// ── Period Filter (30, 60, 90 days) ─────────────────────────────
$period = (int)($_GET['period'] ?? 30);
if (!in_array($period, [7, 30, 60, 90])) $period = 30;

$date_from = date('Y-m-d', strtotime("-$period days"));
$date_to = date('Y-m-d');

// ── Key Metrics ──────────────────────────────────────────────────

// 1. Total Revenue
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total_revenue,
           COUNT(DISTINCT user_id) as total_students,
           COUNT(*) as total_transactions
    FROM payments p
    JOIN courses c ON p.course_id = c.id
    WHERE c.instructor_id = ? 
    AND p.status = 'successful'
    AND DATE(p.created_at) BETWEEN ? AND ?
");
$stmt->execute([$instructor_id, $date_from, $date_to]);
$revenue = $stmt->fetch();

// 2. Revenue by Course
$stmt = $pdo->prepare("
    SELECT c.id, c.title, c.price,
           COUNT(p.id) as sales_count,
           SUM(p.amount) as total_earned,
           COUNT(DISTINCT p.user_id) as unique_students,
           COALESCE(AVG(p.amount), 0) as avg_order_value
    FROM courses c
    LEFT JOIN payments p ON p.course_id = c.id 
                       AND p.status = 'successful'
                       AND DATE(p.created_at) BETWEEN ? AND ?
    WHERE c.instructor_id = ?
    GROUP BY c.id
    ORDER BY total_earned DESC
");
$stmt->execute([$date_from, $date_to, $instructor_id]);
$course_revenue = $stmt->fetchAll();

// 3. Daily Revenue Trend
$stmt = $pdo->prepare("
    SELECT DATE(p.created_at) as day,
           COUNT(*) as transactions,
           SUM(p.amount) as daily_revenue,
           COUNT(DISTINCT p.user_id) as new_students
    FROM payments p
    JOIN courses c ON p.course_id = c.id
    WHERE c.instructor_id = ? 
    AND p.status = 'successful'
    AND DATE(p.created_at) BETWEEN ? AND ?
    GROUP BY DATE(p.created_at)
    ORDER BY day DESC
");
$stmt->execute([$instructor_id, $date_from, $date_to]);
$daily_revenue = $stmt->fetchAll();

// 4. Top Performing Courses
$stmt = $pdo->prepare("
    SELECT c.id, c.title, COUNT(e.id) as enrollments,
           COALESCE(AVG(e.progress_percent), 0) as avg_progress
    FROM courses c
    LEFT JOIN enrollments e ON e.course_id = c.id
    WHERE c.instructor_id = ?
    GROUP BY c.id
    ORDER BY enrollments DESC
    LIMIT 5
");
$stmt->execute([$instructor_id]);
$top_courses = $stmt->fetchAll();

// 5. Student Activity
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email,
           COUNT(e.id) as courses_enrolled,
           COALESCE(AVG(e.progress_percent), 0) as avg_progress,
           MAX(e.created_at) as last_enrolled
    FROM users u
    JOIN enrollments e ON u.id = e.user_id
    JOIN courses c ON e.course_id = c.id
    WHERE c.instructor_id = ?
    AND DATE(e.created_at) BETWEEN ? AND ?
    GROUP BY u.id
    ORDER BY courses_enrolled DESC
    LIMIT 10
");
$stmt->execute([$instructor_id, $date_from, $date_to]);
$recent_students = $stmt->fetchAll();

// 6. Coupon Performance
$stmt = $pdo->prepare("
    SELECT c.code, c.type, c.discount_value,
           COUNT(cu.id) as used_count,
           SUM(p.discount_amount) as total_discount,
           COALESCE(SUM(p.amount), 0) as revenue_after_discount
    FROM coupons c
    LEFT JOIN coupon_uses cu ON c.id = cu.coupon_id
    LEFT JOIN payments p ON cu.coupon_id = p.coupon_id
    WHERE DATE(c.created_at) BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY used_count DESC
    LIMIT 10
");
$stmt->execute([$date_from, $date_to]);
$coupon_stats = $stmt->fetchAll();

?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">
                    <i class="bi bi-graph-up-arrow text-primary me-2"></i>Revenue Dashboard
                </h3>
                <small class="text-muted">Last <?= $period ?> days analysis</small>
            </div>

            <!-- Period Filter -->
            <div class="btn-group" role="group">
                <a href="?period=7" class="btn btn-sm btn-outline-primary <?= $period === 7 ? 'active' : '' ?>">7 days</a>
                <a href="?period=30" class="btn btn-sm btn-outline-primary <?= $period === 30 ? 'active' : '' ?>">30 days</a>
                <a href="?period=60" class="btn btn-sm btn-outline-primary <?= $period === 60 ? 'active' : '' ?>">60 days</a>
                <a href="?period=90" class="btn btn-sm btn-outline-primary <?= $period === 90 ? 'active' : '' ?>">90 days</a>
            </div>
        </div>

        <!-- Key Metrics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted text-uppercase fw-bold">Total Revenue</small>
                        <h4 class="fw-bold text-primary mt-2"><?= inr($revenue['total_revenue']) ?></h4>
                        <small class="text-muted"><?= (int)$revenue['total_transactions'] ?> transactions</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted text-uppercase fw-bold">Total Students</small>
                        <h4 class="fw-bold text-success mt-2"><?= (int)$revenue['total_students'] ?></h4>
                        <small class="text-muted">New enrollments</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted text-uppercase fw-bold">Avg Order Value</small>
                        <h4 class="fw-bold text-info mt-2">
                            <?= inr($revenue['total_transactions'] > 0 ? $revenue['total_revenue'] / $revenue['total_transactions'] : 0) ?>
                        </h4>
                        <small class="text-muted">Per transaction</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <small class="text-muted text-uppercase fw-bold">Courses Active</small>
                        <h4 class="fw-bold text-warning mt-2"><?= count($course_revenue) ?></h4>
                        <small class="text-muted">Published courses</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue by Course -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center p-4">
                <h6 class="fw-bold mb-0">Revenue by Course</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Course</th>
                            <th>Sales</th>
                            <th>Students</th>
                            <th>Revenue</th>
                            <th>Avg Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($course_revenue as $course): ?>
                        <tr>
                            <td class="ps-4">
                                <strong><?= htmlspecialchars($course['title']) ?></strong>
                                <br><small class="text-muted"><?= inr($course['price']) ?></small>
                            </td>
                            <td><?= (int)$course['sales_count'] ?></td>
                            <td><?= (int)$course['unique_students'] ?></td>
                            <td class="fw-bold text-success"><?= inr($course['total_earned']) ?></td>
                            <td><?= inr($course['avg_order_value']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Daily Revenue Trend -->
        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom p-4">
                        <h6 class="fw-bold mb-0">Daily Revenue Trend</h6>
                    </div>
                    <div class="card-body">
                        <div id="revenueChart" style="height:300px;">
                            <!-- Chart would be rendered here with Chart.js -->
                            <p class="text-muted text-center py-5">Chart rendering requires Chart.js library</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom p-4">
                        <h6 class="fw-bold mb-0">Recent Transactions</h6>
                    </div>
                    <div class="card-body p-0">
                        <?php if (count($daily_revenue) > 0): ?>
                            <?php foreach (array_slice($daily_revenue, 0, 5) as $day): ?>
                            <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                                <div>
                                    <small class="text-muted"><?= date('M d, Y', strtotime($day['day'])) ?></small>
                                    <div class="fw-bold"><?= (int)$day['transactions'] ?> sales</div>
                                </div>
                                <span class="text-success fw-bold"><?= inr($day['daily_revenue']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted p-3 text-center">No transactions yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Courses & Students -->
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom p-4">
                        <h6 class="fw-bold mb-0">Top Performing Courses</h6>
                    </div>
                    <div class="card-body p-0">
                        <?php foreach ($top_courses as $index => $course): ?>
                        <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                            <div>
                                <small class="text-muted">#{$index + 1}</small>
                                <div class="fw-bold"><?= htmlspecialchars($course['title']) ?></div>
                                <small class="text-muted"><?= (int)$course['avg_progress'] ?>% avg progress</small>
                            </div>
                            <span class="badge bg-success"><?= (int)$course['enrollments'] ?> students</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom p-4">
                        <h6 class="fw-bold mb-0">Recent Student Enrollments</h6>
                    </div>
                    <div class="card-body p-0">
                        <?php foreach (array_slice($recent_students, 0, 5) as $student): ?>
                        <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                            <div>
                                <div class="fw-bold"><?= htmlspecialchars($student['name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($student['email']) ?></small>
                            </div>
                            <span class="badge bg-primary"><?= (int)$student['courses_enrolled'] ?> courses</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
