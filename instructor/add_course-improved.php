<?php
/**
 * IMPROVED ADD_COURSE.PHP - Enhanced course creation
 * - Comprehensive input validation
 * - Price range validation
 * - File upload security
 * - Better error messages
 * - CSRF protection
 */

require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('instructor')) {
    redirect('auth/login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please try again.';
    } else {
        $title = sanitizeInput($_POST['title'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $category_id = (int)($_POST['category_id'] ?? 0);
        $difficulty = sanitizeInput($_POST['difficulty'] ?? '');
        $duration_weeks = (int)($_POST['duration_weeks'] ?? 0);
        
        // ── Validation ───────────────────────────────────────────────
        $errors = [];

        if (empty($title) || strlen($title) < 3) {
            $errors[] = 'Course title must be at least 3 characters.';
        }

        if (empty($description) || strlen($description) < 10) {
            $errors[] = 'Course description must be at least 10 characters.';
        }

        if (!validatePrice($price)) {
            if ($price < 0) {
                $errors[] = 'Price cannot be negative.';
            } elseif ($price > 0 && $price < MIN_COURSE_PRICE) {
                $errors[] = "Paid courses must cost at least ₹" . MIN_COURSE_PRICE . '.';
            } elseif ($price > MAX_COURSE_PRICE) {
                $errors[] = "Price cannot exceed ₹" . MAX_COURSE_PRICE . '.';
            }
        }

        if ($category_id <= 0) {
            $errors[] = 'Please select a valid category.';
        } else {
            // Verify category exists
            $cat_check = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
            $cat_check->execute([$category_id]);
            if (!$cat_check->fetch()) {
                $errors[] = 'Selected category does not exist.';
            }
        }

        if (empty($difficulty) || !in_array($difficulty, ['Beginner', 'Intermediate', 'Advanced'])) {
            $errors[] = 'Please select a valid difficulty level.';
        }

        if ($duration_weeks < 0 || $duration_weeks > 52) {
            $errors[] = 'Duration must be between 0 and 52 weeks.';
        }

        // ── Thumbnail Upload ────────────────────────────────────────
        $thumbnail_path = '';
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['thumbnail']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Thumbnail upload failed. Please try again.';
            } else {
                $file_info = pathinfo($_FILES['thumbnail']['name']);
                $extension = strtolower($file_info['extension'] ?? '');
                $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if (!in_array($extension, $allowed_ext)) {
                    $errors[] = 'Only JPG, PNG, and WebP thumbnails are allowed.';
                } elseif ($_FILES['thumbnail']['size'] > $max_size) {
                    $errors[] = 'Thumbnail must be smaller than 5MB.';
                } else {
                    // Validate MIME type
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $_FILES['thumbnail']['tmp_name']);
                    finfo_close($finfo);
                    
                    $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
                    if (!in_array($mime, $allowed_mime)) {
                        $errors[] = 'Invalid image file.';
                    } else {
                        // Save thumbnail
                        $upload_dir = __DIR__ . '/../uploads/thumbnails/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }

                        $new_name = 'thumb_' . uniqid() . '_' . time() . '.' . $extension;
                        $destination = $upload_dir . $new_name;

                        if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $destination)) {
                            $thumbnail_path = 'uploads/thumbnails/' . $new_name;
                        } else {
                            $errors[] = 'Failed to save thumbnail.';
                        }
                    }
                }
            }
        }

        // ── Create Course if No Errors ───────────────────────────────
        if (empty($errors)) {
            try {
                $teaching_mode = 'video';
                $course_type = 'course';
                
                $sql = "INSERT INTO courses 
                       (instructor_id, category_id, title, description, price, thumbnail, 
                        teaching_mode, course_type, difficulty, duration_weeks, status)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $_SESSION['user_id'],
                    $category_id,
                    $title,
                    $description,
                    $price,
                    $thumbnail_path,
                    $teaching_mode,
                    $course_type,
                    $difficulty,
                    $duration_weeks
                ]);

                $course_id = $pdo->lastInsertId();

                logEvent('info', 'Course created', [
                    'course_id' => $course_id,
                    'instructor_id' => $_SESSION['user_id'],
                    'title' => $title
                ]);

                redirect('instructor/manage_course.php?id=' . $course_id . '&msg=created');

            } catch (Exception $e) {
                $error = 'Failed to create course. Please try again.';
                logEvent('error', 'Course creation failed', ['error' => $e->getMessage()]);
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

// ── Fetch Categories ────────────────────────────────────────────────
$categories = $pdo->query("SELECT id, name, icon FROM categories ORDER BY name ASC")
    ->fetchAll();
?>

<div class="row g-0">
    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="col-lg-10 p-4 min-vh-100">
        <div class="mb-4">
            <h3 class="fw-bold mb-2">
                <i class="bi bi-plus-circle-fill text-primary me-2"></i>Create New Course
            </h3>
            <p class="text-muted">Start creating your course. You can edit details anytime.</p>
        </div>

        <div class="card card-glass border-0 p-4" style="max-width:600px;">
            <?php if ($error): ?>
                <div class="alert alert-danger shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= getCSRFToken() ?>">

                <!-- Title -->
                <div class="mb-4">
                    <label class="form-label fw-bold" for="title">
                        Course Title <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           id="title"
                           name="title" 
                           class="form-control form-control-lg" 
                           required 
                           placeholder="e.g., Advanced Web Development"
                           maxlength="255"
                           minlength="3"
                           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
                    <small class="text-muted d-block mt-1">
                        Be clear and descriptive (3-255 characters)
                    </small>
                </div>

                <!-- Description -->
                <div class="mb-4">
                    <label class="form-label fw-bold" for="description">
                        Description <span class="text-danger">*</span>
                    </label>
                    <textarea id="description"
                              name="description" 
                              class="form-control" 
                              rows="5" 
                              required
                              placeholder="What will students learn? What topics will you cover?"
                              minlength="10"
                              maxlength="5000"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    <small class="text-muted d-block mt-1">
                        Describe course content, learning outcomes, and prerequisites
                    </small>
                </div>

                <!-- Price -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold" for="price">
                            Price (₹) <span class="text-danger">*</span>
                        </label>
                        <input type="number" 
                               id="price"
                               name="price" 
                               class="form-control" 
                               step="0.01"
                               min="0"
                               max="<?= MAX_COURSE_PRICE ?>"
                               value="<?= (float)($_POST['price'] ?? 0) ?>">
                        <small class="text-muted d-block mt-1">
                            Minimum: ₹<?= MIN_COURSE_PRICE ?> | Maximum: ₹<?= MAX_COURSE_PRICE ?> | Free: 0
                        </small>
                    </div>

                    <!-- Duration -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold" for="duration">
                            Duration (Weeks)
                        </label>
                        <input type="number" 
                               id="duration"
                               name="duration_weeks" 
                               class="form-control" 
                               min="0"
                               max="52"
                               value="<?= (int)($_POST['duration_weeks'] ?? '') ?>">
                        <small class="text-muted d-block mt-1">0-52 weeks</small>
                    </div>
                </div>

                <!-- Category -->
                <div class="mb-4">
                    <label class="form-label fw-bold" for="category">
                        Category <span class="text-danger">*</span>
                    </label>
                    <select id="category"
                            name="category_id" 
                            class="form-select form-select-lg" 
                            required>
                        <option value="">Select a Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" 
                                    <?= ((int)($_POST['category_id'] ?? 0) === $cat['id']) ? 'selected' : '' ?>>
                                <?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Difficulty -->
                <div class="mb-4">
                    <label class="form-label fw-bold" for="difficulty">
                        Difficulty Level <span class="text-danger">*</span>
                    </label>
                    <select id="difficulty"
                            name="difficulty" 
                            class="form-select form-select-lg" 
                            required>
                        <option value="">Select Level</option>
                        <option value="Beginner" <?= ($_POST['difficulty'] ?? '') === 'Beginner' ? 'selected' : '' ?>>
                            🟢 Beginner
                        </option>
                        <option value="Intermediate" <?= ($_POST['difficulty'] ?? '') === 'Intermediate' ? 'selected' : '' ?>>
                            🟡 Intermediate
                        </option>
                        <option value="Advanced" <?= ($_POST['difficulty'] ?? '') === 'Advanced' ? 'selected' : '' ?>>
                            🔴 Advanced
                        </option>
                    </select>
                </div>

                <!-- Thumbnail -->
                <div class="mb-4">
                    <label class="form-label fw-bold" for="thumbnail">Thumbnail Image</label>
                    <div class="input-group">
                        <input type="file" 
                               id="thumbnail"
                               name="thumbnail" 
                               class="form-control" 
                               accept="image/jpeg,image/png,image/webp">
                        <small class="text-muted d-block mt-1">
                            JPG, PNG, or WebP • Max 5MB
                        </small>
                    </div>
                </div>

                <!-- Submit -->
                <div class="d-grid gap-2 mt-5">
                    <button type="submit" class="btn btn-primary-custom btn-lg fw-bold">
                        <i class="bi bi-check-circle me-2"></i>Create Course
                    </button>
                    <a href="courses.php" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
