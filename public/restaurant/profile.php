<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';

savebitesRequireApprovedRestaurant($pdo);
$restaurant = savebitesApprovedRestaurant($pdo);
if (!is_array($restaurant)) {
    http_response_code(403);
    exit('An active, approved restaurant account is required to manage its profile.');
}

$feedback = $_SESSION['restaurant_profile_feedback'] ?? null;
unset($_SESSION['restaurant_profile_feedback']);
$profileStmt = $pdo->prepare(
    'SELECT r.restaurant_id, r.restaurant_name, r.description, r.phone_number,
            r.address, r.pickup_instructions, r.approval_status, r.approved_at,
            u.full_name AS owner_name, u.email AS owner_email
     FROM restaurants r
     INNER JOIN users u ON u.user_id = r.user_id
     WHERE r.restaurant_id = ? AND r.user_id = ?
     LIMIT 1'
);
$profileStmt->execute([$restaurant['restaurant_id'], (int) $_SESSION['user_id']]);
$profile = $profileStmt->fetch();
if (!is_array($profile)) {
    http_response_code(404);
    exit('The restaurant profile could not be found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $read = static function (string $field): string {
        $value = $_POST[$field] ?? '';
        return is_string($value) ? trim($value) : '';
    };
    $name = $read('restaurant_name');
    $description = $read('description');
    $phone = $read('phone_number');
    $address = $read('address');
    $pickupInstructions = $read('pickup_instructions');
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    $addressLength = function_exists('mb_strlen') ? mb_strlen($address, 'UTF-8') : strlen($address);
    $phoneLength = function_exists('mb_strlen') ? mb_strlen($phone, 'UTF-8') : strlen($phone);

    if (!savebitesOfferCsrfIsValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $feedback = ['type' => 'error', 'text' => 'Your session expired. Refresh the page and try again.'];
    } elseif ($name === '' || $nameLength > 150) {
        $feedback = ['type' => 'error', 'text' => 'Restaurant name is required and must be 150 characters or fewer.'];
    } elseif ($description === '' || strlen($description) > 60000) {
        $feedback = ['type' => 'error', 'text' => 'Description is required and must be 60,000 bytes or fewer.'];
    } elseif (
        $phoneLength < 7 ||
        $phoneLength > 20 ||
        !preg_match('/\A[0-9+().\-\s]+\z/', $phone)
    ) {
        $feedback = ['type' => 'error', 'text' => 'Enter a valid phone number using 7 to 20 digits or phone punctuation.'];
    } elseif ($address === '' || $addressLength > 255) {
        $feedback = ['type' => 'error', 'text' => 'Address is required and must be 255 characters or fewer.'];
    } elseif (strlen($pickupInstructions) > 60000) {
        $feedback = ['type' => 'error', 'text' => 'Pickup instructions must be 60,000 bytes or fewer.'];
    } else {
        try {
            $pdo->beginTransaction();
            $updateRestaurant = $pdo->prepare(
                'UPDATE restaurants
                 SET restaurant_name = ?, description = ?, phone_number = ?,
                     address = ?, pickup_instructions = ?
                 WHERE restaurant_id = ? AND user_id = ? AND approval_status = \'approved\' AND is_active = 1'
            );
            $updateRestaurant->execute([
                $name,
                $description,
                $phone,
                $address,
                $pickupInstructions,
                (int) $profile['restaurant_id'],
                (int) $_SESSION['user_id'],
            ]);
            $updateUser = $pdo->prepare(
                'UPDATE users SET phone = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND role = \'restaurant\''
            );
            $updateUser->execute([$phone, (int) $_SESSION['user_id']]);
            $pdo->commit();
            $_SESSION['restaurant_profile_feedback'] = [
                'type' => 'success',
                'text' => 'Restaurant information saved.',
            ];
            header('Location: profile.php');
            exit;
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('SaveBites restaurant profile update failed: ' . $exception->getMessage());
            $feedback = ['type' => 'error', 'text' => 'Your profile could not be saved. Please try again.'];
        }
    }

    if (is_array($feedback) && ($feedback['type'] ?? '') === 'error') {
        $profile['restaurant_name'] = $name;
        $profile['description'] = $description;
        $profile['phone_number'] = $phone;
        $profile['address'] = $address;
        $profile['pickup_instructions'] = $pickupInstructions;
    }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Restaurant profile | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../assets/css/pages/restaurant/profile.css" />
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
        <a href="orders.php"><span>▤</span> Incoming orders</a>
        <a class="active" href="profile.php"><span>○</span> Restaurant profile</a>
        <div class="side-bottom"><a href="../index.php">↩ Back to website</a></div>
      </aside>
      <main class="page-main">
        <div class="main-top">
          <div><h1>Restaurant profile</h1><div class="sub">Manage your restaurant details and account information.</div></div>
          <span class="eyebrow"><span class="dot"></span> RESTAURANT PORTAL</span>
        </div>
        <div class="page-content">
          <?php if (is_array($feedback)): ?>
            <div class="notice <?= htmlspecialchars((string) ($feedback['type'] ?? 'error'), ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars((string) ($feedback['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>
          <section class="panel">
            <div class="panel-head"><h3>Restaurant information</h3></div>
            <form method="post" action="profile.php" class="form-grid">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesOfferCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
              <div class="form-field">
                <label for="restaurant-name">Restaurant name</label>
                <input id="restaurant-name" class="data-input" name="restaurant_name" maxlength="150" required value="<?= htmlspecialchars((string) $profile['restaurant_name'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div class="form-field">
                <label for="restaurant-phone">Phone number</label>
                <input id="restaurant-phone" class="data-input" name="phone_number" maxlength="20" required value="<?= htmlspecialchars((string) $profile['phone_number'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div class="form-field full-width">
                <label for="restaurant-description">Description</label>
                <textarea id="restaurant-description" class="data-input" name="description" rows="4" required><?= htmlspecialchars((string) $profile['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <div class="form-field full-width">
                <label for="restaurant-address">Address</label>
                <input id="restaurant-address" class="data-input" name="address" maxlength="255" required value="<?= htmlspecialchars((string) $profile['address'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div class="form-field full-width">
                <label for="pickup-instructions">Pickup instructions</label>
                <textarea id="pickup-instructions" class="data-input" name="pickup_instructions" rows="3"><?= htmlspecialchars((string) $profile['pickup_instructions'], ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <button class="btn primary" type="submit">Save restaurant information</button>
            </form>
          </section>
          <section class="panel">
            <div class="panel-head">
              <h3>Account information</h3>
              <form method="post" action="../logout.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesAuthCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
                <button class="btn outline small" type="submit">Log out</button>
              </form>
            </div>
            <div class="form-grid">
              <div class="form-field"><label>Account owner</label><div class="data-input profile-readonly"><?= htmlspecialchars((string) $profile['owner_name'], ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="form-field"><label>Login email</label><div class="data-input profile-readonly"><?= htmlspecialchars((string) $profile['owner_email'], ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="form-field"><label>Approval status</label><div class="data-input profile-readonly"><?= htmlspecialchars(ucfirst((string) $profile['approval_status']), ENT_QUOTES, 'UTF-8') ?></div></div>
              <div class="form-field"><label>Approved on</label><div class="data-input profile-readonly"><?= $profile['approved_at'] ? htmlspecialchars(date('F j, Y', strtotime((string) $profile['approved_at'])), ENT_QUOTES, 'UTF-8') : 'Not applicable' ?></div></div>
            </div>
          </section>
        </div>
      </main>
    </div>
    <script src="../assets/js/back-button.js" defer></script>
  </body>
</html>
