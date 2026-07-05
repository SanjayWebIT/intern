<?php
// student/notifications.php
require_once __DIR__ . '/../includes/header.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];

// Mark all as read
if (isset($_GET['read_all'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);
    header("Location: notifications.php");
    exit;
}

// Mark single as read
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?")->execute([(int)$_GET['read'], $user_id]);
}

// Fetch notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$unread_count = count(array_filter($notifications, fn($n) => !$n['is_read']));

// Mark all as read on page visit (auto)
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$user_id]);
?>

<div class="row g-0">
    <?php include 'sidebar.php'; ?>

    <div class="col-lg-10 p-4 min-vh-100">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">
                    <i class="bi bi-bell-fill me-2 text-primary"></i>Notifications
                    <?php if ($unread_count > 0): ?>
                        <span class="badge bg-danger rounded-pill ms-1" style="font-size:0.75rem;"><?= $unread_count ?> new</span>
                    <?php endif; ?>
                </h4>
                <p class="text-muted small mb-0">Your activity updates and platform alerts</p>
            </div>
            <?php if ($unread_count > 0): ?>
            <a href="?read_all=1" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                <i class="bi bi-check-all me-1"></i>Mark All Read
            </a>
            <?php endif; ?>
        </div>

        <?php if (empty($notifications)): ?>
        <!-- Empty state -->
        <div class="card card-glass border-0 shadow-sm rounded-4 p-5 text-center">
            <div class="bg-primary bg-opacity-10 rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:80px;height:80px;">
                <i class="bi bi-bell-slash fs-1 text-primary opacity-50"></i>
            </div>
            <h5 class="fw-bold mb-2">All caught up!</h5>
            <p class="text-muted small mb-4">You have no notifications yet. Complete tasks or submit work to receive updates.</p>
            <a href="index.php" class="btn btn-primary-custom rounded-pill px-4 mx-auto d-inline-block">Go to Dashboard</a>
        </div>

        <?php else: ?>
        <div class="card card-glass border-0 shadow-sm rounded-4 overflow-hidden">
            <?php
            $typeConfig = [
                'success' => ['icon' => 'bi-check-circle-fill',      'color' => 'success', 'bg' => 'rgba(16,185,129,0.1)'],
                'danger'  => ['icon' => 'bi-x-circle-fill',           'color' => 'danger',  'bg' => 'rgba(239,68,68,0.1)'],
                'warning' => ['icon' => 'bi-exclamation-triangle-fill','color' => 'warning', 'bg' => 'rgba(245,158,11,0.1)'],
                'info'    => ['icon' => 'bi-info-circle-fill',         'color' => 'primary', 'bg' => 'rgba(99,102,241,0.1)'],
            ];
            $today     = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $lastDate  = null;

            foreach ($notifications as $n):
                $notifDate = date('Y-m-d', strtotime($n['created_at']));
                $cfg       = $typeConfig[$n['type']] ?? $typeConfig['info'];
                $isUnread  = !$n['is_read'];

                // Group by date
                if ($notifDate !== $lastDate):
                    $lastDate = $notifDate;
                    $label = $notifDate === $today ? 'Today' : ($notifDate === $yesterday ? 'Yesterday' : date('F j, Y', strtotime($n['created_at'])));
            ?>
                <div class="px-4 py-2 border-bottom" style="background:var(--surface-2);">
                    <span class="x-small fw-bold text-muted text-uppercase ls-1"><?= $label ?></span>
                </div>
            <?php endif; ?>

                <div class="list-group-item list-group-item-action p-0 border-0 border-bottom"
                     style="background:<?= $isUnread ? 'rgba(99,102,241,0.04)' : 'transparent' ?>;">
                    <div class="d-flex align-items-start gap-3 p-4">
                        <!-- Icon -->
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:42px;height:42px;background:<?= $cfg['bg'] ?>;">
                            <i class="bi <?= $cfg['icon'] ?> text-<?= $cfg['color'] ?>"></i>
                        </div>

                        <!-- Content -->
                        <div class="flex-grow-1 min-w-0">
                            <p class="mb-1 fw-<?= $isUnread ? 'semibold' : 'normal' ?> small"
                               style="color:var(--text-primary);">
                                <?= htmlspecialchars($n['message']) ?>
                            </p>
                            <div class="x-small text-muted d-flex align-items-center gap-2">
                                <i class="bi bi-clock"></i>
                                <?= date('h:i A', strtotime($n['created_at'])) ?>
                                <?php if ($isUnread): ?>
                                    <span class="badge bg-primary rounded-pill" style="font-size:0.6rem;">New</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Unread dot -->
                        <?php if ($isUnread): ?>
                        <div class="rounded-circle bg-primary flex-shrink-0 mt-1"
                             style="width:8px;height:8px;"></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="text-muted x-small text-end mt-2">Showing last <?= count($notifications) ?> notifications</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
