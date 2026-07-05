<?php
/**
 * IMPROVED COURSES.PHP - Courses listing with pagination & optimization
 * - Pagination (12 per page)
 * - Query optimization (prevent N+1)
 * - Better filtering & sorting
 * - Security: input sanitization
 */

require_once __DIR__ . '/includes/header.php';

// ── Parse & Validate Query Parameters ────────────────────────────────
$page = max(1, (int)($_GET['page'] ?? 1));
$active_cat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$difficulty = isset($_GET['diff']) ? sanitizeInput($_GET['diff']) : '';
$sort = isset($_GET['sort']) ? sanitizeInput($_GET['sort']) : 'newest';

// Validate sort option
$allowed_sorts = ['newest', 'price_asc', 'price_desc', 'duration'];
if (!in_array($sort, $allowed_sorts)) $sort = 'newest';

// ── Fetch Categories with Course Counts (Optimized) ──────────────────
$cats_stmt = $pdo->query("
    SELECT cat.*, COUNT(c.id) AS course_count
    FROM categories cat
    LEFT JOIN courses c ON c.category_id = cat.id AND c.status = 'published'
    GROUP BY cat.id
    ORDER BY cat.name ASC
");
$categories = $cats_stmt->fetchAll();

// ── Build Query with Proper Filtering ────────────────────────────────
$where = ["c.status = 'published'"];
$params = [];

if ($active_cat > 0) {
    $where[] = 'c.category_id = :cat_id';
    $params[':cat_id'] = $active_cat;
}

if (!empty($search)) {
    $where[] = "(c.title LIKE :search OR c.description LIKE :search OR c.skills LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($difficulty)) {
    $where[] = 'c.difficulty = :diff';
    $params[':diff'] = $difficulty;
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

// ── Determine Sort Order ─────────────────────────────────────────────
$order = match ($sort) {
    'price_asc' => 'c.price ASC, c.created_at DESC',
    'price_desc' => 'c.price DESC, c.created_at DESC',
    'duration' => 'c.duration_weeks ASC, c.created_at DESC',
    default => 'c.created_at DESC',
};

// ── Count Total Results ──────────────────────────────────────────────
$count_sql = "SELECT COUNT(*) FROM courses c $where_sql";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_courses = (int)$count_stmt->fetchColumn();
$total_pages = max(1, ceil($total_courses / COURSES_PER_PAGE));

// Clamp page to valid range
if ($page > $total_pages) $page = $total_pages;

// ── Fetch Paginated Courses ──────────────────────────────────────────
$offset = ($page - 1) * COURSES_PER_PAGE;

$sql = "
    SELECT c.*, 
           cat.name AS category_name, 
           cat.icon AS category_icon,
           u.name AS instructor_name,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enr_count
    FROM courses c
    JOIN categories cat ON c.category_id = cat.id
    JOIN users u ON c.instructor_id = u.id
    $where_sql
    ORDER BY $order
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge($params, [':limit' => COURSES_PER_PAGE, ':offset' => $offset]));
$courses = $stmt->fetchAll();

// ── Get Active Category Name ─────────────────────────────────────────
$active_cat_name = 'All Courses';
foreach ($categories as $cat) {
    if ($cat['id'] == $active_cat) {
        $active_cat_name = $cat['icon'] . ' ' . $cat['name'];
        break;
    }
}

// ── Helper Functions ────────────────────────────────────────────────
function diffBadge(string $d): string {
    return match ($d) {
        'Beginner' => 'success',
        'Intermediate' => 'warning',
        'Advanced' => 'danger',
        'Beginner → Advanced',
        'Intermediate → Advanced' => 'primary',
        default => 'secondary',
    };
}

function typeBadge(string $t): string {
    return match ($t) {
        'roadmap' => '<span class="badge bg-purple-custom me-1">🗺️ Roadmap</span>',
        'certification' => '<span class="badge bg-info-custom me-1">🎓 Cert Track</span>',
        'internship' => '<span class="badge bg-orange-custom me-1">💼 Internship</span>',
        default => '',
    };
}

// ── Build Pagination URLs ───────────────────────────────────────────
function getPaginationUrl($pageNum): string {
    $params = [];
    if (!empty($_GET['cat'])) $params[] = 'cat=' . (int)$_GET['cat'];
    if (!empty($_GET['search'])) $params[] = 'search=' . urlencode($_GET['search']);
    if (!empty($_GET['diff'])) $params[] = 'diff=' . urlencode($_GET['diff']);
    if ($pageNum > 1) $params[] = 'page=' . $pageNum;
    
    $base = 'courses.php';
    return $base . (empty($params) ? '' : '?' . implode('&', $params));
}
?>

<!-- ══════════ HERO ══════════ -->
<section class="courses-hero position-relative overflow-hidden py-5 text-white text-center">
    <div class="hero-bg-blur"></div>
    <div class="container position-relative z-1 py-3">
        <span class="badge bg-white bg-opacity-20 text-white fw-semibold px-3 py-2 mb-3 rounded-pill fs-sm">
            <?= $total_courses ?> Courses Available
        </span>
        <h1 class="display-5 fw-bold mb-3">Explore Every Course</h1>
        <p class="lead opacity-75 mb-4">Browse <?= count($categories) ?> categories — from Beginner to Advanced.</p>

        <!-- Search bar -->
        <form method="GET" class="d-flex justify-content-center gap-2" role="search">
            <?php if ($active_cat > 0): ?>
                <input type="hidden" name="cat" value="<?= $active_cat ?>">
            <?php endif; ?>
            <div class="input-group hero-search shadow-lg">
                <span class="input-group-text bg-white border-0">
                    <i class="bi bi-search text-primary"></i>
                </span>
                <input type="text" name="search" class="form-control border-0 py-2"
                       placeholder="Search courses, skills, topics…"
                       value="<?= htmlspecialchars($search) ?>" maxlength="100">
                <button type="submit" class="btn btn-primary px-4">Search</button>
            </div>
        </form>
    </div>
</section>

<!-- ══════════ CATEGORY PILLS ══════════ -->
<div class="cat-pill-nav sticky-top bg-body shadow-sm py-3">
    <div class="container">
        <div class="d-flex flex-nowrap overflow-auto gap-2 pb-1">
            <a href="courses.php<?= $search ? '?search='.urlencode($search) : '' ?>"
               class="cat-pill <?= $active_cat === 0 ? 'active' : '' ?>">
                🌟 All <span class="cat-count"><?= $total_courses ?></span>
            </a>
            <?php foreach ($categories as $cat): ?>
            <a href="courses.php?cat=<?= $cat['id'] ?><?= $search ? '&search='.urlencode($search) : '' ?>"
               class="cat-pill <?= $active_cat === $cat['id'] ? 'active' : '' ?>">
                <?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?>
                <span class="cat-count"><?= $cat['course_count'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ══════════ MAIN CONTENT ══════════ -->
<div class="container py-5">
    <!-- Filter Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-0 h4"><?= $active_cat_name ?></h2>
            <small class="text-muted">
                Page <?= $page ?> of <?= $total_pages ?> 
                (<?= $total_courses ?> course<?= $total_courses !== 1 ? 's' : '' ?>)
            </small>
        </div>

        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center" id="filterForm">
            <?php if ($active_cat > 0): ?>
                <input type="hidden" name="cat" value="<?= $active_cat ?>">
            <?php endif; ?>
            <?php if (!empty($search)): ?>
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
            <?php endif; ?>

            <select name="diff" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="">All Levels</option>
                <option value="Beginner" <?= $difficulty === 'Beginner' ? 'selected' : '' ?>>🟢 Beginner</option>
                <option value="Intermediate" <?= $difficulty === 'Intermediate' ? 'selected' : '' ?>>🟡 Intermediate</option>
                <option value="Advanced" <?= $difficulty === 'Advanced' ? 'selected' : '' ?>>🔴 Advanced</option>
            </select>

            <select name="sort" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>⏱ Newest</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>💰 Price: Low–High</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>💰 Price: High–Low</option>
                <option value="duration" <?= $sort === 'duration' ? 'selected' : '' ?>>📅 Duration</option>
            </select>

            <?php if ($search || $difficulty || $active_cat || $sort !== 'newest'): ?>
                <a href="courses.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-circle me-1"></i>Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- NO RESULTS -->
    <?php if (empty($courses)): ?>
        <div class="text-center py-5 my-5">
            <i class="bi bi-inbox fs-1 text-muted mb-3 d-block"></i>
            <h5 class="fw-bold">No Courses Found</h5>
            <p class="text-muted">Try adjusting your filters or search terms.</p>
            <a href="courses.php" class="btn btn-primary-custom mt-3">Browse All Courses</a>
        </div>
    <?php else: ?>
        <!-- COURSES GRID -->
        <div class="row g-4 mb-5">
            <?php foreach ($courses as $c): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm hover-shadow-md transition">
                    <div class="course-thumb" style="background:linear-gradient(135deg,#667eea0a,#764ba20a);">
                        <?= $c['category_icon'] ?? '📚' ?>
                    </div>
                    
                    <div class="card-body">
                        <div class="mb-2">
                            <span class="badge bg-<?= diffBadge($c['difficulty']) ?> text-white">
                                <?= htmlspecialchars($c['difficulty'] ?? 'All') ?>
                            </span>
                            <?= typeBadge($c['course_type']) ?>
                        </div>
                        
                        <h6 class="card-title fw-bold line-clamp-2" title="<?= htmlspecialchars($c['title']) ?>">
                            <?= htmlspecialchars($c['title']) ?>
                        </h6>
                        
                        <p class="card-text text-muted small line-clamp-2">
                            <?= htmlspecialchars(substr($c['description'] ?? '', 0, 100)) ?>
                        </p>
                        
                        <div class="d-flex gap-2 flex-wrap mb-3">
                            <small class="text-muted">
                                <i class="bi bi-person me-1"></i><?= htmlspecialchars($c['instructor_name']) ?>
                            </small>
                            <?php if ($c['duration_weeks']): ?>
                            <small class="text-muted">
                                <i class="bi bi-clock me-1"></i><?= $c['duration_weeks'] ?> weeks
                            </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center">
                        <span class="fw-bold fs-5"><?= inr($c['price']) ?></span>
                        <a href="<?= $c['price'] > 0 ? 'checkout.php?id=' . $c['id'] : 'enroll.php?id=' . $c['id'] ?>" 
                           class="btn btn-sm btn-primary-custom">
                            <?= $c['price'] > 0 ? 'Enroll' : 'Join Free' ?>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- PAGINATION -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="d-flex justify-content-center">
            <ul class="pagination">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= getPaginationUrl($page - 1) ?>">Previous</a>
                </li>
                <?php endif; ?>

                <?php
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);

                if ($start_page > 1) {
                    echo '<li class="page-item"><a class="page-link" href="' . getPaginationUrl(1) . '">1</a></li>';
                    if ($start_page > 2) {
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }
                }

                for ($i = $start_page; $i <= $end_page; $i++) {
                    $active = $i === $page ? 'active' : '';
                    echo "<li class='page-item $active'><a class='page-link' href='" . getPaginationUrl($i) . "'>$i</a></li>";
                }

                if ($end_page < $total_pages) {
                    if ($end_page < $total_pages - 1) {
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }
                    echo '<li class="page-item"><a class="page-link" href="' . getPaginationUrl($total_pages) . '">' . $total_pages . '</a></li>';
                }
                ?>

                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= getPaginationUrl($page + 1) ?>">Next</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
