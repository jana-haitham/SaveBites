
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$errors = [];
$termsAccepted = false;
$readString = static function (string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};
$requestedRole = $_GET['role'] ?? 'customer';
$requestedRole = is_string($requestedRole) && in_array($requestedRole, ['customer', 'restaurant'], true)
    ? $requestedRole
    : 'customer';
$postedRole = is_string($_POST['role'] ?? null) ? $_POST['role'] : $requestedRole;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. User data
    $fullName = $readString('full_name');
    $email = $readString('email');
    $phone = $readString('phone');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmPassword = is_string($_POST['confirm_password'] ?? null)
        ? $_POST['confirm_password']
        : '';
    $submittedRole = $_POST['role'] ?? 'customer';
    $role = is_string($submittedRole) ? $submittedRole : '';
    $termsAccepted = ($_POST['terms'] ?? '') === 'accepted';

    // 2. Restaurant data
    $restaurantName = $readString('restaurant_name');
    $description = $readString('description');
    $restaurantPhone = $readString('restaurant_phone');
    $address = $readString('address');
    $pickupInstructions = $readString('pickup_instructions');

    // 3. Validate user data
    if ($fullName === '' || $email === '' || $phone === '' || $password === '') {
        $errors[] = 'Please fill in all required fields.';
    }

    if (strlen($fullName) > 100 || strlen($email) > 150 || strlen($phone) > 20) {
        $errors[] = 'Some account details exceed the allowed length.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (!in_array($role, ['customer', 'restaurant'], true)) {
        $errors[] = 'Invalid account type.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$termsAccepted) {
        $errors[] = 'Please accept the Terms and Conditions to create your account.';
    }

    // 4. Validate restaurant data
    if ($role === 'restaurant') {

        if (
            $restaurantName === '' ||
            $description === '' ||
            $restaurantPhone === '' ||
            $address === '' ||
            $pickupInstructions === ''
        ) {
            $errors[] = 'Please complete all restaurant information.';
        }

        if (
            strlen($restaurantName) > 150 ||
            strlen($restaurantPhone) > 20 ||
            strlen($address) > 255
        ) {
            $errors[] = 'Some restaurant details exceed the allowed length.';
        }
    }

    // 5. Check email and save data
    if (!$errors) {

        try {
            $check = $pdo->prepare(
                'SELECT user_id FROM users WHERE email = ?'
            );

            $check->execute([$email]);

            if ($check->fetch()) {

                $errors[] = 'This email is already registered.';

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Start database transaction
                $pdo->beginTransaction();

                // Insert user account
                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (full_name, email, password, phone, role)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $fullName,
                    $email,
                    $hashedPassword,
                    $phone,
                    $role
                ]);

                // Get the new user ID
                $userId = (int) $pdo->lastInsertId();

                // Insert restaurant details if needed
                if ($role === 'restaurant') {

                    $restaurantStmt = $pdo->prepare(
                        "INSERT INTO restaurants
                        (user_id, restaurant_name, description,
                         phone_number, address, pickup_instructions,
                         approval_status)
                        VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );

                    $restaurantStmt->execute([
                        $userId,
                        $restaurantName,
                        $description,
                        $restaurantPhone,
                        $address,
                        $pickupInstructions,
                        'pending'
                    ]);
                }

                // Save database changes
                $pdo->commit();

                if ($role === 'customer') {
                    // Customer accounts remain available immediately.
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['full_name'] = $fullName;
                    $_SESSION['role'] = $role;
                    header('Location: customer/dashboard.php');
                } else {
                    // Restaurant accounts must be approved before they receive a session.
                    unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role']);
                    session_regenerate_id(true);
                    header('Location: login.php?registered=restaurant');
                }

                exit;
            }

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $errors[] = 'Registration failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Create Account | SaveBites</title>

    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/pages/login.css">
    <link rel="stylesheet" href="assets/css/pages/register.css">
  <link rel="stylesheet" href="assets/css/responsive-modern.css" />
</head>

<body class="login-page">

