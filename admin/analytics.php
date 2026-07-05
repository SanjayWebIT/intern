<?php
/**
 * ADVANCED: Admin Analytics Dashboard
 * Platform-wide statistics, payments, users, and compliance monitoring
 * Place in admin/analytics.php
 */

require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('admin')) {
    redirect('auth/login.php');
}

$period = (int)($_GET['period'] ?? 30);
if (!in_array($period, [7, 30, 60, 90])) $period = 30;

$date_from = date('Y-m-d', strtotime("-$period days"));
$date_to = date('Y-m-d');

// ── Platform Metrics ────────────────────────────────────────────

// 1. Overall Revenue
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total_revenue,
           COUNT(*) as total_payments,
           COUNT(DISTINCT user_id) as paid_students,
           COUNT(DISTINCT course_id) as courses_sold
    FROM payments
    WHERE status = 'successful'
    AND DATE(created_at) BETWEEN ? AND ?
");
$stmt->execute([$date_from, $date_to]);
$platform_revenue = $stmt->fetch();

// 2. User Statistics
$stmt = $pdo->prepare("
    SELECT role, COUNT(*) as count
    FROM users
    GROUP BY role
");
$stmt->fetchAll();
$user_stats = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role='student') as students,
        (SELECT COUNT(*) FROM users WHERE role='instructor') as instructors,
        (SELECT COUNT(*) FROM users WHERE role='admin') as admins,
        (SELECT COUNT(*) FROM users WHERE DATE(created_at) BETWEEN '$date_from' AND '$date_to') as new_users
")->fetch();

