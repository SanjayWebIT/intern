<?php
// course.php
require_once __DIR__ . '/includes/header.php';

$course_id = $_GET['id'] ?? null;
if (!$course_id) {
    redirect('courses.php');
}

// Fetch course details WITH category join
$stmt = $pdo->prepare("
    SELECT c.*, u.name as instructor_name,
           cat.name AS category_name, cat.icon AS category_icon, cat.id AS cat_id
    FROM courses c
    JOIN users u ON c.instructor_id = u.id
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE c.id = ?
");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    redirect('courses.php');
}

// Fetch modules
$stmt = $pdo->prepare("SELECT * FROM modules WHERE course_id = ? ORDER BY order_index ASC, id ASC");
$stmt->execute([$course_id]);
$modules = $stmt->fetchAll();

// Check enrollment status if logged in
$is_enrolled = false;
if (isLoggedIn() && hasRole('student')) {
    $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    if ($stmt->fetch()) {
        $is_enrolled = true;
    }
}
?>

<div class="bg-surface border-bottom py-5">
    <div class="container py-4">
        <div class="row align-items-center">
            <div class="col-lg-8 mb-4 mb-lg-0 pe-lg-5">
                <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="courses.php" class="text-decoration-none">Courses</a></li>
                            <?php if (!empty($course['category_name'])): ?>
                            <li class="breadcrumb-item">
                                <a href="courses.php?cat=<?= $course['cat_id'] ?>" class="text-decoration-none">
                                    <?= $course['category_icon'] ?> <?= htmlspecialchars($course['category_name']) ?>
                                </a>
                            </li>
                            <?php endif; ?>
                            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($course['title']) ?></li>
                        </ol>
                    </nav>
                <h1 class="display-5 fw-bold mb-3"><?= htmlspecialchars($course['title']) ?></h1>
                <p class="lead text-secondary mb-4"><?= nl2br(htmlspecialchars($course['description'])) ?></p>
                <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                    <?php if(!empty($course['difficulty'])): ?>
                    <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold px-3 py-2">
                        <?= htmlspecialchars($course['difficulty']) ?>
                    </span>
                    <?php endif; ?>
                    <?php if(!empty($course['duration_weeks'])): ?>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold px-3 py-2">
                        <i class="bi bi-clock me-1"></i><?= $course['duration_weeks'] ?> Weeks
                    </span>
                    <?php endif; ?>
                    <?php if(!empty($course['course_type']) && $course['course_type'] !== 'course'): ?>
                    <span class="badge bg-warning text-dark fw-semibold px-3 py-2">
                        <?= ucfirst($course['course_type']) ?>
                    </span>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-4 text-secondary small">
                    <div><i class="bi bi-person-circle text-primary me-1"></i> <?= htmlspecialchars($course['instructor_name']) ?></div>
                    <div>
                        <i class="bi bi-play-circle text-primary me-1"></i> 
                        <?php if($course['teaching_mode'] === 'task'): ?>
                            Internship Track
                        <?php else: ?>
                            <?= count($modules) ?> Lessons
                        <?php endif; ?>
                    </div>
                    <div><i class="bi bi-star-fill text-warning me-1"></i> 4.8 Rating</div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card card-glass p-0 border-0 shadow-lg sticky-top" style="top: 100px;">
                    <?php if ($course['thumbnail']): ?>
                        <img src="<?= htmlspecialchars($course['thumbnail']) ?>" class="card-img-top" alt="Course Thumbnail" style="height: 200px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-secondary bg-opacity-10 w-100 d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="bi bi-image text-secondary fs-1"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body p-4 text-center">
                        <h2 class="fw-bold mb-1">
                            <?= $course['price'] == 0 ? '<span class="text-success">Free</span>' : '&#8377;' . number_format($course['price'], 0) ?>
                        </h2>
                        <?php if ($course['price'] > 0): ?>
                        <small class="text-muted d-block mb-3">One-time payment &bull; Lifetime Access</small>
                        <?php endif; ?>
                        
                        <?php if ($is_enrolled): ?>
                            <a href="student/player.php?course_id=<?= $course['id'] ?>" class="btn btn-primary-custom w-100 btn-lg mb-3">Go to Course</a>
                        <?php elseif (!isLoggedIn()): ?>
                            <a href="auth/login.php" class="btn btn-primary-custom w-100 btn-lg mb-3">Login to Enroll</a>
                        <?php elseif (hasRole('instructor') || hasRole('admin')): ?>
                            <div class="alert alert-info py-2 small">Previewing as <?= htmlspecialchars($_SESSION['role']) ?></div>
                        <?php else: ?>
                            <!-- Checkout or direct enroll -->
                            <?php if ($course['price'] == 0): ?>
                                <a href="enroll.php?id=<?= $course['id'] ?>" class="btn btn-primary-custom w-100 btn-lg mb-3">Enroll Now for Free</a>
                            <?php else: ?>
                                <a href="checkout.php?id=<?= $course['id'] ?>" class="btn btn-primary-custom w-100 btn-lg mb-3">Buy Now</a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <ul class="list-unstyled text-start small text-secondary mt-4">
                            <li class="mb-2"><i class="bi bi-clock me-2"></i>Full lifetime access</li>
                            <li class="mb-2"><i class="bi bi-phone me-2"></i>Access on mobile and desktop</li>
                            <?php if ($course['show_certificate']): ?>
                                <li class="mb-2"><i class="bi bi-patch-check me-2"></i>Certificate of completion</li>
                            <?php endif; ?>
                            <?php if ($course['teaching_mode'] === 'task'): ?>
                                <li class="mb-2 text-primary fw-bold"><i class="bi bi-briefcase me-2"></i>Internship Model Tasks</li>
                            <?php endif; ?>
                            <?php if (!empty($course['skills'])): ?>
                            <li class="mt-3 pt-2 border-top">
                                <strong class="d-block mb-2">Skills Covered:</strong>
                                <?php foreach (array_slice(explode(',', $course['skills']), 0, 6) as $sk): ?>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary me-1 mb-1"><?= htmlspecialchars(trim($sk)) ?></span>
                                <?php endforeach; ?>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($course['teaching_mode'] === 'task'): ?>
