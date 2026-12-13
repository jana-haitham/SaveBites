<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';
require_once __DIR__ . '/../../config/customer_cart.php';

savebitesRequireRole('customer');
$navigationRole = savebitesCurrentRole($pdo);
if ($navigationRole !== 'customer') {
    header('Location: ../login.php');
    exit;
}
$cartNotice = $_SESSION['cart_notice'] ?? null;
unset($_SESSION['cart_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actionInput = $_POST['action'] ?? '';
    $action = is_string($actionInput) ? $actionInput : '';
    $foodId = filter_var(
        $_POST['food_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $cart = savebitesCustomerCart();

    if (!savebitesCartCsrfIsValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $cartNotice = ['type' => 'error', 'message' => 'Your session expired. Refresh the page and try again.'];
    } elseif ($foodId === false || !isset($cart[$foodId])) {
        $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'That cart item is no longer available.'];
        header('Location: cart.php');
        exit;
    } elseif ($action === 'remove') {
        unset($cart[$foodId]);
        $_SESSION['savebites_customer_cart'] = $cart;
        $_SESSION['cart_notice'] = ['type' => 'success', 'message' => 'Item removed from your cart.'];
        header('Location: cart.php');
        exit;
    } elseif ($action === 'increase' || $action === 'decrease') {
        $offer = savebitesAvailableFoodOffers($pdo, null, 1, (int) $foodId)[0] ?? null;
        if (!is_array($offer)) {
            unset($cart[$foodId]);
            $_SESSION['savebites_customer_cart'] = $cart;
            $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'An unavailable offer was removed from your cart.'];
        } elseif ($action === 'decrease' && $cart[$foodId] === 1) {
            $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'Quantity must be at least one. Use Remove to delete the item.'];
        } elseif ($action === 'increase' && $cart[$foodId] >= (int) $offer['quantity']) {
            $_SESSION['cart_notice'] = ['type' => 'error', 'message' => 'You already have the maximum available quantity in your cart.'];
        } else {
            $cart[$foodId] += $action === 'increase' ? 1 : -1;
            $_SESSION['savebites_customer_cart'] = $cart;
            $_SESSION['cart_notice'] = ['type' => 'success', 'message' => 'Cart quantity updated.'];
        }
        header('Location: cart.php');
        exit;
    } else {
        http_response_code(400);
        $cartNotice = ['type' => 'error', 'message' => 'The requested cart action is invalid.'];
    }
}

$cart = savebitesCustomerCart();
$cartItems = [];
$cartTotal = 0.0;
$staleItemsRemoved = false;
foreach ($cart as $foodId => $quantity) {
    $offer = savebitesAvailableFoodOffers($pdo, null, 1, (int) $foodId)[0] ?? null;
    if (!is_array($offer)) {
        unset($cart[$foodId]);
        $staleItemsRemoved = true;
        continue;
    }

    if ($quantity > (int) $offer['quantity']) {
        $quantity = (int) $offer['quantity'];
        $cart[$foodId] = $quantity;
        $staleItemsRemoved = true;
    }

    $subtotal = (float) $offer['discounted_price'] * $quantity;
    $cartTotal += $subtotal;
    $cartItems[] = ['offer' => $offer, 'quantity' => $quantity, 'subtotal' => $subtotal];
}
$_SESSION['savebites_customer_cart'] = $cart;

if ($staleItemsRemoved && !is_array($cartNotice)) {
    $cartNotice = ['type' => 'error', 'message' => 'Your cart was updated because offer availability changed.'];
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Shopping cart | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/css/pages/customer/cart.css" />
    <link rel="stylesheet" href="../assets/css/role-themes.css" />
    <link rel="icon" type="image/png" href="../assets/img/logo.png" />
    <link rel="stylesheet" href="../assets/css/responsive-modern.css" />
</head>
  <body data-user-theme="customer">
    <header class="topbar">
      <a class="brand" href="../index.php"><img class="brand-mark" src="../assets/img/logo.png" alt="SaveBites logo" /><span>SaveBites</span></a>
      <?php require __DIR__ . '/_nav.php'; ?>
    </header>
    <div class="page-layout page-layout-full">
      <main class="page-main customer-page-main">
        <div class="main-top">
          <div><h1>Your shopping cart</h1><div class="sub">Review your rescued meals.</div></div>
          <span class="eyebrow"><span class="dot"></span> CUSTOMER PORTAL</span>
        </div>
        <div class="page-content">
          <?php if (is_array($cartNotice)): ?>
            <div class="notice <?= htmlspecialchars((string) ($cartNotice['type'] ?? 'error'), ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars((string) ($cartNotice['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>
          <section class="panel">
            <?php if ($cartItems): ?>
              <div class="table-scroll">
                <table class="table">
                  <thead><tr><th>FOOD ITEM</th><th>PRICE</th><th>QUANTITY</th><th>SUBTOTAL</th><th></th></tr></thead>
                  <tbody>
                    <?php foreach ($cartItems as $item): ?>
                      <?php $offer = $item['offer']; ?>
                      <tr>
                        <td>
                          <b><?= htmlspecialchars((string) $offer['food_name'], ENT_QUOTES, 'UTF-8') ?></b>
                          <div class="mini"><?= htmlspecialchars((string) $offer['restaurant_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td>EGP <?= number_format((float) $offer['discounted_price'], 2) ?></td>
                        <td>
                          <span class="quantity">
                            <form method="post" action="cart.php">
                              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesCartCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="food_id" value="<?= (int) $offer['food_id'] ?>" />
                              <input type="hidden" name="action" value="decrease" />
                              <button class="btn outline small" type="submit" aria-label="Decrease quantity">−</button>
                            </form>
                            <span><?= (int) $item['quantity'] ?></span>
                            <form method="post" action="cart.php">
                              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesCartCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="food_id" value="<?= (int) $offer['food_id'] ?>" />
                              <input type="hidden" name="action" value="increase" />
                              <button class="btn outline small" type="submit" aria-label="Increase quantity">+</button>
                            </form>
                          </span>
                        </td>
                        <td>EGP <?= number_format((float) $item['subtotal'], 2) ?></td>
                        <td>
                          <form method="post" action="cart.php">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesCartCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
                            <input type="hidden" name="food_id" value="<?= (int) $offer['food_id'] ?>" />
                            <input type="hidden" name="action" value="remove" />
                            <button class="text-btn" type="submit">Remove</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <div class="action-row spread">
                <b class="price">Total: EGP <?= number_format($cartTotal, 2) ?></b>
                <a class="btn primary" href="checkout.php">Continue to checkout →</a>
              </div>
            <?php else: ?>
              <div class="empty">
                <b>Your cart is waiting for something delicious.</b>
                Browse available offers and add your favourites here.
                <p><a class="btn primary" href="offers.php">Browse offers</a></p>
              </div>
            <?php endif; ?>
          </section>
        </div>
      </main>
    </div>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>
