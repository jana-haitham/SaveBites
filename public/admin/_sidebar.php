<?php
$adminActivePage = $adminActivePage ?? '';
$adminDisplayName = trim((string) ($_SESSION['full_name'] ?? 'Administrator'));
if ($adminDisplayName === '') {
    $adminDisplayName = 'Administrator';
}
$adminInitial = strtoupper(substr($adminDisplayName, 0, 1));

function savebitesAdminIcon(string $name): string
{
    $paths = [
        'overview' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'requests' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 3.5v3h6v-3M8 11h8M8 15h6"/>',
        'restaurant' => '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 9h.01M15 9h.01"/>',
        'customers' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'listings' => '<path d="M12 22c4.5-2.8 7-6.7 7-11.5A7 7 0 0 0 12 3a7 7 0 0 0-7 7.5C5 15.3 7.5 19.2 12 22Z"/><path d="M12 18V8m0 5 4-4m-4 7-4-4"/>',
        'orders' => '<path d="M4 3h16v18H4zM8 7h8M8 11h8M8 15h5"/>',
        'reports' => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/><path d="M15 9h4v4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.8 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.8-1l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.8-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.8 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2Z"/>',
    ];

    $content = $paths[$name] ?? $paths['overview'];
    return '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $content . '</svg>';
}

$adminNavigation = [
    ['key' => 'overview', 'label' => 'Overview', 'href' => 'dashboard.php', 'icon' => 'overview'],
    ['key' => 'requests', 'label' => 'Restaurant Requests', 'href' => 'restaurants.php?status=pending', 'icon' => 'requests'],
    ['key' => 'restaurants', 'label' => 'All Restaurants', 'href' => 'restaurants.php?status=all', 'icon' => 'restaurant'],
    ['key' => 'customers', 'label' => 'Customers', 'href' => 'customers.php', 'icon' => 'customers'],
    ['key' => 'listings', 'label' => 'Food Listings', 'href' => 'offers.php', 'icon' => 'listings'],
    ['key' => 'orders', 'label' => 'Orders', 'href' => 'orders.php', 'icon' => 'orders'],
    ['key' => 'reports', 'label' => 'Reports & Analytics', 'href' => 'reports.php', 'icon' => 'reports'],
    ['key' => 'settings', 'label' => 'Settings', 'href' => 'dashboard.php#account-settings', 'icon' => 'settings'],
];
?>
<aside class="premium-sidebar">
  <a class="premium-brand" href="dashboard.php" aria-label="SaveBites admin overview">
    <span class="brand-mark-wrap"><img src="../assets/img/logo.png" alt="" /></span>
    <span class="brand-copy"><strong>SaveBites</strong></span>
  </a>
  <div class="sidebar-section-label">WORKSPACE</div>
  <nav class="premium-nav" aria-label="Admin navigation">
    <?php foreach ($adminNavigation as $item): ?>
      <a
        class="premium-nav-link <?= $adminActivePage === $item['key'] ? 'is-active' : '' ?>"
        href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
        <?= $adminActivePage === $item['key'] ? 'aria-current="page"' : '' ?>
      >
        <?= savebitesAdminIcon($item['icon']) ?>
        <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php if ($item['key'] === 'requests' && !empty($adminPendingCount)): ?>
          <span class="nav-count"><?= (int) $adminPendingCount ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-profile">
    <span class="profile-avatar"><?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?></span>
    <span class="profile-copy">
      <strong><?= htmlspecialchars($adminDisplayName, ENT_QUOTES, 'UTF-8') ?></strong>
      <small>Administrator</small>
    </span>
    <span class="profile-presence" aria-label="Signed in"></span>
  </div>
  <a class="storefront-link" href="../index.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7M10 14 21 3"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/></svg>
    <span>Home</span>
  </a>
</aside>
