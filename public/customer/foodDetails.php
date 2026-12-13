<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';
require_once __DIR__ . '/../../config/customer_cart.php';

$navigationRole = savebitesCurrentRole($pdo);
$foodIdInput = $_GET['foodId'] ?? '';
$foodId = is_string($foodIdInput) && ctype_digit($foodIdInput) && (int) $foodIdInput > 0
    ? (int) $foodIdInput
    : null;
$results = $foodId === null
    ? []
    : savebitesAvailableFoodOffers($pdo, null, 1, $foodId);
$offer = $results[0] ?? null;

$cartNotice = $_SESSION['cart_notice'] ?? null;
unset($_SESSION['cart_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    savebitesRequireRole('customer');
    if ($navigationRole !== 'customer') {
        header('Location: ../login.php');
        exit;
    }

    $postedFoodId = filter_var(
        $_POST['food_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $postedQuantity = filter_var(
        $_POST['quantity'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
    );

    if (!savebitesCartCsrfIsValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $cartNotice = ['type' => 'error', 'message' => 'Your session expired. Refresh the page and try again.'];
    } elseif ($postedFoodId === false || $postedQuantity === false || $postedFoodId !== $foodId) {
        http_response_code(400);
        $cartNotice = ['type' => 'error', 'message' => 'The selected offer or quantity is invalid.'];
    } else {
        $currentOffer = savebitesAvailableFoodOffers($pdo, null, 1, $postedFoodId)[0] ?? null;
        if (!is_array($currentOffer)) {
            http_response_code(409);
            $cartNotice = ['type' => 'error', 'message' => 'This offer is no longer available.'];
        } else {
            $cart = savebitesCustomerCart();
            $newQuantity = ($cart[$postedFoodId] ?? 0) + $postedQuantity;
            if (!isset($cart[$postedFoodId]) && count($cart) >= 50) {
                http_response_code(409);
                $cartNotice = ['type' => 'error', 'message' => 'Your cart can contain up to 50 different offers.'];
            } elseif ($newQuantity > (int) $currentOffer['quantity']) {
                http_response_code(409);
                $cartNotice = ['type' => 'error', 'message' => 'There is not enough stock for that quantity.'];
            } else {
                $cart[$postedFoodId] = $newQuantity;
                $_SESSION['savebites_customer_cart'] = $cart;
                $_SESSION['cart_notice'] = ['type' => 'success', 'message' => 'Offer added to your cart.'];
                header('Location: cart.php');
                exit;
            }
        }
    }
}

if (!is_array($offer)) {
    http_response_code(404);
}

$expiryDate = is_array($offer)
    ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', (string) $offer['expiry_time'])
    : false;
$originalPrice = is_array($offer) ? (float) $offer['original_price'] : 0.0;
$discountPercent = $originalPrice > 0
    ? (int) round((1 - (float) $offer['discounted_price'] / $originalPrice) * 100)
    : 0;
$restaurantAddress = is_array($offer)
    ? trim((string) ($offer['restaurant_address'] ?? ''))
    : '';
$restaurantMapUrl = $restaurantAddress !== ''
    ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($restaurantAddress)
    : null;
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= is_array($offer) ? htmlspecialchars((string) $offer['food_name'], ENT_QUOTES, 'UTF-8') : 'Offer unavailable' ?> | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="../assets/css/pages/customer/offers.css" />
      <link rel="stylesheet" href="../assets/css/role-themes.css" />
      <link rel="icon" type="image/png" href="../assets/img/logo.png" />
    <style>
      /* Food Details page – no sidebar, full-width content */
      .page-layout {
        display: block;
        min-height: calc(100vh - 76px);
        background: var(--cream, #f7f5ed);
      }
      .page-sidebar { display: none !important; }
      .page-main {
        width: 100%;
        max-width: 1180px;
        margin: 0 auto;
        padding: 32px clamp(18px, 4vw, 54px);
        min-width: 0;
      }
    </style>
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

    <div class="page-layout page-layout-full">
      <main class="page-main">
        <div class="main-top">
          <div>
            <a class="back-link" href="offers.php">← Back to offers</a>
            <h1><?= is_array($offer) ? 'Offer details' : 'Offer unavailable' ?></h1>
          </div>
          <span class="eyebrow"><span class="dot"></span> CUSTOMER PORTAL</span>
        </div>

        <div class="page-content">
          <?php if (is_array($cartNotice)): ?>
            <div class="notice <?= htmlspecialchars((string) ($cartNotice['type'] ?? 'error'), ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars((string) ($cartNotice['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>
          <?php if (!is_array($offer)): ?>
            <section class="offer-details unavailable-offer" role="status">
              <div>
                <h2>This offer is no longer available.</h2>
                <p>It may have expired, sold out, or been removed by the restaurant.</p>
                <a class="btn primary" href="offers.php">Browse available offers</a>
              </div>
            </section>
          <?php else: ?>
          <section class="offer-details">
            <div class="offer-details-image">
              <img
                id="detailImage"
                src="<?= htmlspecialchars(savebitesFoodImageUrl(is_string($offer['image']) ? $offer['image'] : null, '../'), ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars((string) $offer['food_name'], ENT_QUOTES, 'UTF-8') ?>"
              />
              <span class="discount" id="detailDiscount"><?= $discountPercent ?>% OFF</span>
            </div>

            <div class="offer-details-info">
              <div class="offer-kicker">FOOD RESCUE · LOCAL OFFER</div>
              <h2 id="detailName"><?= htmlspecialchars((string) $offer['food_name'], ENT_QUOTES, 'UTF-8') ?></h2>

              <div class="detail-prices">
                <strong id="detailPrice">EGP <?= number_format((float) $offer['discounted_price'], 2) ?></strong>
                <del id="detailOldPrice">EGP <?= number_format($originalPrice, 2) ?></del>
              </div>

              <p class="offer-description" id="detailDescription"><?= nl2br(htmlspecialchars((string) $offer['description'], ENT_QUOTES, 'UTF-8')) ?></p>

              <div class="offer-meta">
                <div><small>Offer expires</small><strong id="detailPickup"><?= $expiryDate ? htmlspecialchars($expiryDate->format('M j, Y · g:i A'), ENT_QUOTES, 'UTF-8') : 'See restaurant' ?></strong></div>
                <div><small>Available</small><strong id="detailAvailable"><?= (int) $offer['quantity'] ?> left</strong></div>
                <div><small>Discount</small><strong><?= $discountPercent ?>% off</strong></div>
              </div>
              <div class="offer-restaurant-location">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M19 10.2c0 5.2-7 10.3-7 10.3S5 15.4 5 10.2a7 7 0 1 1 14 0Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                  <circle cx="12" cy="10" r="2.2" stroke="currentColor" stroke-width="1.7"/>
                </svg>
                <div class="offer-restaurant-location-copy">
                  <div class="offer-restaurant-location-heading">
                    <strong><?= htmlspecialchars((string) $offer['restaurant_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                  <?php if ($restaurantMapUrl !== null): ?>
                    <a class="offer-restaurant-map-label" href="<?= htmlspecialchars($restaurantMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">View on Google Maps</a>
                  <?php endif; ?>
                  </div>
                  <span class="offer-restaurant-address" title="<?= htmlspecialchars($restaurantAddress !== '' ? $restaurantAddress : 'Location unavailable', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($restaurantAddress !== '' ? $restaurantAddress : 'Location unavailable', ENT_QUOTES, 'UTF-8') ?></span>
                </div>
              </div>
              <?php if (is_string($offer['pickup_instructions']) && trim($offer['pickup_instructions']) !== ''): ?>
                <p class="offer-pickup-instructions"><strong>Pickup instructions:</strong> <?= nl2br(htmlspecialchars((string) $offer['pickup_instructions'], ENT_QUOTES, 'UTF-8')) ?></p>
              <?php endif; ?>

              <?php if ($navigationRole === 'customer'): ?>
                <form method="post" action="foodDetails.php?foodId=<?= (int) $offer['food_id'] ?>">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesCartCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
                  <input type="hidden" name="food_id" value="<?= (int) $offer['food_id'] ?>" />
                  <input type="hidden" name="quantity" id="detailQuantityInput" value="1" />
                  <div class="quantity-picker">
                    <button class="quantity-btn" type="button" data-quantity="-1" aria-label="Decrease quantity">−</button>
                    <strong id="detailQuantity" aria-live="polite">1</strong>
                    <button class="quantity-btn" type="button" data-quantity="1" aria-label="Increase quantity">+</button>
                  </div>
                  <button
                    class="btn primary detail-cart-btn"
                    type="submit"
                    data-max-quantity="<?= (int) $offer['quantity'] ?>"
                    data-unit-price="<?= htmlspecialchars((string) $offer['discounted_price'], ENT_QUOTES, 'UTF-8') ?>"
                  >Add to cart · EGP <?= number_format((float) $offer['discounted_price'], 2) ?></button>
                </form>
              <?php else: ?>
                <a class="btn primary detail-cart-btn" href="../login.php">Sign in to add to cart</a>
              <?php endif; ?>
            </div>
          </section>
          <?php endif; ?>
        </div>
      </main>
    </div>

    <div id="toastRoot"></div>
    <script type="module" src="../assets/js/pages/customer/foodDetails.js"></script>
  </body>
</html>



