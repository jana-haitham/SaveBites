<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
savebitesRequireRole('admin');

$adminActivePage = 'reports';
$adminPendingCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM restaurants WHERE approval_status = 'pending'"
)->fetchColumn();

$platformStats = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM restaurants) AS restaurants,
        (SELECT COUNT(*) FROM users WHERE role = 'customer') AS customers,
        (SELECT COUNT(*) FROM orders) AS orders,
        (SELECT COUNT(*) FROM food_items) AS listings"
)->fetch() ?: [];
$restaurantStats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(approval_status = 'approved'), 0) AS approved,
            COALESCE(SUM(approval_status = 'pending'), 0) AS pending,
            COALESCE(SUM(approval_status = 'rejected'), 0) AS rejected
     FROM restaurants"
)->fetch() ?: [];

$monthStart = (new DateTimeImmutable('first day of this month'))->modify('-5 months');
$periodEnd = $monthStart->modify('+6 months');
$periodStartText = $monthStart->format('Y-m-d 00:00:00');
$periodEndText = $periodEnd->format('Y-m-d 00:00:00');
$monthlyActivity = [];
for ($offset = 0; $offset < 6; $offset++) {
    $month = $monthStart->modify('+' . $offset . ' months');
    $monthlyActivity[$month->format('Y-m')] = [
        'label' => $month->format('M'),
        'orders' => 0,
        'listings' => 0,
    ];
}

$ordersStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS total_count
     FROM orders
     WHERE created_at >= ? AND created_at < ?
     GROUP BY month_key"
);
$ordersStmt->execute([$periodStartText, $periodEndText]);
foreach ($ordersStmt->fetchAll() as $row) {
    if (isset($monthlyActivity[$row['month_key']])) {
        $monthlyActivity[$row['month_key']]['orders'] = (int) $row['total_count'];
    }
}

$listingsStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS total_count
     FROM food_items
     WHERE created_at >= ? AND created_at < ?
     GROUP BY month_key"
);
$listingsStmt->execute([$periodStartText, $periodEndText]);
foreach ($listingsStmt->fetchAll() as $row) {
    if (isset($monthlyActivity[$row['month_key']])) {
        $monthlyActivity[$row['month_key']]['listings'] = (int) $row['total_count'];
    }
}

