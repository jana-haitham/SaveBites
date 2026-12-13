<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';
savebitesRequireApprovedRestaurant($pdo);

$restaurant = savebitesApprovedRestaurant($pdo);
if (!$restaurant) {
    http_response_code(403);
    exit('An active, approved restaurant account is required to manage food offers.');
}
$restaurantId = (int) $restaurant['restaurant_id'];
$csrfToken = savebitesOfferCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = ['type' => 'error', 'text' => 'The offer could not be removed. Refresh and try again.'];
    $action = $_POST['action'] ?? null;
    $offerIdInput = $_POST['food_id'] ?? null;
    $offerId = is_string($offerIdInput) || is_int($offerIdInput)
        ? filter_var($offerIdInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;

    if (!savebitesOfferCsrfIsValid($_POST['csrf_token'] ?? null)) {
        $feedback['text'] = 'Your session token expired. Refresh the page and try again.';
    } elseif ($action !== 'delete' || $offerId === false) {
        $feedback['text'] = 'The offer request was invalid.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'UPDATE food_items
                 SET deleted_at = CURRENT_TIMESTAMP
                 WHERE food_id = ? AND restaurant_id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$offerId, $restaurantId]);
            $feedback = $stmt->rowCount() === 1
                ? ['type' => 'success', 'text' => 'Food offer removed from the marketplace.']
                : ['type' => 'error', 'text' => 'That offer could not be found or was already removed.'];
        } catch (PDOException $exception) {
            error_log('SaveBites food offer removal failed: ' . $exception->getMessage());
            $feedback['text'] = 'The offer could not be removed. Please try again.';
        }
    }

    $_SESSION['food_offer_feedback'] = $feedback;
    header('Location: offers.php');
    exit;
}

$feedback = $_SESSION['food_offer_feedback'] ?? null;
unset($_SESSION['food_offer_feedback']);

$searchInput = $_GET['search'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
if (strlen($search) > 150) {
    $search = substr($search, 0, 150);
}
$statusInput = $_GET['status'] ?? 'all';
$allowedStatuses = ['all', 'available', 'sold_out', 'expired', 'reserved'];
$status = is_string($statusInput) && in_array($statusInput, $allowedStatuses, true)
    ? $statusInput
    : 'all';

$availabilitySql = "CASE
    WHEN f.expiry_time <= NOW() OR f.status = 'expired' THEN 'expired'
    WHEN f.quantity <= 0 OR f.status = 'sold_out' THEN 'sold_out'
    WHEN f.status = 'reserved' THEN 'reserved'
    ELSE 'available'
END";
$conditions = ['f.restaurant_id = ?', 'f.deleted_at IS NULL'];
$parameters = [$restaurantId];
if ($search !== '') {
    $conditions[] = "(f.food_name LIKE ? OR COALESCE(f.description, '') LIKE ?)";
    $parameters[] = '%' . $search . '%';
    $parameters[] = '%' . $search . '%';
}
if ($status !== 'all') {
    $conditions[] = $availabilitySql . ' = ?';
    $parameters[] = $status;
}

$stmt = $pdo->prepare(
    'SELECT f.food_id, f.food_name, f.original_price, f.discounted_price,
            f.quantity, f.expiry_time, f.image, ' . $availabilitySql . ' AS availability_status
     FROM food_items f
     WHERE ' . implode(' AND ', $conditions) . '
     ORDER BY f.created_at DESC, f.food_id DESC'
);
$stmt->execute($parameters);
$offers = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Manage food offers | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="../assets/css/pages/restaurant/offers.css" />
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
        <a href="dashboard.php"><span>⌂</span> Overview</a
        ><a class="active" href="offers.php"><span>♧</span> My food offers</a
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
            <h1>My food offers</h1>
            <div class="sub">Manage your published rescue offers.</div>
          </div>
          <span class="eyebrow"
            ><span class="dot"></span> RESTAURANT PORTAL</span
          >
        </div>
        <div class="page-content">
          <section class="panel">
            <div class="panel-head">
              <h3>Your published offers</h3>
              <a class="btn primary small" href="addOffer.php"
                >＋ New offer</a
              >
            </div>
            <?php if (is_array($feedback)): ?>
              <div class="notice <?= htmlspecialchars((string) ($feedback['type'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" role="<?= ($feedback['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
                <?= htmlspecialchars((string) ($feedback['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
              </div>
            <?php endif; ?>
            <form class="offer-filters" method="get" action="offers.php">
              <input class="data-input" type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search your offers" aria-label="Search your offers" />
              <select class="data-input" name="status" aria-label="Filter by offer status">
                <?php foreach (['all' => 'All statuses', 'available' => 'Available', 'sold_out' => 'Sold Out', 'expired' => 'Expired', 'reserved' => 'Reserved'] as $value => $label): ?>
                  <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $value ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn outline small" type="submit">Search</button>
            </form>
            <div class="table-scroll">
              <table class="table">
                <thead>
                  <tr>
                    <th>OFFER</th>
                    <th>ORIGINAL</th>
                    <th>RESCUE PRICE</th>
                    <th>QTY</th>
                    <th>EXPIRES</th>
                    <th>STATUS</th>
                    <th>ACTIONS</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($offers === []): ?>
                    <tr>
                      <td colspan="7"><?= $search !== '' || $status !== 'all' ? 'No offers match those filters.' : 'You have not published any food offers yet.' ?></td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($offers as $offer): ?>
                      <?php
                      $offerStatus = (string) $offer['availability_status'];
                      $statusClass = match ($offerStatus) {
                          'expired' => 'status gray',
                          'sold_out' => 'status orange',
                          'reserved' => 'status gray',
                          default => 'status',
                      };
                      $statusLabel = $offerStatus === 'sold_out'
                          ? 'Sold Out'
                          : ucfirst($offerStatus);
                      $expiryDate = DateTimeImmutable::createFromFormat(
                          '!Y-m-d H:i:s',
                          (string) $offer['expiry_time']
                      );
                      ?>
                      <tr>
                        <td>
                          <div class="offer-table-item">
                            <img class="offer-thumb" src="<?= htmlspecialchars(savebitesFoodImageUrl(is_string($offer['image']) ? $offer['image'] : null, '../'), ENT_QUOTES, 'UTF-8') ?>" alt="" />
                            <span><?= htmlspecialchars((string) $offer['food_name'], ENT_QUOTES, 'UTF-8') ?></span>
                          </div>
                        </td>
                        <td>EGP <?= htmlspecialchars((string) $offer['original_price'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>EGP <?= htmlspecialchars((string) $offer['discounted_price'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $offer['quantity'] ?></td>
                        <td><?= $expiryDate ? htmlspecialchars($expiryDate->format('M j, Y · g:i A'), ENT_QUOTES, 'UTF-8') : '—' ?></td>
                        <td><span class="<?= $statusClass ?>"><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                          <div class="offer-actions">
                            <a class="text-btn" href="addOffer.php?id=<?= (int) $offer['food_id'] ?>">Edit</a>
                            <form method="post" action="offers.php" onsubmit="return confirm('Remove this offer from the marketplace?');">
                              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="action" value="delete" />
                              <input type="hidden" name="food_id" value="<?= (int) $offer['food_id'] ?>" />
                              <button class="text-btn" type="submit">Delete</button>
                            </form>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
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




