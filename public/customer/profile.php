<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

savebitesRequireRole('customer');
$navigationRole = savebitesCurrentRole($pdo);
if ($navigationRole !== 'customer') {
    unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role']);
    header('Location: ../login.php');
    exit;
}

$userStmt = $pdo->prepare(
    "SELECT full_name, email, phone, role, created_at
     FROM users
     WHERE user_id = ? AND role = 'customer'
     LIMIT 1"
);
$userStmt->execute([(int) $_SESSION['user_id']]);
$customer = $userStmt->fetch();
if (!is_array($customer)) {
    unset($_SESSION['user_id'], $_SESSION['full_name'], $_SESSION['role']);
    header('Location: ../login.php');
    exit;
}

$activityStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total_orders,
            COALESCE(SUM(order_status IN ('pending', 'preparing', 'ready')), 0) AS active_orders,
            COALESCE(SUM(order_status = 'completed'), 0) AS completed_orders,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END), 0) AS paid_total
     FROM orders
     WHERE user_id = ?"
);
$activityStmt->execute([(int) $_SESSION['user_id']]);
$activity = $activityStmt->fetch() ?: [];

$ordersStmt = $pdo->prepare(
    "SELECT o.order_id, o.restaurant_id, o.total_amount, o.payment_method,
            o.payment_status, o.order_status, o.pickup_code, o.created_at,
            o.transaction_reference, o.paymob_txn_id,
            r.restaurant_name,
            GROUP_CONCAT(
                CONCAT(oi.quantity, ' × ', COALESCE(fi.food_name, CONCAT('Food #', oi.food_id)))
                ORDER BY oi.order_item_id SEPARATOR ', '
            ) AS order_items
     FROM orders o
     LEFT JOIN restaurants r ON r.restaurant_id = o.restaurant_id
     LEFT JOIN order_items oi ON oi.order_id = o.order_id
     LEFT JOIN food_items fi ON fi.food_id = oi.food_id
     WHERE o.user_id = ?
     GROUP BY o.order_id, o.restaurant_id, o.total_amount, o.payment_method,
              o.payment_status, o.order_status, o.pickup_code, o.created_at,
              o.transaction_reference, o.paymob_txn_id, r.restaurant_name
     ORDER BY o.created_at DESC
     LIMIT 100"
);
$ordersStmt->execute([(int) $_SESSION['user_id']]);
$orders = $ordersStmt->fetchAll();

$cartNotice = $_SESSION['cart_notice'] ?? null;
unset($_SESSION['cart_notice']);

$profileNotice = $_SESSION['profile_notice'] ?? null;
unset($_SESSION['profile_notice']);

$profileEditOpen = !empty($_SESSION['profile_edit_open']);
unset($_SESSION['profile_edit_open']);

$profileForm = $_SESSION['profile_form'] ?? null;
unset($_SESSION['profile_form']);
$formName = (string) $customer['full_name'];
$formPhone = trim((string) ($customer['phone'] ?? ''));
if (is_array($profileForm)) {
    $postedName = $profileForm['full_name'] ?? null;
    $postedPhone = $profileForm['phone'] ?? null;
    if (is_string($postedName)) {
        $formName = $postedName;
    }
    if (is_string($postedPhone)) {
        $formPhone = $postedPhone;
    }
}

/* Avatar initials from full name */
$nameParts = explode(' ', trim((string) $customer['full_name']));
$initials   = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>My Profile | SaveBites</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/pages/customer/profile.css" />
  <link rel="stylesheet" href="../assets/css/role-themes.css" />
  <link rel="icon" type="image/png" href="../assets/img/logo.png" />
  <link rel="stylesheet" href="../assets/css/responsive-modern.css" />
