<?php
/**
 * ADVANCED: Razorpay Webhook Verification
 * Verifies payment status server-to-server (prevents fraud)
 * Place in api/razorpay_webhook.php
 */

require_once __DIR__ . '/../includes/header.php';

// ── Webhook Security: Verify Razorpay Signature ────────────────────
$request_body = file_get_contents('php://input');
$webhook_signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

$generated_signature = hash_hmac('sha256', $request_body, RAZORPAY_SECRET);

if (!hash_equals($generated_signature, $webhook_signature)) {
    logEvent('error', 'Invalid webhook signature', ['webhook' => substr($request_body, 0, 100)]);
    http_response_code(403);
    die('Forbidden');
}

$event_data = json_decode($request_body, true);
$event = $event_data['event'] ?? '';
$payment_data = $event_data['payload']['payment']['entity'] ?? [];

logEvent('info', 'Webhook received', ['event' => $event, 'payment_id' => $payment_data['id'] ?? '']);

// ── Process Different Webhook Events ─────────────────────────────
switch ($event) {
    case 'payment.authorized':
        handlePaymentAuthorized($payment_data);
        break;
    
    case 'payment.failed':
        handlePaymentFailed($payment_data);
        break;
    
    case 'payment.captured':
        handlePaymentCaptured($payment_data);
        break;
    
    case 'refund.created':
        handleRefundCreated($event_data['payload']['refund']['entity'] ?? []);
        break;
}

http_response_code(200);
echo json_encode(['status' => 'ok']);
exit;

// ── Handler: Payment Authorized ──────────────────────────────────
function handlePaymentAuthorized($payment) {
    global $pdo;
    
    $payment_id = $payment['id'] ?? '';
    $amount = ($payment['amount'] ?? 0) / 100; // Convert from paise
    $notes = $payment['notes'] ?? [];
    $course_id = $notes['course_id'] ?? null;
    $user_id = $notes['user_id'] ?? null;

    if (!$payment_id || !$course_id || !$user_id) {
        logEvent('error', 'Incomplete webhook data', $payment);
        return;
    }

    // Check if already processed
    $existing = $pdo->prepare("SELECT id FROM payments WHERE payment_id = ?");
    $existing->execute([$payment_id]);
    if ($existing->fetch()) {
        logEvent('info', 'Duplicate payment webhook', ['payment_id' => $payment_id]);
        return;
    }

    $pdo->beginTransaction();
    try {
        // Record payment
        $pdo->prepare("
            INSERT INTO payments 
            (user_id, course_id, payment_id, amount, status, created_at)
            VALUES (?, ?, ?, ?, 'successful', NOW())
        ")->execute([$user_id, $course_id, $payment_id, $amount]);

        // Create enrollment
        $pdo->prepare("
            INSERT IGNORE INTO enrollments 
            (user_id, course_id, progress_percent, created_at)
            VALUES (?, ?, 0, NOW())
        ")->execute([$user_id, $course_id]);

        $pdo->commit();

        // Send confirmation email
        sendPaymentConfirmationEmail($user_id, $course_id, $amount);

        logEvent('info', 'Payment processed via webhook', [
            'payment_id' => $payment_id,
            'user_id' => $user_id,
            'course_id' => $course_id,
            'amount' => $amount
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        logEvent('error', 'Webhook payment processing failed', [
            'payment_id' => $payment_id,
            'error' => $e->getMessage()
        ]);
    }
}

// ── Handler: Payment Failed ──────────────────────────────────────
function handlePaymentFailed($payment) {
    global $pdo;
    
    $payment_id = $payment['id'] ?? '';
    $user_id = $payment['notes']['user_id'] ?? null;
    $reason = $payment['description'] ?? 'Unknown reason';

    if (!$payment_id || !$user_id) return;

    $pdo->prepare("
        INSERT INTO payments 
        (user_id, payment_id, amount, status, created_at)
        VALUES (?, ?, 0, 'failed', NOW())
    ")->execute([$user_id, $payment_id]);

    logEvent('warning', 'Payment failed', [
        'payment_id' => $payment_id,
        'reason' => $reason
    ]);
}

// ── Handler: Payment Captured ────────────────────────────────────
function handlePaymentCaptured($payment) {
    global $pdo;
    
    $payment_id = $payment['id'] ?? '';
    
    $pdo->prepare("
        UPDATE payments 
        SET status = 'captured' 
        WHERE payment_id = ?
    ")->execute([$payment_id]);

    logEvent('info', 'Payment captured', ['payment_id' => $payment_id]);
}

// ── Handler: Refund Created ──────────────────────────────────────
function handleRefundCreated($refund) {
    global $pdo;
    
    $payment_id = $refund['payment_id'] ?? '';
    $refund_id = $refund['id'] ?? '';
    $amount = ($refund['amount'] ?? 0) / 100;

    $pdo->prepare("
        INSERT INTO refunds 
        (payment_id, refund_id, amount, status, created_at)
        VALUES (?, ?, ?, 'initiated', NOW())
    ")->execute([$payment_id, $refund_id, $amount]);

    logEvent('info', 'Refund initiated', [
        'refund_id' => $refund_id,
        'amount' => $amount
    ]);
}

// ── Helper: Send Payment Confirmation Email ──────────────────────
function sendPaymentConfirmationEmail($user_id, $course_id, $amount) {
    global $pdo;
    
    // Fetch user & course details
    $user = $pdo->prepare("SELECT email, name FROM users WHERE id = ?")->execute([$user_id])->fetch();
    $course = $pdo->prepare("SELECT title, category_id FROM courses WHERE id = ?")->execute([$course_id])->fetch();

    if (!$user || !$course) return;

    $subject = "🎉 Payment Confirmed - {$course['title']}";
    $to_email = $user['email'];
    $student_name = $user['name'];
    $course_title = $course['title'];
    $amount_display = inr($amount);

    $body = "
    <h2>Payment Confirmed!</h2>
    <p>Hi $student_name,</p>
    <p>Your payment of <strong>$amount_display</strong> for <strong>$course_title</strong> has been successfully confirmed.</p>
    <p>You now have full access to the course. Log in to your account to start learning!</p>
    <p><a href='" . SITE_URL . "/student/player.php?course_id=$course_id' style='background:#667eea;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;display:inline-block;'>Start Learning</a></p>
    <p>Thank you for your enrollment!</p>
    ";

    // Queue email (implement your email service here)
    queueEmail($to_email, $subject, $body);
}

// ── Helper: Queue Email (implement with your email service) ───────
function queueEmail($to, $subject, $body) {
    global $pdo;
    
    $pdo->prepare("
        INSERT INTO email_queue 
        (to_email, subject, body, created_at)
        VALUES (?, ?, ?, NOW())
    ")->execute([$to, $subject, $body]);
}

?>
