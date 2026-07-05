<?php
/**
 * includes/course_card.php
 * Reusable course card — used in both grouped and grid layouts.
 * Expects: $course array with keys:
 *   id, title, description, price, thumbnail, difficulty,
 *   duration_weeks, skills, course_type, instructor_name,
 *   category_name, category_icon
 */
$diff_color  = diffBadge($course['difficulty']);
$type_badge  = typeBadge($course['course_type']);
$free        = ($course['price'] == 0);
$thumb_emoji = $course['category_icon'] ?? '📚';

// Determine wrapper: scroll row uses a div, grid view inlines directly
$is_scroll = isset($is_scroll_row) && $is_scroll_row;
$wrap_start = $is_scroll ? '<div class="course-card-wrap">' : '';
$wrap_end   = $is_scroll ? '</div>'                         : '';

echo $wrap_start;
?>
<a href="course.php?id=<?= $course['id'] ?>" class="lms-card" aria-label="<?= htmlspecialchars($course['title']) ?>">

    <!-- Thumbnail -->
    <?php if (!empty($course['thumbnail'])): ?>
        <img src="<?= htmlspecialchars($course['thumbnail']) ?>"
             class="lms-card__thumb" alt="<?= htmlspecialchars($course['title']) ?>">
    <?php else: ?>
        <div class="lms-card__thumb-placeholder"><?= $thumb_emoji ?></div>
    <?php endif; ?>

    <!-- Body -->
    <div class="lms-card__body">

        <!-- Type badge (roadmap / cert / internship) -->
        <?php if ($type_badge): ?>
            <div class="mb-1"><?= $type_badge ?></div>
        <?php endif; ?>

        <!-- Difficulty & Features -->
        <div class="d-flex flex-wrap gap-1 mb-2">
            <span class="badge bg-<?= $diff_color ?>-subtle text-<?= $diff_color ?>-emphasis fw-semibold" style="font-size:.7rem;">
                <?= htmlspecialchars($course['difficulty']) ?>
            </span>
            <?php if ($course['show_certificate']): ?>
                <span class="badge bg-success-subtle text-success-emphasis fw-semibold" style="font-size:.7rem;">
                    <i class="bi bi-patch-check-fill me-1"></i>Certificate
                </span>
            <?php endif; ?>
        </div>

        <!-- Title -->
        <h5 class="lms-card__title"><?= htmlspecialchars($course['title']) ?></h5>

        <!-- Instructor & Duration -->
        <div class="lms-card__meta d-flex flex-wrap gap-2 mb-2">
            <span><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($course['instructor_name']) ?></span>
            <span><i class="bi bi-clock me-1"></i><?= $course['duration_weeks'] ?> Weeks</span>
        </div>

        <!-- Skills preview (first 3) -->
        <?php if (!empty($course['skills'])):
            $skill_list = array_slice(explode(',', $course['skills']), 0, 3);
        ?>
        <div class="d-flex flex-wrap gap-1 mb-2">
            <?php foreach ($skill_list as $s): ?>
                <span class="badge bg-secondary bg-opacity-10 text-secondary fw-normal" style="font-size:.68rem;">
                    <?= htmlspecialchars(trim($s)) ?>
                </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Footer: price + enroll -->
        <div class="lms-card__footer">
            <span class="lms-card__price <?= $free ? 'free' : '' ?>">
                <?= $free ? '<span class="text-success fw-bold">Free</span>' : '&#8377;' . number_format($course['price'], 0) ?>
            </span>
            <span class="btn btn-sm btn-primary rounded-pill px-3" style="font-size:.78rem;">
                Enroll <i class="bi bi-arrow-right ms-1"></i>
            </span>
        </div>
    </div>

</a>
<?php echo $wrap_end; ?>
