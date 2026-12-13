# SaveBites – File-by-File Technical Guide

*For teammates who need to explain the actual code to a professor.*

---

## Project Folder Structure

```
SaveBites/
├── config/                        ← Shared PHP logic (not web-accessible)
│   ├── auth.php                   ← Authentication, sessions, CSRF
│   ├── customer_cart.php          ← Cart helpers
│   ├── database.php               ← PDO database connection
│   ├── food_offers.php            ← Offer queries, validation, image handling
│   └── payment.php                ← Paymob configuration
├── database/
│   ├── payment_migration.sql      ← SQL migration files
│   └── payment_migration_v2.sql
├── Diagrams/                      ← PDF diagrams (SRS, class, sequence, etc.)
├── public/                        ← Web root (Apache serves from here)
│   ├── index.php                  ← Homepage with cinematic intro
│   ├── login.php                  ← Login for all roles
│   ├── logout.php                 ← Session destruction
│   ├── register.php               ← Registration (customer + restaurant)
│   ├── _food-card.php             ← Reusable food card HTML template
│   ├── customer/
│   │   ├── _nav.php               ← Shared navbar for all roles
│   │   ├── cart.php               ← Cart management
│   │   ├── checkout.php           ← Checkout + order creation
│   │   ├── dashboard.php          ← Customer landing (redirects to offers)
│   │   ├── foodDetails.php        ← Single offer detail view
│   │   ├── offers.php             ← Browse all offers
│   │   ├── orders.php             ← Customer order list
│   │   ├── payment_callback.php   ← Paymob webhook handler
│   │   ├── profile.php            ← Customer profile + orders tab
│   │   └── update_profile.php     ← Profile update handler
│   ├── restaurant/
│   │   ├── addOffer.php           ← Create / edit food offer
│   │   ├── dashboard.php          ← Restaurant stats overview
│   │   ├── offers.php             ← Restaurant's own offers list
│   │   ├── orders.php             ← Incoming orders management
│   │   └── profile.php            ← Restaurant profile management
│   ├── admin/
│   │   ├── _sidebar.php           ← Admin sidebar component
│   │   ├── _topbar_brand.php      ← Admin topbar brand
│   │   ├── customers.php          ← View all customers
│   │   ├── dashboard.php          ← Admin stats overview
│   │   ├── offers.php             ← All food listings
│   │   ├── orders.php             ← All orders
│   │   ├── reports.php            ← Platform analytics
│   │   └── restaurants.php        ← Restaurant approval management
│   └── assets/
│       ├── css/                   ← All stylesheets
│       ├── img/                   ← Logos, food images
│       ├── intro/                 ← 3D intro CSS and JS
│       ├── js/                    ← All JavaScript files
│       └── uploads/food/          ← Restaurant-uploaded food images
└── tests/
    ├── run_unit_tests.php         ← Master test runner (22 tests)
    ├── MANUAL_TEST_CASES.md       ← Integration + system test specs
    ├── README_TESTING.md          ← How to run tests
    ├── evidence/                  ← Screenshots from testing
    └── unit/                      ← Individual unit test files
```

---

## config/database.php

**Why it exists:** Every PHP page that needs the database includes this file. It creates one shared PDO connection.

**What it does:**
```php
$dsn = "mysql:host=127.0.0.1;dbname=savebites_db;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,     // Throw exceptions on errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Return arrays, not objects
    PDO::ATTR_EMULATE_PREPARES => false,              // Use real prepared statements
];
$pdo = new PDO($dsn, 'root', '', $options);
```

**Key concept:** `PDO::ATTR_EMULATE_PREPARES => false` forces PHP to send actual prepared statements to MySQL, which is essential for SQL injection prevention.

**Other files it communicates with:** Every PHP page that includes it.

---

## config/auth.php

**Why it exists:** Centralises all authentication logic so it cannot be bypassed on individual pages.

**Important functions:**

```php
// Generate a 64-hex-char token and store in session
function savebitesAuthCsrfToken(): string

// Compare tokens using constant-time comparison (prevents timing attacks)
function savebitesAuthCsrfIsValid(mixed $token): bool

// Redirect to login if the session role doesn't match
function savebitesRequireRole(string $role): void

// Re-query the database to verify the user is still valid
function savebitesCurrentRole(PDO $pdo): ?string

// Combined check: role must be 'restaurant' AND approved AND is_active = 1
function savebitesRequireApprovedRestaurant(PDO $pdo): void
```

