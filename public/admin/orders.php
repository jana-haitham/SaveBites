<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
savebitesRequireRole('admin');

$adminActivePage = 'orders';
$adminPendingCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM restaurants WHERE approval_status = 'pending'"
)->fetchColumn();

$orderStats = $pdo->query(
    "SELECT COUNT(*) AS total_orders,
            COALESCE(SUM(created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)), 0) AS recent_orders,
            COALESCE(SUM(total_amount), 0) AS gross_order_value
     FROM orders"
)->fetch() ?: [];
$ordersStmt = $pdo->query(
    "SELECT o.order_id, o.user_id, o.restaurant_id, o.total_amount,
            o.payment_method, o.payment_status, o.order_status, o.created_at,
            r.restaurant_name, u.full_name
     FROM orders o
     LEFT JOIN restaurants r ON r.restaurant_id = o.restaurant_id
     LEFT JOIN users u ON u.user_id = o.user_id
     ORDER BY o.created_at DESC
     LIMIT 50"
);
$orders = $ordersStmt->fetchAll();
$totalOrders = (int) ($orderStats['total_orders'] ?? 0);
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Orders | SaveBites Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="../assets/css/pages/admin/premium-admin.css" />
    <link rel="stylesheet" href="../assets/css/pages/admin/management-pages.css" />
    <link rel="stylesheet" href="../assets/css/role-themes.css" />
    <link rel="icon" type="image/png" href="../assets/img/logo.png" />
    <link rel="stylesheet" href="../assets/css/responsive-modern.css" />
</head>
  <body data-user-theme="admin">
    <div class="admin-shell">
      <?php require __DIR__ . '/_sidebar.php'; ?>
      <div class="admin-workspace">
        <header class="admin-topbar">
          <div class="topbar-context">
            <?php require __DIR__ . '/_topbar_brand.php'; ?>
            <span aria-hidden="true">/</span>
            <span>Orders</span>
          </div>
          <div class="topbar-actions">
            <a class="topbar-storefront" href="../index.php">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7M10 14 21 3"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/></svg>
              <span>View storefront</span>
            </a>
            <div class="topbar-user">
              <span class="profile-avatar"><?= htmlspecialchars(strtoupper(substr((string) ($_SESSION['full_name'] ?? 'A'), 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
              <span><?= htmlspecialchars((string) ($_SESSION['full_name'] ?? 'Administrator'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>
        </header>
        <main class="admin-content">
          <section class="page-heading">
            <div>
              <span class="page-kicker">Marketplace operations</span>
              <h1>Orders</h1>
              <p>Monitor recent customer orders and payment progress across SaveBites.</p>
            </div>
            <div class="heading-date">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
              Updated <?= htmlspecialchars(date('F j, Y'), ENT_QUOTES, 'UTF-8') ?>
            </div>
          </section>

          <section class="stat-grid admin-order-stats" aria-label="Order statistics">
            <article class="stat-card is-coral">
              <div class="stat-card-top"><span class="stat-card-label">All orders</span><span class="stat-icon"><?= savebitesAdminIcon('orders') ?></span></div>
              <strong><?= number_format($totalOrders) ?></strong>
              <span class="stat-card-note">Orders recorded on the platform</span>
            </article>
            <article class="stat-card is-lavender">
              <div class="stat-card-top"><span class="stat-card-label">Last 30 days</span><span class="stat-icon"><?= savebitesAdminIcon('reports') ?></span></div>
              <strong><?= number_format((int) ($orderStats['recent_orders'] ?? 0)) ?></strong>
              <span class="stat-card-note">Recent customer activity</span>
            </article>
            <article class="stat-card is-sage">
              <div class="stat-card-top"><span class="stat-card-label">Gross order value</span><span class="stat-icon"><?= savebitesAdminIcon('overview') ?></span></div>
              <strong class="stat-currency">EGP <?= number_format((float) ($orderStats['gross_order_value'] ?? 0), 2) ?></strong>
              <span class="stat-card-note">All order totals, before adjustments</span>
            </article>
          </section>

          <section class="premium-panel">
            <div class="panel-heading">
              <div>
                <h2>Recent platform orders</h2>
                <p>Latest <?= number_format(count($orders)) ?> orders<?= $totalOrders > count($orders) ? ' of ' . number_format($totalOrders) : '' ?>, pulled from your database</p>
              </div>
            </div>
            <?php if ($orders): ?>
              <div class="admin-table-scroll">
                <table class="admin-data-table">
                  <thead>
                    <tr>
                      <th scope="col">Order</th>
                      <th scope="col">Customer</th>
                      <th scope="col">Restaurant</th>
                      <th scope="col">Payment</th>
                      <th scope="col">Total</th>
                      <th scope="col">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($orders as $order): ?>
                      <?php
                      $orderStatus = trim((string) ($order['order_status'] ?? ''));
                      $normalizedStatus = strtolower($orderStatus);
                      if (in_array($normalizedStatus, ['completed', 'delivered'], true)) {
                          $statusClass = 'is-complete';
                      } elseif (in_array($normalizedStatus, ['cancelled', 'canceled', 'failed'], true)) {
                          $statusClass = 'is-cancelled';
                      } elseif (in_array($normalizedStatus, ['preparing', 'processing'], true)) {
                          $statusClass = 'is-progress';
                      } else {
                          $statusClass = 'is-pending';
                      }
                      $paymentMethod = ucwords(str_replace(['_', '-'], ' ', (string) ($order['payment_method'] ?? 'Not specified')));
                      $paymentStatus = ucwords(str_replace(['_', '-'], ' ', (string) ($order['payment_status'] ?? '')));
                      $createdAt = (string) ($order['created_at'] ?? '');
                      ?>
                      <tr>
                        <td>
                          <strong class="order-reference">#SB-<?= htmlspecialchars(str_pad((string) $order['order_id'], 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></strong>
                          <span class="table-subtext"><?= $createdAt !== '' ? htmlspecialchars(date('M j, Y \a\t g:i A', strtotime($createdAt)), ENT_QUOTES, 'UTF-8') : 'Date unavailable' ?></span>
                        </td>
                        <td><?= htmlspecialchars((string) ($order['full_name'] ?: 'Customer #' . $order['user_id']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($order['restaurant_name'] ?: 'Restaurant #' . $order['restaurant_id']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                          <span><?= htmlspecialchars($paymentMethod, ENT_QUOTES, 'UTF-8') ?></span>
                          <?php if ($paymentStatus !== ''): ?><span class="table-subtext"><?= htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                        </td>
                        <td class="order-total">EGP <?= number_format((float) $order['total_amount'], 2) ?></td>
                        <td><span class="order-status <?= $statusClass ?>"><?= htmlspecialchars($orderStatus !== '' ? ucwords(str_replace(['_', '-'], ' ', $orderStatus)) : 'Unknown', ENT_QUOTES, 'UTF-8') ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="empty-state order-empty-state">
                <?= savebitesAdminIcon('orders') ?>
                <strong>No orders yet</strong>
                <span>Orders will appear here as customers place them.</span>
              </div>
            <?php endif; ?>
          </section>
        </main>
      </div>
    </div>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>
