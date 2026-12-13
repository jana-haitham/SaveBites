<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

savebitesRequireRole('admin');

$adminActivePage = 'customers';
$adminPendingCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM restaurants WHERE approval_status = 'pending'"
)->fetchColumn();

$customerStats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)), 0) AS recent
     FROM users
     WHERE role = 'customer'"
)->fetch() ?: [];
$customersWithOrders = (int) $pdo->query(
    "SELECT COUNT(DISTINCT o.user_id)
     FROM orders o
     INNER JOIN users u ON u.user_id = o.user_id
     WHERE u.role = 'customer'"
)->fetchColumn();

$customers = $pdo->query(
    "SELECT u.user_id, u.full_name, u.email, u.phone, u.created_at,
            COUNT(o.order_id) AS order_count
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.user_id
     WHERE u.role = 'customer'
     GROUP BY u.user_id, u.full_name, u.email, u.phone, u.created_at
     ORDER BY u.created_at DESC, u.user_id DESC
     LIMIT 200"
)->fetchAll();

$adminName = trim((string) ($_SESSION['full_name'] ?? 'Administrator'));
if ($adminName === '') {
    $adminName = 'Administrator';
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Customer management | SaveBites</title>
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
            <span>Customer management</span>
          </div>
          <div class="topbar-actions">
            <a class="topbar-storefront" href="../index.php">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7M10 14 21 3"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/></svg>
              <span>View storefront</span>
            </a>
            <div class="topbar-user">
              <span class="profile-avatar"><?= htmlspecialchars(strtoupper(substr($adminName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
              <span><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>
        </header>
        <main class="admin-content">
          <section class="page-heading">
            <div>
              <span class="page-kicker">Marketplace community</span>
              <h1>Customer management</h1>
              <p>Review customer accounts and their activity across SaveBites.</p>
            </div>
            <div class="heading-date">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
              Updated <?= htmlspecialchars(date('F j, Y'), ENT_QUOTES, 'UTF-8') ?>
            </div>
          </section>

          <section class="stat-grid admin-report-stats" aria-label="Customer statistics">
            <article class="stat-card is-coral">
              <div class="stat-card-top"><span class="stat-card-label">Total customers</span><span class="stat-icon"><?= savebitesAdminIcon('customers') ?></span></div>
              <strong><?= number_format((int) ($customerStats['total'] ?? 0)) ?></strong>
              <span class="stat-card-note">Registered customer accounts</span>
            </article>
            <article class="stat-card is-lavender">
              <div class="stat-card-top"><span class="stat-card-label">Joined in 30 days</span><span class="stat-icon"><?= savebitesAdminIcon('reports') ?></span></div>
              <strong><?= number_format((int) ($customerStats['recent'] ?? 0)) ?></strong>
              <span class="stat-card-note">Recently registered customers</span>
            </article>
            <article class="stat-card is-sage">
              <div class="stat-card-top"><span class="stat-card-label">Placed an order</span><span class="stat-icon"><?= savebitesAdminIcon('orders') ?></span></div>
              <strong><?= number_format($customersWithOrders) ?></strong>
              <span class="stat-card-note">Customers with order history</span>
            </article>
          </section>

          <section class="premium-panel">
            <div class="panel-heading">
              <div>
                <h2>Customer directory</h2>
                <p>Latest <?= number_format(count($customers)) ?> customer accounts, loaded from your database<?= count($customers) === 200 ? ' (maximum 200)' : '' ?>.</p>
              </div>
            </div>
            <?php if ($customers): ?>
              <div class="admin-table-scroll">
                <table class="admin-data-table">
                  <thead>
                    <tr>
                      <th scope="col">Customer</th>
                      <th scope="col">Email</th>
                      <th scope="col">Phone</th>
                      <th scope="col">Joined</th>
                      <th scope="col">Orders</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($customers as $customer): ?>
                      <tr>
                        <td><strong class="order-reference"><?= htmlspecialchars((string) $customer['full_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars((string) $customer['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(trim((string) ($customer['phone'] ?? '')) !== '' ? (string) $customer['phone'] : 'Not provided', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(date('M j, Y', strtotime((string) $customer['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((int) $customer['order_count']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="empty-state order-empty-state">
                <?= savebitesAdminIcon('customers') ?>
                <strong>No customers yet</strong>
                <span>Customer accounts will appear here after registration.</span>
              </div>
            <?php endif; ?>
          </section>
        </main>
      </div>
    </div>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>