<main class="login-shell register-shell">
    <aside class="login-story" aria-labelledby="storyTitle">
        <a class="brand" href="index.php" aria-label="SaveBites home">
            <span class="brand-mark"><img src="assets/img/logo.png" alt=""></span>
            <span>SaveBites</span>
        </a>

        <div class="story-copy">
            <span class="story-kicker"><span class="kicker-dot"></span> GOOD FOOD, SECOND CHANCES</span>
            <h1 id="storyTitle">Join SaveBites!</h1>
            <p class="story-lead">Be part of the solution.</p>
            <p class="story-description">Create your account and help reduce food waste while enjoying great deals!</p>
        </div>

        <div class="food-scene" role="img" aria-label="A freshly rescued burger meal with fries, vegetables and a takeaway box">
            <span class="scene-orbit orbit-one"></span>
            <span class="scene-orbit orbit-two"></span>
            <span class="scene-spark spark-one" aria-hidden="true">✦</span>
            <span class="scene-spark spark-two" aria-hidden="true">✳</span>
            <div class="food-plate">
                <img class="hero-food" src="assets/img/foods/mcdonalds_burger_meal.jpg" alt="">
            </div>
            <div class="food-bubble bubble-fries">
                <img src="assets/img/foods/mcdonalds_french_fries.jpg" alt="">
            </div>
            <div class="food-bubble bubble-fresh">
                <img src="assets/img/foods/pizzahut_vegetable_pizza.jpg" alt="">
            </div>
            <div class="rescue-note">
                <span class="rescue-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M20.2 8.7c0 5.2-8.2 10.1-8.2 10.1S3.8 13.9 3.8 8.7A4.2 4.2 0 0 1 12 6.8a4.2 4.2 0 0 1 8.2 1.9Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="m8.8 11.7 2.1 2.1 4.4-4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span><strong>Good food, saved</strong><small>One meal at a time</small></span>
            </div>
        </div>

        <div class="story-footer">
            <span class="footer-leaf" aria-hidden="true">✳</span>
            <span>Fresh finds. Local pickup. Less waste.</span>
        </div>
    </aside>

    <section class="login-panel register-panel" aria-labelledby="registerTitle">
        <div class="login-mobile-brand">
            <a class="brand" href="index.php" aria-label="SaveBites home">
                <span class="brand-mark"><img src="assets/img/logo.png" alt=""></span>
                <span>SaveBites</span>
            </a>
        </div>

        <div class="login-card register-card">
            <div class="card-heading">
                <span class="card-eyebrow">A FRESH START, RIGHT HERE</span>
                <h2 id="registerTitle">Create Account</h2>
                <p class="subtitle" id="register-subtitle">Save more. Waste less.</p>
            </div>

            <?php if ($errors): ?>
                <ul class="register-errors" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="register-form" method="POST" action="">
                <div class="form-grid">
                    <div class="register-field">
                        <label for="full_name">Full Name</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.3" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M5 20c.7-3.3 3.2-5 7-5s6.3 1.7 7 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                            <input id="full_name" name="full_name" autocomplete="name" placeholder="Your full name" required
                                value="<?= htmlspecialchars($readString('full_name'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <div class="register-field">
                        <label for="phone">Phone Number</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M7.3 3.5h2.5l1.3 4-1.8 1.8a15 15 0 0 0 5.4 5.4l1.8-1.8 4 1.3v2.5a2 2 0 0 1-2.2 2A16.8 16.8 0 0 1 5.3 5.7a2 2 0 0 1 2-2.2Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <input id="phone" name="phone" autocomplete="tel" placeholder="+20 ..." required
                                value="<?= htmlspecialchars($readString('phone'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <div class="register-field full-width">
                        <label for="email">Email Address</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="3.5" y="5" width="17" height="14" rx="3" stroke="currentColor" stroke-width="1.7"/>
                                <path d="m5 7 7 5.5L19 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <input id="email" type="email" name="email" autocomplete="email" placeholder="you@example.com" required
                                value="<?= htmlspecialchars($readString('email'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <fieldset class="register-field full-width role-fieldset">
                        <legend>Account Type</legend>
                        <div class="role-picker" role="radiogroup" aria-label="Account Type">
                            <div class="role-option">
                                <input type="radio" id="role_customer" name="role" value="customer"
                                    <?= $postedRole === 'customer' ? 'checked' : '' ?>>
                                <label for="role_customer">
                                    <span class="role-icon customer-role-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="M4 10.5h16M6 10.5l1.2 9h9.6l1.2-9M8.2 10.5l1.4-5m6.2 5-1.4-5M4 10.5l2-4h12l2 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M9 15h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                        </svg>
                                    </span>
                                    <span class="role-text"><strong>Customer</strong><small>Discover and save meals</small></span>
                                </label>
                            </div>
                            <div class="role-option">
                                <input type="radio" id="role_restaurant" name="role" value="restaurant"
                                    <?= $postedRole === 'restaurant' ? 'checked' : '' ?>>
                                <label for="role_restaurant">
                                    <span class="role-icon restaurant-role-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <path d="M4 20h16M6 20V9l6-5 6 5v11M9 20v-6h6v6M9 9h.01M15 9h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </span>
                                    <span class="role-text"><strong>Restaurant</strong><small>Publish surplus food</small></span>
                                </label>
                            </div>
                        </div>
                    </fieldset>
                </div>

                <div id="restaurant-fields" class="restaurant-fields<?= $postedRole === 'restaurant' ? ' is-visible' : '' ?>"
                    <?= $postedRole === 'restaurant' ? '' : 'hidden' ?>>
                    <div class="restaurant-fields-heading">
                        <span class="restaurant-heading-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M4 20h16M6 20V9l6-5 6 5v11M9 20v-6h6v6M9 9h.01M15 9h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        <span><strong>Restaurant details</strong><small>Help customers find and collect your offers.</small></span>
                    </div>

                    <div class="form-grid restaurant-grid">
                        <div class="register-field">
                            <label for="restaurant_name">Restaurant Name</label>
                            <input id="restaurant_name" name="restaurant_name" placeholder="Your restaurant"
                                value="<?= htmlspecialchars($readString('restaurant_name'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="register-field">
                            <label for="restaurant_phone">Restaurant Phone</label>
                            <input id="restaurant_phone" name="restaurant_phone" placeholder="+20 ..."
                                value="<?= htmlspecialchars($readString('restaurant_phone'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="register-field full-width">
                            <label for="address">Address</label>
                            <input id="address" name="address" placeholder="Street, area, city"
                                value="<?= htmlspecialchars($readString('address'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="register-field">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" placeholder="Tell us about your food and restaurant"><?= htmlspecialchars($readString('description'), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="register-field">
                            <label for="pickup_instructions">Pickup Instructions</label>
                            <textarea id="pickup_instructions" name="pickup_instructions" placeholder="How should customers collect their order?"><?= htmlspecialchars($readString('pickup_instructions'), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="form-grid password-grid">
                    <div class="register-field">
                        <label for="password">Password</label>
                        <div class="input-wrap password-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="4.5" y="10" width="15" height="11" rx="2.5" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                            <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required placeholder="8+ characters">
                            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                    <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.7"/>
                                </svg>
                            </button>
                        </div>
                        <div class="password-strength" id="password-strength" data-strength="0" aria-live="polite">
                            <div class="strength-bars" aria-hidden="true">
                                <span></span><span></span><span></span><span></span>
                            </div>
                            <span class="strength-label">Use 8+ characters for a stronger password</span>
                        </div>
                    </div>

                    <div class="register-field">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="input-wrap password-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="4.5" y="10" width="15" height="11" rx="2.5" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                            <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" minlength="8" required placeholder="Repeat password">
                            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="confirm_password">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                    <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.7"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="terms-option">
                    <input id="terms" name="terms" type="checkbox" value="accepted" required
                        <?= $termsAccepted ? 'checked' : '' ?>>
                    <label class="terms-label" for="terms">
                        <span class="terms-check" aria-hidden="true"></span>
                        <span>I agree to the SaveBites</span>
                    </label>
                    <a class="terms-link" href="#terms-dialog" data-open-terms aria-haspopup="dialog" aria-controls="terms-dialog">Terms and Conditions</a><span>.</span>
                </div>

                <button class="submit-button" id="register-submit" type="submit">
                    <span>Create customer account</span>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4.5 12h14m-5.5-5.5L18.5 12 13 17.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </form>

            <dialog class="terms-dialog" id="terms-dialog" aria-labelledby="terms-dialog-title">
                <div class="terms-dialog-content">
                    <div class="terms-dialog-heading">
                        <div>
                            <span class="terms-dialog-eyebrow">SAVEBITES COMMUNITY</span>
                            <h2 id="terms-dialog-title">Terms and Conditions</h2>
                        </div>
                        <button class="terms-dialog-close" type="button" data-close-terms aria-label="Close terms">Close</button>
                    </div>
                    <p>By creating a SaveBites account, you agree to use the service responsibly and provide accurate account information.</p>
                    <ul>
                        <li>Keep your login details private and use your account only for lawful activity.</li>
                        <li>Customers should follow the restaurant's pickup instructions and collect orders as agreed.</li>
                        <li>Restaurants must provide accurate offer details and fulfill confirmed orders. Restaurant accounts require approval before access to management features.</li>
                        <li>Do not misuse the service or interfere with other users' accounts, orders, or listings.</li>
                    </ul>
                    <p class="terms-dialog-note">You must check the agreement box to finish registration.</p>
                </div>
            </dialog>

            <p class="register-link">Already have an account? <a href="login.php">Login</a></p>
        </div>

        <p class="login-panel-footer"><a href="index.php">← Back to home</a><span>© <?= date('Y') ?> SaveBites</span></p>
    </section>
</main>

<script src="assets/js/pages/register.js" defer></script>
</body>
</html>
