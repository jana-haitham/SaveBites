<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';

savebitesRequireRole('admin');
$adminActivePage = 'listings';
$adminPendingCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM restaurants WHERE approval_status = 'pending'"
)->fetchColumn();

$notice = $_SESSION['admin_offer_notice'] ?? null;
unset($_SESSION['admin_offer_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $foodId = filter_var(
        $_POST['food_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if (!savebitesOfferCsrfIsValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $notice = ['type' => 'error', 'message' => 'Your session expired. Refresh the page and try again.'];
    } elseif ($foodId === false) {
        http_response_code(400);
        $notice = ['type' => 'error', 'message' => 'The selected listing is invalid.'];
    } else {
        $removeStmt = $pdo->prepare(
            'UPDATE food_items SET deleted_at = NOW() WHERE food_id = ? AND deleted_at IS NULL'
        );
        $removeStmt->execute([$foodId]);
        $_SESSION['admin_offer_notice'] = [
            'type' => $removeStmt->rowCount() === 1 ? 'success' : 'error',
            'message' => $removeStmt->rowCount() === 1
                ? 'The food listing was removed from the marketplace.'
                : 'That listing was already removed or could not be found.',
        ];
        header('Location: offers.php');
        exit;
    }
}

$searchInput = $_GET['q'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$search = function_exists('mb_substr') ? mb_substr($search, 0, 150, 'UTF-8') : substr($search, 0, 150);
$statusInput = $_GET['status'] ?? 'all';
$statusFilter = is_string($statusInput) && in_array($statusInput, ['all', 'available', 'sold_out', 'expired'], true)
    ? $statusInput
    : 'all';

$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'available' AND quantity > 0 AND expiry_time > NOW()), 0) AS available,
            COALESCE(SUM(quantity <= 0 OR status = 'sold_out'), 0) AS sold_out,
            COALESCE(SUM(expiry_time <= NOW()), 0) AS expired
     FROM food_items
     WHERE deleted_at IS NULL"
)->fetch() ?: [];

$conditions = ['f.deleted_at IS NULL'];
$parameters = [];
if ($search !== '') {
    $conditions[] = '(f.food_name LIKE ? OR r.restaurant_name LIKE ? OR u.full_name LIKE ?)';
    $term = '%' . $search . '%';
    array_push($parameters, $term, $term, $term);
}
if ($statusFilter === 'available') {
    $conditions[] = "f.status = 'available' AND f.quantity > 0 AND f.expiry_time > NOW()";
} elseif ($statusFilter === 'sold_out') {
    $conditions[] = "(f.quantity <= 0 OR f.status = 'sold_out')";
} elseif ($statusFilter === 'expired') {
    $conditions[] = 'f.expiry_time <= NOW()';
}

