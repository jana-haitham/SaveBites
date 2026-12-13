<?php
/**
 * SaveBites – Paymob Unified Checkout return page (redirection_url).
 *
 * Paymob redirects the customer's browser here after the hosted payment page
 * is completed, abandoned, or cancelled. Query parameters are appended by
 * Paymob but are NOT authenticated — we NEVER use them to update payment status.
 *
 * We only read from our own database (which the webhook already updated) and
 * display the appropriate result to the customer.
 *
 * Dashboard setup:
 *   Settings → Payment Integrations → (your integration) → Redirection URL:
 *     https://footwear-lark-stony.ngrok-free.dev/SaveBites/public/customer/payment_return.php
 */

require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/payment.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// ── Resolve the merchant reference from query params ──────────────────────────
// Paymob echoes our special_reference as ?merchant_order_id=SB-...
// Accept it; reject anything that is not our SB-... format.
$merchantRef = '';
$candidate   = (string) ($_GET['merchant_order_id'] ?? '');
if (preg_match('/^SB-[\d\-]+$/', $candidate)) {
    $merchantRef = $candidate;
}

// ── Load orders from the database ────────────────────────────────────────────
$orders = [];

if ($merchantRef !== '') {
    $stmt = $pdo->prepare(
        "SELECT o.order_id, o.total_amount, o.payment_method, o.payment_status,
                o.order_status, o.pickup_code, o.created_at,
                o.transaction_reference, o.paymob_intention_id, o.paymob_txn_id,
                r.restaurant_name
         FROM orders o
         LEFT JOIN restaurants r ON r.restaurant_id = o.restaurant_id
         WHERE o.transaction_reference = ?
         LIMIT 10"
    );
    $stmt->execute([$merchantRef]);
    $orders = $stmt->fetchAll();
}

// ── Ownership check ───────────────────────────────────────────────────────────
if ($orders !== [] && isset($_SESSION['user_id'])) {
    $ownerCheck = $pdo->prepare(
        "SELECT COUNT(*) FROM orders
         WHERE transaction_reference = ? AND user_id = ?"
    );
    $ownerCheck->execute([$merchantRef, (int) $_SESSION['user_id']]);
    if ((int) $ownerCheck->fetchColumn() === 0) {
        // These are not this customer's orders
        header('Location: ../login.php');
        exit;
    }
}

// ── Determine overall payment status ─────────────────────────────────────────
$overallStatus = 'pending';
if ($orders !== []) {
    $statuses = array_unique(array_column($orders, 'payment_status'));
    if (count($statuses) === 1) {
        $overallStatus = $statuses[0];
    } elseif (in_array('paid', $statuses, true)) {
        $overallStatus = 'paid';
    } elseif (in_array('failed', $statuses, true)) {
        $overallStatus = 'failed';
    }
}

// ── One re-check if still pending (webhook may be a few seconds behind) ───────
if ($overallStatus === 'pending' && $orders !== []) {
    sleep(2);
    $orderIdArr = array_column($orders, 'order_id');
    $ph         = implode(',', array_fill(0, count($orderIdArr), '?'));
    $recheck    = $pdo->prepare("SELECT payment_status FROM orders WHERE order_id IN ($ph)");
    $recheck->execute($orderIdArr);
    $newStatuses = array_unique($recheck->fetchAll(PDO::FETCH_COLUMN));
    if (count($newStatuses) === 1) {
        $overallStatus = $newStatuses[0];
    } elseif (in_array('paid', $newStatuses, true)) {
        $overallStatus = 'paid';
    } elseif (in_array('failed', $newStatuses, true)) {
        $overallStatus = 'failed';
    }
    // Reload order rows so the page shows up-to-date data
    if ($merchantRef !== '') {
        $reloadStmt = $pdo->prepare(
            "SELECT o.order_id, o.total_amount, o.payment_method, o.payment_status,
                    o.order_status, o.pickup_code, o.created_at,
                    o.transaction_reference, o.paymob_intention_id, o.paymob_txn_id,
                    r.restaurant_name
             FROM orders o
             LEFT JOIN restaurants r ON r.restaurant_id = o.restaurant_id
             WHERE o.transaction_reference = ?
             LIMIT 10"
        );
        $reloadStmt->execute([$merchantRef]);
        $orders = $reloadStmt->fetchAll();
    }
}

$totalAmount = (float) array_sum(array_map(fn($o) => (float) $o['total_amount'], $orders));

// Retry URL — only shown for online pending/failed orders
$retryUrl = ($merchantRef !== '' && $orders !== [])
    ? 'payment_retry.php?ref=' . urlencode($merchantRef)
    : '';

$pageTitle = match ($overallStatus) {
    'paid'  => 'Payment Confirmed',
    'failed' => 'Payment Failed',
    default => 'Payment Processing',
};

$navigationRole = $_SESSION['role'] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | SaveBites</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/pages/customer/checkout.css" />
  <link rel="stylesheet" href="../assets/css/role-themes.css" />
  <link rel="stylesheet" href="../assets/css/pages/customer/payment_result.css" />
  <link rel="icon" type="image/png" href="../assets/img/logo.png" />
  <link rel="stylesheet" href="../assets/css/responsive-modern.css" />