// 3. Top Instructors by Revenue
$stmt = $pdo->prepare("
    SELECT u.id, u.name, COUNT(DISTINCT c.id) as course_count,
           COALESCE(SUM(p.amount), 0) as total_revenue,
           COUNT(DISTINCT p.user_id) as total_students
    FROM users u
    LEFT JOIN courses c ON u.id = c.instructor_id
    LEFT JOIN payments p ON c.id = p.course_id AND p.status = 'successful'
    WHERE u.role = 'instructor'
    AND DATE(p.created_at) BETWEEN ? AND ?
    GROUP BY u.id
    ORDER BY total_revenue DESC
    LIMIT 10
");
$stmt->execute([$date_from, $date_to]);
$top_instructors = $stmt->fetchAll();

// 4. Course Performance
$stmt = $pdo->prepare("
    SELECT c.id, c.title, u.name as instructor,
           COUNT(DISTINCT e.id) as total_enrollments,
           COUNT(DISTINCT p.id) as paid_enrollments,
           COALESCE(SUM(p.amount), 0) as revenue,
           COALESCE(AVG(e.progress_percent), 0) as avg_progress
    FROM courses c
    JOIN users u ON c.instructor_id = u.id
    LEFT JOIN enrollments e ON c.id = e.course_id
    LEFT JOIN payments p ON c.id = p.course_id AND p.status = 'successful'
    WHERE DATE(c.created_at) BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY total_enrollments DESC
    LIMIT 10
");
$stmt->execute([$date_from, $date_to]);
$top_courses = $stmt->fetchAll();

// 5. Payment Status Distribution
$payment_status = $pdo->query("
    SELECT status, COUNT(*) as count, SUM(amount) as amount
    FROM payments
    GROUP BY status
")->fetchAll();

// 6. Category Performance
$stmt = $pdo->prepare("
    SELECT cat.name, COUNT(DISTINCT c.id) as courses,
           COUNT(DISTINCT e.id) as enrollments,
           COALESCE(SUM(p.amount), 0) as revenue
    FROM categories cat
    LEFT JOIN courses c ON cat.id = c.category_id
    LEFT JOIN enrollments e ON c.id = e.course_id
    LEFT JOIN payments p ON c.id = p.course_id AND p.status = 'successful'
    WHERE DATE(c.created_at) BETWEEN ? AND ?
    GROUP BY cat.id
    ORDER BY revenue DESC
");
$stmt->execute([$date_from, $date_to]);
$category_stats = $stmt->fetchAll();

// 7. Recent Transactions
$stmt = $pdo->prepare("
    SELECT p.id, p.payment_id, u.name, c.title, p.amount, p.status,
           p.created_at
    FROM payments p
    JOIN users u ON p.user_id = u.id
    JOIN courses c ON p.course_id = c.id
    WHERE DATE(p.created_at) BETWEEN ? AND ?
    ORDER BY p.created_at DESC
    LIMIT 20
");
$stmt->execute([$date_from, $date_to]);
$recent_transactions = $stmt->fetchAll();

// 8. Refund Statistics
$refunds = $pdo->query("
    SELECT COUNT(*) as total_refunds,
           COALESCE(SUM(amount), 0) as total_refunded
    FROM refunds
    WHERE status = 'completed'
    AND DATE(created_at) BETWEEN '$date_from' AND '$date_to'
")->fetch();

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
                    <i class="bi bi-bar-chart-line text-primary me-2"></i>Platform Analytics
                </h3>
                <small class="text-muted">Last <?= $period ?> days overview</small>
            </div>

            <!-- Period Filter -->
            <div class="btn-group" role="group">
                <a href="?period=7" class="btn btn-sm btn-outline-primary <?= $period === 7 ? 'active' : '' ?>">7 days</a>
                <a href="?period=30" class="btn btn-sm btn-outline-primary <?= $period === 30 ? 'active' : '' ?>">30 days</a>
                <a href="?period=60" class="btn btn-sm btn-outline-primary <?= $period === 60 ? 'active' : '' ?>">60 days</a>
                <a href="?period=90" class="btn btn-sm btn-outline-primary <?= $period === 90 ? 'active' : '' ?>">90 days</a>
            </div>
        </div>

        <!-- Key Metrics -->
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm bg-gradient-primary text-white">
                    <div class="card-body">
                        <small class="opacity-75 text-uppercase fw-bold">Total Revenue</small>
                        <h4 class="fw-bold mt-2"><?= inr($platform_revenue['total_revenue']) ?></h4>
                        <small><?= (int)$platform_revenue['total_payments'] ?> payments</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm bg-gradient-success text-white">
                    <div class="card-body">
                        <small class="opacity-75 text-uppercase fw-bold">Active Users</small>
                        <h4 class="fw-bold mt-2"><?= (int)$user_stats['students'] + (int)$user_stats['instructors'] ?></h4>
                        <small><?= (int)$user_stats['new_users'] ?> new this period</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm bg-gradient-info text-white">
                    <div class="card-body">
                        <small class="opacity-75 text-uppercase fw-bold">Avg Transaction</small>
                        <h4 class="fw-bold mt-2">
                            <?= inr($platform_revenue['total_payments'] > 0 ? $platform_revenue['total_revenue'] / $platform_revenue['total_payments'] : 0) ?>
                        </h4>
                        <small>Per payment</small>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm bg-gradient-warning text-white">
                    <div class="card-body">
                        <small class="opacity-75 text-uppercase fw-bold">Refunds</small>
                        <h4 class="fw-bold mt-2"><?= inr($refunds['total_refunded']) ?></h4>
                        <small><?= (int)$refunds['total_refunds'] ?> refunds</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Distribution -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h5 class="fw-bold text-primary"><?= (int)$user_stats['students'] ?></h5>
                        <small class="text-muted">Students</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h5 class="fw-bold text-success"><?= (int)$user_stats['instructors'] ?></h5>
                        <small class="text-muted">Instructors</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h5 class="fw-bold text-info"><?= (int)$user_stats['admins'] ?></h5>
                        <small class="text-muted">Admins</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h5 class="fw-bold text-warning"><?= (int)$platform_revenue['courses_sold'] ?></h5>
                        <small class="text-muted">Courses Sold</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Instructors -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom p-4">
                <h6 class="fw-bold mb-0">Top Instructors by Revenue</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Instructor</th>
                            <th>Courses</th>
                            <th>Students</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_instructors as $instructor): ?>
                        <tr>
                            <td class="ps-4 fw-bold"><?= htmlspecialchars($instructor['name']) ?></td>
                            <td><?= (int)$instructor['course_count'] ?></td>
                            <td><?= (int)$instructor['total_students'] ?></td>
                            <td class="text-success fw-bold"><?= inr($instructor['total_revenue']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Courses -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom p-4">
                <h6 class="fw-bold mb-0">Top Performing Courses</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Course</th>
                            <th>Instructor</th>
                            <th>Enrollments</th>
                            <th>Paid</th>
                            <th>Revenue</th>
                            <th>Avg Progress</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_courses as $course): ?>
                        <tr>
                            <td class="ps-4 fw-bold"><?= htmlspecialchars($course['title']) ?></td>
                            <td><?= htmlspecialchars($course['instructor']) ?></td>
                            <td><?= (int)$course['total_enrollments'] ?></td>
                            <td><?= (int)$course['paid_enrollments'] ?></td>
                            <td class="text-success fw-bold"><?= inr($course['revenue']) ?></td>
                            <td><?= (int)$course['avg_progress'] ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Category Performance -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom p-4">
                <h6 class="fw-bold mb-0">Revenue by Category</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Category</th>
                            <th>Courses</th>
                            <th>Enrollments</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($category_stats as $cat): ?>
                        <tr>
                            <td class="ps-4 fw-bold"><?= htmlspecialchars($cat['name']) ?></td>
                            <td><?= (int)$cat['courses'] ?></td>
                            <td><?= (int)$cat['enrollments'] ?></td>
                            <td class="text-success fw-bold"><?= inr($cat['revenue']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom p-4">
                <h6 class="fw-bold mb-0">Recent Transactions</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Payment ID</th>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $txn): ?>
                        <tr>
                            <td class="ps-4 font-monospace small"><?= htmlspecialchars($txn['payment_id']) ?></td>
                            <td><?= htmlspecialchars($txn['name']) ?></td>
                            <td><?= htmlspecialchars($txn['title']) ?></td>
                            <td class="fw-bold"><?= inr($txn['amount']) ?></td>
                            <td>
                                <span class="badge bg-<?= $txn['status'] === 'successful' ? 'success' : 'warning' ?>">
                                    <?= ucfirst($txn['status']) ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y H:i', strtotime($txn['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
