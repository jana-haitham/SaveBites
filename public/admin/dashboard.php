<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
savebitesRequireRole('admin');

$restaurantStats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(approval_status = 'pending'), 0) AS pending,
            COALESCE(SUM(approval_status = 'approved'), 0) AS approved,
            COALESCE(SUM(approval_status = 'rejected'), 0) AS rejected
     FROM restaurants"
)->fetch();
$customerCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'customer'"
)->fetchColumn();

$monthStart = (new DateTimeImmutable('first day of this month'))->modify('-5 months');
$periodEnd = $monthStart->modify('+6 months');
$periodStartText = $monthStart->format('Y-m-d 00:00:00');
$periodEndText = $periodEnd->format('Y-m-d 00:00:00');
$monthSeries = [];
for ($offset = 0; $offset < 6; $offset++) {
    $month = $monthStart->modify('+' . $offset . ' months');
    $monthSeries[$month->format('Y-m')] = [
        'label' => $month->format('M'),
        'restaurants' => 0,
        'orders' => 0,
        'listings' => 0,
    ];
}

$registrationStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS total_count
     FROM restaurants
     WHERE created_at >= ? AND created_at < ?
     GROUP BY month_key"
);
$registrationStmt->execute([$periodStartText, $periodEndText]);
foreach ($registrationStmt->fetchAll() as $row) {
    if (isset($monthSeries[$row['month_key']])) {
        $monthSeries[$row['month_key']]['restaurants'] = (int) $row['total_count'];
    }
}

