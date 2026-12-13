<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
savebitesRequireRole('admin');

if (empty($_SESSION['restaurant_approval_csrf'])) {
    $_SESSION['restaurant_approval_csrf'] = bin2hex(random_bytes(32));
}

$feedback = $_SESSION['restaurant_approval_feedback'] ?? null;
unset($_SESSION['restaurant_approval_feedback']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    $restaurantId = filter_var(
        $_POST['restaurant_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $reasonInput = $_POST['rejection_reason'] ?? '';
    $reason = is_string($reasonInput) ? trim($reasonInput) : '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['restaurant_approval_csrf'], $csrfToken)
    ) {
        $feedback = ['type' => 'error', 'text' => 'Your session token expired. Refresh and try again.'];
    } elseif (!is_string($reasonInput)) {
        $feedback = ['type' => 'error', 'text' => 'The rejection reason must be plain text.'];
    } elseif (!in_array($action, ['approve', 'reject'], true) || $restaurantId === false) {
        $feedback = ['type' => 'error', 'text' => 'The approval request was invalid.'];
    } elseif (strlen($reason) > 5000) {
        $feedback = ['type' => 'error', 'text' => 'The rejection reason must be 5,000 characters or fewer.'];
    } else {
        try {
            if ($action === 'approve') {
                $update = $pdo->prepare(
                    "UPDATE restaurants
                     SET approval_status = 'approved',
                         approved_at = CURRENT_TIMESTAMP,
                         rejection_reason = NULL
                     WHERE restaurant_id = ? AND approval_status = 'pending'"
                );
                $update->execute([$restaurantId]);
            } else {
                $update = $pdo->prepare(
                    "UPDATE restaurants
                     SET approval_status = 'rejected',
                         approved_at = NULL,
                         rejection_reason = ?
                     WHERE restaurant_id = ? AND approval_status = 'pending'"
                );
                $update->execute([$reason !== '' ? $reason : null, $restaurantId]);
            }

            $feedback = $update->rowCount() === 1
                ? [
                    'type' => 'success',
                    'text' => $action === 'approve'
                        ? 'Restaurant approved. Its owner can now access the restaurant portal.'
                        : 'Restaurant rejected.',
                ]
                : ['type' => 'error', 'text' => 'That request is no longer pending or could not be found.'];
        } catch (PDOException $exception) {
            error_log('Restaurant approval update failed: ' . $exception->getMessage());
            $feedback = ['type' => 'error', 'text' => 'The request could not be updated. Please try again.'];
        }
    }

    $_SESSION['restaurant_approval_feedback'] = $feedback;
    header('Location: restaurants.php?status=pending');
    exit;
}

$statusInput = $_GET['status'] ?? 'all';
$allowedStatuses = ['all', 'pending', 'approved', 'rejected'];
$status = is_string($statusInput) && in_array($statusInput, $allowedStatuses, true)
    ? $statusInput
    : 'all';
$searchInput = $_GET['search'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';

$statusCounts = $pdo->query(
    "SELECT COUNT(*) AS all_count,
            COALESCE(SUM(approval_status = 'pending'), 0) AS pending_count,
            COALESCE(SUM(approval_status = 'approved'), 0) AS approved_count,
            COALESCE(SUM(approval_status = 'rejected'), 0) AS rejected_count
     FROM restaurants"
)->fetch();
$adminPendingCount = (int) $statusCounts['pending_count'];
$adminActivePage = $status === 'pending' ? 'requests' : 'restaurants';

$conditions = [];
$parameters = [];
if ($status !== 'all') {
    $conditions[] = 'r.approval_status = ?';
    $parameters[] = $status;
}
if ($search !== '') {
    $conditions[] = '(r.restaurant_name LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR r.phone_number LIKE ? OR r.address LIKE ?)';
    $searchPattern = '%' . $search . '%';
    array_push($parameters, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern);
}
$whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$restaurantsStmt = $pdo->prepare(
    "SELECT r.restaurant_id, r.restaurant_name, r.description, r.phone_number,
            r.address, r.pickup_instructions, r.approval_status, r.approved_at,
            r.rejection_reason, r.created_at, u.full_name, u.email, u.phone AS owner_phone
     FROM restaurants r
     JOIN users u ON u.user_id = r.user_id
     {$whereSql}
     ORDER BY r.created_at DESC"
);
$restaurantsStmt->execute($parameters);
$restaurants = $restaurantsStmt->fetchAll();

$filterLabels = [
    'all' => 'All restaurants',
    'pending' => 'Restaurant requests',
    'approved' => 'Approved restaurants',
    'rejected' => 'Rejected restaurants',
];
$pageTitle = $filterLabels[$status];
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="../assets/css/pages/admin/restaurants.css" />
    <link rel="stylesheet" href="../assets/css/pages/admin/premium-admin.css" />
    <link rel="stylesheet" href="../assets/css/role-themes.css" />
    <link rel="icon" type="image/png" href="../assets/img/logo.png" />
    <script src="../assets/js/pages/admin/restaurantRequests.js" defer></script>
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
            <span>Restaurant management</span>
          </div>
          <div class="topbar-actions">
            <a class="topbar-storefront" href="../index.php">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7M10 14 21 3"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/></svg>
              <span>View storefront</span>
            </a>
            <div class="topbar-user"><span class="profile-avatar"><?= htmlspecialchars(strtoupper(substr((string) ($_SESSION['full_name'] ?? 'A'), 0, 1)), ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars((string) ($_SESSION['full_name'] ?? 'Administrator'), ENT_QUOTES, 'UTF-8') ?></span></div>
          </div>
        </header>
        <main class="admin-content">
          <section class="page-heading">
            <div>
              <span class="page-kicker">Partner network</span>
              <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
              <p>Review restaurant applications and manage the partners on your marketplace.</p>
            </div>
            <div class="heading-date">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16M6 20V9l6-5 6 5v11M9 20v-6h6v6"/></svg>
              <?= number_format((int) $statusCounts['all_count']) ?> total restaurants
            </div>
          </section>

          <?php if ($feedback): ?>
            <div class="notice <?= htmlspecialchars((string) ($feedback['type'] ?? 'error'), ENT_QUOTES, 'UTF-8') ?>" role="status">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <?php if (($feedback['type'] ?? '') === 'success'): ?>
                  <path d="m5 12 4 4L19 6"/>
                  <circle cx="12" cy="12" r="10"/>
                <?php else: ?>
                  <circle cx="12" cy="12" r="10"/>
                  <path d="M12 8v4m0 4h.01"/>
                <?php endif; ?>
              </svg>
              <span><?= htmlspecialchars((string) ($feedback['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          <?php endif; ?>

          <div class="request-toolbar">
            <form class="request-search" method="GET" action="restaurants.php" role="search">
              <input type="hidden" name="status" value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" />
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
              <input type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search restaurants, owners, email..." aria-label="Search restaurant applications" />
              <button type="submit" aria-label="Search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
              </button>
            </form>
            <nav class="filter-tabs" aria-label="Filter restaurant status">
              <?php foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $filterKey => $filterLabel): ?>
                <?php
                $countKey = $filterKey === 'all' ? 'all_count' : $filterKey . '_count';
                $filterQuery = http_build_query(['status' => $filterKey, 'search' => $search]);
                ?>
                <a class="filter-tab <?= $status === $filterKey ? 'is-active' : '' ?>" href="?<?= htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $filterKey ? 'aria-current="page"' : '' ?>>
                  <?= htmlspecialchars($filterLabel, ENT_QUOTES, 'UTF-8') ?>
                  <span class="filter-count"><?= number_format((int) $statusCounts[$countKey]) ?></span>
                </a>
              <?php endforeach; ?>
            </nav>
          </div>

          <div class="request-result-line">
            <span>Showing <?= number_format(count($restaurants)) ?> restaurant<?= count($restaurants) === 1 ? '' : 's' ?><?= $search !== '' ? ' matching your search' : '' ?></span>
            <?php if ($search !== ''): ?>
              <a class="panel-link" href="?<?= htmlspecialchars(http_build_query(['status' => $status]), ENT_QUOTES, 'UTF-8') ?>">Clear search</a>
            <?php endif; ?>
          </div>

          <section class="restaurant-card-grid" aria-label="Restaurant applications">
            <?php foreach ($restaurants as $restaurant): ?>
              <?php
              $restaurantId = (int) $restaurant['restaurant_id'];
              $statusClass = in_array($restaurant['approval_status'], ['pending', 'approved', 'rejected'], true)
                  ? $restaurant['approval_status']
                  : 'pending';
              $registeredAt = strtotime((string) $restaurant['created_at']);
              $registeredLabel = $registeredAt ? date('M j, Y', $registeredAt) : (string) $restaurant['created_at'];
              $restaurantAddress = trim((string) ($restaurant['address'] ?? ''));
              $restaurantMapUrl = $restaurantAddress !== ''
                  ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($restaurantAddress)
                  : null;
              $decisionAt = $restaurant['approval_status'] === 'approved' && $restaurant['approved_at']
                  ? strtotime((string) $restaurant['approved_at'])
                  : false;
              $decisionLabel = $decisionAt ? date('M j, Y', $decisionAt) : '';
              ?>
              <article class="restaurant-card">
                <div class="restaurant-card-top">
                  <span class="restaurant-illustration">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6M9 10h.01M15 10h.01"/><path d="M3 8h18"/></svg>
                  </span>
                  <div class="restaurant-card-heading">
                    <h2><?= htmlspecialchars((string) $restaurant['restaurant_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p>Owned by <?= htmlspecialchars((string) $restaurant['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
                  </div>
                  <span class="status-badge <?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="restaurant-card-info">
                  <div class="restaurant-info-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <span title="<?= htmlspecialchars((string) $restaurant['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $restaurant['email'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <div class="restaurant-info-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.5 2.8a2 2 0 0 1-.6 1.9L7.7 9.7a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 1.9-.6l2.8.5a2 2 0 0 1 1.7 2.6Z"/></svg>
                    <span title="<?= htmlspecialchars((string) $restaurant['phone_number'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $restaurant['phone_number'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <div class="restaurant-info-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    <?php if ($restaurantMapUrl !== null): ?>
                      <span class="restaurant-address-links">
                        <a class="restaurant-address-link" href="<?= htmlspecialchars($restaurantMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" title="<?= htmlspecialchars($restaurantAddress, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($restaurantAddress, ENT_QUOTES, 'UTF-8') ?></a>
                        <a class="restaurant-map-link" href="<?= htmlspecialchars($restaurantMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">View on Google Maps</a>
                      </span>
                    <?php else: ?>
                      <span>Location unavailable</span>
                    <?php endif; ?>
                  </div>
                  <div class="restaurant-info-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <span>Registered <?= htmlspecialchars($registeredLabel, ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                </div>
                <div class="restaurant-card-footer">
                  <span class="registration-date"><?= $decisionLabel !== '' ? 'Approved ' . htmlspecialchars($decisionLabel, ENT_QUOTES, 'UTF-8') : ($statusClass === 'pending' ? 'Awaiting admin review' : ($statusClass === 'approved' ? 'Application approved' : 'Application rejected')) ?></span>
                  <div class="card-actions">
                    <button class="admin-button details" type="button" data-open-details data-restaurant-id="<?= $restaurantId ?>">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                      View details
                    </button>
                    <?php if ($statusClass === 'pending'): ?>
                      <button class="admin-button approve" type="button" data-decision="approve" data-restaurant-id="<?= $restaurantId ?>" data-restaurant-name="<?= htmlspecialchars((string) $restaurant['restaurant_name'], ENT_QUOTES, 'UTF-8') ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                        Accept
                      </button>
                      <button class="admin-button reject" type="button" data-decision="reject" data-restaurant-id="<?= $restaurantId ?>" data-restaurant-name="<?= htmlspecialchars((string) $restaurant['restaurant_name'], ENT_QUOTES, 'UTF-8') ?>">
                        Reject
                      </button>
                    <?php endif; ?>
                  </div>
                </div>

                <div
                  hidden
                  data-restaurant-details="<?= $restaurantId ?>"
                  data-name="<?= htmlspecialchars((string) $restaurant['restaurant_name'], ENT_QUOTES, 'UTF-8') ?>"
                  data-status="<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"
                  data-owner="<?= htmlspecialchars((string) $restaurant['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                  data-email="<?= htmlspecialchars((string) $restaurant['email'], ENT_QUOTES, 'UTF-8') ?>"
                  data-owner-phone="<?= htmlspecialchars((string) ($restaurant['owner_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                  data-restaurant-phone="<?= htmlspecialchars((string) $restaurant['phone_number'], ENT_QUOTES, 'UTF-8') ?>"
                  data-address="<?= htmlspecialchars($restaurantAddress, ENT_QUOTES, 'UTF-8') ?>"
                  data-map-url="<?= htmlspecialchars($restaurantMapUrl ?? '', ENT_QUOTES, 'UTF-8') ?>"
                  data-description="<?= htmlspecialchars((string) ($restaurant['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                  data-pickup="<?= htmlspecialchars((string) ($restaurant['pickup_instructions'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                  data-created="<?= htmlspecialchars($registeredLabel, ENT_QUOTES, 'UTF-8') ?>"
                  data-approved="<?= htmlspecialchars($decisionLabel, ENT_QUOTES, 'UTF-8') ?>"
                  data-reason="<?= htmlspecialchars((string) ($restaurant['rejection_reason'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                ></div>
              </article>
            <?php endforeach; ?>
            <?php if (!$restaurants): ?>
              <div class="no-results">
                <?= savebitesAdminIcon('restaurant') ?>
                <strong><?= $search !== '' ? 'No matching restaurants' : 'No restaurants in this view yet' ?></strong>
                <p><?= $search !== '' ? 'Try another restaurant name, owner, email, phone, or address.' : 'Restaurant applications and their review status will appear here.' ?></p>
              </div>
            <?php endif; ?>
          </section>
        </main>
      </div>
    </div>

    <dialog class="premium-dialog" id="restaurant-details-dialog" aria-labelledby="details-title">
      <div class="dialog-content">
        <div class="dialog-top">
          <div><h2 id="details-title">Restaurant details</h2><p>Application profile and review history</p></div>
          <button class="dialog-close" type="button" data-close-dialog aria-label="Close details">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>
          </button>
        </div>
        <div class="details-hero">
          <span class="restaurant-illustration">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6M9 10h.01M15 10h.01"/><path d="M3 8h18"/></svg>
          </span>
          <span class="details-hero-copy"><strong id="details-name"></strong><small>Restaurant application · <span id="details-status" class="status-badge"></span></small></span>
        </div>
        <section class="details-section">
          <h3>Owner information</h3>
          <div class="details-grid">
            <div class="details-field"><span>Owner</span><p id="details-owner"></p></div>
            <div class="details-field"><span>Email</span><p id="details-email"></p></div>
            <div class="details-field"><span>Owner phone</span><p id="details-owner-phone"></p></div>
            <div class="details-field"><span>Restaurant phone</span><p id="details-restaurant-phone"></p></div>
          </div>
        </section>
        <section class="details-section">
          <h3>Restaurant profile</h3>
          <div class="details-grid">
            <div class="details-field wide">
              <span>Address</span>
              <p class="details-address-value">
                <a id="details-address" target="_blank" rel="noopener noreferrer"></a>
                <a id="details-address-map" class="details-map-link" target="_blank" rel="noopener noreferrer">View on Google Maps</a>
              </p>
            </div>
            <div class="details-field wide"><span>Description</span><p id="details-description"></p></div>
            <div class="details-field wide"><span>Pickup instructions</span><p id="details-pickup"></p></div>
          </div>
        </section>
        <section class="details-section">
          <h3>Approval history</h3>
          <div class="approval-history">
            <div class="history-event"><span class="history-marker"></span><span>Application submitted <strong id="details-created"></strong></span></div>
            <div class="history-event"><span class="history-marker"></span><span id="details-history-status"></span></div>
          </div>
          <p class="history-reason" id="details-reason" hidden></p>
        </section>
        <div class="dialog-actions" id="details-actions" hidden>
          <button class="admin-button details" type="button" data-close-dialog>Close</button>
          <button class="admin-button reject" type="button" data-details-decision="reject">Reject</button>
          <button class="admin-button approve" type="button" data-details-decision="approve">Accept</button>
        </div>
      </div>
    </dialog>

    <dialog class="premium-dialog" id="decision-dialog" aria-labelledby="decision-title">
      <form class="dialog-content" method="POST" action="restaurants.php">
        <div class="dialog-top">
          <div><h2 id="decision-title">Confirm decision</h2><p id="decision-subtitle"></p></div>
          <button class="dialog-close" type="button" data-close-dialog aria-label="Close confirmation">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>
          </button>
        </div>
        <div class="decision-warning">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
          <span id="decision-message"></span>
        </div>
        <div class="reason-field" id="rejection-reason-field" hidden>
          <label for="rejection-reason">Rejection reason <span>(optional)</span></label>
          <textarea id="rejection-reason" name="rejection_reason" maxlength="5000" placeholder="Share a helpful explanation with the restaurant owner"></textarea>
        </div>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['restaurant_approval_csrf'], ENT_QUOTES, 'UTF-8') ?>" />
        <input type="hidden" name="restaurant_id" id="decision-restaurant-id" value="" />
        <input type="hidden" name="action" id="decision-action" value="" />
        <div class="dialog-actions">
          <button class="admin-button cancel" type="button" data-close-dialog>Cancel</button>
          <button class="admin-button confirm-approve" type="submit" id="decision-submit">Confirm approval</button>
        </div>
      </form>
    </dialog>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>