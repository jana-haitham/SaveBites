<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';
require_once __DIR__ . '/../../config/customer_cart.php';
require_once __DIR__ . '/../../config/payment.php';
require_once __DIR__ . '/../../config/paymob_service.php';

savebitesRequireRole('customer');
$navigationRole = savebitesCurrentRole($pdo);

if ($navigationRole !== 'customer') {
    unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role']);
    header('Location: ../login.php');
    exit;
}

$error = '';
$cart  = savebitesCustomerCart();

/* ─────────────────────────────────────────────────────────────────────────────
   POST – place order
   ───────────────────────────────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedMethod  = $_POST['payment_method'] ?? '';
    $paymentMethod = in_array($postedMethod, ['cash', 'online'], true) ? $postedMethod : '';

    if (!savebitesCartCsrfIsValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Your session expired. Refresh the page and try again.';

    } elseif ($paymentMethod === '') {
        http_response_code(400);
        $error = 'Please choose a payment method before placing your order.';

    } elseif ($paymentMethod === 'online' && !savebitesPaymentConfigured()) {
        $error = 'Online payment is not available yet. Please use Cash on Pickup, '
               . 'or contact the site administrator to configure Paymob credentials.';

    } elseif ($cart === []) {
        $error = 'Your cart is empty.';

    } else {
        try {
            $pdo->beginTransaction();

            /* ── Validate every cart item under a row lock ── */
            $restaurantOrders = [];

            foreach ($cart as $foodId => $quantity) {
                $offerStmt = $pdo->prepare(
                    "SELECT f.food_id, f.restaurant_id, f.food_name,
                            f.discounted_price, f.quantity
                     FROM food_items f
                     INNER JOIN restaurants r ON r.restaurant_id = f.restaurant_id
                     WHERE f.food_id      = ?
                       AND f.status       = 'available'
                       AND f.quantity    >= ?
                       AND f.expiry_time  > NOW()
                       AND f.deleted_at  IS NULL
                       AND r.approval_status = 'approved'
                       AND r.is_active   = 1
                     FOR UPDATE"
                );
                $offerStmt->execute([(int) $foodId, (int) $quantity]);
                $offer = $offerStmt->fetch();

                if (!is_array($offer)) {
                    throw new DomainException(
                        'An offer in your cart has expired or no longer has enough stock. '
                        . 'Please review your cart.'
                    );
                }

                $restaurantId   = (int) $offer['restaurant_id'];
                $unitCents      = (int) round((float) $offer['discounted_price'] * 100);
                $subtotalCents  = $unitCents * (int) $quantity;

                if ($unitCents < 1 || $subtotalCents > 9_999_999_999) {
                    throw new DomainException('An item total is outside the supported order amount.');
                }

                if (!isset($restaurantOrders[$restaurantId])) {
                    $restaurantOrders[$restaurantId] = ['total_cents' => 0, 'items' => []];
                }
                $restaurantOrders[$restaurantId]['total_cents'] += $subtotalCents;
                $restaurantOrders[$restaurantId]['items'][] = [
                    'food_id'        => (int) $offer['food_id'],
                    'quantity'       => (int) $quantity,
                    'unit_cents'     => $unitCents,
                    'subtotal_cents' => $subtotalCents,
                ];
            }

            if ($restaurantOrders === []) {
                throw new DomainException('Your cart is empty.');
            }

            /* ── Insert orders & update stock ── */
            $insertOrder = $pdo->prepare(
                "INSERT INTO orders
                    (user_id, restaurant_id, total_amount, payment_method,
                     payment_status, order_status, pickup_code)
                 VALUES (?, ?, ?, ?, 'pending', 'pending', ?)"
            );
            $insertItem  = $pdo->prepare(
                'INSERT INTO order_items (order_id, food_id, quantity, unit_price, subtotal)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $updateStock = $pdo->prepare(
                "UPDATE food_items
                 SET status   = IF(quantity <= ?, 'sold_out', 'available'),
                     quantity = quantity - ?
                 WHERE food_id     = ?
                   AND status      = 'available'
                   AND quantity   >= ?
                   AND expiry_time > NOW()
                   AND deleted_at IS NULL"
            );

            $placedOrderIds = [];

            foreach ($restaurantOrders as $restaurantId => $restaurantOrder) {
                $totalCents = $restaurantOrder['total_cents'];
                if ($totalCents > 9_999_999_999) {
                    throw new DomainException('The order total is outside the supported amount.');
                }

                $insertOrder->execute([
                    (int) $_SESSION['user_id'],
                    (int) $restaurantId,
                    number_format($totalCents / 100, 2, '.', ''),
                    $paymentMethod,
                    strtoupper(bin2hex(random_bytes(4))),
                ]);
                $orderId          = (int) $pdo->lastInsertId();
                $placedOrderIds[] = $orderId;

                foreach ($restaurantOrder['items'] as $item) {
                    $updateStock->execute([
                        $item['quantity'], $item['quantity'],
                        $item['food_id'],  $item['quantity'],
                    ]);
                    if ($updateStock->rowCount() !== 1) {
                        throw new DomainException(
                            'An offer changed while you were checking out. '
                            . 'Please review your cart and try again.'
                        );
                    }
                    $insertItem->execute([
                        $orderId,
                        $item['food_id'],
                        $item['quantity'],
                        number_format($item['unit_cents']     / 100, 2, '.', ''),
                        number_format($item['subtotal_cents'] / 100, 2, '.', ''),
                    ]);
                }
            }

            $pdo->commit();
            $_SESSION['savebites_customer_cart'] = [];

            /* ── Cash on Pickup: done ── */
            if ($paymentMethod === 'cash') {
                $_SESSION['cart_notice'] = [
                    'type'    => 'success',
                    'message' => 'Your order has been placed successfully. Pay in cash when you collect it.',
                ];
                header('Location: profile.php#orders');
                exit;
            }

            /* ── Online Payment: create Paymob intention and redirect ── */
            $fullCartTotalCents = (int) array_sum(
                array_column(array_values($restaurantOrders), 'total_cents')
            );

            $userStmt = $pdo->prepare(
                'SELECT full_name, email, phone FROM users WHERE user_id = ? LIMIT 1'
            );
            $userStmt->execute([(int) $_SESSION['user_id']]);
            $user = $userStmt->fetch() ?: [];

            $nameParts = explode(' ', trim((string) ($user['full_name'] ?? 'Customer')), 2);
            $firstName = $nameParts[0] ?: 'Customer';
            $lastName  = $nameParts[1] ?? '.';

            $paymobError = '';
            $paymobUrl   = savebitesCreatePaymobIntention(
                $fullCartTotalCents,
                $placedOrderIds,
                $firstName,
                $lastName,
                (string) ($user['email'] ?? ''),
                (string) ($user['phone'] ?? ''),
                $pdo,
                $paymobError
            );

            if ($paymobUrl === null) {
                // Orders are saved with payment_status = 'pending'.
                // Customer can retry via the payment_retry.php page.
                error_log('SaveBites Paymob intention failed: ' . $paymobError);
                $_SESSION['cart_notice'] = [
                    'type'    => 'error',
                    'message' => 'We could not connect to the payment gateway. '
                               . 'Your order is saved — you can retry payment from your orders page, '
                               . 'or contact us for assistance.',
                ];
                header('Location: profile.php#orders');
                exit;
            }

            // Redirect to Paymob Unified Checkout
            header('Location: ' . $paymobUrl);
            exit;

        } catch (DomainException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('SaveBites checkout PDO error: ' . $e->getMessage());
            $error = 'We could not place your order due to a database error. Please try again.';
        }
    }
}

