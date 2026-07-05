<?php
// instructor/courses.php — Full list of instructor's courses
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

$instructor_id = $_SESSION['user_id'];

// My Courses with category
$stmt = $pdo->prepare("
    SELECT c.*, cat.name AS category_name, cat.icon AS category_icon,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE c.instructor_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$instructor_id]);
$courses = $stmt->fetchAll();
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0">My Courses</h3>
                <p class="text-muted small">Manage and track all your educational content</p>
            </div>
            <a href="add_course.php" class="btn btn-primary-custom rounded-pill px-4"><i class="bi bi-plus-circle me-2"></i>New Course</a>
        </div>

        <?php if (empty($courses)): ?>
            <div class="card card-glass p-5 text-center rounded-4 border-0">
                <div class="mb-3 opacity-25"><i class="bi bi-journal-x" style="font-size: 5rem;"></i></div>
                <h5>Start Sharing Your Knowledge</h5>
                <p class="text-secondary mb-4">You haven't created any courses yet. Turn your expertise into an online course today.</p>
                <a href="add_course.php" class="btn btn-primary-custom d-inline-block rounded-pill px-4">Create Your First Course</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($courses as $c): ?>
                <div class="col-xl-4 col-md-6">
                    <div class="card card-glass border-0 shadow-sm rounded-4 h-100 course-card-hover overflow-hidden">
                        <div class="position-relative">
                            <?php if($c['thumbnail']): ?>
                                <img src="../<?= htmlspecialchars($c['thumbnail']) ?>" class="card-img-top" alt="..." style="height:160px; object-fit:cover;">
                            <?php else: ?>
                                <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center" style="height:160px; font-size:3rem;">
                                    <?= $c['category_icon'] ?? '📚' ?>
                                </div>
                            <?php endif; ?>
                            <span class="badge bg-<?= $c['status'] === 'published' ? 'success' : 'warning' ?> position-absolute top-0 end-0 m-3 shadow-sm rounded-pill px-3">
                                <?= ucfirst($c['status']) ?>
                            </span>
                        </div>
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between text-muted small mb-2">
                                <span><?= htmlspecialchars($c['category_name'] ?? 'General') ?></span>
                                <span><i class="bi bi-people-fill me-1"></i><?= $c['student_count'] ?></span>
                            </div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <h5 class="fw-bold mb-0 text-truncate-2" style="height: 3rem;"><?= htmlspecialchars($c['title']) ?></h5>
                                <?php if($c['teaching_mode'] === 'task'): ?>
                                    <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Internship</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-white" style="font-size: 0.65rem;">Video</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mt-auto">
                                <div class="fw-bold fs-5 text-primary">
                                    <?= $c['price'] == 0 ? '<span class="text-success">Free</span>' : '&#8377;' . number_format($c['price'], 0) ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="manage_course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width:36px; height:36px;" title="Manage">
                                        <i class="bi bi-gear-fill"></i>
                                    </a>
                                    <a href="../course.php?id=<?= $c['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width:36px; height:36px;" title="Preview">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.course-card-hover { transition: all 0.3s; }
.course-card-hover:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important; }
.text-truncate-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
