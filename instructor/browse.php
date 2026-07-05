<?php
// instructor/browse.php — Browse all platform courses as an instructor
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

// Fetch all courses
$stmt = $pdo->prepare("
    SELECT c.*, cat.name AS category_name, cat.icon AS category_icon, u.name as instructor_name
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.id
    JOIN users u ON c.instructor_id = u.id
    ORDER BY c.created_at DESC
");
$stmt->execute();
$courses = $stmt->fetchAll();
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0">Platform Course Discovery</h3>
                <p class="text-muted small">Search and manage any course across the entire ecosystem</p>
            </div>
            <div class="d-flex gap-3">
                <div class="input-group" style="width: 300px;">
                    <span class="input-group-text bg-white border-0 shadow-sm rounded-start-pill ps-3"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="courseSearch" class="form-control border-0 shadow-sm rounded-end-pill pe-3" placeholder="Search courses...">
                </div>
                <a href="add_course.php" class="btn btn-primary-custom rounded-pill px-4">Create New</a>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($courses as $c): ?>
            <div class="col-xl-4 col-md-6">
                <div class="card card-glass border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                    <div class="position-relative">
                        <?php if($c['thumbnail']): ?>
                            <img src="../<?= htmlspecialchars($c['thumbnail']) ?>" class="card-img-top" style="height:140px; object-fit:cover;">
                        <?php else: ?>
                            <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center" style="height:140px; font-size:2.5rem;">
                                <?= $c['category_icon'] ?? '📚' ?>
                            </div>
                        <?php endif; ?>
                        <div class="position-absolute bottom-0 start-0 m-3">
                            <span class="badge bg-dark rounded-pill px-3">By <?= htmlspecialchars($c['instructor_name']) ?></span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="text-muted x-small text-uppercase fw-bold mb-1"><?= htmlspecialchars($c['category_name'] ?? 'General') ?></div>
                        <h6 class="fw-bold mb-3"><?= htmlspecialchars($c['title']) ?></h6>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-primary">&#8377;<?= number_format($c['price'], 0) ?></span>
                            <div class="d-flex gap-2">
                                <a href="../course.php?id=<?= $c['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Preview</a>
                                <a href="manage_course.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-dark rounded-pill px-3">Manage</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
document.getElementById('courseSearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let cards = document.querySelectorAll('.col-xl-4');
    
    cards.forEach(card => {
        let title = card.querySelector('h6').innerText.toLowerCase();
        let cat = card.querySelector('.x-small').innerText.toLowerCase();
        let instructor = card.querySelector('.badge').innerText.toLowerCase();
        
        if (title.includes(filter) || cat.includes(filter) || instructor.includes(filter)) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