/* ─────────────────────────────────────────────────────────────────────────────
   Load cart for display
   ───────────────────────────────────────────────────────────────────────────── */
$cart      = savebitesCustomerCart();
$cartItems = [];
$cartTotal = 0.0;

foreach ($cart as $foodId => $quantity) {
    $offer = savebitesAvailableFoodOffers($pdo, null, 1, (int) $foodId)[0] ?? null;
    if (!is_array($offer)) {
        unset($cart[$foodId]);
        continue;
    }
    if ($quantity > (int) $offer['quantity']) {
        $quantity      = (int) $offer['quantity'];
        $cart[$foodId] = $quantity;
    }
    $subtotal   = (float) $offer['discounted_price'] * $quantity;
    $cartTotal += $subtotal;
    $cartItems[] = ['offer' => $offer, 'quantity' => $quantity, 'subtotal' => $subtotal];
}
$_SESSION['savebites_customer_cart'] = $cart;

if ($cartItems === []) {
    if ($error !== '') {
        $_SESSION['cart_notice'] = ['type' => 'error', 'message' => $error];
    }
    header('Location: cart.php');
    exit;
}

$selectedMethod     = $_POST['payment_method'] ?? '';
$onlineUnavailable  = !savebitesPaymentConfigured();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Checkout | SaveBites</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/pages/customer/checkout.css" />
  <link rel="stylesheet" href="../assets/css/role-themes.css" />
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

  <div class="page-layout">
    <aside class="page-sidebar">
      <div class="side-brand">
        <img src="../assets/img/logo.png" alt="SaveBites logo" />
        <span>SaveBites</span>
      </div>
      <div class="side-label">WORKSPACE</div>
      <a href="offers.php"><span>♧</span> Offers</a>
      <a class="active" href="cart.php"><span>▣</span> Cart</a>
      <a href="profile.php"><span>○</span> Profile</a>
      <div class="side-bottom"><a href="../index.php">↩ Back to website</a></div>
    </aside>

    <main class="page-main">
      <div class="main-top">
        <div>
          <h1>Checkout</h1>
          <div class="sub">Confirm your pickup order.</div>
        </div>
        <span class="eyebrow"><span class="dot"></span> CUSTOMER PORTAL</span>
      </div>

      <div class="page-content">

        <?php if ($error !== ''): ?>
          <div class="notice error" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <form method="post" action="checkout.php" id="checkoutForm">
          <input type="hidden" name="csrf_token"
                 value="<?= htmlspecialchars(savebitesCartCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />

          <!-- Order Summary -->
          <section class="panel co-panel">
            <div class="panel-head"><h3>Order summary</h3></div>
            <div class="notice co-info-notice">
              <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <circle cx="10" cy="10" r="8.5" stroke="currentColor" stroke-width="1.5"/>
                <path d="M10 9v5M10 7v.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
              </svg>
              Orders from different restaurants are placed separately so each restaurant can manage its own pickup.
            </div>

            <?php foreach ($cartItems as $item): ?>
              <div class="co-line">
                <span class="co-line__name">
                  <?= htmlspecialchars((string) $item['offer']['food_name'], ENT_QUOTES, 'UTF-8') ?>
                  <span class="co-line__meta">
                    × <?= (int) $item['quantity'] ?>
                    &middot; <?= htmlspecialchars((string) $item['offer']['restaurant_name'], ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </span>
                <b class="co-line__price">EGP <?= number_format((float) $item['subtotal'], 2) ?></b>
              </div>
            <?php endforeach; ?>

            <div class="co-total">
              <span>Total</span>
              <strong>EGP <?= number_format($cartTotal, 2) ?></strong>
            </div>
          </section>

          <!-- Payment Method -->
          <section class="panel co-panel co-payment-panel">
            <div class="panel-head"><h3>Payment method</h3></div>

            <div class="co-pay-cards" role="radiogroup" aria-label="Choose payment method">

              <!-- Cash on Pickup -->
              <label class="co-pay-card<?= $selectedMethod === 'cash' ? ' co-pay-card--selected' : '' ?>"
                     for="pm_cash">
                <input class="co-pay-card__radio" type="radio" id="pm_cash"
                       name="payment_method" value="cash" required
                       <?= $selectedMethod === 'cash' ? 'checked' : '' ?> />
                <span class="co-pay-card__icon co-pay-card__icon--cash" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                       stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="6" width="20" height="12" rx="2"/>
                    <path d="M12 10v4M2 10h20M2 14h20"/>
                  </svg>
                </span>
                <span class="co-pay-card__body">
                  <strong>Cash on Pickup</strong>
                  <span>Pay in cash when you collect your order from the restaurant. No online transaction required.</span>
                </span>
                <span class="co-pay-card__check" aria-hidden="true">
                  <svg viewBox="0 0 20 20" fill="none">
                    <circle cx="10" cy="10" r="9" stroke="currentColor" stroke-width="1.5"/>
                    <path d="m6.5 10 2.5 2.5 4.5-5" stroke="currentColor" stroke-width="1.6"
                          stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </span>
              </label>

              <!-- Online Payment -->
              <label class="co-pay-card<?= $selectedMethod === 'online' ? ' co-pay-card--selected' : '' ?><?= $onlineUnavailable ? ' co-pay-card--unavailable' : '' ?>"
                     for="pm_online">
                <input class="co-pay-card__radio" type="radio" id="pm_online"
                       name="payment_method" value="online"
                       <?= $selectedMethod === 'online' && !$onlineUnavailable ? 'checked' : '' ?>
                       <?= $onlineUnavailable ? 'disabled' : '' ?> />
                <span class="co-pay-card__icon co-pay-card__icon--online" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                       stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="5" width="20" height="14" rx="2"/>
                    <path d="M2 10h20"/>
                    <circle cx="7" cy="15" r="1" fill="currentColor" stroke="none"/>
                    <path d="M11 15h4"/>
                  </svg>
                </span>
                <span class="co-pay-card__body">
                  <strong>Pay Online</strong>
                  <?php if ($onlineUnavailable): ?>
                    <span class="co-pay-card__unavail-note">Online payment is currently unavailable.</span>
                  <?php else: ?>
                    <span>Pay securely with Visa or Mastercard via Paymob. You will be redirected to complete your payment.</span>
                  <?php endif; ?>
                </span>
                <span class="co-pay-card__check" aria-hidden="true">
                  <svg viewBox="0 0 20 20" fill="none">
                    <circle cx="10" cy="10" r="9" stroke="currentColor" stroke-width="1.5"/>
                    <path d="m6.5 10 2.5 2.5 4.5-5" stroke="currentColor" stroke-width="1.6"
                          stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </span>
              </label>

            </div>
          </section>

          <div class="co-actions">
            <a class="btn outline" href="cart.php">← Back to cart</a>
            <button class="btn primary" type="submit" id="placeOrderBtn">
              Place order &middot; EGP <?= number_format($cartTotal, 2) ?>
            </button>
          </div>

        </form>
      </div>
    </main>
  </div>

  <script>
  (function () {
    // Highlight selected card
    var cards = document.querySelectorAll('.co-pay-card:not(.co-pay-card--unavailable)');
    cards.forEach(function (card) {
      var radio = card.querySelector('.co-pay-card__radio');
      if (!radio) return;
      radio.addEventListener('change', function () {
        document.querySelectorAll('.co-pay-card').forEach(function (c) {
          c.classList.remove('co-pay-card--selected');
        });
        if (radio.checked) card.classList.add('co-pay-card--selected');
      });
    });

    // Prevent double-submit
    var form = document.getElementById('checkoutForm');
    var btn  = document.getElementById('placeOrderBtn');
    if (form && btn) {
      form.addEventListener('submit', function () {
        btn.disabled    = true;
        btn.textContent = 'Placing order…';
      });
    }
  })();
  </script>
  <script src="../assets/js/back-button.js" defer></script>
</body>
</html>
