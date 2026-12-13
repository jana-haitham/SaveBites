<?php
$foodCardId = (int) $offer['food_id'];
$foodCardName = (string) $offer['food_name'];
$foodCardRestaurant = (string) $offer['restaurant_name'];
$foodCardQuantity = max(0, (int) $offer['quantity']);
$foodCardOriginalPrice = (float) $offer['original_price'];
$foodCardDiscountedPrice = (float) $offer['discounted_price'];
$foodCardDiscountPercent = $foodCardOriginalPrice > 0
    ? max(0, min(100, (int) round((1 - $foodCardDiscountedPrice / $foodCardOriginalPrice) * 100)))
    : 0;
$foodCardBadge = $foodCardQuantity <= 5
    ? 'Limited offer · ' . $foodCardDiscountPercent . '% off'
    : ($foodCardDiscountPercent >= 50
        ? 'Best deal · ' . $foodCardDiscountPercent . '% off'
        : $foodCardDiscountPercent . '% OFF');
$foodCardDescription = is_string($offer['description'] ?? null)
    ? trim((string) $offer['description'])
    : '';
$normalizedDescription = preg_replace('/\s+/u', ' ', $foodCardDescription);
if (is_string($normalizedDescription)) {
    $foodCardDescription = $normalizedDescription;
}
if ($foodCardDescription === '') {
    $foodCardDescription = 'Description unavailable.';
} elseif (
    function_exists('mb_strlen') &&
    mb_strlen($foodCardDescription, 'UTF-8') > 110
) {
    $foodCardDescription = mb_substr($foodCardDescription, 0, 107, 'UTF-8') . '...';
} elseif (strlen($foodCardDescription) > 110) {
    $foodCardDescription = substr($foodCardDescription, 0, 107) . '...';
}

$foodCardAddress = trim((string) ($offer['restaurant_address'] ?? ''));
$foodCardMapUrl = $foodCardAddress !== ''
    ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($foodCardAddress)
    : null;
if ($foodCardAddress === '') {
    $foodCardAddress = 'Location unavailable';
}

$foodCardDetailsHref = $foodCardDetailsPath . '?foodId=' . $foodCardId;
?>
<?php $foodCardCategory = trim((string) ($offer['category'] ?? '')); ?>
<article
  class="food-card deal-card"
  data-food-id="<?= $foodCardId ?>"
  data-food-name="<?= htmlspecialchars($foodCardName, ENT_QUOTES, 'UTF-8') ?>"
  data-category="<?= htmlspecialchars($foodCardCategory !== '' ? $foodCardCategory : 'Other', ENT_QUOTES, 'UTF-8') ?>"
>
  <a
    class="deal-card-media"
    href="<?= htmlspecialchars($foodCardDetailsHref, ENT_QUOTES, 'UTF-8') ?>"
    aria-label="View <?= htmlspecialchars($foodCardName, ENT_QUOTES, 'UTF-8') ?> details"
  >
    <img
      class="food-img deal-card-image"
      src="<?= htmlspecialchars(savebitesFoodImageUrl(is_string($offer['image']) ? $offer['image'] : null, $foodCardAssetPrefix), ENT_QUOTES, 'UTF-8') ?>"
      alt="<?= htmlspecialchars($foodCardName, ENT_QUOTES, 'UTF-8') ?>"
      loading="lazy"
    />
    <span class="deal-card-badge"><?= htmlspecialchars($foodCardBadge, ENT_QUOTES, 'UTF-8') ?></span>
    <span class="deal-card-overlay">
      <span class="deal-card-restaurant"><?= htmlspecialchars($foodCardRestaurant, ENT_QUOTES, 'UTF-8') ?></span>
      <span class="deal-card-title"><?= htmlspecialchars($foodCardName, ENT_QUOTES, 'UTF-8') ?></span>
    </span>
  </a>

  <div class="deal-card-content">
    <p class="deal-card-description"><?= htmlspecialchars($foodCardDescription, ENT_QUOTES, 'UTF-8') ?></p>

    <div class="deal-card-location">
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M19 10.2c0 5.2-7 10.3-7 10.3S5 15.4 5 10.2a7 7 0 1 1 14 0Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
        <circle cx="12" cy="10" r="2.2" stroke="currentColor" stroke-width="1.7"/>
      </svg>
      <?php if ($foodCardMapUrl !== null): ?>
        <a class="deal-card-location-link" href="<?= htmlspecialchars($foodCardMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
          <span class="deal-card-address"><?= htmlspecialchars($foodCardAddress, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="deal-card-map-label">View on Google Maps</span>
        </a>
      <?php else: ?>
        <span class="deal-card-address-unavailable"><?= htmlspecialchars($foodCardAddress, ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
    </div>

    <div class="deal-card-purchase">
      <div class="deal-card-prices">
        <del>EGP <?= number_format($foodCardOriginalPrice, 2) ?></del>
        <strong>EGP <?= number_format($foodCardDiscountedPrice, 2) ?></strong>
      </div>
      <span class="deal-card-quantity">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
          <path d="m4.5 7.8 7.5 4.3 7.5-4.3M12 12v8.5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
        </svg>
        <?= $foodCardQuantity ?> left
      </span>
    </div>

    <a class="deal-card-action" href="<?= htmlspecialchars($foodCardDetailsHref, ENT_QUOTES, 'UTF-8') ?>">
      <span>View details</span>
      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M4.5 12h14m-5.5-5.5 5.5 5.5-5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </a>
  </div>
</article>