**Key concept:** `savebitesCurrentRole()` queries the database on **every page load**. This means if an admin revokes a restaurant's approval, that restaurant loses access on their very next click — not just at their next login.

---

## config/customer_cart.php

**Why it exists:** The cart is stored in the session. This file provides two safe ways to interact with it.

**Important functions:**

```php
// Reads $_SESSION['savebites_customer_cart']
// Removes anything that isn't a positive integer food ID with positive integer quantity
// Caps at 50 items
// Returns the cleaned cart
function savebitesCustomerCart(): array

// Generates/returns a CSRF token specifically for cart operations
function savebitesCartCsrfToken(): string

// Validates a submitted cart CSRF token
function savebitesCartCsrfIsValid(mixed $token): bool
```

**Key insight:** The cart has its own CSRF token (separate from the auth CSRF token). This means even if someone could bypass auth CSRF, they still cannot forge cart operations.

---

## config/food_offers.php

**Why it exists:** The most important config file. Contains all business logic related to food offers.

**Important functions:**

```php
// Returns the canonical list of 13 food categories
function savebitesAllCategories(): array

// Builds and executes a parameterised SQL query for available offers
// Handles optional search, category filter, and food ID filter
function savebitesAvailableFoodOffers(PDO $pdo, ?string $search, ?int $limit, ?int $foodId, ?string $category): array

// Validates ALL offer input fields
// Throws InvalidArgumentException with a human-readable message on any failure
// Key rule: discounted_price must be strictly less than original_price
function savebitesValidateOfferInput(array $input, PDO $pdo): array

// Validates uploaded file (MIME type via finfo, extension, size ≤5MB)
// Saves to public/assets/uploads/food/ with a random filename
// Returns the relative path, or null if no file was uploaded
function savebitesStoreFoodImage(array $upload): ?string

// Returns a safe URL for a food image
// Accepts: HTTPS URLs, managed uploads, built-in food images
// Rejects: javascript: and file: schemes (falls back to default image)
function savebitesFoodImageUrl(?string $image, string $assetPrefix): string
```

---

## public/login.php

**Flow:**
1. If POST: read email and password from `$_POST`.
2. Validate email format with `FILTER_VALIDATE_EMAIL`.
3. Query users table: `SELECT ... WHERE email = ? LIMIT 1`.
4. Call `password_verify($password, $user['password'])`.
5. If restaurant: check `approval_status`.
6. If all good: `session_regenerate_id(true)`, set `$_SESSION`, redirect based on role.

**What to explain to professor:** The password is never stored plain. It is stored as a bcrypt hash. `password_verify()` rehashes the input and compares — it never decrypts the stored hash because bcrypt is one-way.

---

## public/register.php

**Flow:**
1. Validate user fields (name, email, phone, password, role, terms).
2. If restaurant role: validate restaurant fields too.
3. Check email uniqueness: `SELECT user_id FROM users WHERE email = ?`.
4. `$pdo->beginTransaction()`.
5. INSERT into users with hashed password.
6. If restaurant: INSERT into restaurants with `approval_status = 'pending'`.
7. `$pdo->commit()`.
8. If customer: create session, redirect to `customer/offers.php`.
9. If restaurant: redirect to `login.php?registered=restaurant` (no session).

---

## public/customer/checkout.php

**This is the most complex page in the project. Know it well.**

**Key PHP section — order creation:**
```php
$pdo->beginTransaction();

foreach ($cart as $foodId => $quantity) {
    // Lock the row to prevent concurrent purchases
    $offerStmt->execute([$foodId, $quantity]);  // SELECT ... FOR UPDATE
    $offer = $offerStmt->fetch();
    
    if (!$offer) {
        throw new DomainException('Offer no longer available');
    }
    
    // Group items by restaurant
    $restaurantOrders[$restaurantId]['items'][] = [...];
}

foreach ($restaurantOrders as $restaurantId => $data) {
    // Create one order per restaurant
    $insertOrder->execute([...]);
    
    foreach ($data['items'] as $item) {
        // Deduct stock
        $updateStock->execute([$qty, $qty, $foodId, $qty]);
        
        // Create order items
        $insertItem->execute([...]);
    }
}

$pdo->commit();
```

**Why `FOR UPDATE`?** Two customers could both read `quantity = 1` at the same time. Without the lock, both would proceed and both would succeed, creating a negative quantity. The lock makes the second customer wait until the first transaction finishes.

---

## public/customer/payment_callback.php

**Purpose:** Handles Paymob's server-to-server webhook after a card payment.

