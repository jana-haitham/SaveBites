<?php
$customerNavigationRole = array_key_exists('navigationRole', get_defined_vars())
    ? $navigationRole
    : savebitesCurrentRole($pdo);
$navigationRoot = isset($navigationRoot) && is_string($navigationRoot)
    ? $navigationRoot
    : '../';
$currentNavigationPage = basename($_SERVER['PHP_SELF'] ?? '');
$isCurrentNavigationPage = static fn(string $page): bool => $currentNavigationPage === $page;
?>
<div class="nav-actions" aria-label="Role navigation">
  <div class="nav-home-links" aria-label="Home sections">
    <a
      class="role-nav-link<?= $isCurrentNavigationPage('index.php') ? ' is-active' : '' ?>"
      href="<?= htmlspecialchars($navigationRoot . 'index.php', ENT_QUOTES, 'UTF-8') ?>"
      <?= $isCurrentNavigationPage('index.php') ? 'aria-current="page"' : '' ?>
    >Home</a>
    <a
      class="role-nav-link<?= $customerNavigationRole === 'customer' && $isCurrentNavigationPage('offers.php') ? ' is-active' : '' ?>"
      href="<?= htmlspecialchars($customerNavigationRole === 'customer' ? $navigationRoot . 'customer/offers.php' : $navigationRoot . 'index.php#offers', ENT_QUOTES, 'UTF-8') ?>"
      <?= $customerNavigationRole === 'customer' && $isCurrentNavigationPage('offers.php') ? 'aria-current="page"' : '' ?>
    >Offers</a>
    <a
      class="role-nav-link"
      href="<?= htmlspecialchars($navigationRoot . 'index.php#how', ENT_QUOTES, 'UTF-8') ?>"
    >How it works</a>
  </div>
  <div class="nav-role-links">
  <?php if ($customerNavigationRole === 'customer'): ?>
    <a
      class="customer-cart-link<?= $isCurrentNavigationPage('cart.php') ? ' is-active' : '' ?>"
      href="<?= htmlspecialchars($navigationRoot . 'customer/cart.php', ENT_QUOTES, 'UTF-8') ?>"
      aria-label="Open shopping cart"
      title="Shopping cart"
      <?= $isCurrentNavigationPage('cart.php') ? 'aria-current="page"' : '' ?>
    >
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 1.96 1.58h9.72a2 2 0 0 0 1.96-1.58L22 7H5.21"/></svg>
    </a>
    <a
      class="profile-icon-link"
      href="<?= htmlspecialchars($navigationRoot . 'customer/profile.php', ENT_QUOTES, 'UTF-8') ?>"
      aria-label="Open customer profile"
      title="Profile"
      <?= $isCurrentNavigationPage('profile.php') ? 'aria-current="page"' : '' ?>
    >
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
    </a>
  <?php elseif ($customerNavigationRole === 'restaurant'): ?>
    <a
      class="role-nav-link<?= $isCurrentNavigationPage('dashboard.php') ? ' is-active' : '' ?>"
      href="<?= htmlspecialchars($navigationRoot . 'restaurant/dashboard.php', ENT_QUOTES, 'UTF-8') ?>"
      <?= $isCurrentNavigationPage('dashboard.php') ? 'aria-current="page"' : '' ?>
    >Restaurant Panel</a>
    <span class="nav-divider" aria-hidden="true"></span>
    <a
      class="profile-icon-link"
      href="<?= htmlspecialchars($navigationRoot . 'restaurant/profile.php', ENT_QUOTES, 'UTF-8') ?>"
      aria-label="Open restaurant profile"
      title="Profile"
      <?= $isCurrentNavigationPage('profile.php') ? 'aria-current="page"' : '' ?>
    >
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
    </a>
  <?php elseif ($customerNavigationRole === 'admin'): ?>
    <a
      class="role-nav-link<?= $isCurrentNavigationPage('dashboard.php') ? ' is-active' : '' ?>"
      href="<?= htmlspecialchars($navigationRoot . 'admin/dashboard.php', ENT_QUOTES, 'UTF-8') ?>"
      <?= $isCurrentNavigationPage('dashboard.php') ? 'aria-current="page"' : '' ?>
    >Admin Panel</a>
    <span class="nav-divider" aria-hidden="true"></span>
    <a
      class="profile-icon-link"
      href="<?= htmlspecialchars($navigationRoot . 'admin/dashboard.php#account-settings', ENT_QUOTES, 'UTF-8') ?>"
      aria-label="Open admin profile"
      title="Profile"
    >
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
    </a>
  <?php else: ?>
    <a class="btn secondary small" href="<?= htmlspecialchars($navigationRoot . 'login.php', ENT_QUOTES, 'UTF-8') ?>">Login</a>
    <a class="btn primary small" href="<?= htmlspecialchars($navigationRoot . 'register.php', ENT_QUOTES, 'UTF-8') ?>">Register</a>
  <?php endif; ?>
  </div>
</div>
