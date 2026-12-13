<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/food_offers.php';

$navigationRole = savebitesCurrentRole($pdo);
$featuredOffers = savebitesAvailableFoodOffers($pdo, null, 3);
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SaveBites — Good Food. Better Prices. Less Waste.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="assets/css/pages/home.css" />
    <link rel="stylesheet" href="assets/css/components/food-cards.css" />
    <link rel="stylesheet" href="assets/css/role-themes.css" />
    <link rel="stylesheet" href="assets/intro/savebites-intro.css" />
    <link rel="icon" type="image/png" href="assets/img/logo.png" />
    <link rel="stylesheet" href="assets/css/responsive-modern.css" />
</head>
  <body class="home-page"<?= $navigationRole !== null ? ' data-user-theme="' . htmlspecialchars($navigationRole, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
    <header class="topbar">
      <a class="brand" href="index.php"
        ><img
          class="brand-mark"
          src="assets/img/logo.png"
          alt="SaveBites logo"
        /><span>SaveBites</span></a
      >
      <?php
      $navigationRoot = '';
      require __DIR__ . '/customer/_nav.php';
      ?>
    </header>
    <section class="hero">
      <div class="reveal">
        <span class="eyebrow"
          ><span class="dot"></span> GOOD FOOD DESERVES A SECOND CHANCE</span
        >
        <h1>Save a meal.<br /><em>Make a difference.</em></h1>
        <p>
          Discover delicious food from your favourite local spots — at better
          prices and with less waste. Pick up nearby, enjoy more, waste less.
        </p>
        <div class="hero-buttons">
          <a class="btn primary" href="#offers">Explore today's offers →</a
          ><a class="btn secondary" href="register.php?role=restaurant">I'm a restaurant</a>
        </div>
        <div class="trust">
          <div><strong>Up to 50%</strong> off selected meals</div>
          <div><strong>Local pickup</strong> easy & convenient</div>
          <div><strong>Less waste</strong> better tomorrow</div>
        </div>
      </div>
      <div class="hero-art">
        <span class="leaf">✳</span
        ><img
          class="hero-photo"
          src="https://images.unsplash.com/photo-1547592180-85f173990554?w=1000&auto=format&fit=crop&q=85"
          alt="Fresh colourful meal"
        />
        <div class="floating-card one">
          <div class="mini">TODAY'S LITTLE WIN</div>
          <div class="price">Save 40% 🌿</div>
        </div>
        <div class="floating-card two">
          <div class="mini">GOOD FOOD, LESS WASTE</div>
          <b>One meal at a time.</b>
        </div>
      </div>
    </section>
    <section class="section" id="offers">
      <div class="section-head">
        <div>
          <span class="eyebrow">FRESH FINDS, FAIR PRICES</span>
          <h2 class="section-title">Today's rescued food</h2>
          <p>
            Limited quantities, lovely local food, and a little more value in
            every bite.
          </p>
        </div>
        <a class="btn outline" href="customer/offers.php"
          >View all offers →</a
        >
      </div>
      <div class="grid food-deal-grid">
        <?php foreach ($featuredOffers as $offer): ?>
          <?php
          $foodCardAssetPrefix = '';
          $foodCardDetailsPath = 'customer/foodDetails.php';
          require __DIR__ . '/_food-card.php';
          ?>
        <?php endforeach; ?>
        <?php if ($featuredOffers === []): ?>
          <p>No food offers are available right now. Check back soon.</p>
        <?php endif; ?>
      </div>
    </section>
    <section class="section soft-band" id="how">
      <div class="section-head">
        <div>
          <span class="eyebrow">THREE EASY STEPS</span>
          <h2 class="section-title">Good food, made simple.</h2>
          <p>
            From finding an offer to picking it up, the whole experience is
            designed to feel effortless.
          </p>
        </div>
      </div>
      <div class="steps">
        <div class="step">
          <div class="step-num">01</div>
          <h3>Find your favourite</h3>
          <p>
            Browse nearby restaurants and discover delicious discounted food.
          </p>
        </div>
        <div class="step">
          <div class="step-num">02</div>
          <h3>Order in a few taps</h3>
          <p>
            Add items to your cart and choose online payment or cash on pickup.
          </p>
        </div>
        <div class="step">
          <div class="step-num">03</div>
          <h3>Pick up & enjoy</h3>
          <p>
            Follow your order status and collect it directly from the
            restaurant.
          </p>
        </div>
        <div class="step">
          <div class="step-num">04</div>
          <h3>Make an impact</h3>
          <p>Enjoy great food while helping good meals avoid going to waste.</p>
        </div>
      </div>
    </section>
    <section class="section impact-section" id="impact">
      <span class="eyebrow">A SMALL CHANGE ADDS UP</span>
      <h2 class="impact-title">
        Good food. Better prices. <em class="impact-highlight">Less waste.</em>
      </h2>
      <p class="impact-copy">
        SaveBites brings restaurants and customers together to give surplus food
        a new purpose — one pickup at a time.
      </p>
    </section>
    <footer>
      <span>© 2026 SaveBites. Good food deserves a second chance.</span
      ><span>Made with care for a less wasteful tomorrow 🌿</span>
    </footer>
      <script type="module" src="assets/js/pages/home.js"></script>
  <script src="assets/intro/savebites-intro.js"></script>
</body>
</html>