</head>
<body data-user-theme="customer">

  <header class="topbar">
    <a class="brand" href="../index.php">
      <img class="brand-mark" src="../assets/img/logo.png" alt="SaveBites logo" />
      <span>SaveBites</span>
    </a>
    <?php require __DIR__ . '/_nav.php'; ?>
  </header>

  <div class="pr-wrap">

    <?php if ($overallStatus === 'paid'): ?>
      <!-- ══════════════ SUCCESS ══════════════ -->
      <div class="pr-card pr-card--success">
        <div class="pr-icon pr-icon--success" aria-hidden="true">
          <svg viewBox="0 0 48 48" fill="none">
            <circle cx="24" cy="24" r="22" stroke="currentColor" stroke-width="2"/>
            <path d="M14 24l7 7 13-14" stroke="currentColor" stroke-width="2.5"
                  stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <h1 class="pr-title">Payment confirmed!</h1>
        <p class="pr-sub">Your order is now active. Show your pickup code at the restaurant.</p>

        <?php if ($orders !== []): ?>
          <div class="pr-orders">
            <?php foreach ($orders as $order): ?>
              <div class="pr-order-row">
                <div class="pr-order-ref">
                  <span class="pr-label">Order</span>
                  <strong>#SB-<?= htmlspecialchars(str_pad((string) $order['order_id'], 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="pr-order-rest">
                  <span class="pr-label">Restaurant</span>
                  <span><?= htmlspecialchars((string) ($order['restaurant_name'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="pr-order-code">
                  <span class="pr-label">Pickup code</span>
                  <strong class="pr-pickup-code"><?= htmlspecialchars((string) $order['pickup_code'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="pr-order-amount">
                  <span class="pr-label">Amount</span>
                  <span>EGP <?= number_format((float) $order['total_amount'], 2) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if (count($orders) > 1): ?>
            <div class="pr-total-row">
              <span>Total paid</span>
              <strong>EGP <?= number_format($totalAmount, 2) ?></strong>
            </div>
          <?php endif; ?>

          <?php
            // Show Paymob transaction reference if available (from paymob_txn_id)
            $txnRef = (string) ($orders[0]['paymob_txn_id'] ?? '');
            if ($txnRef !== ''):
          ?>
            <p class="pr-txn-ref">Transaction ref: <?= htmlspecialchars($txnRef, ENT_QUOTES, 'UTF-8') ?></p>
          <?php endif; ?>
        <?php endif; ?>

        <div class="pr-actions">
          <a class="btn primary" href="profile.php#orders">View my orders</a>
          <a class="btn outline" href="offers.php">Browse more offers</a>
        </div>
      </div>

    <?php elseif ($overallStatus === 'failed'): ?>
      <!-- ══════════════ FAILED ══════════════ -->
      <div class="pr-card pr-card--failed">
        <div class="pr-icon pr-icon--failed" aria-hidden="true">
          <svg viewBox="0 0 48 48" fill="none">
            <circle cx="24" cy="24" r="22" stroke="currentColor" stroke-width="2"/>
            <path d="M16 16l16 16M32 16L16 32" stroke="currentColor" stroke-width="2.5"
                  stroke-linecap="round"/>
          </svg>
        </div>
        <h1 class="pr-title">Payment not completed</h1>
        <p class="pr-sub">
          Your card payment was not successful. Your order has been saved —
          you can retry below or switch to Cash on Pickup from your orders page.
        </p>

        <?php if ($orders !== []): ?>
          <div class="pr-orders">
            <?php foreach ($orders as $order): ?>
              <div class="pr-order-row">
                <div class="pr-order-ref">
                  <span class="pr-label">Order</span>
                  <strong>#SB-<?= htmlspecialchars(str_pad((string) $order['order_id'], 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="pr-order-amount">
                  <span class="pr-label">Amount</span>
                  <span>EGP <?= number_format((float) $order['total_amount'], 2) ?></span>
                </div>
                <div class="pr-order-pstatus">
                  <span class="pr-label">Status</span>
                  <span class="pf-pay-status pf-pay--failed">Failed</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="pr-actions">
          <?php if ($retryUrl !== ''): ?>
            <a class="btn primary"
               href="<?= htmlspecialchars($retryUrl, ENT_QUOTES, 'UTF-8') ?>">
              Retry payment
            </a>
          <?php endif; ?>
          <a class="btn outline" href="profile.php#orders">View my orders</a>
        </div>
      </div>

    <?php else: ?>
      <!-- ══════════════ PENDING ══════════════ -->
      <div class="pr-card pr-card--pending">
        <div class="pr-icon pr-icon--pending" aria-hidden="true">
          <svg viewBox="0 0 48 48" fill="none">
            <circle cx="24" cy="24" r="22" stroke="currentColor" stroke-width="2"/>
            <path d="M24 14v10l6 4" stroke="currentColor" stroke-width="2.5"
                  stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <h1 class="pr-title">Payment processing</h1>
        <p class="pr-sub">
          Your payment is being confirmed. We will update your order status
          automatically. This usually takes a few seconds — check your orders page shortly.
        </p>

        <?php if ($orders !== []): ?>
          <div class="pr-orders">
            <?php foreach ($orders as $order): ?>
              <div class="pr-order-row">
                <div class="pr-order-ref">
                  <span class="pr-label">Order</span>
                  <strong>#SB-<?= htmlspecialchars(str_pad((string) $order['order_id'], 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="pr-order-amount">
                  <span class="pr-label">Amount</span>
                  <span>EGP <?= number_format((float) $order['total_amount'], 2) ?></span>
                </div>
                <div class="pr-order-pstatus">
                  <span class="pr-label">Status</span>
                  <span class="pf-pay-status pf-pay--pending">Pending</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="pr-actions">
          <a class="btn primary" href="profile.php#orders">Check order status</a>
          <?php if ($retryUrl !== ''): ?>
            <a class="btn outline"
               href="<?= htmlspecialchars($retryUrl, ENT_QUOTES, 'UTF-8') ?>">
              Retry payment
            </a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

  </div>

  <script src="../assets/js/back-button.js" defer></script>
</body>
</html>
