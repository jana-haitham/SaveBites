<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';

savebitesRequireApprovedRestaurant($pdo);
$restaurant = savebitesApprovedRestaurant($pdo);
if (!is_array($restaurant)) {
    http_response_code(403);
    exit('An active, approved restaurant account is required to manage orders.');
}
$restaurantId = (int) $restaurant['restaurant_id'];
$feedback = $_SESSION['restaurant_order_feedback'] ?? null;
unset($_SESSION['restaurant_order_feedback']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = filter_var(
        $_POST['order_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $nextStatusInput = $_POST['next_status'] ?? '';
    $nextStatus = is_string($nextStatusInput) ? $nextStatusInput : '';

    if (!savebitesOfferCsrfIsValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $feedback = ['type' => 'error', 'text' => 'Your session expired. Refresh the page and try again.'];
    } elseif ($orderId === false || !in_array($nextStatus, ['preparing', 'ready', 'completed'], true)) {
        http_response_code(400);
        $feedback = ['type' => 'error', 'text' => 'The order update request was invalid.'];
    } else {
        try {
            $pdo->beginTransaction();
            $orderStmt = $pdo->prepare(
                'SELECT order_status
                 FROM orders
                 WHERE order_id = ? AND restaurant_id = ?
                 FOR UPDATE'
            );
            $orderStmt->execute([$orderId, $restaurantId]);
            $order = $orderStmt->fetch();
            $allowedNextStatus = [
                'pending' => 'preparing',
                'preparing' => 'ready',
                'ready' => 'completed',
            ];

            if (!is_array($order)) {
                throw new DomainException('That order was not found for your restaurant.');
            }
            if (($allowedNextStatus[$order['order_status']] ?? null) !== $nextStatus) {
                throw new DomainException('That status change is not allowed for this order.');
            }

            $updateStmt = $pdo->prepare(
                'UPDATE orders
                 SET order_status = ?
                 WHERE order_id = ? AND restaurant_id = ? AND order_status = ?'
            );
            $updateStmt->execute([$nextStatus, $orderId, $restaurantId, $order['order_status']]);
            if ($updateStmt->rowCount() !== 1) {
                throw new DomainException('The order changed before your update was saved. Refresh and try again.');
            }
            $pdo->commit();
            $_SESSION['restaurant_order_feedback'] = [
                'type' => 'success',
                'text' => 'Order status updated to ' . ucfirst($nextStatus) . '.',
            ];
            header('Location: orders.php');
            exit;
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $feedback = ['type' => 'error', 'text' => $exception->getMessage()];
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('SaveBites restaurant order update failed: ' . $exception->getMessage());
            $feedback = ['type' => 'error', 'text' => 'The order could not be updated. Please try again.'];
        }
    }
}

$ordersStmt = $pdo->prepare(
    "SELECT o.order_id, o.user_id, o.total_amount, o.payment_method,
            o.payment_status, o.order_status, o.pickup_code, o.created_at,
            u.full_name,
            GROUP_CONCAT(
                CONCAT(oi.quantity, ' × ', COALESCE(fi.food_name, CONCAT('Food #', oi.food_id)))
                ORDER BY oi.order_item_id SEPARATOR ', '
            ) AS order_items
     FROM orders o
     LEFT JOIN users u ON u.user_id = o.user_id
     LEFT JOIN order_items oi ON oi.order_id = o.order_id
     LEFT JOIN food_items fi ON fi.food_id = oi.food_id
     WHERE o.restaurant_id = ?
     GROUP BY o.order_id, o.user_id, o.total_amount, o.payment_method,
              o.payment_status, o.order_status, o.pickup_code, o.created_at,
              u.full_name
     ORDER BY o.created_at DESC
     LIMIT 100"
);
$ordersStmt->execute([$restaurantId]);
$orders = $ordersStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Incoming orders | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/css/pages/restaurant/orders.css" />
    <link rel="stylesheet" href="../assets/css/role-themes.css" />
    <link rel="icon" type="image/png" href="../assets/img/logo.png" />
    <link rel="stylesheet" href="../assets/css/responsive-modern.css" />
</head>
  <body data-user-theme="restaurant">
    <header class="topbar">
      <a class="brand" href="../index.php"><img class="brand-mark" src="../assets/img/logo.png" alt="SaveBites logo" /><span>SaveBites</span></a>
      <?php
      $navigationRoot = '../';
      require __DIR__ . '/../customer/_nav.php';
      ?>
    </header>
    <div class="page-layout">
      <aside class="page-sidebar">
        <div class="side-brand"><img src="../assets/img/logo.png" alt="SaveBites logo" /><span>SaveBites</span></div>
        <div class="side-label">WORKSPACE</div>
        <a href="dashboard.php"><span>⌂</span> Overview</a>
        <a href="offers.php"><span>♧</span> My food offers</a>
        <a href="addOffer.php"><span>＋</span> Add new offer</a>
        <a class="active" href="orders.php"><span>▤</span> Incoming orders</a>
        <a href="profile.php"><span>○</span> Restaurant profile</a>
        <div class="side-bottom"><a href="../index.php">↩ Back to website</a></div>
      </aside>
      <main class="page-main">
        <div class="main-top">
          <div><h1>Incoming orders</h1><div class="sub">Prepare and confirm customer pickups for <?= htmlspecialchars((string) $restaurant['restaurant_name'], ENT_QUOTES, 'UTF-8') ?>.</div></div>
          <span class="eyebrow"><span class="dot"></span> RESTAURANT PORTAL</span>
        </div>
        <div class="page-content">
          <?php if (is_array($feedback)): ?>
            <div class="notice <?= htmlspecialchars((string) ($feedback['type'] ?? 'error'), ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars((string) ($feedback['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>
          <section class="panel">
            <div class="panel-head"><h3>Restaurant orders</h3></div>
            <?php if ($orders): ?>
              <div class="table-scroll">
                <table class="table">
                  <thead><tr><th>ORDER / CUSTOMER</th><th>ITEMS</th><th>TOTAL</th><th>STATUS</th><th>UPDATE</th></tr></thead>
                  <tbody>
                    <?php foreach ($orders as $order): ?>
                      <?php
                      $currentStatus = (string) $order['order_status'];
                      $nextStatuses = ['pending' => 'preparing', 'preparing' => 'ready', 'ready' => 'completed'];
                      $nextStatus = $nextStatuses[$currentStatus] ?? null;
                      ?>
                      <tr>
                        <td>
                          <b>#SB-<?= htmlspecialchars(str_pad((string) $order['order_id'], 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></b>
                          <div class="mini"><?= htmlspecialchars((string) ($order['full_name'] ?? 'Customer #' . $order['user_id']), ENT_QUOTES, 'UTF-8') ?></div>
                          <div class="mini"><?= htmlspecialchars(date('M j, Y · g:i A', strtotime((string) $order['created_at'])), ENT_QUOTES, 'UTF-8') ?> · Pickup <?= htmlspecialchars((string) $order['pickup_code'], ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td><?= htmlspecialchars((string) ($order['order_items'] ?? 'Order details unavailable'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>EGP <?= number_format((float) $order['total_amount'], 2) ?><div class="mini"><?= htmlspecialchars(ucfirst((string) $order['payment_status']), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(ucwords(str_replace('_', ' ', (string) $order['payment_method'])), ENT_QUOTES, 'UTF-8') ?></div></td>
                        <td><span class="status <?= $currentStatus === 'cancelled' ? 'gray' : ($currentStatus === 'completed' ? '' : 'orange') ?>"><?= htmlspecialchars(ucfirst($currentStatus), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                          <?php if ($nextStatus !== null): ?>
                            <form method="post" action="orders.php">
                              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesOfferCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>" />
                              <input type="hidden" name="next_status" value="<?= htmlspecialchars($nextStatus, ENT_QUOTES, 'UTF-8') ?>" />
                              <button class="btn secondary small" type="submit"><?= $nextStatus === 'preparing' ? 'Start preparing' : ($nextStatus === 'ready' ? 'Mark ready' : 'Complete order') ?></button>
                            </form>
                          <?php else: ?>
                            <span class="mini">No action needed</span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="empty"><b>No orders yet</b>New customer orders will appear here.</div>
            <?php endif; ?>
          </section>
        </div>
      </main>
    </div>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>
