<?php
/**
 * SaveBites – Retry online payment for a pending/failed order.
 *
 * Creates a new Paymob intention for already-placed orders.
 * Never duplicates the order — only creates a new payment intention.
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/payment.php';
require_once __DIR__ . '/../../config/paymob_service.php';

savebitesRequireRole('customer');
$navigationRole = savebitesCurrentRole($pdo);

if ($navigationRole !== 'customer') {
    header('Location: ../login.php');
    exit;
}

$ref    = (string) ($_GET['ref'] ?? '');
$error  = '';

// Validate reference format: SB-NNN-NNN-timestamp
if ($ref === '' || !preg_match('/^SB-[\d\-]+$/', $ref)) {
    $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'Invalid payment reference.'];
    header('Location: profile.php#orders');
    exit;
}

// Load orders belonging to this reference AND this customer
$stmt = $pdo->prepare(
    "SELECT o.order_id, o.total_amount, o.payment_method, o.payment_status, o.order_status
     FROM orders o
     WHERE o.transaction_reference = ? AND o.user_id = ?
     LIMIT 10"
);
$stmt->execute([$ref, (int) $_SESSION['user_id']]);
$orders = $stmt->fetchAll();

if ($orders === []) {
    $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'Order not found.'];
    header('Location: profile.php#orders');
    exit;
}

// Guard: only retry online orders that are still pending or failed
foreach ($orders as $order) {
    if ($order['payment_method'] !== 'online') {
        $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'This order uses Cash on Pickup — no online payment is needed.'];
        header('Location: profile.php#orders');
        exit;
    }
    if ($order['payment_status'] === 'paid') {
        $_SESSION['cart_notice'] = ['type' => 'success', 'message' => 'This order has already been paid.'];
        header('Location: profile.php#orders');
        exit;
    }
    if (!in_array($order['payment_status'], ['pending', 'failed'], true)) {
        $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'This order cannot be retried.'];
        header('Location: profile.php#orders');
        exit;
    }
    if (!in_array($order['order_status'], ['pending', 'preparing'], true)) {
        $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'This order can no longer be paid online.'];
        header('Location: profile.php#orders');
        exit;
    }
}

if (!savebitesPaymentConfigured()) {
    $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'Online payment is currently unavailable. Please contact support.'];
    header('Location: profile.php#orders');
    exit;
}

// Load customer info
$userStmt = $pdo->prepare('SELECT full_name, email, phone FROM users WHERE user_id = ? LIMIT 1');
$userStmt->execute([(int) $_SESSION['user_id']]);
$user = $userStmt->fetch() ?: [];

$nameParts = explode(' ', trim((string) ($user['full_name'] ?? 'Customer')), 2);
$firstName = $nameParts[0] ?: 'Customer';
$lastName  = $nameParts[1] ?? '.';

$orderIds   = array_column($orders, 'order_id');
$totalCents = (int) round(
    array_sum(array_map(fn($o) => (float) $o['total_amount'], $orders)) * 100
);

// Reset payment status to pending before retrying
$ph = implode(',', array_fill(0, count($orderIds), '?'));
$pdo->prepare(
    "UPDATE orders SET payment_status = 'pending' WHERE order_id IN ($ph) AND payment_status = 'failed'"
)->execute($orderIds);

$paymobError = '';
$paymobUrl   = savebitesCreatePaymobIntention(
    $totalCents,
    $orderIds,
    $firstName,
    $lastName,
    (string) ($user['email'] ?? ''),
    (string) ($user['phone'] ?? ''),
    $pdo,
    $paymobError
);

if ($paymobUrl === null) {
    error_log('SaveBites retry Paymob error: ' . $paymobError);
    $_SESSION['cart_notice'] = [
        'type'    => 'error',
        'message' => 'Could not connect to the payment gateway. Please try again shortly.',
    ];
    header('Location: profile.php#orders');
    exit;
}

header('Location: ' . $paymobUrl);
exit;