**Security flow:**
1. Read the raw POST body (JSON from Paymob).
2. Recalculate HMAC using `hash_hmac('sha512', $data, PAYMOB_HMAC_SECRET)`.
3. Compare with the HMAC sent by Paymob using `hash_equals()`.
4. If HMAC does not match: return 403, do nothing.
5. Find our order using `transaction_reference = 'PMB-{paymob_order_id}'`.
6. Check amount matches (never trust Paymob's amount blindly).
7. Idempotency: if already paid, return 200 and skip.
8. Update `payment_status`, `transaction_reference`, `paid_at`.

---

## public/customer/_nav.php

**This is the universal navigation component used by ALL pages.**

It reads `$customerNavigationRole` to determine what to show on the right side:
- **Customer:** Cart icon + Profile icon (linking to `customer/profile.php`).
- **Restaurant:** "Restaurant Panel" text link + Profile icon (linking to `restaurant/profile.php`).
- **Admin:** "Admin Panel" text link + Profile icon (linking to admin dashboard).
- **Guest (null):** Login + Register buttons.

The center links (Home, Offers, How it works) are the same for all roles.

---

## public/admin/restaurants.php

**Key functionality — approval:**
```php
// Admin clicks Approve
UPDATE restaurants
SET approval_status = 'approved', approved_at = NOW()
WHERE restaurant_id = ?

// Admin clicks Reject
UPDATE restaurants
SET approval_status = 'rejected', rejection_reason = ?
WHERE restaurant_id = ?
```

The restaurant owner is not notified by email (email notifications are not implemented). They discover their status by attempting to log in.

---

## public/assets/intro/savebites-intro.js

**This file implements the 3D cinematic homepage intro.**

Key design decisions:
- Uses Three.js r128 (loaded from CDN) only when needed.
- Uses `sessionStorage` to remember that the intro has been shown — it plays only once per browser session.
- The intro builds its own overlay dynamically (`buildDOM()`), without modifying the existing HTML.
- Procedurally generates 3D food models (burger, croissant, sandwich, donut, apple, orange) using Three.js geometry — no external model files.
- Respects `prefers-reduced-motion` media query — skips intro for users who have this accessibility setting enabled.
- Has a maximum 9-second watchdog timer that forces the intro to finish even if something goes wrong.

---

## Important Execution Flows

### Database Connection Flow
```
Any PHP page
  → require_once 'config/database.php'
  → new PDO($dsn, $username, $password, $options)
  → $pdo variable available throughout the page
```

### Login Flow
```
User submits login form (POST)
  → Validate email format
  → SELECT from users WHERE email = ?
  → password_verify($input, $stored_hash)
  → If restaurant: check approval_status
  → session_regenerate_id(true)
  → $_SESSION['user_id', 'full_name', 'role'] = ...
  → header('Location: role-specific-dashboard')
```

### Restaurant Approval Flow
```
Restaurant submits registration
  → INSERT into users (role='restaurant')
  → INSERT into restaurants (approval_status='pending')
  → Redirect to login.php (no session)
  
Admin logs in
  → Sees restaurant in admin/restaurants.php?status=pending
  → Clicks Approve
  → UPDATE restaurants SET approval_status='approved', approved_at=NOW()
  
Restaurant owner tries to log in
  → password_verify OK
  → SELECT approval_status FROM restaurants
  → 'approved' → session created → redirect to restaurant/dashboard.php
```

### Cart Flow
```
Customer views foodDetails.php
  → Chooses quantity, clicks "Add to Cart"
  → POST to foodDetails.php (CSRF token, food_id, quantity)
  → savebitesCartCsrfIsValid($token) → true
  → Check food is still available + sufficient stock
  → $cart[$foodId] += $quantity
  → $_SESSION['savebites_customer_cart'] = $cart
  → Redirect to cart.php
```

### Checkout Flow
```
Customer visits checkout.php
  → savebitesCustomerCart() → clean cart
  → For each cart item: savebitesAvailableFoodOffers(null,1,$foodId) → re-verify
  → If item expired/out-of-stock: remove from cart
  → Render checkout form with payment cards

Customer submits (Cash on Pickup)
  → savebitesCartCsrfIsValid() → true
  → payment_method = 'cash'
  → $pdo->beginTransaction()
  → For each item: SELECT...FOR UPDATE, INSERT order/items, UPDATE stock
  → $pdo->commit()
  → $_SESSION['savebites_customer_cart'] = []
  → header('Location: profile.php#orders')
```