</head>
<body class="customer-profile-page" data-user-theme="customer" data-profile-edit="<?= $profileEditOpen ? 'open' : 'closed' ?>">

  <!-- ═══════════════════════ TOP NAV ═══════════════════════ -->
  <header class="topbar">
    <a class="brand" href="../index.php">
      <img class="brand-mark" src="../assets/img/logo.png" alt="SaveBites logo" />
      <span>SaveBites</span>
    </a>
    <?php require __DIR__ . '/_nav.php'; ?>
  </header>

  <!-- ═══════════════════════ PAGE WRAP ═══════════════════════ -->
  <div class="page-layout page-layout-full">
    <main class="profile-wrap">

      <!-- ── Notice banner ── -->
      <?php if (is_array($cartNotice)): ?>
        <div class="pf-notice pf-notice--<?= htmlspecialchars((string) ($cartNotice['type'] ?? 'success'), ENT_QUOTES, 'UTF-8') ?>" role="status">
          <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <?php if (($cartNotice['type'] ?? '') === 'error'): ?>
              <circle cx="10" cy="10" r="8.5" stroke="currentColor" stroke-width="1.5"/>
              <path d="M10 6v4m0 2.5v.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            <?php else: ?>
              <circle cx="10" cy="10" r="8.5" stroke="currentColor" stroke-width="1.5"/>
              <path d="m7 10 2 2 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <?php endif; ?>
          </svg>
          <?= htmlspecialchars((string) ($cartNotice['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <?php if (is_array($profileNotice)): ?>
        <div class="pf-notice pf-notice--<?= htmlspecialchars((string) ($profileNotice['type'] ?? 'success'), ENT_QUOTES, 'UTF-8') ?>" role="<?= ($profileNotice['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
          <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <?php if (($profileNotice['type'] ?? '') === 'error'): ?>
              <circle cx="10" cy="10" r="8.5" stroke="currentColor" stroke-width="1.5"/>
              <path d="M10 6v4m0 2.5v.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            <?php else: ?>
              <circle cx="10" cy="10" r="8.5" stroke="currentColor" stroke-width="1.5"/>
              <path d="m7 10 2 2 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <?php endif; ?>
          </svg>
          <?= htmlspecialchars((string) ($profileNotice['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <!-- ── Profile hero header ── -->
      <header class="pf-hero">
        <div class="pf-hero__avatar" aria-hidden="true"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
        <div class="pf-hero__copy">
          <div class="pf-hero__badge">
            <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><circle cx="8" cy="6" r="2.8" stroke="currentColor" stroke-width="1.4"/><path d="M2.5 14c.6-2.8 2.7-4.3 5.5-4.3s4.9 1.5 5.5 4.3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
            Customer
          </div>
          <h1 class="pf-hero__name"><?= htmlspecialchars((string) $customer['full_name'], ENT_QUOTES, 'UTF-8') ?></h1>
          <p class="pf-hero__sub">Manage your account, track your activity, and view your rescued meals.</p>
        </div>
        <div class="pf-hero__meta">
          <span class="pf-hero__since">
            <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><rect x="2" y="3" width="12" height="11" rx="2" stroke="currentColor" stroke-width="1.4"/><path d="M5 2v2m6-2v2M2 7h12" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
            Member since <?= htmlspecialchars(date('M Y', strtotime((string) $customer['created_at'])), ENT_QUOTES, 'UTF-8') ?>
          </span>
          <form method="post" action="../logout.php" class="pf-hero__logout-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesAuthCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
            <button class="pf-btn pf-btn--ghost pf-btn--sm" type="submit">
              <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M13.5 7V5.5A2.5 2.5 0 0 0 11 3H5.5A2.5 2.5 0 0 0 3 5.5v9A2.5 2.5 0 0 0 5.5 17H11a2.5 2.5 0 0 0 2.5-2.5V13M17 10H8m3-3-3 3 3 3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              Log out
            </button>
          </form>
        </div>
      </header>

      <!-- ── Tab navigation ── -->
      <nav class="pf-tabs" aria-label="Profile sections" role="tablist">
        <button class="pf-tab pf-tab--active" role="tab" aria-selected="true" aria-controls="tab-personal" data-tab="personal">
          <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="7" r="3.2" stroke="currentColor" stroke-width="1.5"/><path d="M3.5 18c.7-3.5 3.3-5.5 6.5-5.5s5.8 2 6.5 5.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
          Personal Info
        </button>
        <button class="pf-tab" role="tab" aria-selected="false" aria-controls="tab-overview" data-tab="overview">
          <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><rect x="3" y="11" width="3.5" height="6" rx="1" stroke="currentColor" stroke-width="1.5"/><rect x="8.25" y="7" width="3.5" height="10" rx="1" stroke="currentColor" stroke-width="1.5"/><rect x="13.5" y="3" width="3.5" height="14" rx="1" stroke="currentColor" stroke-width="1.5"/></svg>
          Overview
        </button>
        <button class="pf-tab" role="tab" aria-selected="false" aria-controls="tab-orders" data-tab="orders">
          <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 3h12a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.5"/><path d="M7 7h6M7 10h6M7 13h3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
          My Orders
          <span class="pf-tab__count"><?= count($orders) ?></span>
        </button>
      </nav>

      <!-- ══════════ TAB: PERSONAL INFO ══════════ -->
      <section class="pf-panel" id="tab-personal" role="tabpanel" aria-labelledby="">

        <div class="pf-card">
          <div class="pf-card__head">
            <div class="pf-card__title-wrap">
              <span class="pf-card__icon pf-card__icon--green">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="7" r="3.2" stroke="currentColor" stroke-width="1.5"/><path d="M3.5 18c.7-3.5 3.3-5.5 6.5-5.5s5.8 2 6.5 5.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
              </span>
              <div>
                <h2 class="pf-card__title">Personal Information</h2>
                <p class="pf-card__subtitle">Your account details on SaveBites.</p>
              </div>
            </div>
            <button class="pf-btn pf-btn--outline pf-btn--sm" id="editProfileBtn" type="button">
              <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M14.3 3.7a2 2 0 0 1 2.8 2.8L6.5 17.1 3 17.7l.6-3.5L14.3 3.7Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
              Edit Profile
            </button>
          </div>

          <!-- View mode -->
          <div class="pf-info-grid" id="viewMode">
            <div class="pf-info-field">
              <span class="pf-info-field__icon">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="7" r="3.2" stroke="currentColor" stroke-width="1.4"/><path d="M3.5 18c.7-3.5 3.3-5.5 6.5-5.5s5.8 2 6.5 5.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
              </span>
              <div>
                <dt>Full Name</dt>
                <dd><?= htmlspecialchars((string) $customer['full_name'], ENT_QUOTES, 'UTF-8') ?></dd>
              </div>
            </div>
            <div class="pf-info-field">
              <span class="pf-info-field__icon">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><rect x="2.5" y="4.5" width="15" height="11" rx="2" stroke="currentColor" stroke-width="1.4"/><path d="m3 6 7 5 7-5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
              <div>
                <dt>Email Address</dt>
                <dd><?= htmlspecialchars((string) $customer['email'], ENT_QUOTES, 'UTF-8') ?></dd>
              </div>
            </div>
            <div class="pf-info-field">
              <span class="pf-info-field__icon">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5.3 3h2.6l1.3 4-1.9 1.9a12.5 12.5 0 0 0 4.5 4.5L13.7 12l4 1.3v2.6a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 3.3 5.2 2 2 0 0 1 5.3 3Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
              <div>
                <dt>Phone Number</dt>
                <dd><?= htmlspecialchars(trim((string) ($customer['phone'] ?? '')) !== '' ? (string) $customer['phone'] : 'Not provided', ENT_QUOTES, 'UTF-8') ?></dd>
              </div>
            </div>
            <div class="pf-info-field">
              <span class="pf-info-field__icon">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 2.5 3 7v11h5v-5h4v5h5V7l-7-4.5Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
              <div>
                <dt>Account Type</dt>
                <dd><span class="pf-badge pf-badge--green"><?= htmlspecialchars(ucfirst((string) $customer['role']), ENT_QUOTES, 'UTF-8') ?></span></dd>
              </div>
            </div>
            <div class="pf-info-field">
              <span class="pf-info-field__icon">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><rect x="2" y="3" width="16" height="14" rx="2" stroke="currentColor" stroke-width="1.4"/><path d="M6 2v2m8-2v2M2 8h16" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
              </span>
              <div>
                <dt>Member Since</dt>
                <dd><?= htmlspecialchars(date('F j, Y', strtotime((string) $customer['created_at'])), ENT_QUOTES, 'UTF-8') ?></dd>
              </div>
            </div>
            <div class="pf-info-field">
              <span class="pf-info-field__icon pf-info-field__icon--active">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 2a8 8 0 1 0 0 16A8 8 0 0 0 10 2Z" stroke="currentColor" stroke-width="1.4"/><path d="m7 10 2 2 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
              <div>
                <dt>Account Status</dt>
                <dd><span class="pf-badge pf-badge--green">Active</span></dd>
              </div>
            </div>
          </div>

          <!-- Edit mode (hidden by default) -->
          <form class="pf-edit-form" id="editMode" method="post" action="update_profile.php" hidden>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(savebitesAuthCsrfToken(), ENT_QUOTES, 'UTF-8') ?>" />
            <div class="pf-edit-grid">
              <div class="pf-edit-field">
                <label for="edit_full_name">Full Name</label>
                <input id="edit_full_name" name="full_name" type="text" autocomplete="name"
                       value="<?= htmlspecialchars($formName, ENT_QUOTES, 'UTF-8') ?>"
                       data-original="<?= htmlspecialchars((string) $customer['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Your full name" maxlength="100" required />
              </div>
              <div class="pf-edit-field">
                <label for="edit_phone">Phone Number</label>
                <input id="edit_phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required
                       value="<?= htmlspecialchars($formPhone, ENT_QUOTES, 'UTF-8') ?>"
                       data-original="<?= htmlspecialchars(trim((string) ($customer['phone'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="+20 ..." minlength="7" maxlength="20" />
              </div>
              <div class="pf-edit-field pf-edit-field--locked">
                <label for="edit_email">Email Address</label>
                <input id="edit_email" type="email" value="<?= htmlspecialchars((string) $customer['email'], ENT_QUOTES, 'UTF-8') ?>" readonly tabindex="-1" />
                <small>Email stays linked to this account and is not changed here.</small>
              </div>
            </div>
            <div class="pf-edit-actions">
              <button class="pf-btn pf-btn--primary pf-btn--sm" type="submit">Save changes</button>
              <button class="pf-btn pf-btn--ghost pf-btn--sm" type="button" id="cancelEditBtn">Cancel</button>
            </div>
          </form>
        </div>

      </section>

      <!-- ══════════ TAB: OVERVIEW ══════════ -->
      <section class="pf-panel pf-panel--hidden" id="tab-overview" role="tabpanel">

        <div class="pf-card">
          <div class="pf-card__head">
            <div class="pf-card__title-wrap">
              <span class="pf-card__icon pf-card__icon--blue">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><rect x="3" y="11" width="3.5" height="6" rx="1" stroke="currentColor" stroke-width="1.5"/><rect x="8.25" y="7" width="3.5" height="10" rx="1" stroke="currentColor" stroke-width="1.5"/><rect x="13.5" y="3" width="3.5" height="14" rx="1" stroke="currentColor" stroke-width="1.5"/></svg>
              </span>
              <div>
                <h2 class="pf-card__title">Account Overview</h2>
                <p class="pf-card__subtitle">A snapshot of your SaveBites activity.</p>
              </div>
            </div>
          </div>

          <div class="pf-stats-grid">
            <article class="pf-stat">
              <div class="pf-stat__icon pf-stat__icon--green">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </div>
              <div class="pf-stat__body">
                <strong><?= number_format((int) ($activity['total_orders'] ?? 0)) ?></strong>
                <span>Total Orders</span>
                <small>All orders placed</small>
              </div>
            </article>

            <article class="pf-stat">
              <div class="pf-stat__icon pf-stat__icon--amber">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6"/><path d="M12 7v5l3 3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </div>
              <div class="pf-stat__body">
                <strong><?= number_format((int) ($activity['active_orders'] ?? 0)) ?></strong>
                <span>Active Orders</span>
                <small>Awaiting pickup</small>
              </div>
            </article>

            <article class="pf-stat">
              <div class="pf-stat__icon pf-stat__icon--teal">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2Z" stroke="currentColor" stroke-width="1.6"/><path d="m8 12 3 3 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </div>
              <div class="pf-stat__body">
                <strong><?= number_format((int) ($activity['completed_orders'] ?? 0)) ?></strong>
                <span>Completed</span>
                <small>Successfully done</small>
              </div>
            </article>

            <article class="pf-stat">
              <div class="pf-stat__icon pf-stat__icon--purple">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><line x1="12" y1="1" x2="12" y2="23" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </div>
              <div class="pf-stat__body">
                <strong>EGP&nbsp;<?= number_format((float) ($activity['paid_total'] ?? 0), 2) ?></strong>
                <span>Total Paid</span>
                <small>Recorded payments</small>
              </div>
            </article>
          </div>
        </div>

      </section>

      <!-- ══════════ TAB: MY ORDERS ══════════ -->
      <section class="pf-panel pf-panel--hidden" id="tab-orders" role="tabpanel">

        <div class="pf-card">
          <div class="pf-card__head">
            <div class="pf-card__title-wrap">
              <span class="pf-card__icon pf-card__icon--terra">
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 3h12a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.5"/><path d="M7 7h6M7 10h6M7 13h3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
              </span>
              <div>
                <h2 class="pf-card__title">My Orders</h2>
                <p class="pf-card__subtitle">Your current and previous rescued meals.</p>
              </div>
            </div>
            <span class="pf-orders-count"><?= count($orders) ?> order<?= count($orders) !== 1 ? 's' : '' ?></span>
          </div>

          <?php if ($orders): ?>
            <div class="pf-orders-list">
              <?php foreach ($orders as $order):
                $orderStatus = (string) $order['order_status'];
                $statusMeta  = match ($orderStatus) {
                  'completed' => ['label' => 'Completed',  'mod' => 'complete'],
                  'cancelled' => ['label' => 'Cancelled',  'mod' => 'cancelled'],
                  'preparing' => ['label' => 'Preparing',  'mod' => 'progress'],
                  'ready'     => ['label' => 'Ready',      'mod' => 'progress'],
                  default     => ['label' => 'Pending',    'mod' => 'pending'],
                };
              ?>
                <div class="pf-order-row">
                  <div class="pf-order-row__id">
                    <span class="pf-order-row__num">#SB-<?= htmlspecialchars(str_pad((string) $order['order_id'], 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="pf-order-row__date"><?= htmlspecialchars(date('M j, Y · g:i A', strtotime((string) $order['created_at'])), ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <div class="pf-order-row__restaurant">
                    <span class="pf-order-row__rest-name"><?= htmlspecialchars((string) ($order['restaurant_name'] ?? 'Restaurant #' . $order['restaurant_id']), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="pf-order-row__items"><?= htmlspecialchars((string) ($order['order_items'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <div class="pf-order-row__price">EGP <?= number_format((float) $order['total_amount'], 2) ?></div>
                  <div class="pf-order-row__status">
                    <span class="pf-status pf-status--<?= $statusMeta['mod'] ?>"><?= $statusMeta['label'] ?></span>
                  </div>
                  <div class="pf-order-row__pickup">
                    <span class="pf-order-row__code-label">Pickup code</span>
                    <span class="pf-order-row__code"><?= htmlspecialchars((string) $order['pickup_code'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <div class="pf-order-row__payment">
                    <?php
                      $pmLabel = $order['payment_method'] === 'online' ? 'Online' : 'Cash on Pickup';
                      $psClass = match((string)$order['payment_status']) {
                        'paid'     => 'pf-pay--paid',
                        'failed'   => 'pf-pay--failed',
                        'refunded' => 'pf-pay--refunded',
                        default    => 'pf-pay--pending',
                      };
                      $psLabel = ucfirst((string)$order['payment_status']);
                      // Retry: online order, still pending or failed, order not yet completed/cancelled
                      $canRetry = $order['payment_method'] === 'online'
                               && in_array((string)$order['payment_status'], ['pending','failed'], true)
                               && in_array((string)$order['order_status'], ['pending','preparing'], true)
                               && !empty($order['transaction_reference'])
                               && str_starts_with((string)$order['transaction_reference'], 'SB-');
                      // Show Paymob txn id as the visible payment reference (not the internal SB-... key)
                      $txnRef = trim((string)($order['paymob_txn_id'] ?? ''));
                    ?>
                    <span class="pf-order-row__code-label"><?= htmlspecialchars($pmLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="pf-pay-status <?= $psClass ?>"><?= htmlspecialchars($psLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if ($canRetry): ?>
                      <a class="pf-btn pf-btn--outline pf-btn--sm" style="margin-top:6px;display:inline-block;"
                         href="payment_retry.php?ref=<?= urlencode((string)$order['transaction_reference']) ?>">
                        Retry payment
                      </a>
                    <?php endif; ?>
                    <?php if ($txnRef !== ''): ?>
                      <span class="pf-order-row__code-label" style="margin-top:2px;font-size:9px;">Txn: <?= htmlspecialchars($txnRef, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="pf-empty">
              <div class="pf-empty__icon" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none"><circle cx="24" cy="24" r="20" stroke="currentColor" stroke-width="1.5" opacity=".25"/><path d="M17 20h14M17 25h9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><rect x="14" y="14" width="20" height="20" rx="4" stroke="currentColor" stroke-width="1.5" opacity=".4"/></svg>
              </div>
              <strong>No orders yet</strong>
              <p>Your rescued meals will appear here once you place your first order.</p>
              <a class="pf-btn pf-btn--primary" href="offers.php">Browse Offers</a>
            </div>
          <?php endif; ?>
        </div>

      </section>

    </main>
  </div>

  <script>
    (function () {
      var tabs   = Array.prototype.slice.call(document.querySelectorAll('.pf-tab[data-tab]'));
      var panels = Array.prototype.slice.call(document.querySelectorAll('.pf-panel'));

      function activateTab(name) {
        var target = null;
        for (var i = 0; i < tabs.length; i++) {
          if (tabs[i].getAttribute('data-tab') === name) { target = tabs[i]; break; }
        }
        if (!target) target = tabs[0];
        if (!target) return;

        for (var i = 0; i < tabs.length; i++) {
          var active = tabs[i] === target;
          if (active) {
            tabs[i].classList.add('pf-tab--active');
            tabs[i].setAttribute('aria-selected', 'true');
          } else {
            tabs[i].classList.remove('pf-tab--active');
            tabs[i].setAttribute('aria-selected', 'false');
          }
        }

        var targetId = 'tab-' + target.getAttribute('data-tab');
        for (var j = 0; j < panels.length; j++) {
          if (panels[j].id === targetId) {
            panels[j].classList.remove('pf-panel--hidden');
          } else {
            panels[j].classList.add('pf-panel--hidden');
          }
        }
      }

      for (var k = 0; k < tabs.length; k++) {
        (function (tab) {
          tab.addEventListener('click', function () {
            activateTab(tab.getAttribute('data-tab'));
          });
        })(tabs[k]);
      }

      // ── Edit Profile ──────────────────────────────────
      var editBtn  = document.getElementById('editProfileBtn');
      var cancelBtn = document.getElementById('cancelEditBtn');
      var viewMode  = document.getElementById('viewMode');
      var editMode  = document.getElementById('editMode');

      function showEdit() {
        if (viewMode) viewMode.setAttribute('hidden', '');
        if (editMode) editMode.removeAttribute('hidden');
        if (editBtn)  editBtn.hidden = true;
        var nameField = document.getElementById('edit_full_name');
        if (nameField) { nameField.focus(); nameField.setSelectionRange(nameField.value.length, nameField.value.length); }
      }

      function hideEdit() {
        if (editMode) {
          var inputs = editMode.querySelectorAll('input[data-original]');
          for (var n = 0; n < inputs.length; n++) {
            inputs[n].value = inputs[n].getAttribute('data-original');
          }
          editMode.setAttribute('hidden', '');
        }
        if (viewMode) viewMode.removeAttribute('hidden');
        if (editBtn)  { editBtn.hidden = false; editBtn.focus(); }
      }

      if (editBtn)   editBtn.addEventListener('click', showEdit);
      if (cancelBtn) cancelBtn.addEventListener('click', hideEdit);

      if (document.body.getAttribute('data-profile-edit') === 'open') {
        activateTab('personal');
        showEdit();
      }
    })();
  </script>
  <script src="../assets/js/back-button.js" defer></script>
</body>
</html>