<div class="container py-4">
    <div class="card card-glass border-0 shadow-sm rounded-4 p-4 mb-5">
        <h4 class="fw-bold mb-4">How this Internship Works</h4>
        <div class="row g-3">
            <div class="col-md-3">
                <div class="p-3 rounded-4 h-100 bg-primary bg-opacity-10">
                    <h6 class="fw-bold">Step 1: Apply and Get Hired</h6>
                    <p class="small text-secondary mb-0">Browse internships, submit your application, and receive an instant offer letter.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 h-100 bg-info bg-opacity-10">
                    <h6 class="fw-bold">Step 2: Submit Your Tasks</h6>
                    <p class="small text-secondary mb-0">Receive weekly tasks, work from home, and submit your assignments on time.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 h-100 bg-warning bg-opacity-10">
                    <h6 class="fw-bold">Step 3: Get Evaluated</h6>
                    <p class="small text-secondary mb-0">Our team reviews your work and provides personalized feedback to improve your skills.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-4 h-100 bg-success bg-opacity-10">
                    <h6 class="fw-bold">Step 4: Earn Your Certificate</h6>
                    <p class="small text-secondary mb-0">Complete all tasks and earn a certificate backed by the <strong>National Skill Development Corporation (NSDC)</strong>.</p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
// Fetch average rating
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_r, COUNT(*) as cnt_r FROM reviews WHERE course_id = ?");
$stmt->execute([$course_id]);
$rating_data = $stmt->fetch();
$avg_rating = round($rating_data['avg_r'] ?? 0, 1);
$review_count = $rating_data['cnt_r'] ?? 0;

// Fetch last few reviews
$stmt = $pdo->prepare("
    SELECT r.*, u.name as student_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.course_id = ? 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$stmt->execute([$course_id]);
$recent_reviews = $stmt->fetchAll();

// Check if current user already reviewed
$my_review = null;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT * FROM reviews WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    $my_review = $stmt->fetch();
}
?>

