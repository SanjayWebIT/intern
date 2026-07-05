<?php
require_once __DIR__ . '/includes/config.php';

// Auto-redirect logged-in users to their dashboards BEFORE any HTML output
if (isLoggedIn()) {
    if (hasRole('admin')) {
        redirect('admin/index.php');
    } elseif (hasRole('instructor')) {
        redirect('instructor/index.php');
    } else {
        redirect('student/index.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-wrapper">
    <div class="container">
        <div class="row align-items-center min-vh-75 py-5">
            <div class="col-lg-6 mb-5 mb-lg-0">
                <span class="badge px-3 py-2 rounded-pill fw-semibold mb-3" style="background:rgba(99,102,241,0.1);color:#6366f1;border:1px solid rgba(99,102,241,0.2);">
                    🚀 The #1 Platform for Internship-Ready Skills
                </span>
                <h1 class="display-4 fw-bold mb-4" style="line-height: 1.2;">
                    Master in-demand <span class="text-primary">skills</span> & get <span class="text-secondary">certified</span> today.
                </h1>
                <p class="lead text-secondary mb-5 pe-lg-5">
                    Join thousands of learners worldwide. Access premium courses, expert instructors, and earn verifiable certificates to boost your career.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?= SITE_URL ?>/student/index.php" class="btn btn-primary-custom btn-lg">
                            Go to My Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= SITE_URL ?>/auth/register.php" class="btn btn-primary-custom btn-lg">
                            Start Learning Free
                        </a>
                    <?php endif; ?>
                    <a href="<?= SITE_URL ?>/courses.php" class="btn btn-outline-secondary btn-lg bg-surface text-primary border-0 shadow-sm" style="font-weight: 500;">
                        Explore Courses <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                </div>
                
                <div class="d-flex align-items-center mt-5 gap-4">
                    <div class="d-flex -space-x-4">
                        <img src="https://i.pravatar.cc/100?img=1" class="rounded-circle border border-2 border-white" width="40" height="40" alt="User">
                        <img src="https://i.pravatar.cc/100?img=2" class="rounded-circle border border-2 border-white" width="40" height="40" style="margin-left: -15px;" alt="User">
                        <img src="https://i.pravatar.cc/100?img=3" class="rounded-circle border border-2 border-white" width="40" height="40" style="margin-left: -15px;" alt="User">
                        <div class="rounded-circle border border-2 border-white bg-light text-dark d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; margin-left: -15px; font-size: 0.8rem;">
                            10k+
                        </div>
                    </div>
                    <div>
                        <div class="text-warning mb-1">
                            <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                        </div>
                        <span class="text-secondary small fw-medium">Trusted by 10,000+ students</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 position-relative">
                <!-- Abstract UI mockup elements for premium styling -->
                <div class="card card-glass border-0 shadow-lg p-3 position-relative z-1 overflow-hidden" style="border-radius: 2rem;">
                    <img src="https://images.unsplash.com/photo-1516321318423-f06f85e504b3?ixlib=rb-1.2.1&auto=format&fit=crop&w=1200&q=80" 
                         alt="Premium Learning" class="img-fluid rounded-4 w-100 shadow-sm" style="height: 440px; object-fit: cover; filter: brightness(0.95);">
                    <div class="position-absolute top-0 start-0 w-100 h-100 bg-gradient-to-t from-black opacity-25"></div>
                </div>
                <!-- Floating Elements -->
                <div class="card card-glass position-absolute top-0 start-0 translate-middle py-3 px-4 z-2" style="transform: translate(-20%, -20%) !important; animation: float 6s ease-in-out infinite;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-success bg-opacity-10 text-success rounded-circle p-2">
                            <i class="bi bi-check-circle-fill fs-4"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold">Verified Info</h6>
                            <small class="text-secondary">Official Scopes</small>
                        </div>
                    </div>
                </div>
                <div class="card card-glass position-absolute bottom-0 end-0 translate-middle py-3 px-4 z-2" style="transform: translate(20%, 20%) !important; animation: float 5s ease-in-out infinite 1s;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-2">
                            <i class="bi bi-play-circle-fill fs-4"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold">100+ Courses</h6>
                            <small class="text-secondary">HD Quality</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5 bg-surface">
    <div class="container py-5">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Everything you need to succeed</h2>
            <p class="text-secondary">A unified platform for skills, certifications & career growth.</p>
        </div>
        <div class="row g-4">
            <!-- Feature 1 -->
            <div class="col-md-4">
                <div class="card card-glass h-100 border-0 p-4 text-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <i class="bi bi-book fs-1"></i>
                    </div>
                    <h5 class="fw-bold">Premium Courses</h5>
                    <p class="text-secondary mt-2">Learn from industry experts with high-quality, practical video lessons.</p>
                </div>
            </div>
            <!-- Feature 2 -->
            <div class="col-md-4">
                <div class="card card-glass h-100 border-0 p-4 text-center">
                    <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <i class="bi bi-patch-check fs-1"></i>
                    </div>
                    <h5 class="fw-bold">Verifiable Certificates</h5>
                    <p class="text-secondary mt-2">Earn recognized certificates automatically upon course completion.</p>
                </div>
            </div>
            <!-- Feature 3 -->
            <div class="col-md-4">
                <div class="card card-glass h-100 border-0 p-4 text-center">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <i class="bi bi-briefcase fs-1"></i>
                    </div>
                    <h5 class="fw-bold">Internship Ready</h5>
                    <p class="text-secondary mt-2">Build real-world projects that enhance your resume and portfolio.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Process Section (Creative) -->
<section class="py-5 overflow-hidden">
    <div class="container py-5">
        <div class="text-center mb-5">
            <span class="text-primary fw-bold text-uppercase ls-1 small">The Journey</span>
            <h2 class="fw-bold fs-1 mt-2">How SkillGrow Internship Works</h2>
            <p class="text-secondary mx-auto" style="max-width: 600px;">The 4-step process to apply, submit work, receive feedback, and earn your certificate.</p>
        </div>
        
        <div class="row g-4 position-relative">
            <!-- Connecting Line (Desktop) -->
            <div class="position-absolute top-50 start-0 w-100 d-none d-lg-block z-0" style="height: 2px; background: repeating-linear-gradient(to right, transparent, transparent 10px, var(--primary-color) 10px, var(--primary-color) 20px); opacity: 0.1; transform: translateY(-50%);"></div>

            <div class="col-lg-3 col-md-6 z-1 position-relative">
                <div class="card card-glass border-0 h-100 p-4 text-center">
                    <div class="step-badge bg-primary text-white rounded-circle position-absolute top-0 start-50 translate-middle shadow-lg fw-bold" style="width: 50px; height: 50px; line-height: 50px;">01</div>
                    <div class="bg-primary bg-opacity-10 text-primary rounded-4 mx-auto mb-4 mt-2 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                        <i class="bi bi-briefcase fs-2"></i>
                    </div>
                    <h5 class="fw-bold">Apply and Get Hired</h5>
                    <p class="small text-secondary mt-2 text-start">
                        • Browse the available internships on the platform.<br>
                        • Submit your application.<br>
                        • Receive an instant offer letter without any waiting periods or interviews.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 z-1 position-relative">
                <div class="card card-glass border-0 h-100 p-4 text-center">
                    <div class="step-badge bg-info text-white rounded-circle position-absolute top-0 start-50 translate-middle shadow-lg fw-bold" style="width: 50px; height: 50px; line-height: 50px;">02</div>
                    <div class="bg-info bg-opacity-10 text-info rounded-4 mx-auto mb-4 mt-2 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                        <i class="bi bi-send-fill fs-2"></i>
                    </div>
                    <h5 class="fw-bold">Submit Your Tasks</h5>
                    <p class="small text-secondary mt-2 text-start">
                        • Receive weekly tasks that simulate real-world job duties in your chosen field.<br>
                        • Work on the assignments at your own pace from home.<br>
                        • Submit your work on time to progress in the program.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 z-1 position-relative">
                <div class="card card-glass border-0 h-100 p-4 text-center">
                    <div class="step-badge bg-warning text-white rounded-circle position-absolute top-0 start-50 translate-middle shadow-lg fw-bold" style="width: 50px; height: 50px; line-height: 50px;">03</div>
                    <div class="bg-warning bg-opacity-10 text-warning rounded-4 mx-auto mb-4 mt-2 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                        <i class="bi bi-person-lines-fill fs-2"></i>
                    </div>
                    <h5 class="fw-bold">Get Evaluated</h5>
                    <p class="small text-secondary mt-2 text-start">
                        • Our team reviews the tasks you submitted.<br>
                        • Receive personalized feedback and helpful suggestions to improve your skills.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 z-1 position-relative">
                <div class="card card-glass border-0 h-100 p-4 text-center border-bottom border-primary border-4">
                    <div class="step-badge bg-success text-white rounded-circle position-absolute top-0 start-50 translate-middle shadow-lg fw-bold" style="width: 50px; height: 50px; line-height: 50px;">04</div>
                    <div class="bg-success bg-opacity-10 text-success rounded-4 mx-auto mb-4 mt-2 d-flex align-items-center justify-content-center" style="width: 70px; height: 70px;">
                        <i class="bi bi-award fs-2"></i>
                    </div>
                    <h5 class="fw-bold">Earn Your Certificate</h5>
                    <p class="small text-secondary mt-2 text-start">
                        • Once you successfully complete all tasks, you receive a certificate of completion.<br>
                        • This certificate is backed by the <strong>National Skill Development Corporation (NSDC)</strong> and can be added to your resume.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container py-5">
        <div class="text-center mb-4">
            <h3 class="fw-bold">Key Details About the Program</h3>
            <p class="text-secondary mx-auto" style="max-width: 650px;">Everything you need to know about the internship experience.</p>
        </div>
        <div class="row g-4 justify-content-center">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <h6 class="fw-bold">Mode</h6>
                    <p class="small text-secondary mb-0">100% online/virtual. You can intern from anywhere without needing to relocate.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <h6 class="fw-bold">Duration</h6>
                    <p class="small text-secondary mb-0">Usually lasts between 4 to 6 weeks depending on the program.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <h6 class="fw-bold">Domains</h6>
                    <p class="small text-secondary mb-0">Available in many fields like Digital Marketing, Data Science, Human Resources, Finance, and Web Development.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                    <h6 class="fw-bold">Cost</h6>
                    <p class="small text-secondary mb-0">The job simulation internships are free.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Showcase Section (Featured Courses) -->
<section class="py-5">
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-end mb-5">
            <div>
                <span class="text-primary fw-bold text-uppercase ls-1 small">Top Picked Content</span>
                <h2 class="fw-bold fs-1 mt-2 mb-0">Featured Courses</h2>
            </div>
            <a href="courses.php" class="btn btn-link text-decoration-none fw-bold text-primary p-0">
                View All Courses <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <?php
        // Fetch Featured Courses
        $stmt = $pdo->query("
            SELECT c.*, u.name as instructor_name, cat.name as category_name, cat.icon as category_icon,
                   (SELECT AVG(rating) FROM reviews WHERE course_id = c.id) as avg_rating,
                   (SELECT COUNT(*) FROM reviews WHERE course_id = c.id) as review_count
            FROM courses c
            JOIN users u ON c.instructor_id = u.id
            LEFT JOIN categories cat ON c.category_id = cat.id
            WHERE c.status = 'published'
            ORDER BY c.is_featured DESC, c.created_at DESC
            LIMIT 4
        ");
        $featured_courses = $stmt->fetchAll();
        ?>

        <div class="row g-4">
            <?php foreach ($featured_courses as $c): ?>
            <div class="col-lg-3 col-md-6">
                <div class="card card-glass border-0 shadow-sm rounded-4 h-100 overflow-hidden course-showcase-card">
                    <div class="position-relative">
                        <?php if ($c['thumbnail']): ?>
                            <img src="<?= htmlspecialchars($c['thumbnail']) ?>" class="card-img-top" alt="..." style="height:180px; object-fit:cover;">
                        <?php else: ?>
                            <div class="bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="height:180px; font-size:3.5rem;">
                                <?= $c['category_icon'] ?? '📚' ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($c['is_featured']): ?>
                        <div class="position-absolute top-0 start-0 m-3">
                            <span class="badge bg-warning text-dark rounded-pill"><i class="bi bi-star-fill me-1"></i>Featured</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-2">
                            <span class="text-primary x-small fw-bold text-uppercase"><?= htmlspecialchars($c['category_name'] ?? 'General') ?></span>
                        </div>
                        <h6 class="fw-bold mb-3 text-truncate-2" style="height: 2.8rem;"><?= htmlspecialchars($c['title']) ?></h6>
                        
                        <div class="d-flex align-items-center mb-3">
                            <div class="text-warning small me-2">
                                <i class="bi bi-star-fill"></i>
                                <span class="text-dark fw-bold"><?= round($c['avg_rating'] ?? 4.5, 1) ?></span>
                            </div>
                            <span class="text-muted x-small">(<?= $c['review_count'] ?> reviews)</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <div class="fw-bold fs-5 text-dark">
                                <?= $c['price'] == 0 ? '<span class="text-success">Free</span>' : '&#8377;' . number_format($c['price'], 0) ?>
                            </div>
                            <a href="course.php?id=<?= $c['id'] ?>" class="btn btn-dark btn-sm rounded-pill px-3">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Trusted Brands / Partners Section -->
<section class="py-4 border-top border-bottom bg-light">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-center justify-content-lg-between align-items-center gap-5 opacity-50">
            <h5 class="fw-bold mb-0 text-dark">Our Graduates Work At:</h5>
            <div class="fs-4 fw-bold">Google</div>
            <div class="fs-4 fw-bold">Microsoft</div>
            <div class="fs-4 fw-bold">Amazon</div>
            <div class="fs-4 fw-bold">Netflix</div>
            <div class="fs-4 fw-bold">Meta</div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5 bg-primary text-white text-center">
    <div class="container py-5">
        <h2 class="fw-bold mb-4">Ready to accelerate your career?</h2>
        <p class="lead opacity-75 mb-4 max-w-2xl mx-auto">Join our community today and get access to top-notch courses, certifications, and career opportunities.</p>
        <?php if (isLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/student/index.php" class="btn btn-light btn-lg px-5 shadow-sm text-primary fw-bold">
                My Dashboard
            </a>
        <?php else: ?>
            <a href="<?= SITE_URL ?>/auth/register.php" class="btn btn-light btn-lg px-5 shadow-sm text-primary fw-bold">
                Join Now
            </a>
        <?php endif; ?>
    </div>
</section>

<style>
@keyframes float {
    0% { transform: translate(0px, 0px); }
    50% { transform: translate(0px, -15px); }
    100% { transform: translate(0px, 0px); }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
