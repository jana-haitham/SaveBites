<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/food_offers.php';

$navigationRole = savebitesCurrentRole($pdo);

$queryInput = $_GET['q'] ?? '';
$search     = is_string($queryInput) ? trim($queryInput) : '';

$catInput      = $_GET['cat'] ?? '';
$activeCategory = (is_string($catInput) && in_array($catInput, savebitesAllCategories(), true))
    ? $catInput : '';

$offers = savebitesAvailableFoodOffers(
    $pdo, $search, null, null,
    $activeCategory !== '' ? $activeCategory : null
);

/*
 * Display categories — matches the reference image order.
 * "Meals" maps to "Main Dishes" in the DB.
 */
$displayCategories = [
    'Meals'       => 'Main Dishes',
    'Sandwiches'  => 'Sandwiches',
    'Burgers'     => 'Burgers',
    'Bakery'      => 'Bakery',
    'Desserts'    => 'Desserts',
    'Drinks'      => 'Drinks',
    'Juices'      => 'Juices',
    'Pizza'       => 'Pizza',
    'Sushi'       => 'Sushi',
    'Salads'      => 'Salads',
];

/* Active display label (for showing in results summary) */
$activeCategoryDisplay = '';
foreach ($displayCategories as $label => $dbValue) {
    if ($dbValue === $activeCategory) { $activeCategoryDisplay = $label; break; }
}
if ($activeCategoryDisplay === '' && $activeCategory !== '') {
    $activeCategoryDisplay = $activeCategory;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Browse food offers | SaveBites</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/pages/customer/offers.css" />
  <link rel="stylesheet" href="../assets/css/components/food-cards.css" />
  <link rel="stylesheet" href="../assets/css/role-themes.css" />
  <link rel="icon" type="image/png" href="../assets/img/logo.png" />
  <link rel="stylesheet" href="../assets/css/responsive-modern.css" />
</head>
<body data-user-theme="customer">

  <header class="topbar">
    <a class="brand" href="../index.php">
      <img class="brand-mark" src="../assets/img/logo.png" alt="SaveBites logo" />
      <span>SaveBites</span>
    </a>
    <?php require __DIR__ . '/_nav.php'; ?>
  </header>

  <div class="page-layout page-layout-full">
    <main class="page-main offers-page-main">

      <div class="main-top">
        <div>
          <h1>Discover food offers</h1>
          <div class="sub">Find something lovely for less.</div>
        </div>
        <span class="eyebrow"><span class="dot"></span> CUSTOMER PORTAL</span>
      </div>

      <div class="page-content">

        <!-- ── Search bar ── -->
        <form class="offer-search" method="get" action="offers.php" id="offerSearchForm">
          <?php if ($activeCategory !== ''): ?>
            <input type="hidden" name="cat" value="<?= htmlspecialchars($activeCategory, ENT_QUOTES, 'UTF-8') ?>" />
          <?php endif; ?>
          <label for="offerSearch">Search food or restaurant</label>
          <div class="offer-search-row">
            <input
              id="offerSearch"
              type="search"
              name="q"
              value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="Try a dish or restaurant name"
            />
            <button class="btn primary" type="submit">Search</button>
            <?php if ($search !== '' || $activeCategory !== ''): ?>
              <a class="btn secondary" href="offers.php">Clear</a>
            <?php endif; ?>
          </div>
        </form>

        <!-- ══════════════════════════════════════════
             CATEGORY ICON STRIP
             ══════════════════════════════════════════ -->
        <nav class="cat-strip" aria-label="Filter by category">
          <ul class="cat-strip__list" role="list">

            <!-- All -->
            <li class="cat-strip__item">
              <a class="cat-strip__btn<?= $activeCategory === '' ? ' cat-strip__btn--active' : '' ?>"
                 href="offers.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>"
                 aria-label="Show all categories"
                 aria-current="<?= $activeCategory === '' ? 'true' : 'false' ?>">
                <span class="cat-strip__circle" aria-hidden="true">
                  <svg viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M4 8h20M4 14h20M4 20h20" stroke="white" stroke-width="2.2" stroke-linecap="round"/>
                  </svg>
                </span>
                <span class="cat-strip__label">All</span>
              </a>
            </li>

            <?php
            /* SVG icon paths keyed by display label */
            $catSvgs = [
              'Meals' => '<path d="M9 3v5a3 3 0 0 0 6 0V3M12 11v10M5 21h14" stroke="white" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>',

              'Sandwiches' => '<rect x="3" y="10" width="22" height="4" rx="2" stroke="white" stroke-width="2.1"/><path d="M5 10C5 7.8 7 6 9 6h10c2 0 4 1.8 4 4" stroke="white" stroke-width="2.1" stroke-linecap="round"/><path d="M3 14c0 2.2 2 4 4 4h14c2 0 4-1.8 4-4" stroke="white" stroke-width="2.1" stroke-linecap="round"/>',

              'Burgers' => '<path d="M4 13h16M4 17h16" stroke="white" stroke-width="2.1" stroke-linecap="round"/><path d="M6 13c0-4 2.7-7 6-7s6 3 6 7" stroke="white" stroke-width="2.1" stroke-linecap="round"/><rect x="3" y="17" width="18" height="4" rx="2" stroke="white" stroke-width="2.1"/>',

              'Bakery' => '<path d="M6 11a6 6 0 0 1 12 0" stroke="white" stroke-width="2.1" stroke-linecap="round"/><rect x="3" y="11" width="18" height="4" rx="1.5" stroke="white" stroke-width="2.1"/><path d="M5 15v4h14v-4" stroke="white" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>',

              'Desserts' => '<path d="M12 3a5 5 0 0 1 5 5c0 3-2 5-5 7-3-2-5-4-5-7a5 5 0 0 1 5-5z" stroke="white" stroke-width="2.1" stroke-linejoin="round"/><path d="M8 20h8M12 15v5" stroke="white" stroke-width="2.1" stroke-linecap="round"/>',

              'Drinks' => '<path d="M5 3h14l-2 9a5 5 0 0 1-10 0L5 3z" stroke="white" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/><path d="M3 3h18" stroke="white" stroke-width="2.1" stroke-linecap="round"/><path d="M10 21h4M12 17v4" stroke="white" stroke-width="2.1" stroke-linecap="round"/>',

              'Juices' => '<rect x="7" y="6" width="10" height="14" rx="3" stroke="white" stroke-width="2.1"/><path d="M10 6V4M14 6V4" stroke="white" stroke-width="2.1" stroke-linecap="round"/><path d="M10 11h4M10 14h2" stroke="white" stroke-width="2.1" stroke-linecap="round"/>',

              'Pizza' => '<circle cx="12" cy="12" r="9" stroke="white" stroke-width="2.1"/><path d="M12 3v9l6.4 6.4" stroke="white" stroke-width="2.1" stroke-linecap="round"/><circle cx="9" cy="9" r="1.2" fill="white"/><circle cx="13" cy="15" r="1.2" fill="white"/>',

              'Sushi' => '<ellipse cx="12" cy="12" rx="9" ry="6" stroke="white" stroke-width="2.1"/><ellipse cx="12" cy="12" rx="4" ry="2.5" stroke="white" stroke-width="1.6"/><path d="M3 12h18" stroke="white" stroke-width="2.1" stroke-linecap="round"/>',

              'Salads' => '<path d="M12 21C7 21 3 17 3 12c0-1.1.9-2 2-2h14c1.1 0 2 .9 2 2 0 5-4 9-9 9z" stroke="white" stroke-width="2.1" stroke-linejoin="round"/><path d="M12 10V6M9 7l3-3 3 3" stroke="white" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>',
            ];

            foreach ($displayCategories as $label => $dbValue):
              $isActive = ($dbValue === $activeCategory);
              $href = 'offers.php?cat=' . urlencode($dbValue) . ($search !== '' ? '&q=' . urlencode($search) : '');
              $svgContent = $catSvgs[$label] ?? '<circle cx="12" cy="12" r="7" stroke="white" stroke-width="2"/>';
            ?>
            <li class="cat-strip__item">
              <a class="cat-strip__btn<?= $isActive ? ' cat-strip__btn--active' : '' ?>"
                 href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                 aria-label="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?> offers"
                 aria-current="<?= $isActive ? 'true' : 'false' ?>">
                <span class="cat-strip__circle" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <?= $svgContent ?>
                  </svg>
                </span>
                <span class="cat-strip__label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
              </a>
            </li>
            <?php endforeach; ?>

          </ul>
        </nav>

        <!-- ── Results summary ── -->
        <?php if ($search !== '' || $activeCategory !== ''): ?>
          <p class="offers-results-summary">
            <?php
              $parts = [];
              if ($activeCategoryDisplay !== '') $parts[] = htmlspecialchars($activeCategoryDisplay, ENT_QUOTES, 'UTF-8');
              if ($search !== '')               $parts[] = '&ldquo;' . htmlspecialchars($search, ENT_QUOTES, 'UTF-8') . '&rdquo;';
              $countLabel = count($offers) === 1 ? '1 offer' : count($offers) . ' offers';
              echo $countLabel . ' found' . (!empty($parts) ? ' for ' . implode(' &middot; ', $parts) : '');
            ?>
          </p>
        <?php endif; ?>

        <!-- ── Offer grid ── -->
        <div class="grid food-deal-grid" id="offerGrid">
          <?php foreach ($offers as $offer): ?>
            <?php
            $foodCardAssetPrefix = '../';
            $foodCardDetailsPath = 'foodDetails.php';
            require __DIR__ . '/../_food-card.php';
            ?>
          <?php endforeach; ?>
          <?php if ($offers === []): ?>
            <div class="offers-empty">
              <strong>
                <?php if ($activeCategory !== '' && $search === ''): ?>
                  No <?= htmlspecialchars($activeCategoryDisplay, ENT_QUOTES, 'UTF-8') ?> offers right now.
                <?php elseif ($search !== ''): ?>
                  No offers matched your search.
                <?php else: ?>
                  No food offers are available right now.
                <?php endif; ?>
              </strong>
              <p>
                <?php if ($activeCategory !== '' || $search !== ''): ?>
                  <a href="offers.php">Browse all offers</a> or try a different search.
                <?php else: ?>
                  Check back soon for freshly published offers.
                <?php endif; ?>
              </p>
            </div>
          <?php endif; ?>
        </div>

      </div>
    </main>
  </div>

  <script src="../assets/js/pages/customer/offers.js" defer></script>
  <script src="../assets/js/back-button.js" defer></script>
</body>
</html>
