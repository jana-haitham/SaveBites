<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$error = $_SESSION['auth_notice'] ?? '';
unset($_SESSION['auth_notice']);

if (isset($_GET['registered']) && $_GET['registered'] === 'restaurant') {
    $success = 'Your restaurant registration was received. You can sign in to your restaurant account after an admin approves it.';
} else {
    $success = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = '';
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $email = is_string($emailInput) ? trim($emailInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (
        !is_string($emailInput) ||
        !is_string($passwordInput) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $password === ''
    ) {
        $error = 'Enter a valid email address and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT user_id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Email or password is incorrect.';
        } elseif ($user['role'] === 'restaurant') {
            $restaurantStmt = $pdo->prepare(
                'SELECT approval_status, rejection_reason FROM restaurants WHERE user_id = ? LIMIT 1'
            );
            $restaurantStmt->execute([(int) $user['user_id']]);
            $restaurant = $restaurantStmt->fetch();

            if (!$restaurant) {
                $error = 'The restaurant profile could not be found. Please contact support.';
            } elseif ($restaurant['approval_status'] === 'pending') {
                $error = 'Your restaurant registration is waiting for admin approval. You will be able to access the restaurant portal once it is approved.';
            } elseif ($restaurant['approval_status'] === 'rejected') {
                $error = 'Your restaurant registration was rejected.';
                if (!empty($restaurant['rejection_reason'])) {
                    $error .= ' Reason: ' . $restaurant['rejection_reason'];
                }
            } elseif ($restaurant['approval_status'] !== 'approved') {
                $error = 'Restaurant account status could not be verified. Please contact support.';
            }
        }

        if ($error === '') {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } elseif ($user['role'] === 'restaurant') {
                header('Location: restaurant/dashboard.php');
            } else {
                header('Location: customer/offers.php');
            }
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | SaveBites</title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/pages/login.css">
  <link rel="stylesheet" href="assets/css/responsive-modern.css" />
</head>
<body class="login-page">
<main class="login-shell">
    <aside class="login-story" aria-labelledby="storyTitle">
        <a class="brand" href="index.php" aria-label="SaveBites home">
            <span class="brand-mark"><img src="assets/img/logo.png" alt=""></span>
            <span>SaveBites</span>
        </a>

        <div class="story-copy">
            <span class="story-kicker"><span class="kicker-dot"></span> GOOD FOOD, SECOND CHANCES</span>
            <h1 id="storyTitle">Welcome Back!</h1>
            <p class="story-lead">Good food deserves a second chance.</p>
            <p class="story-description">Find something delicious, save a little, and help good food find its next table.</p>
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
            <span>Better prices. Less waste. More good days.</span>
        </div>
    </aside>

    <section class="login-panel" aria-labelledby="loginTitle">
        <div class="login-mobile-brand">
            <a class="brand" href="index.php" aria-label="SaveBites home">
                <span class="brand-mark"><img src="assets/img/logo.png" alt=""></span>
                <span>SaveBites</span>
            </a>
        </div>

        <div class="login-card">
            <div class="card-heading">
                <span class="card-eyebrow">YOUR TABLE IS WAITING</span>
                <h2 id="loginTitle">Log in</h2>
                <p class="subtitle">Save more. Waste less.</p>
            </div>

            <?php if ($error !== ''): ?>
                <p class="message error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <p class="message success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form class="login-form" method="POST" action="login.php">
                <label for="email">Email address</label>
                <div class="input-wrap">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <rect x="3.5" y="5" width="17" height="14" rx="3" stroke="currentColor" stroke-width="1.7"/>
                        <path d="m5 7 7 5.5L19 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <input id="email" type="email" name="email" autocomplete="email" placeholder="you@example.com" required
                        value="<?= htmlspecialchars(is_string($_POST['email'] ?? null) ? $_POST['email'] : '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <label for="password">Password</label>
                <div class="input-wrap password-wrap">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <rect x="4.5" y="10" width="15" height="11" rx="2.5" stroke="currentColor" stroke-width="1.7"/>
                        <path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                    </svg>
                    <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
                    <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="password">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.7"/>
                        </svg>
                    </button>
                </div>

                <div class="form-options">
                    <label class="remember-option" for="remember">
                        <input id="remember" type="checkbox" name="remember" value="1">
                        <span class="custom-check" aria-hidden="true"></span>
                        <span>Remember me</span>
                    </label>
                    <span class="recovery-note" title="Contact your administrator if you need help accessing your account">Need help?</span>
                </div>

                <button class="submit-button" type="submit">
                    <span>Log in to SaveBites</span>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4.5 12h14m-5.5-5.5L18.5 12 13 17.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </form>

            <p class="register-link">New to SaveBites? <a href="register.php">Sign up</a></p>
            <div class="card-trust">
                <span class="trust-icon" aria-hidden="true">✓</span>
                <span>A fresher way to enjoy good food.</span>
            </div>
        </div>

        <p class="login-panel-footer"><a href="index.php">← Back to home</a><span>© <?= date('Y') ?> SaveBites</span></p>
    </section>
</main>
<script src="assets/js/pages/login.js" defer></script>
</body>
</html>