$months = array_values($monthlyActivity);
$activityMaximum = 1;
$activityTotal = 0;
foreach ($months as $month) {
    $activityMaximum = max($activityMaximum, $month['orders'], $month['listings']);
    $activityTotal += $month['orders'] + $month['listings'];
}
$approvalTotal = (int) ($restaurantStats['total'] ?? 0);
$approvalBreakdown = [
    ['label' => 'Approved', 'value' => (int) ($restaurantStats['approved'] ?? 0), 'class' => 'approved'],
    ['label' => 'Pending', 'value' => (int) ($restaurantStats['pending'] ?? 0), 'class' => 'pending'],
    ['label' => 'Rejected', 'value' => (int) ($restaurantStats['rejected'] ?? 0), 'class' => 'rejected'],
];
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
    <title>Reports &amp; Analytics | SaveBites Admin</title>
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
            <span>Reports &amp; Analytics</span>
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
              <span class="page-kicker">Signals from your marketplace</span>
              <h1>Reports &amp; Analytics</h1>
              <p>Live platform totals and recent activity, calculated from your SaveBites database.</p>
            </div>
            <div class="heading-date">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
              <?= htmlspecialchars($monthStart->format('M Y'), ENT_QUOTES, 'UTF-8') ?>–<?= htmlspecialchars($periodEnd->modify('-1 month')->format('M Y'), ENT_QUOTES, 'UTF-8') ?>
            </div>
          </section>

          <section class="stat-grid admin-report-stats" aria-label="Platform totals">
            <article class="stat-card is-coral">
              <div class="stat-card-top"><span class="stat-card-label">Restaurants</span><span class="stat-icon"><?= savebitesAdminIcon('restaurant') ?></span></div>
              <strong><?= number_format((int) ($platformStats['restaurants'] ?? 0)) ?></strong>
              <span class="stat-card-note">All partner accounts</span>
            </article>
            <article class="stat-card is-lavender">
              <div class="stat-card-top"><span class="stat-card-label">Customers</span><span class="stat-icon"><?= savebitesAdminIcon('customers') ?></span></div>
              <strong><?= number_format((int) ($platformStats['customers'] ?? 0)) ?></strong>
              <span class="stat-card-note">Registered customer accounts</span>
            </article>
            <article class="stat-card is-sage">
              <div class="stat-card-top"><span class="stat-card-label">Orders</span><span class="stat-icon"><?= savebitesAdminIcon('orders') ?></span></div>
              <strong><?= number_format((int) ($platformStats['orders'] ?? 0)) ?></strong>
              <span class="stat-card-note">All orders recorded</span>
            </article>
            <article class="stat-card is-navy">
              <div class="stat-card-top"><span class="stat-card-label">Food listings</span><span class="stat-icon"><?= savebitesAdminIcon('listings') ?></span></div>
              <strong><?= number_format((int) ($platformStats['listings'] ?? 0)) ?></strong>
              <span class="stat-card-note">Listings across restaurants</span>
            </article>
          </section>

          <div class="dashboard-grid equal">
            <section class="premium-panel">
              <div class="panel-heading">
                <div>
                  <h2>Monthly platform activity</h2>
                  <p>Orders and food listings created in this six-month period</p>
                </div>
              </div>
              <div class="monthly-chart" role="img" aria-label="Monthly orders and food listings for the last six months">
                <?php foreach ($months as $month): ?>
                  <?php
                  $ordersHeight = $month['orders'] > 0 ? max(3, ($month['orders'] / $activityMaximum) * 100) : 0;
                  $listingsHeight = $month['listings'] > 0 ? max(3, ($month['listings'] / $activityMaximum) * 100) : 0;
                  ?>
                  <div class="month-group" title="<?= htmlspecialchars($month['label'] . ': ' . $month['orders'] . ' orders, ' . $month['listings'] . ' food listings', ENT_QUOTES, 'UTF-8') ?>">
                    <div class="month-bars">
                      <span class="month-bar orders" style="height:<?= number_format($ordersHeight, 2, '.', '') ?>%" aria-hidden="true"></span>
                      <span class="month-bar listings" style="height:<?= number_format($listingsHeight, 2, '.', '') ?>%" aria-hidden="true"></span>
                    </div>
                    <span class="month-label"><?= htmlspecialchars($month['label'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="activity-legend"><span><i style="background:#20243a"></i>Orders</span><span><i style="background:#e87961"></i>Food listings</span></div>
              <?php if ($activityTotal === 0): ?>
                <div class="chart-empty-note">No orders or food listings were recorded in this period.</div>
              <?php endif; ?>
            </section>

            <section class="premium-panel">
              <div class="panel-heading">
                <div>
                  <h2>Restaurant approval mix</h2>
                  <p><?= number_format($approvalTotal) ?> restaurant applications in total</p>
                </div>
                <a class="panel-link" href="restaurants.php?status=all">View restaurants <span aria-hidden="true">↗</span></a>
              </div>
              <?php if ($approvalTotal > 0): ?>
                <div class="report-approval-list">
                  <?php foreach ($approvalBreakdown as $status): ?>
                    <?php $statusPercent = ($status['value'] / $approvalTotal) * 100; ?>
                    <div class="report-approval-item">
                      <div class="report-approval-label">
                        <span class="report-status-mark <?= $status['class'] ?>" aria-hidden="true"></span>
                        <span><?= htmlspecialchars($status['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <strong><?= number_format($status['value']) ?></strong>
                      </div>
                      <div class="report-progress-track" role="img" aria-label="<?= htmlspecialchars($status['label'] . ': ' . number_format($statusPercent, 1) . '%', ENT_QUOTES, 'UTF-8') ?>">
                        <span class="report-progress-fill <?= $status['class'] ?>" style="width:<?= number_format($statusPercent, 2, '.', '') ?>%"></span>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="empty-state report-empty-state">
                  <?= savebitesAdminIcon('restaurant') ?>
                  <strong>No restaurant applications yet</strong>
                  <span>Approval statistics will appear here when restaurants register.</span>
                </div>
              <?php endif; ?>
            </section>
          </div>
        </main>
      </div>
    </div>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>