$listingsStmt = $pdo->prepare(
    "SELECT f.food_id, f.food_name, f.image, f.original_price, f.discounted_price,
            f.quantity, f.expiry_time, f.status, r.restaurant_name, r.approval_status,
            u.full_name AS owner_name,
            CASE
                WHEN f.expiry_time <= NOW() THEN 'expired'
                WHEN f.quantity <= 0 OR f.status = 'sold_out' THEN 'sold_out'
                WHEN f.status = 'available' THEN 'available'
                ELSE f.status
            END AS display_status
     FROM food_items f
     LEFT JOIN restaurants r ON r.restaurant_id = f.restaurant_id
     LEFT JOIN users u ON u.user_id = r.user_id
     WHERE " . implode(' AND ', $conditions) . '
     ORDER BY f.created_at DESC, f.food_id DESC
     LIMIT 200'
);
$listingsStmt->execute($parameters);
$listings = $listingsStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Food listings | SaveBites Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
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
            <span>Food Listings</span>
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
              <h1>Food Listings</h1>
              <p>Review live offers, stock, expiry, and restaurant ownership across the marketplace.</p>
            </div>
            <div class="heading-date">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
              Updated <?= htmlspecialchars(date('F j, Y'), ENT_QUOTES, 'UTF-8') ?>
            </div>
          </section>

          <section class="stat-grid admin-listing-stats" aria-label="Food listing statistics">
            <article class="stat-card is-coral"><div class="stat-card-top"><span class="stat-card-label">Total listings</span><span class="stat-icon"><?= savebitesAdminIcon('listings') ?></span></div><strong><?= number_format((int) ($stats['total'] ?? 0)) ?></strong><span class="stat-card-note">Active records in the database</span></article>
            <article class="stat-card is-sage"><div class="stat-card-top"><span class="stat-card-label">Available</span><span class="stat-icon"><?= savebitesAdminIcon('overview') ?></span></div><strong><?= number_format((int) ($stats['available'] ?? 0)) ?></strong><span class="stat-card-note">In stock and not expired</span></article>
            <article class="stat-card is-lavender"><div class="stat-card-top"><span class="stat-card-label">Sold out</span><span class="stat-icon"><?= savebitesAdminIcon('orders') ?></span></div><strong><?= number_format((int) ($stats['sold_out'] ?? 0)) ?></strong><span class="stat-card-note">No remaining quantity</span></article>
            <article class="stat-card is-terracotta"><div class="stat-card-top"><span class="stat-card-label">Expired</span><span class="stat-icon"><?= savebitesAdminIcon('reports') ?></span></div><strong><?= number_format((int) ($stats['expired'] ?? 0)) ?></strong><span class="stat-card-note">Past the pickup deadline</span></article>
          </section>

          <?php if (is_array($notice)): ?>
            <div class="admin-feedback <?= htmlspecialchars((string) ($notice['type'] ?? 'error'), ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars((string) ($notice['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <section class="premium-panel">
            <div class="panel-heading">
              <div><h2>Marketplace listings</h2><p>Showing <?= number_format(count($listings)) ?> listings from the database, up to 200 at a time.</p></div>
            </div>
            <form class="listing-filters" method="get" action="offers.php">
              <label class="sr-only" for="listing-search">Search listings</label>
              <input id="listing-search" type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search food, restaurant, or owner" />
              <label class="sr-only" for="listing-status">Filter by availability</label>
              <select id="listing-status" name="status">
                <?php foreach (['all' => 'All statuses', 'available' => 'Available', 'sold_out' => 'Sold out', 'expired' => 'Expired'] as $value => $label): ?>
                  <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $statusFilter === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
              <button class="admin-filter-button" type="submit">Apply filters</button>
            </form>

            <?php if ($listings): ?>
              <div class="admin-table-scroll">
                <table class="admin-data-table">
                  <thead><tr><th scope="col">Listing</th><th scope="col">Restaurant / owner</th><th scope="col">Price</th><th scope="col">Quantity</th><th scope="col">Expiry</th><th scope="col">Availability</th><th scope="col">Action</th></tr></thead>
                  <tbody>
                    <?php foreach ($listings as $listing): ?>
                      <?php
                      $displayStatus = (string) $listing['display_status'];
                      $statusClass = match ($displayStatus) {
                          'available' => 'is-complete',
                          'expired', 'sold_out' => 'is-cancelled',
                          default => 'is-pending',
                      };
                      $expiryText = date('M j, Y · g:i A', strtotime((string) $listing['expiry_time']));
                      ?>
                      <tr>
                        <td>
                          <div class="listing-name-cell">
                            <img src="<?= htmlspecialchars(savebitesFoodImageUrl(is_string($listing['image']) ? $listing['image'] : null, '../'), ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" />
                            <strong><?= htmlspecialchars((string) $listing['food_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                          </div>
                        </td>
                        <td>
                          <?= htmlspecialchars((string) ($listing['restaurant_name'] ?? 'Restaurant unavailable'), ENT_QUOTES, 'UTF-8') ?>
                          <span class="table-subtext"><?= htmlspecialchars((string) ($listing['owner_name'] ?? 'Owner unavailable'), ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td><strong class="order-total">EGP <?= number_format((float) $listing['discounted_price'], 2) ?></strong><span class="table-subtext">Was EGP <?= number_format((float) $listing['original_price'], 2) ?></span></td>
                        <td><?= number_format((int) $listing['quantity']) ?></td>
                        <td><?= htmlspecialchars($expiryText, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="order-status <?= $statusClass ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $displayStatus)), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                          <form method="post" action="offers.php" onsubmit="return confirm('Remove this listing from the marketplace?')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesOfferCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
                            <input type="hidden" name="food_id" value="<?= (int) $listing['food_id'] ?>" />
                            <button class="listing-remove-button" type="submit">Remove</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="empty-state order-empty-state">
                <?= savebitesAdminIcon('listings') ?>
                <strong>No listings found</strong>
                <span>Try changing the search or status filter.</span>
              </div>
            <?php endif; ?>
          </section>
        </main>
      </div>
    </div>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>