$ordersStmt = $pdo->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS total_count
     FROM orders
     WHERE created_at >= ? AND created_at < ?
     GROUP BY month_key"
);
$ordersStmt->execute([$periodStartText, $periodEndText]);
foreach ($ordersStmt->fetchAll() as $row) {
    if (isset($monthSeries[$row['month_key']])) {
        $monthSeries[$row['month_key']]['orders'] = (int) $row['total_count'];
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
    if (isset($monthSeries[$row['month_key']])) {
        $monthSeries[$row['month_key']]['listings'] = (int) $row['total_count'];
    }
}

$recentPendingStmt = $pdo->query(
    "SELECT r.restaurant_id, r.restaurant_name, r.created_at, u.full_name
     FROM restaurants r
     JOIN users u ON u.user_id = r.user_id
     WHERE r.approval_status = 'pending'
     ORDER BY r.created_at DESC
     LIMIT 4"
);
$recentPending = $recentPendingStmt->fetchAll();

$profileStmt = $pdo->prepare(
    'SELECT full_name, email, created_at FROM users WHERE user_id = ? LIMIT 1'
);
$profileStmt->execute([(int) $_SESSION['user_id']]);
$adminProfile = $profileStmt->fetch() ?: [
    'full_name' => $_SESSION['full_name'] ?? 'Administrator',
    'email' => '',
    'created_at' => null,
];

$restaurantTotal = (int) $restaurantStats['total'];
$pendingTotal = (int) $restaurantStats['pending'];
$approvedTotal = (int) $restaurantStats['approved'];
$rejectedTotal = (int) $restaurantStats['rejected'];
$approvalTotal = $pendingTotal + $approvedTotal + $rejectedTotal;
$periodMonths = array_values($monthSeries);
$registrationMaximum = max(1, ...array_column($periodMonths, 'restaurants'));
$registrationPoints = [];
$chartLeft = 52;
$chartRight = 700;
$chartTop = 34;
$chartBottom = 178;
$chartStep = ($chartRight - $chartLeft) / max(1, count($periodMonths) - 1);
foreach ($periodMonths as $index => $month) {
    $x = $chartLeft + ($index * $chartStep);
    $y = $chartBottom - (($month['restaurants'] / $registrationMaximum) * ($chartBottom - $chartTop));
    $registrationPoints[] = ['x' => $x, 'y' => $y, 'month' => $month];
}
$registrationLine = implode(
    ' ',
    array_map(
        static fn (array $point, int $index): string =>
            ($index === 0 ? 'M ' : 'L ') . number_format($point['x'], 1, '.', '') . ' ' . number_format($point['y'], 1, '.', ''),
        $registrationPoints,
        array_keys($registrationPoints)
    )
);
$registrationArea = $registrationLine
    . ' L ' . number_format($chartRight, 1, '.', '') . ' ' . $chartBottom
    . ' L ' . number_format($chartLeft, 1, '.', '') . ' ' . $chartBottom . ' Z';

$donutCircumference = 2 * pi() * 48;
$donutSegments = [];
$donutOffset = 0.0;
foreach (
    [
        ['value' => $approvedTotal, 'color' => '#6f9275'],
        ['value' => $pendingTotal, 'color' => '#e87961'],
        ['value' => $rejectedTotal, 'color' => '#8a7eb4'],
    ] as $segment
) {
    $length = $approvalTotal > 0
        ? ($segment['value'] / $approvalTotal) * $donutCircumference
        : 0;
    $donutSegments[] = [
        'length' => number_format($length, 2, '.', ''),
        'offset' => number_format($donutOffset, 2, '.', ''),
        'remaining' => number_format($donutCircumference - $length, 2, '.', ''),
        'color' => $segment['color'],
    ];
    $donutOffset += $length;
}

$activityMaximum = 1;
$activityTotal = 0;
$registrationCountInPeriod = 0;
foreach ($periodMonths as $month) {
    $activityMaximum = max($activityMaximum, $month['orders'], $month['listings']);
    $activityTotal += $month['orders'] + $month['listings'];
    $registrationCountInPeriod += $month['restaurants'];
}
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$adminName = trim((string) ($adminProfile['full_name'] ?? 'Administrator'));
if ($adminName === '') {
    $adminName = 'Administrator';
}
$adminInitial = strtoupper(substr($adminName, 0, 1));
$adminEmail = trim((string) ($adminProfile['email'] ?? ''));
$adminPendingCount = $pendingTotal;
$adminActivePage = 'overview';
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin overview | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="../assets/css/pages/admin/dashboard.css" />
    <link rel="stylesheet" href="../assets/css/pages/admin/premium-admin.css" />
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
            <span>Admin workspace</span>
          </div>
          <div class="topbar-actions">
            <a class="topbar-storefront" href="../index.php">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7M10 14 21 3"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/></svg>
              <span>View storefront</span>
            </a>
            <div class="topbar-user"><span class="profile-avatar"><?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span></div>
          </div>
        </header>
        <main class="admin-content">
          <section class="page-heading">
            <div>
              <span class="page-kicker">Your marketplace, at a glance</span>
              <h1><?= htmlspecialchars($greeting, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></h1>
              <p>Here is what is happening across your restaurant community today.</p>
            </div>
            <div class="heading-date">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
              <?= htmlspecialchars(date('F j, Y'), ENT_QUOTES, 'UTF-8') ?>
            </div>
          </section>

          <section class="stat-grid" aria-label="Platform statistics">
            <article class="stat-card is-coral">
              <div class="stat-card-top"><span class="stat-card-label">Total restaurants</span><span class="stat-icon"><?= savebitesAdminIcon('restaurant') ?></span></div>
              <strong><?= number_format($restaurantTotal) ?></strong>
              <span class="stat-card-note">All partner applications</span>
            </article>
            <article class="stat-card is-lavender">
              <div class="stat-card-top"><span class="stat-card-label">Pending requests</span><span class="stat-icon"><?= savebitesAdminIcon('requests') ?></span></div>
              <strong><?= number_format($pendingTotal) ?></strong>
              <span class="stat-card-note">Waiting for your review</span>
            </article>
            <article class="stat-card is-sage">
              <div class="stat-card-top"><span class="stat-card-label">Approved restaurants</span><span class="stat-icon"><?= savebitesAdminIcon('restaurant') ?></span></div>
              <strong><?= number_format($approvedTotal) ?></strong>
              <span class="stat-card-note">Cleared to use the platform</span>
            </article>
            <article class="stat-card is-terracotta">
              <div class="stat-card-top"><span class="stat-card-label">Rejected requests</span><span class="stat-icon"><?= savebitesAdminIcon('reports') ?></span></div>
              <strong><?= number_format($rejectedTotal) ?></strong>
              <span class="stat-card-note">Reviewed applications</span>
            </article>
            <article class="stat-card is-navy">
              <div class="stat-card-top"><span class="stat-card-label">Total customers</span><span class="stat-icon"><?= savebitesAdminIcon('customers') ?></span></div>
              <strong><?= number_format($customerCount) ?></strong>
              <span class="stat-card-note">Customer accounts</span>
            </article>
          </section>

          <div class="dashboard-grid">
            <section class="premium-panel">
              <div class="panel-heading">
                <div><h2>Restaurant registration activity</h2><p>New restaurant applications over the last six months</p></div>
                <a class="panel-link" href="restaurants.php?status=all">View restaurants <span aria-hidden="true">↗</span></a>
              </div>
              <div class="chart-frame">
                <svg class="registration-chart" viewBox="0 0 720 225" role="img" aria-labelledby="registration-chart-title registration-chart-desc">
                  <title id="registration-chart-title">Restaurant registrations by month</title>
                  <desc id="registration-chart-desc">Actual restaurant registrations over the six most recent months.</desc>
                  <defs>
                    <linearGradient id="registrationFill" x1="0" x2="0" y1="0" y2="1">
                      <stop offset="0%" stop-color="#e87961" stop-opacity=".24" />
                      <stop offset="100%" stop-color="#e87961" stop-opacity=".015" />
                    </linearGradient>
                  </defs>
                  <?php for ($tick = 0; $tick <= 3; $tick++): ?>
                    <?php
                    $gridY = $chartTop + (($chartBottom - $chartTop) * $tick / 3);
                    $tickValue = (int) round($registrationMaximum * (3 - $tick) / 3);
                    ?>
                    <line class="chart-gridline" x1="43" y1="<?= number_format($gridY, 1, '.', '') ?>" x2="705" y2="<?= number_format($gridY, 1, '.', '') ?>" />
                    <text class="chart-axis-label" x="30" y="<?= number_format($gridY + 3, 1, '.', '') ?>" text-anchor="end"><?= $tickValue ?></text>
                  <?php endfor; ?>
                  <path class="chart-area" d="<?= htmlspecialchars($registrationArea, ENT_QUOTES, 'UTF-8') ?>" />
                  <path class="chart-line" d="<?= htmlspecialchars($registrationLine, ENT_QUOTES, 'UTF-8') ?>" />
                  <?php foreach ($registrationPoints as $point): ?>
                    <circle class="chart-point" cx="<?= number_format($point['x'], 1, '.', '') ?>" cy="<?= number_format($point['y'], 1, '.', '') ?>" r="4.3">
                      <title><?= htmlspecialchars($point['month']['label'], ENT_QUOTES, 'UTF-8') ?>: <?= (int) $point['month']['restaurants'] ?> registrations</title>
                    </circle>
                    <text class="chart-month-label" x="<?= number_format($point['x'], 1, '.', '') ?>" y="207" text-anchor="middle"><?= htmlspecialchars($point['month']['label'], ENT_QUOTES, 'UTF-8') ?></text>
                  <?php endforeach; ?>
                </svg>
              </div>
              <div class="chart-legend"><span class="legend-dot"></span> Restaurant applications <span>·</span> <?= htmlspecialchars($monthStart->format('M Y'), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($periodEnd->modify('-1 month')->format('M Y'), ENT_QUOTES, 'UTF-8') ?></div>
              <?php if ($registrationCountInPeriod === 0): ?>
                <div class="chart-empty-note">No restaurant applications were recorded during this period.</div>
              <?php endif; ?>
            </section>

            <section class="premium-panel">
              <div class="panel-heading">
                <div><h2>Approval statistics</h2><p>Current restaurant application outcomes</p></div>
                <a class="panel-link" href="restaurants.php?status=pending">Review queue <span aria-hidden="true">↗</span></a>
              </div>
              <div class="approval-chart-wrap">
                <svg class="approval-donut" viewBox="0 0 120 120" role="img" aria-labelledby="approval-chart-title">
                  <title id="approval-chart-title">Restaurant approval status distribution</title>
                  <g transform="rotate(-90 60 60)">
                    <circle class="donut-track" cx="60" cy="60" r="48" />
                    <?php foreach ($donutSegments as $segment): ?>
                      <circle
                        class="donut-segment"
                        cx="60"
                        cy="60"
                        r="48"
                        stroke="<?= htmlspecialchars($segment['color'], ENT_QUOTES, 'UTF-8') ?>"
                        stroke-dasharray="<?= $segment['length'] ?> <?= $segment['remaining'] ?>"
                        stroke-dashoffset="-<?= $segment['offset'] ?>"
                      />
                    <?php endforeach; ?>
                  </g>
                  <text class="donut-center-value" x="60" y="59"><?= number_format($approvalTotal) ?></text>
                  <text class="donut-center-label" x="60" y="75">APPLICATIONS</text>
                </svg>
                <div class="approval-legend">
                  <div class="approval-legend-row"><i class="legend-swatch" style="background:#6f9275"></i><span>Approved</span><strong><?= number_format($approvedTotal) ?></strong></div>
                  <div class="approval-legend-row"><i class="legend-swatch" style="background:#e87961"></i><span>Pending</span><strong><?= number_format($pendingTotal) ?></strong></div>
                  <div class="approval-legend-row"><i class="legend-swatch" style="background:#8a7eb4"></i><span>Rejected</span><strong><?= number_format($rejectedTotal) ?></strong></div>
                </div>
              </div>
            </section>
          </div>

          <div class="dashboard-grid equal">
            <section class="premium-panel">
              <div class="panel-heading">
                <div><h2>Monthly platform activity</h2><p>Orders and food listings created in the same period</p></div>
                <span class="filter-count"><?= htmlspecialchars($monthStart->format('M'), ENT_QUOTES, 'UTF-8') ?>–<?= htmlspecialchars($periodEnd->modify('-1 month')->format('M'), ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <div class="monthly-chart" role="img" aria-label="Monthly orders and food listings for the last six months">
                <?php foreach ($periodMonths as $month): ?>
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
                <div class="chart-empty-note">No orders or food listings were recorded during this period.</div>
              <?php endif; ?>
            </section>

            <section class="premium-panel">
              <div class="panel-heading">
                <div><h2>Requests to review</h2><p>The latest restaurant applications awaiting a decision</p></div>
                <a class="panel-link" href="restaurants.php?status=pending">See all <span aria-hidden="true">↗</span></a>
              </div>
              <?php if ($recentPending): ?>
                <div class="recent-list">
                  <?php foreach ($recentPending as $restaurant): ?>
                    <div class="recent-row">
                      <span class="restaurant-avatar"><?= savebitesAdminIcon('restaurant') ?></span>
                      <span class="recent-copy">
                        <strong><?= htmlspecialchars($restaurant['restaurant_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars($restaurant['full_name'], ENT_QUOTES, 'UTF-8') ?> · Application pending</small>
                      </span>
                      <time class="recent-date" datetime="<?= htmlspecialchars(date('Y-m-d', strtotime($restaurant['created_at'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(date('M j', strtotime($restaurant['created_at'])), ENT_QUOTES, 'UTF-8') ?></time>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="empty-state">
                  <?= savebitesAdminIcon('requests') ?>
                  <strong>Nothing waiting for review</strong>
                  <span>New restaurant applications will appear here when submitted.</span>
                </div>
              <?php endif; ?>
            </section>
          </div>

          <section class="premium-panel account-panel" id="account-settings">
            <div class="panel-heading">
              <div><h2>Admin account</h2><p>Your signed-in account details</p></div>
              <form method="post" action="../logout.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesAuthCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
                <button class="btn outline small" type="submit">Log out</button>
              </form>
            </div>
            <div class="account-details">
              <div class="account-detail"><span>Full name</span><strong><?= htmlspecialchars((string) ($adminProfile['full_name'] ?? $adminName), ENT_QUOTES, 'UTF-8') ?></strong></div>
              <div class="account-detail"><span>Email</span><strong><?= htmlspecialchars($adminEmail !== '' ? $adminEmail : 'Not available', ENT_QUOTES, 'UTF-8') ?></strong></div>
              <div class="account-detail"><span>Access</span><strong>Administrator</strong></div>
            </div>
          </section>
        </main>
      </div>
    </div>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>