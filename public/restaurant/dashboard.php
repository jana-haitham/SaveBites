<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';
savebitesRequireApprovedRestaurant($pdo);

$restaurant = savebitesApprovedRestaurant($pdo);
if (!is_array($restaurant)) {
    http_response_code(403);
    exit('An active, approved restaurant account is required to view this dashboard.');
}
$restaurantId = (int) $restaurant['restaurant_id'];

$offerCountStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM food_items
     WHERE restaurant_id = ? AND status = 'available' AND quantity > 0
       AND expiry_time > NOW() AND deleted_at IS NULL"
);
$offerCountStmt->execute([$restaurantId]);
$activeOfferCount = (int) $offerCountStmt->fetchColumn();

$orderStatsStmt = $pdo->prepare(
    "SELECT COUNT(*) AS all_orders,
            COALESCE(SUM(order_status IN ('pending', 'preparing', 'ready')), 0) AS incoming_orders,
            COALESCE(SUM(total_amount), 0) AS order_value
     FROM orders
     WHERE restaurant_id = ?"
);
$orderStatsStmt->execute([$restaurantId]);
$orderStats = $orderStatsStmt->fetch() ?: [];

$rescuedStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(oi.quantity), 0)
     FROM order_items oi
     INNER JOIN orders o ON o.order_id = oi.order_id
     WHERE o.restaurant_id = ? AND o.order_status = 'completed'"
);
$rescuedStmt->execute([$restaurantId]);
$rescuedItems = (int) $rescuedStmt->fetchColumn();

$recentOffersStmt = $pdo->prepare(
    "SELECT food_name, discounted_price, quantity,
            CASE
                WHEN expiry_time <= NOW() THEN 'expired'
                WHEN quantity <= 0 OR status = 'sold_out' THEN 'sold_out'
                WHEN status = 'available' THEN 'available'
                ELSE status
            END AS availability_status
     FROM food_items
     WHERE restaurant_id = ? AND deleted_at IS NULL
     ORDER BY created_at DESC, food_id DESC
     LIMIT 5"
);
$recentOffersStmt->execute([$restaurantId]);
$recentOffers = $recentOffersStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Restaurant dashboard | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="../assets/css/pages/restaurant/dashboard.css"
    />
    <link rel="stylesheet" href="../assets/css/role-themes.css" />
      <link rel="icon" type="image/png" href="../assets/img/logo.png" />
    <link rel="stylesheet" href="../assets/css/responsive-modern.css" />
</head>
  <body data-user-theme="restaurant">
    <header class="topbar">
      <a class="brand" href="../index.php"
        ><img
          class="brand-mark"
          src="../assets/img/logo.png"
          alt="SaveBites logo"
        /><span>SaveBites</span></a
      >
      <?php
      $navigationRoot = '../';
      require __DIR__ . '/../customer/_nav.php';
      ?>
    </header>
    <div class="page-layout">
      <aside class="page-sidebar">
        <div class="side-brand">
          <img src="../assets/img/logo.png" alt="SaveBites logo" /><span
            >SaveBites</span
          >
        </div>
        <div class="side-label">WORKSPACE</div>
        <a class="active" href="dashboard.php"><span>⌂</span> Overview</a
        ><a href="offers.php"><span>♧</span> My food offers</a
        ><a href="addOffer.php"><span>＋</span> Add new offer</a
        ><a href="orders.php"><span>▤</span> Incoming orders</a
        ><a href="profile.php"><span>○</span> Restaurant profile</a>
        <div class="side-bottom">
          <a href="../index.php">↩ Back to website</a>
        </div>
      </aside>
      <main class="page-main">
        <div class="main-top">
          <div>
            <h1>Restaurant overview</h1>
            <div class="sub">A simpler way to rescue your surplus.</div>
          </div>
          <span class="eyebrow"
            ><span class="dot"></span> RESTAURANT PORTAL</span
          >
        </div>
        <div class="page-content">
          <div class="stat-grid">
            <div class="stat">
              <small>ACTIVE OFFERS</small><strong><?= number_format($activeOfferCount) ?></strong
              ><em>Marketplace listings</em>
            </div>
            <div class="stat">
              <small>INCOMING ORDERS</small><strong><?= number_format((int) ($orderStats['incoming_orders'] ?? 0)) ?></strong
              ><em>Orders to prepare</em>
            </div>
            <div class="stat">
              <small>ITEMS RESCUED</small><strong><?= number_format($rescuedItems) ?></strong><em>Meals completed</em>
            </div>
            <div class="stat">
              <small>ORDER VALUE</small><strong>EGP <?= number_format((float) ($orderStats['order_value'] ?? 0), 2) ?></strong
              ><em>All orders recorded</em>
            </div>
          </div>
          <section class="panel">
            <div class="panel-head">
              <h3>Today's offers</h3>
              <a class="btn primary small" href="addOffer.php"
                >＋ Add offer</a
              >
            </div>
            <div class="table-scroll">
              <table class="table">
                <thead>
                  <tr>
                    <th>OFFER</th>
                    <th>PRICE</th>
                    <th>QUANTITY</th>
                    <th>STATUS</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentOffers as $offer): ?>
                    <?php $availability = (string) $offer['availability_status']; ?>
                    <tr>
                      <td><?= htmlspecialchars((string) $offer['food_name'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td>EGP <?= number_format((float) $offer['discounted_price'], 2) ?></td>
                      <td><?= number_format((int) $offer['quantity']) ?></td>
                      <td><span class="status <?= $availability === 'expired' || $availability === 'sold_out' ? 'gray' : '' ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $availability)), ENT_QUOTES, 'UTF-8') ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if ($recentOffers === []): ?>
                    <tr><td colspan="4">No food offers yet. Add your first offer to appear in the marketplace.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </section>
        </div>
      </main>
    </div>
<script src="../assets/js/back-button.js" defer></script>
</body>
</html>




