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

$editIdInput = $_GET['id'] ?? null;
$offerId = null;
if ($editIdInput !== null) {
    if (!is_string($editIdInput) || !ctype_digit($editIdInput) || (int) $editIdInput < 1) {
        http_response_code(404);
        exit('Food offer not found.');
    }
    $offerId = (int) $editIdInput;
}

$offer = null;
if ($offerId !== null) {
    $stmt = $pdo->prepare(
        'SELECT food_id, food_name, description, original_price, discounted_price,
                quantity, expiry_time, image
         FROM food_items
         WHERE food_id = ? AND restaurant_id = ? AND deleted_at IS NULL
         LIMIT 1'
    );
    $stmt->execute([$offerId, $restaurantId]);
    $offer = $stmt->fetch();
    if (!$offer) {
        http_response_code(404);
        exit('Food offer not found.');
    }
}

$values = [
    'food_name' => is_array($offer) ? (string) $offer['food_name'] : '',
    'description' => is_array($offer) ? (string) ($offer['description'] ?? '') : '',
    'original_price' => is_array($offer) ? (string) $offer['original_price'] : '',
    'discounted_price' => is_array($offer) ? (string) $offer['discounted_price'] : '',
    'quantity' => is_array($offer) ? (string) $offer['quantity'] : '',
    'expiry_time' => is_array($offer)
        ? str_replace(' ', 'T', substr((string) $offer['expiry_time'], 0, 16))
        : '',
    'category' => is_array($offer) ? (string) ($offer['category'] ?? '') : '',
];
$errors = [];
$csrfToken = savebitesOfferCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!savebitesOfferCsrfIsValid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $errors[] = 'Your session token expired. Refresh the page and try again.';
    } else {
        foreach (array_keys($values) as $key) {
            $postedValue = $_POST[$key] ?? '';
            $values[$key] = is_string($postedValue) ? trim($postedValue) : '';
        }

        $newImage = null;
        try {
            $offerData = savebitesValidateOfferInput($_POST, $pdo);
            $uploadedFile = $_FILES['food_image'] ?? [];
            if (!is_array($uploadedFile)) {
                throw new InvalidArgumentException('The uploaded image was invalid.');
            }
            $newImage = savebitesStoreFoodImage($uploadedFile);
            $imageToSave = $newImage ?? (is_array($offer) ? $offer['image'] : null);

            if ($offerId === null) {
                $stmt = $pdo->prepare(
                    "INSERT INTO food_items
                        (restaurant_id, food_name, category, description, original_price,
                         discounted_price, quantity, expiry_time, image, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')"
                );
                $stmt->execute([
                    $restaurantId,
                    $offerData['food_name'],
                    $offerData['category'] ?? null,
                    $offerData['description'],
                    $offerData['original_price'],
                    $offerData['discounted_price'],
                    $offerData['quantity'],
                    $offerData['expiry_time'],
                    $imageToSave,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE food_items
                     SET food_name = ?, category = ?, description = ?, original_price = ?,
                         discounted_price = ?, quantity = ?, expiry_time = ?,
                         image = ?, status = IF(status = 'reserved', status, 'available')
                     WHERE food_id = ? AND restaurant_id = ? AND deleted_at IS NULL"
                );
                $stmt->execute([
                    $offerData['food_name'],
                    $offerData['category'] ?? null,
                    $offerData['description'],
                    $offerData['original_price'],
                    $offerData['discounted_price'],
                    $offerData['quantity'],
                    $offerData['expiry_time'],
                    $imageToSave,
                    $offerId,
                    $restaurantId,
                ]);

                $check = $pdo->prepare(
                    'SELECT food_id FROM food_items
                     WHERE food_id = ? AND restaurant_id = ? AND deleted_at IS NULL'
                );
                $check->execute([$offerId, $restaurantId]);
                if (!$check->fetchColumn()) {
                    throw new RuntimeException('The offer is no longer available to edit.');
                }
            }

            if ($newImage !== null && is_array($offer)) {
                savebitesDeleteManagedFoodImage(
                    is_string($offer['image'] ?? null) ? $offer['image'] : null
                );
            }

            $_SESSION['food_offer_feedback'] = [
                'type' => 'success',
                'text' => $offerId === null ? 'Food offer published.' : 'Food offer updated.',
            ];
            header('Location: offers.php');
            exit;
        } catch (InvalidArgumentException | RuntimeException $exception) {
            if ($newImage !== null) {
                savebitesDeleteManagedFoodImage($newImage);
            }
            $errors[] = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($newImage !== null) {
                savebitesDeleteManagedFoodImage($newImage);
            }
            error_log('SaveBites food offer save failed: ' . $exception->getMessage());
            $errors[] = 'The offer could not be saved. Please try again.';
        }
    }
}

$minimumExpiry = $pdo->query(
    "SELECT DATE_FORMAT(NOW(), '%Y-%m-%dT%H:%i')"
)->fetchColumn();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Create food offer | SaveBites</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="../assets/css/pages/restaurant/addOffer.css"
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
        <a href="dashboard.php"><span>⌂</span> Overview</a
        ><a href="offers.php"><span>♧</span> My food offers</a
        ><a class="active" href="addOffer.php"
          ><span>＋</span> Add new offer</a
        ><a href="orders.php"><span>▤</span> Incoming orders</a
        ><a href="profile.php"><span>○</span> Restaurant profile</a>
        <div class="side-bottom">
          <a href="../index.php">↩ Back to website</a>
        </div>
      </aside>
      <main class="page-main">
        <div class="main-top">
          <div>
            <h1><?= $offerId === null ? 'Create a food offer' : 'Edit food offer' ?></h1>
            <div class="sub"><?= $offerId === null ? 'Publish surplus food for customers.' : 'Update the details of your offer.' ?></div>
          </div>
          <span class="eyebrow"
            ><span class="dot"></span> RESTAURANT PORTAL</span
          >
        </div>
        <div class="page-content">
          <section class="panel">
            <?php foreach ($errors as $error): ?>
              <div class="notice" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
            <?php if ($errors === []): ?>
              <div class="notice">Add clear details and a discounted price.</div>
            <?php endif; ?>
            <form class="form-grid" id="offerForm" action="addOffer.php<?= $offerId === null ? '' : '?id=' . $offerId ?>" method="post" enctype="multipart/form-data">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
              <div class="form-field">
                <label for="foodName">Food name *</label
                ><input
                  required
                  id="foodName"
                  name="food_name"
                  class="data-input"
                  placeholder="Fresh pasta bowl"
                  maxlength="150"
                  value="<?= htmlspecialchars($values['food_name'], ENT_QUOTES, 'UTF-8') ?>"
                />
              </div>
              <div class="form-field">
                <label for="quantity">Available quantity *</label
                ><input required min="1" max="2147483647" step="1" type="number" name="quantity" id="quantity" class="data-input" value="<?= htmlspecialchars($values['quantity'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div class="form-field">
                <label for="oldPrice">Original price (EGP) *</label
                ><input required min="0.01" max="99999999.99" step="0.01" type="number" name="original_price" id="oldPrice" class="data-input" value="<?= htmlspecialchars($values['original_price'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div class="form-field">
                <label for="newPrice">Discounted price (EGP) *</label
                ><input required min="0.01" max="99999999.99" step="0.01" type="number" name="discounted_price" id="newPrice" class="data-input" value="<?= htmlspecialchars($values['discounted_price'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div class="form-field">
                <label for="expiryTime">Available until *</label
                ><input required type="datetime-local" name="expiry_time" id="expiryTime" class="data-input" min="<?= htmlspecialchars((string) $minimumExpiry, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($values['expiry_time'], ENT_QUOTES, 'UTF-8') ?>" />
              </div>
              <div class="form-field full-width">
                <label for="foodImage">Food image (JPEG, PNG, or WebP; up to 5 MB)</label>
                <input type="file" name="food_image" id="foodImage" class="data-input" accept="image/jpeg,image/png,image/webp" />
                <?php if (is_array($offer) && !empty($offer['image'])): ?>
                  <img class="offer-image-preview" src="<?= htmlspecialchars(savebitesFoodImageUrl((string) $offer['image'], '../'), ENT_QUOTES, 'UTF-8') ?>" alt="Current food offer image" />
                <?php endif; ?>
              </div>
              <div class="form-field full-width">
                <label for="description">Food description *</label>
                <textarea required id="description" name="description" class="data-input" maxlength="60000" rows="4"><?= htmlspecialchars($values['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <button class="btn primary" type="submit">
                <?= $offerId === null ? 'Publish offer →' : 'Save changes →' ?>
              </button>
              <?php if ($offerId !== null): ?>
                <a class="btn outline" href="offers.php">Cancel</a>
              <?php endif; ?>
            </form>
          </section>
        </div>
      </main>
    </div>
      <script type="module" src="../assets/js/pages/restaurant/addOffer.js"></script>
<script src="../assets/js/back-button.js" defer></script>
</body>
</html>