<div class="container py-5">
    <div class="row g-5">
        <!-- Main Content -->
        <div class="col-lg-8">
            
            <!-- Course Content Accordion -->
            <h4 class="fw-bold mb-4">Course Content</h4>
            <div class="card card-glass border-0 mb-5">
                <div class="list-group list-group-flush rounded shadow-sm">
                    <?php if (empty($modules)): ?>
                        <div class="list-group-item p-4 text-center text-secondary bg-transparent">
                            No modules have been added to this course yet.
                        </div>
                    <?php else: ?>
                        <?php foreach ($modules as $index => $module): ?>
                            <div class="list-group-item p-4 d-flex align-items-center bg-transparent border-bottom">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                    <i class="bi bi-play-fill fs-5"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="fw-medium mb-0"><?= htmlspecialchars($module['title']) ?></h6>
                                </div>
                                <div class="text-secondary small">
                                    <i class="bi bi-lock-fill"></i>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Reviews Section -->
            <div id="reviews-section">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold mb-0">Student Feedback</h4>
                    <?php if ($review_count > 0): ?>
                    <div class="d-flex align-items-baseline gap-2">
                        <span class="fs-4 fw-bold text-dark"><?= $avg_rating ?></span>
                        <div class="text-warning small">
                            <?php for($i=1; $i<=5; $i++) echo ($i <= $avg_rating) ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; ?>
                        </div>
                        <span class="text-muted small">(<?= $review_count ?> reviews)</span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Leave a Review Form (Only for enrolled students) -->
                <?php if ($is_enrolled): ?>
                <div class="card bg-light border-0 rounded-4 p-4 mb-5 shadow-sm">
                    <h6 class="fw-bold mb-3"><?= $my_review ? 'Update your review' : 'How was your experience?' ?></h6>
                    <form id="reviewForm">
                        <input type="hidden" name="course_id" value="<?= $course_id ?>">
                        <div class="star-rating mb-3">
                            <?php for($i=5; $i>=1; $i--): ?>
                                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= ($my_review && $my_review['rating'] == $i) ? 'checked' : '' ?> />
                                <label for="star<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                            <?php endfor; ?>
                        </div>
                        <textarea name="comment" class="form-control mb-3" rows="3" placeholder="Write your thoughts about the course..."><?= htmlspecialchars($my_review['comment'] ?? '') ?></textarea>
                        <button type="submit" class="btn btn-primary-custom px-4 rounded-pill shadow-sm">
                            Submit Feedback
                        </button>
                    </form>
                </div>
                <?php endif; ?>

                <!-- List of Reviews -->
                <div class="reviews-list">
                    <?php if (empty($recent_reviews)): ?>
                        <div class="text-center py-4 bg-light rounded-4 border border-dashed">
                            <p class="text-muted mb-0">No reviews yet. Be the first to share your experience!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_reviews as $rev): ?>
                            <div class="review-item mb-4 pb-4 border-bottom">
                                <div class="d-flex gap-3">
                                    <div class="rounded-circle bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center fw-bold text-secondary" style="width: 45px; height: 45px;">
                                        <?= strtoupper(substr($rev['student_name'], 0, 1)) ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="fw-bold mb-0"><?= htmlspecialchars($rev['student_name']) ?></h6>
                                            <small class="text-muted"><?= date('M d, Y', strtotime($rev['created_at'])) ?></small>
                                        </div>
                                        <div class="text-warning small mb-2">
                                            <?php for($i=1; $i<=5; $i++) echo ($i <= $rev['rating']) ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; ?>
                                        </div>
                                        <p class="mb-0 text-secondary"><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
/* Star Rating Input */
.star-rating {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 5px;
}
.star-rating input { display: none; }
.star-rating label {
    cursor: pointer;
    font-size: 1.5rem;
    color: #e2e8f0;
    transition: color 0.2s;
}
.star-rating label:hover,
.star-rating label:hover ~ label,
.star-rating input:checked ~ label {
    color: #f59e0b;
}

#reviewForm textarea {
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    font-size: 0.95rem;
}
#reviewForm textarea:focus {
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    border-color: #4f46e5;
}
</style>

<script>
document.getElementById('reviewForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch('api/submit_review.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(err => alert('An error occurred. Please try again.'));
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
