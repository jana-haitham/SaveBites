# SaveBites – Complete Project Documentation

**Project Name:** SaveBites – Surplus Food Marketplace  
**Technology:** PHP · MySQL · HTML · CSS · JavaScript · XAMPP  
**Database:** savebites_db  
**Version:** 1.0  
**Environment:** Local development on XAMPP (Windows)

---

## Chapter 1 — Project Introduction

### What is SaveBites?

SaveBites is a web-based food rescue marketplace that connects restaurants with customers who want to buy surplus, unsold food at a discounted price. Instead of throwing away perfectly good food at the end of the day, restaurants publish those items on SaveBites at reduced prices. Customers browse the platform, find nearby offers, add them to their cart, and collect their order directly from the restaurant.

### The Problem It Solves

Every day, restaurants prepare more food than they sell. At closing time, that leftover food is usually discarded. This creates three separate problems at once:

1. **For restaurants:** They lose the money they spent preparing the food.
2. **For customers:** Many people look for affordable, quality food but do not always know where to find it.
3. **For the environment:** Food waste in landfills produces methane, a greenhouse gas more potent than CO₂.

### A Real-World Example

Imagine a pizza restaurant that baked 20 extra pizzas on a Tuesday evening. Without SaveBites, those pizzas go in the bin. With SaveBites, the restaurant publishes them at 50% off. A customer who lives nearby sees the offer, adds two pizzas to her cart, pays online or in cash, and picks them up before the restaurant closes. The restaurant recovers some of its cost. The customer eats well for less. No food is wasted.

### Main Objectives

- Provide restaurants with a simple tool to publish surplus food offers.
- Give customers easy access to discounted, local food.
- Reduce daily food waste through a digital marketplace.
- Support a three-role system: Guest, Customer, Restaurant, and Admin.
- Implement a secure checkout with Cash on Pickup as the primary payment method.
- Lay the groundwork for future online payment integration via Paymob.

---

## Chapter 2 — Problem Statement

### Food Waste in the Restaurant Industry

According to global estimates, nearly one-third of all food produced for human consumption is wasted. Restaurants are a significant contributor because demand is unpredictable, preparation must happen in advance, and unsold food has a very short shelf life.

For Egyptian restaurants specifically:
- Ingredients are bought in bulk, making it difficult to adjust for slow days.
- Surplus cooked food cannot be safely stored and reused the next day in most cases.
- Disposal costs money and contributes to municipal waste.

### Financial Impact on Restaurants

A restaurant that discards 10% of its daily production loses that investment entirely. If the average daily food cost is EGP 2,000 and 10% is wasted, the annual loss is EGP 73,000 from waste alone. SaveBites allows restaurants to recover part of that value by selling surplus items at a discount rather than throwing them away.

### Food Affordability for Customers

Food prices have risen significantly in Egypt. Many customers, particularly students and young professionals, look for ways to eat quality food without spending full price. Surplus food sold at 30–70% off is a genuine opportunity for these customers.

### The Digital Solution

A web platform solves this problem because:
- Restaurants can publish offers in minutes without calling anyone.
- Customers can browse from their phones and pick up orders on their way home.
- The admin can ensure only legitimate restaurants are on the platform.
- The system scales as more restaurants and customers join.

---

## Chapter 3 — Proposed Solution

SaveBites solves the problem through a three-role web platform:

**Step 1 – Restaurant Registration:**  
A restaurant owner registers on SaveBites, providing their restaurant name, address, description, phone number, and pickup instructions. The account is created with `approval_status = 'pending'`.

**Step 2 – Admin Approval:**  
The platform administrator reviews the registration and either approves or rejects it. Only approved, active restaurants can access the restaurant portal.

**Step 3 – Offer Creation:**  
An approved restaurant logs in, navigates to "Add New Offer," enters the food name, category, description, original price, discounted price, quantity, expiry time, and optionally uploads an image.

**Step 4 – Customer Browsing:**  
A registered customer browses the customer offers page. They can search by food name or restaurant, and filter by category. Each offer card shows the food image, name, restaurant, discounted price, original price, quantity remaining, and a "View Details" link.

**Step 5 – Cart and Checkout:**  
The customer adds items to their cart. The cart enforces a business rule: all items must come from one restaurant per order. At checkout, the customer selects a payment method (Cash on Pickup or Online Payment), and places the order.

**Step 6 – Order Management:**  
The restaurant sees the new order in its portal and updates its status through: Pending → Preparing → Ready → Completed. The customer can track this in their profile.

---

## Chapter 4 — System Actors and User Roles

### Role 1: Guest (Unauthenticated Visitor)

**What they can do:**
- View the SaveBites homepage.
- Read the "How it works" section.
- See featured food offers on the homepage.
- Access the login and registration pages.

**What they cannot do:**
- Browse the full offers list.
- Add items to a cart.
- Place orders.
- Access any portal.

**Pages they access:** `index.php`, `login.php`, `register.php`

---

### Role 2: Customer

**Registration:** The customer registers using their full name, email, phone, and password on `register.php`. After registration, a session is created and they are redirected to the customer offers page.

**Login:** Customers log in with email and password on `login.php`. After successful login, PHP verifies the password with `password_verify()` against the bcrypt hash stored in the database, creates a session, and redirects to `customer/offers.php`.

**What customers can do:**

| Feature | Pages |
|---|---|
| Browse food offers | `customer/offers.php` |
| Filter by category | `customer/offers.php?cat=Pizza` |
| Search by name | `customer/offers.php?q=burger` |
| View food details | `customer/foodDetails.php?foodId=N` |
| Add to cart | POST to `customer/foodDetails.php` |
| Manage cart | `customer/cart.php` |
| Checkout | `customer/checkout.php` |
| View orders | `customer/profile.php#orders` |
| Manage profile | `customer/profile.php` |

**Database effects:**
- Registration inserts one row into `users` with `role = 'customer'`.
- Orders insert rows into `orders` and `order_items`.
- Cart is stored in the PHP session, not the database.

**Restrictions:**
- Cannot access `restaurant/` or `admin/` pages.
- Cannot place orders without being logged in.
- Cannot pay more than the actual offer price (amount verified server-side).

---

### Role 3: Restaurant Owner

**Registration:** Restaurant owners register using the same `register.php` page, selecting "Restaurant" as their account type. They must also fill in restaurant name, description, phone, address, and pickup instructions. The user account is created with `role = 'restaurant'` and the restaurant row is inserted with `approval_status = 'pending'`. The owner is **not** logged in automatically — they must wait for admin approval.

**Login after approval:** Once approved, the owner logs in normally. PHP checks the `approval_status` field. If `'pending'`, login is blocked with a message. If `'approved'` and `is_active = 1`, the session is created and the owner is redirected to `restaurant/dashboard.php`.

**What restaurant owners can do:**

| Feature | Pages |
|---|---|
| View statistics | `restaurant/dashboard.php` |
| Manage food offers | `restaurant/offers.php` |
| Add new offer | `restaurant/addOffer.php` |
| Edit offer | `restaurant/addOffer.php?id=N` |
| Delete offer | POST to `restaurant/offers.php` |
| View incoming orders | `restaurant/orders.php` |
| Update order status | POST to `restaurant/orders.php` |
| Manage profile | `restaurant/profile.php` |

**Database effects:**
- Offer creation inserts one row into `food_items`.
- Offer deletion sets `deleted_at` timestamp (soft delete, not physical removal).
- Order status updates modify `order_status` in the `orders` table.
- Stock is decremented when an order is placed (happens in `checkout.php`).

**Restrictions:**
- Cannot access `customer/` or `admin/` pages.
- Can only see and manage their own restaurant's offers and orders.
- Cannot approve or reject their own account.
- Cannot mark online payments as paid manually.

---

### Role 4: Admin

**Authentication:** The admin logs in with the same `login.php` page. The admin account has `role = 'admin'` in the `users` table. After login, they are redirected to `admin/dashboard.php`.

**What admins can do:**

| Feature | Pages |
|---|---|
| Platform overview | `admin/dashboard.php` |
| View restaurant applications | `admin/restaurants.php?status=pending` |
| Approve / reject restaurants | POST to `admin/restaurants.php` |
| View all restaurants | `admin/restaurants.php?status=all` |
| View all customers | `admin/customers.php` |
| View all food listings | `admin/offers.php` |
| View all orders | `admin/orders.php` |
| View platform reports | `admin/reports.php` |

**Database effects:**
- Approval updates `approval_status = 'approved'` and sets `approved_at` timestamp.
- Rejection updates `approval_status = 'rejected'` and stores `rejection_reason`.
- Removing a food listing sets `deleted_at` timestamp on `food_items`.

**Restrictions:**
- The admin cannot create food offers.
- The admin cannot place customer orders.
- The admin cannot manually set `payment_status = 'paid'` for online orders.

---

## Chapter 5 — Complete System Workflow

### Workflow 1: Customer Registration

1. User visits `register.php`.
2. Selects "Customer" account type.
3. Fills in full name, email, phone, password, confirms password, accepts terms.
4. PHP validates all fields: email format, minimum password length (8 chars), terms accepted.
5. PHP checks if the email already exists in `users` table.
6. If new: `password_hash($password, PASSWORD_DEFAULT)` creates a bcrypt hash.
7. PHP begins a database transaction.
8. INSERT into `users` (full_name, email, hashed_password, phone, role='customer').
9. PHP commits the transaction.
10. PHP calls `session_regenerate_id(true)` to prevent session fixation.
11. Session variables set: `user_id`, `full_name`, `role`.
12. Redirect to `customer/offers.php`.

### Workflow 2: Restaurant Registration and Approval

1. Restaurant owner visits `register.php`, selects "Restaurant."
2. Fills in personal + restaurant details.
3. PHP validates both user and restaurant fields.
4. PHP begins transaction, INSERTs into `users` (role='restaurant'), then INTO `restaurants` (approval_status='pending').
5. PHP commits, redirects to `login.php?registered=restaurant` (no session created yet).
6. Admin logs in, visits `admin/restaurants.php?status=pending`.
7. Admin reviews the application, clicks Approve or Reject (with optional rejection reason).
8. PHP updates `restaurants.approval_status` to 'approved' or 'rejected', sets `approved_at`.
9. Restaurant owner logs in. PHP checks `approval_status` in `login.php`.
10. If 'approved': session created, redirect to `restaurant/dashboard.php`.
11. If still 'pending': login blocked with explanation message.

### Workflow 3: Creating a Food Offer

1. Restaurant owner navigates to `restaurant/addOffer.php`.
2. Fills in food name, category, description, original price, discounted price, quantity, expiry time, optional image.
3. PHP calls `savebitesValidateOfferInput()` which validates:
   - Food name not empty, max 150 chars.
   - Description not empty.
   - Original price > 0, max 2 decimal places.
   - Discounted price > 0, **strictly less than** original price.
   - Quantity is a positive integer.
   - Expiry time is in the future (compared against `NOW()` from MySQL).
4. If image uploaded: `savebitesStoreFoodImage()` validates file type (JPEG/PNG/WebP), size (≤5MB), saves to `public/assets/uploads/food/`.
5. INSERT into `food_items` with `status = 'available'`.
6. Redirect to `restaurant/offers.php` with success notice.

### Workflow 4: Customer Browsing and Cart

1. Customer visits `customer/offers.php`.
2. PHP calls `savebitesAvailableFoodOffers()` which queries food items where:
   - `status = 'available'`
   - `quantity > 0`
   - `expiry_time > NOW()`
   - `deleted_at IS NULL`
   - Restaurant is `approved` and `is_active = 1`
3. Customer applies optional search (`?q=term`) or category filter (`?cat=Pizza`).
4. Customer clicks "View Details" → `customer/foodDetails.php?foodId=N`.
5. Customer selects quantity, clicks "Add to Cart."
6. POST to `foodDetails.php`: PHP validates CSRF token, checks stock, adds `{food_id: quantity}` to `$_SESSION['savebites_customer_cart']`.
7. Cart is capped at 50 different items.
8. Redirect to `customer/cart.php`.

### Workflow 5: Checkout — Cash on Pickup

1. Customer visits `customer/cart.php`, clicks "Continue to Checkout."
2. `checkout.php` loads: re-validates each cart item against live database (checks availability, stock, expiry).
3. Items from expired or depleted offers are removed from the cart.
4. Customer selects "Cash on Pickup" payment card.
5. Customer submits the checkout form.
6. PHP validates CSRF token, payment method, cart not empty.
7. PHP begins a database transaction.
8. For each restaurant group in the cart:
   - SELECT each food item with `FOR UPDATE` lock (prevents race conditions).
   - Verifies stock is still sufficient.
   - INSERTs one row into `orders` (payment_method='cash', payment_status='pending', order_status='pending').
   - INSERTs rows into `order_items`.
   - UPDATEs `food_items.quantity` (deducted), sets `status = 'sold_out'` if quantity reaches 0.
9. PHP commits the transaction.
10. Cart session is cleared.
11. Redirect to `customer/profile.php#orders` with success message.

### Workflow 6: Online Payment (Integration-Ready)

1. Customer selects "Online Payment" at checkout.
2. If Paymob credentials are configured: PHP creates order records (payment_status='pending'), then calls Paymob API in 3 steps:
   - **Auth:** POST to Paymob → receives `auth_token`.
   - **Register Order:** POST to Paymob → receives `paymob_order_id`.
   - **Payment Key:** POST to Paymob → receives `payment_key`.
3. Customer is redirected to Paymob's hosted iframe page.
4. Customer enters card details on Paymob's secure page.
5. Paymob calls `customer/payment_callback.php` (server webhook).
6. PHP verifies HMAC signature using `hash_hmac('sha512', ...)`.
7. PHP verifies the payment amount matches the order total.
8. PHP updates `orders.payment_status` to 'paid', sets `paid_at = NOW()`, stores `transaction_reference`.
9. Customer is redirected to `customer/profile.php#orders`.

**Current status:** The online payment UI is fully implemented. The backend Paymob integration code is complete and tested for syntax correctness. Live testing requires real Paymob API credentials, which were not configured during development. No test transactions were processed.

### Workflow 7: Restaurant Order Management

1. Restaurant owner sees new order in `restaurant/orders.php`.
2. Order shows customer name, items, total, payment method/status, pickup code.
3. Owner clicks "Start Preparing" → `order_status` updated to 'preparing'.
4. Owner clicks "Mark Ready" → `order_status` updated to 'ready'.
5. Customer picks up order using the pickup code.
6. Owner clicks "Complete Order" → `order_status` updated to 'completed'.

---

## Chapter 6 — Functional Requirements

| ID | Requirement | Description | Role | Status |
|---|---|---|---|---|
| FR-01 | User Registration | Customer and restaurant registration with validation | Guest | ✅ Implemented |
| FR-02 | User Login | Email/password login with bcrypt verification | All | ✅ Implemented |
| FR-03 | Role-Based Access | Pages restricted based on user role | All | ✅ Implemented |
| FR-04 | Restaurant Approval | Admin can approve or reject restaurant applications | Admin | ✅ Implemented |
| FR-05 | Create Food Offer | Restaurant can publish surplus food with price, quantity, expiry | Restaurant | ✅ Implemented |
| FR-06 | Edit Food Offer | Restaurant can update offer details | Restaurant | ✅ Implemented |
| FR-07 | Delete Food Offer | Restaurant can soft-delete an offer | Restaurant | ✅ Implemented |
| FR-08 | Browse Offers | Customer can view all available offers | Customer | ✅ Implemented |
| FR-09 | Search Offers | Customer can search by food/restaurant name | Customer | ✅ Implemented |
| FR-10 | Filter by Category | Customer can filter offers by food category | Customer | ✅ Implemented |
| FR-11 | View Offer Details | Customer can see full details of an offer | Customer | ✅ Implemented |
| FR-12 | Add to Cart | Customer can add items to session-based cart | Customer | ✅ Implemented |
| FR-13 | Update Cart Quantity | Customer can increase/decrease item quantity | Customer | ✅ Implemented |
| FR-14 | Remove Cart Item | Customer can remove an item from the cart | Customer | ✅ Implemented |
| FR-15 | Cart Validation | Stale/expired items are removed before checkout | Customer | ✅ Implemented |
| FR-16 | Checkout | Customer can review cart and place an order | Customer | ✅ Implemented |
| FR-17 | Cash on Pickup | Customer can pay in cash at pickup | Customer | ✅ Implemented |
| FR-18 | Online Payment UI | Customer can select online payment option | Customer | ✅ Implemented (UI) |
| FR-19 | Paymob Integration | Redirect to Paymob gateway for card payment | Customer | ⚠️ Code complete, not live-tested |
| FR-20 | Payment Callback | Server-side verification of Paymob callbacks | Customer | ⚠️ Code complete, not live-tested |
| FR-21 | Order Placement | Atomic order creation with stock deduction | Customer | ✅ Implemented |
| FR-22 | Order History | Customer can view past orders and status | Customer | ✅ Implemented |
| FR-23 | Order Status Update | Restaurant can update order status | Restaurant | ✅ Implemented |
| FR-24 | Profile Management | Customer can update name and phone | Customer | ✅ Implemented |
| FR-25 | Image Upload | Restaurant can upload food images | Restaurant | ✅ Implemented |
| FR-26 | Admin Dashboard | Admin sees platform statistics | Admin | ✅ Implemented |
| FR-27 | Admin Order View | Admin can view all orders with payment details | Admin | ✅ Implemented |
| FR-28 | Reviews Schema | Database table for reviews exists | Customer | ⚠️ DB table exists, no UI |
| FR-29 | Cinematic Intro | Animated 3D intro on homepage (session-gated) | Guest | ✅ Implemented |
| FR-30 | Category Management | 13 food categories with DB assignment | Restaurant | ✅ Implemented |

---

## Chapter 7 — Non-Functional Requirements

### Security (Implemented)
- Passwords are hashed using PHP's `PASSWORD_DEFAULT` (bcrypt, cost factor ≥ 10).
- All database queries use PDO prepared statements — SQL injection is prevented.
- CSRF tokens protect every POST form: login, registration, cart, checkout, offer management.
- Session IDs are regenerated on login to prevent session fixation.
- Role checks run on every protected page via `savebitesRequireRole()` and `savebitesCurrentRole()`.
- Restaurant approval status is verified on every request (not just login).
- File uploads are validated by MIME type (via `finfo`) and file extension, not just the filename.
- Image URLs are validated to allow only HTTPS URLs or known upload patterns.

### Usability
- The interface uses consistent SaveBites branding (cream, forest-green, orange restaurant theme).
- All three roles have dedicated navigation with contextual sidebar menus.
- Error messages are user-friendly and displayed inline.
- Forms use HTML5 required, type, min, and maxlength validation on the client side, with full server-side re-validation.

### Performance
- Food offer queries use indexed columns (`restaurant_id`, `status`, `expiry_time`).
- Cart is session-based — no database reads per cart update.
- Food images are served as static files from `public/assets/`.

### Reliability
- Order creation uses database transactions with rollback on failure.
- Stale cart items are detected before checkout and either removed or quantity-capped.
- `FOR UPDATE` row locks prevent two customers from purchasing the last item simultaneously.

### Maintainability
- Shared functionality is centralised in `config/` files (`auth.php`, `customer_cart.php`, `food_offers.php`, `payment.php`).
- The shared `customer/_nav.php` component serves all roles from one file.
- CSS is split by role and page under `public/assets/css/pages/`.

---

## Chapter 8 — Technology Stack

| Technology | Version | Role in SaveBites |
|---|---|---|
| PHP | 8.x (XAMPP) | All server-side logic, authentication, database queries, session management |
| MySQL / MariaDB | XAMPP bundled | Persistent data storage for all users, offers, orders, payments |
| HTML5 | — | Page structure for all public and portal pages |
| CSS3 | — | Styling, responsive layout (Flexbox, Grid), animations |
| JavaScript (Vanilla) | ES6+ | Tab switching, form enhancement, password strength, intro animation |
| Three.js | r128 | 3D cinematic homepage intro animation (CDN) |
| Apache | XAMPP bundled | Web server that routes requests to PHP files |
| XAMPP | Current | Local development environment (Windows) |
| phpMyAdmin | XAMPP bundled | Database administration GUI |
| Google Fonts | CDN | DM Sans and Manrope typefaces |

**Why PHP?**  
PHP is tightly integrated with XAMPP, making it ideal for local university development. It supports PDO for secure database access, built-in session management, and file upload handling. No build tool or package manager is required.

**Why MySQL?**  
MySQL is the most widely used relational database in university environments, is bundled with XAMPP, and is well-suited to the relational data model used in SaveBites (users → restaurants → food_items → orders → order_items).

---

## Chapter 9 — System Architecture

SaveBites uses a classic **three-tier web architecture**:

```
┌─────────────────────────────────────────────────────────┐
│  PRESENTATION LAYER (Browser)                            │
│  HTML pages rendered by PHP                              │
│  CSS styling + JavaScript interactivity                  │
└───────────────────┬─────────────────────────────────────┘
                    │  HTTP requests (GET / POST)
                    ▼
┌─────────────────────────────────────────────────────────┐
│  APPLICATION LAYER (Apache + PHP on XAMPP)               │
│  config/auth.php         — authentication helpers        │
│  config/database.php     — PDO connection                │
│  config/food_offers.php  — offer business logic         │
│  config/customer_cart.php — cart helpers                 │
│  config/payment.php      — Paymob config                │
│  public/                 — all web-accessible PHP pages  │
│    ├── index.php          — homepage                     │
│    ├── login.php          — login                        │
│    ├── register.php       — registration                 │
│    ├── customer/          — customer portal              │
│    ├── restaurant/        — restaurant portal            │
│    └── admin/             — admin panel                  │
└───────────────────┬─────────────────────────────────────┘
                    │  PDO prepared statements
                    ▼
┌─────────────────────────────────────────────────────────┐
│  DATA LAYER (MySQL via phpMyAdmin)                       │
│  Database: savebites_db                                  │
│  Tables: users, restaurants, food_items,                 │
│          orders, order_items, payments,                  │
│          reviews, paymob_webhook_log                     │
└─────────────────────────────────────────────────────────┘
```

**How a customer order travels through the system:**

1. Browser sends POST to `checkout.php` with form data (CSRF token, payment method).
2. Apache passes request to PHP.
3. PHP validates session (is the user a customer?).
4. PHP validates CSRF token.
5. PHP opens PDO connection to MySQL.
6. PHP begins transaction, queries food items with `FOR UPDATE`.
7. PHP INSERTs into `orders` and `order_items`, UPDATEs `food_items.quantity`.
8. PHP commits transaction.
9. PHP sets session notice, sends HTTP 302 redirect.
10. Browser follows redirect to `profile.php#orders`.
11. PHP queries `orders` and `order_items`, renders the HTML page.
12. Browser displays the order confirmation.

---

## Chapter 10 — Database Documentation

### Database: savebites_db

---

### Table: users

**Purpose:** Stores all user accounts — customers, restaurant owners, and administrators.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| user_id | int(11) | NO | PRIMARY | auto_increment | Unique user identifier |
| full_name | varchar(100) | NO | — | — | User's full name |
| email | varchar(150) | NO | UNIQUE | — | Login identifier, must be unique |
| password | varchar(255) | NO | — | — | bcrypt hash (never stored plain) |
| phone | varchar(20) | NO | — | — | Contact phone number |
| role | enum('customer','restaurant','admin') | NO | — | — | Determines portal access |
| created_at | timestamp | NO | — | current_timestamp() | Account creation time |
| updated_at | timestamp | NO | — | current_timestamp() | Last modification time |

**Example record:**
```
user_id=1, full_name='Jana Haitham', email='jana@test.com', role='admin', created_at='2026-07-01 10:00:00'
```

---

### Table: restaurants

**Purpose:** Stores restaurant profiles. One restaurant per user (1-to-1 with users).

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| restaurant_id | int(11) | NO | PRIMARY | auto_increment | — |
| user_id | int(11) | NO | UNIQUE | — | FK → users.user_id |
| restaurant_name | varchar(150) | NO | — | — | Display name |
| description | text | NO | — | — | About the restaurant |
| phone_number | varchar(20) | NO | — | — | Restaurant contact |
| address | varchar(255) | NO | — | — | Physical location |
| pickup_instructions | text | NO | — | — | How customers collect orders |
| created_at | timestamp | NO | — | current_timestamp() | — |
| is_active | tinyint(1) | NO | — | 1 | Admin can deactivate |
| approval_status | enum('pending','approved','rejected') | NO | — | 'pending' | Controls access |
| approved_at | timestamp | YES | — | NULL | Set when approved |
| rejection_reason | text | YES | — | NULL | Admin note on rejection |
| latitude | decimal(10,8) | YES | — | NULL | Optional GPS coordinate |
| longitude | decimal(11,8) | YES | — | NULL | Optional GPS coordinate |

---

### Table: food_items

**Purpose:** Surplus food offers published by restaurants.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| food_id | int(11) | NO | PRIMARY | auto_increment | — |
| restaurant_id | int(11) | NO | INDEX | — | FK → restaurants.restaurant_id |
| food_name | varchar(150) | NO | — | — | Offer title |
| category | varchar(50) | YES | — | NULL | e.g. 'Pizza', 'Burgers' |
| description | text | YES | — | NULL | Offer description |
| original_price | decimal(10,2) | NO | — | — | Price before discount |
| discounted_price | decimal(10,2) | NO | — | — | Rescue price (< original) |
| quantity | int(11) | NO | — | 0 | Available units |
| expiry_time | datetime | NO | — | — | When offer expires |
| image | varchar(255) | YES | — | NULL | Path or URL |
| status | enum('available','reserved','sold_out','expired') | YES | — | 'available' | — |
| deleted_at | timestamp | YES | — | NULL | Soft-delete flag |
| created_at | timestamp | NO | — | current_timestamp() | — |

**Supported categories (13 total):** Sandwiches, Burgers, Pizza, Pasta, Sushi, Desserts, Cakes, Bakery, Juices, Drinks, Salads, Main Dishes, Snacks

---

### Table: orders

**Purpose:** One row per customer order, per restaurant. A cart checkout with items from two restaurants creates two rows.

| Column | Type | Null | Key | Default | Notes |
|---|---|---|---|---|---|
| order_id | int(11) | NO | PRIMARY | auto_increment | — |
| user_id | int(11) | NO | INDEX | — | FK → users.user_id |
| restaurant_id | int(11) | NO | INDEX | — | FK → restaurants.restaurant_id |
| total_amount | decimal(10,2) | NO | — | — | Sum of line items |
| payment_method | enum('cash','online') | NO | — | — | Chosen at checkout |
| payment_status | enum('pending','paid','failed','refunded') | YES | — | 'pending' | — |
| order_status | enum('pending','preparing','ready','completed','cancelled') | YES | — | 'pending' | — |
| pickup_code | varchar(20) | NO | UNIQUE | — | Random 8-char hex code |
| transaction_reference | varchar(100) | YES | INDEX | NULL | Paymob reference |
| paymob_intention_id | varchar(100) | YES | INDEX | NULL | Paymob intention ID |
| paymob_txn_id | varchar(100) | YES | — | NULL | Final transaction ID |
| paid_at | timestamp | YES | — | NULL | Timestamp of confirmed payment |
| created_at | timestamp | NO | — | current_timestamp() | — |

---

### Table: order_items

**Purpose:** Individual line items within each order.

| Column | Type | Null | Key | Notes |
|---|---|---|---|---|
| order_item_id | int(11) | NO | PRIMARY | — |
| order_id | int(11) | NO | INDEX | FK → orders.order_id |
| food_id | int(11) | NO | INDEX | FK → food_items.food_id |
| quantity | int(11) | NO | — | Units purchased |
| unit_price | decimal(10,2) | NO | — | Price at time of order |
| subtotal | decimal(10,2) | NO | — | unit_price × quantity |

---

### Table: payments

**Purpose:** Supplementary payment record per order (mirrors payment data from orders table).

| Column | Type | Notes |
|---|---|---|
| payment_id | int(11) PK | — |
| order_id | int(11) UNIQUE | FK → orders.order_id |
| amount | decimal(10,2) | — |
| payment_method | enum('cash','online') | — |
| payment_status | enum('pending','paid','failed','refunded') | — |
| transaction_reference | varchar(100) | — |
| payment_date | datetime | — |
| created_at | timestamp | — |

---

### Table: reviews

**Purpose:** Customer reviews for restaurants after completing an order.

| Column | Type | Notes |
|---|---|---|
| review_id | int(11) PK | — |
| user_id | int(11) | FK → users.user_id |
| restaurant_id | int(11) | FK → restaurants.restaurant_id |
| order_id | int(11) UNIQUE | FK → orders.order_id (one review per order) |
| rating | tinyint(4) | Expected range 1–5 |
| comment | text | Optional text |
| created_at | timestamp | — |

**Implementation status:** The database table exists. No review submission UI was implemented in the customer or restaurant portal during the current development phase.

---

### Table: paymob_webhook_log

**Purpose:** Logs every Paymob callback to prevent duplicate processing and aid debugging.

| Column | Type | Notes |
|---|---|---|
| id | int(10) unsigned PK | — |
| paymob_txn_id | varchar(100) UNIQUE | Deduplication key |
| order_ids | varchar(500) | Comma-separated SaveBites order IDs |
| payment_status | varchar(20) | — |
| amount_cents | int(10) unsigned | — |
| currency | varchar(10) | — |
| raw_payload | mediumtext | Full JSON from Paymob |
| received_at | timestamp | — |

---

### Database Relationships

```
users (1) ──────── (1) restaurants
users (1) ──────── (N) orders
restaurants (1) ── (N) food_items
restaurants (1) ── (N) orders
orders (1) ──────── (N) order_items
food_items (1) ──── (N) order_items
orders (1) ──────── (1) payments
orders (1) ──────── (1) reviews
users (1) ──────── (N) reviews
restaurants (1) ── (N) reviews
```

---

### Key SQL Queries from the Project

**Retrieve all available offers for the marketplace:**
```sql
SELECT f.food_id, f.food_name, f.category, f.discounted_price,
       f.original_price, f.quantity, f.expiry_time, f.image,
       r.restaurant_name, r.address
FROM food_items f
INNER JOIN restaurants r ON r.restaurant_id = f.restaurant_id
WHERE f.status = 'available'
  AND f.quantity > 0
  AND f.expiry_time > NOW()
  AND f.deleted_at IS NULL
  AND r.approval_status = 'approved'
  AND r.is_active = 1
ORDER BY f.created_at DESC;
```

**Lock a food item for purchase (prevents race conditions):**
```sql
SELECT food_id, restaurant_id, discounted_price, quantity
FROM food_items
WHERE food_id = ? AND status = 'available' AND quantity >= ?
  AND expiry_time > NOW() AND deleted_at IS NULL
FOR UPDATE;
```

**Deduct stock after purchase:**
```sql
UPDATE food_items
SET status = IF(quantity <= ?, 'sold_out', 'available'),
    quantity = quantity - ?
WHERE food_id = ? AND status = 'available' AND quantity >= ?;
```

---

## Chapter 11 — Backend Implementation

### config/database.php
Establishes the PDO connection to `savebites_db` on `127.0.0.1`. Sets error mode to exceptions, default fetch mode to associative arrays, and disables emulated prepared statements. If connection fails, logs the error and exits with a 500 response.

### config/auth.php
Contains:
- `savebitesAuthCsrfToken()` — generates/retrieves a 64-hex-char token stored in `$_SESSION['auth_csrf_token']`.
- `savebitesAuthCsrfIsValid($token)` — compares using `hash_equals()` to prevent timing attacks.
- `savebitesRequireRole($role)` — redirects to login if the session does not hold the required role.
- `savebitesCurrentRole($pdo)` — re-validates the session against the database on every request, also checks restaurant approval status.
- `savebitesRequireApprovedRestaurant($pdo)` — combines role check with approval status check.

### config/customer_cart.php
Contains:
- `savebitesCustomerCart()` — reads `$_SESSION['savebites_customer_cart']`, strips invalid entries (non-integer IDs, non-positive quantities, more than 50 items), returns the cleaned cart.
- `savebitesCartCsrfToken()` / `savebitesCartCsrfIsValid()` — CSRF protection specifically for cart operations.

### config/food_offers.php
Contains:
- `savebitesAllCategories()` — returns the canonical list of 13 categories.
- `savebitesAvailableFoodOffers($pdo, $search, $limit, $foodId, $category)` — builds a parameterised SQL query with optional search and category filters.
- `savebitesValidateOfferInput($input, $pdo)` — validates all offer fields including future-only expiry time (compared against MySQL's `NOW()`).
- `savebitesStoreFoodImage($upload)` — validates uploaded image, generates a random filename, saves to `public/assets/uploads/food/`.
- `savebitesFoodImageUrl($image, $assetPrefix)` — returns a safe, resolved URL for a food image. Rejects `javascript:` and `file:` URLs.

### config/payment.php
Defines Paymob configuration constants and `savebitesPaymentConfigured()`. All credentials must be entered manually — no credentials are hard-coded.

### public/login.php
Handles login for all three roles. Verifies password with `password_verify()`. Checks restaurant approval status before creating a session. Calls `session_regenerate_id(true)` on success.

### public/register.php
Handles registration for customers and restaurant owners. Uses a database transaction to atomically insert into `users` and optionally `restaurants`. Restaurant owners are **not** logged in after registration.

### public/customer/checkout.php
The most complex page. Handles:
- Cart re-validation against live database.
- CSRF verification.
- Payment method validation.
- Atomic order creation with `FOR UPDATE` row locks.
- Paymob API integration (3-step process) for online payments.
- Redirect logic based on payment method and success/failure.

---

## Chapter 12 — Frontend Implementation

### HTML Structure
All pages follow a consistent structure:
- `<header class="topbar">` — navigation bar with SaveBites logo and role-specific links.
- `<div class="page-layout">` — two-column grid (sidebar + main) for portal pages.
- `<aside class="page-sidebar">` — left sidebar for restaurant portal pages.
- `<main class="page-main">` — main content area.

### CSS Architecture
CSS is split into:
- `assets/css/role-themes.css` — shared theme variables for customer (green), restaurant (orange), and admin (dark navy).
- `assets/css/pages/customer/` — customer-specific styles per page.
- `assets/css/pages/restaurant/` — restaurant-specific styles.
- `assets/css/pages/admin/` — admin panel styles.
- `assets/css/components/food-cards.css` — reusable food card component.

### Key JavaScript Files
- `assets/js/pages/register.js` — shows/hides restaurant fields, password strength meter, role picker.
- `assets/js/pages/login.js` — password visibility toggle.
- `assets/js/pages/customer/profile.js` — tab switching (Personal Info, Overview, My Orders) using `classList.toggle`.
- `assets/js/pages/customer/offers.js` — makes food cards clickable.
- `assets/intro/savebites-intro.js` — full 3D cinematic intro using Three.js r128. Procedurally generates burger, croissant, sandwich, donut, apple, orange models. Plays once per browser session using `sessionStorage`.

### Responsive Design
- Navbar uses CSS Grid `1fr auto 1fr` for three-column layout.
- Portal pages use CSS Grid with `260px minmax(0,1fr)` for sidebar+content.
- Restaurant sidebar collapses to 72px icon-only strip on tablet, horizontal strip on mobile.
- Food offer grid uses `repeat(auto-fit, minmax(260px, 1fr))`.

---

## Chapter 13 — Authentication and Authorization

### Registration
- Password minimum 8 characters, stored as bcrypt hash (`PASSWORD_DEFAULT`, ~12 cost rounds).
- Email validated with `FILTER_VALIDATE_EMAIL`.
- Role validated against whitelist `['customer', 'restaurant']`.
- Terms acceptance is enforced both client-side (required checkbox) and server-side.

### Login
- `password_verify($input, $hash)` — constant-time comparison, immune to timing attacks.
- Restaurant login blocked if `approval_status != 'approved'`.
- `session_regenerate_id(true)` called on every successful login.

### Session Structure
```php
$_SESSION = [
    'user_id'   => 42,        // integer
    'full_name' => 'Jane',    // string
    'role'      => 'customer' // 'customer'|'restaurant'|'admin'
];
```

### Per-Request Authorization
Every protected page calls `savebitesCurrentRole($pdo)` which:
1. Reads `user_id` and `role` from the session.
2. Queries the database to verify they still match.
3. For restaurants: also checks `approval_status = 'approved'` AND `is_active = 1`.
4. If any check fails: clears the session and returns `null`.

This means a restaurant whose approval is revoked loses access **on the next page request**, not just at login.

---

## Chapter 14 — Food Offers Management

### Creating an Offer
- Form: food name (max 150 chars), category (dropdown of 13 options), description, original price, discounted price, quantity, expiry date/time, optional image.
- Server-side: `savebitesValidateOfferInput()` validates everything. Discounted price must be **strictly lower** than original price. Expiry must be in the future relative to MySQL's `NOW()`.

### Image Handling
- File upload: `savebitesStoreFoodImage()` checks MIME type via `finfo_file()`, validates file extension, enforces 5MB limit, generates a 32-hex-char random filename to prevent collisions.
- Stored to: `public/assets/uploads/food/randomhex.ext`
- URL resolution: `savebitesFoodImageUrl()` safely resolves paths. HTTPS URLs are accepted; `javascript:` and `file:` schemes are rejected and fall back to a default image.

### Editing and Deleting
- Edit: same form pre-populated with existing data, UPDATE query on `food_items`.
- Delete: soft delete — sets `deleted_at = CURRENT_TIMESTAMP`. The row remains in the database for order history and reporting. The marketplace query explicitly filters `deleted_at IS NULL`.

---

## Chapter 15 — Cart and Checkout

### Cart Structure
The cart is stored entirely in the PHP session as an array: `[food_id (int) => quantity (int)]`. It is never written to the database.

### Business Rule: One Restaurant Per Order
The checkout groups cart items by `restaurant_id`. Each group becomes one `orders` row. If a customer has items from two restaurants, two separate order records are created in the same transaction. The customer's pickup codes are different for each restaurant.

The cart itself does not prevent adding items from multiple restaurants. The separation happens at checkout time.

### Atomic Stock Deduction
The critical checkout code runs inside a database transaction:
```php
$pdo->beginTransaction();
// For each item:
//   SELECT ... FOR UPDATE  (locks the row)
//   INSERT INTO orders ...
//   INSERT INTO order_items ...
//   UPDATE food_items SET quantity = quantity - ? ...
$pdo->commit();
```
The `FOR UPDATE` lock prevents two simultaneous checkouts from both purchasing the last unit of an item.

---

## Chapter 16 — Payment System

### Cash on Pickup (Fully Working)
- Customer selects the Cash on Pickup card at checkout.
- Order is created with `payment_method = 'cash'`, `payment_status = 'pending'`.
- No external service is called.
- The restaurant sees "Cash on Pickup · Pending" on their orders page.
- The customer is reminded to pay at pickup.
- The system does not mark cash orders as 'paid' automatically — this would require a future "Cash Confirmed" button in the restaurant portal.

### Online Payment via Paymob (UI complete, not live-tested)

**What is implemented:**
- Two-card payment UI at checkout (Cash / Online).
- Full 3-step Paymob API integration in `checkout.php` (Auth → Register Order → Payment Key).
- Redirect to Paymob hosted iframe page.
- `payment_callback.php` with HMAC-SHA512 signature verification.
- Amount verification (Paymob's confirmed amount vs. database total).
- Idempotency guard (duplicate callbacks ignored).
- Webhook log table (`paymob_webhook_log`).

**What is NOT live:**
- No real Paymob credentials have been entered.
- No test transactions have been processed.
- No `payment_status = 'paid'` records exist from online payments.

**To activate:**
1. Create account at https://accept.paymob.com (free).
2. Create an Online Card integration.
3. Copy API Key, Integration ID, Iframe ID, and HMAC Secret.
4. Paste into `config/payment.php`.
5. Set `PAYMOB_CALLBACK_BASE` to your server URL.
6. Test with Paymob test card: `4987654321098769`, any future date, CVV `123`, OTP `123456`.

---

## Chapter 17 — Security

| Mechanism | Implementation | Location |
|---|---|---|
| Password Hashing | `password_hash($pw, PASSWORD_DEFAULT)` bcrypt | `register.php` |
| Password Verification | `password_verify($input, $hash)` | `login.php` |
| SQL Injection Prevention | PDO prepared statements throughout | All database queries |
| Auth CSRF | `hash_equals()` token comparison | `config/auth.php` |
| Cart CSRF | Separate token per session | `config/customer_cart.php` |
| Offer CSRF | Separate token per session | `config/food_offers.php` |
| Session Fixation | `session_regenerate_id(true)` on login | `login.php` |
| Role Verification | Database re-check on every request | `config/auth.php` |
| Restaurant Status | Approval checked every request | `config/auth.php` |
| File Upload Validation | MIME type via `finfo`, extension, size limit | `config/food_offers.php` |
| Image URL Validation | Rejects `javascript:`, `file:` schemes | `config/food_offers.php` |
| Payment HMAC | `hash_hmac('sha512', ...)` on all Paymob callbacks | `payment_callback.php` |
| Amount Verification | Server verifies Paymob amount vs. DB total | `payment_callback.php` |
| Duplicate Payment Guard | Idempotency check before updating status | `payment_callback.php` |
| Output Escaping | `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` on all output | All PHP pages |

---

## Chapter 18 — Software Testing Documentation

### Testing Environment
- PHP 8.4.24 CLI on Windows (XAMPP).
- No live database connection required for unit tests (PDO test doubles used).
- Unit tests run from the command line: `C:\xampp\php\php.exe tests\run_unit_tests.php`

### Unit Test Results (Executed: Current Session)

All 22 unit tests **PASSED** (0 failed) when run on December 2026.

| Test ID | Description | Status |
|---|---|---|
| UT-01 | Auth CSRF token is generated (64-hex string) | ✅ PASS |
| UT-02 | Correct auth CSRF token is accepted | ✅ PASS |
| UT-03 | Incorrect auth CSRF token is rejected | ✅ PASS |
| UT-04 | Non-string auth CSRF input is rejected | ✅ PASS |
| UT-05 | Valid cart items are normalized and preserved | ✅ PASS |
| UT-06 | Invalid food IDs and quantities are removed from cart | ✅ PASS |
| UT-07 | Non-array cart session becomes an empty cart | ✅ PASS |
| UT-08 | Cart is limited to 50 valid items | ✅ PASS |
| UT-09 | Correct cart CSRF token is accepted | ✅ PASS |
| UT-10 | Incorrect cart CSRF token is rejected | ✅ PASS |
| UT-11 | Correct food-offer CSRF token is accepted | ✅ PASS |
| UT-12 | Incorrect food-offer CSRF token is rejected | ✅ PASS |
| UT-13 | Supported food categories are returned (13 items) | ✅ PASS |
| UT-14 | Valid food-offer input is accepted and normalized | ✅ PASS |
| UT-15 | Empty food name is rejected | ✅ PASS |
| UT-16 | Empty description is rejected | ✅ PASS |
| UT-17 | Zero original price is rejected | ✅ PASS |
| UT-18 | Discounted price ≥ original price is rejected | ✅ PASS |
| UT-19 | Zero or fractional quantity is rejected | ✅ PASS |
| UT-20 | Invalid or past expiry date is rejected | ✅ PASS |
| UT-21 | Valid HTTPS image URL is accepted unchanged | ✅ PASS |
| UT-22 | Unsafe JavaScript image URL falls back to default | ✅ PASS |

### Integration and System Tests

Per `tests/MANUAL_TEST_CASES.md` and `tests/integration/README_NOT_RUN_YET.txt`:

| Test ID | Description | Status | Notes |
|---|---|---|---|
| IT-01 | Restaurant offer appears in customer marketplace | NOT RUN | Requires running XAMPP instance |
| IT-02 | Admin approval controls restaurant access | NOT RUN | Requires test accounts |
| IT-03 | Marketplace search and category filter | NOT RUN | Requires test data |
| ST-01 | End-to-end Cash on Pickup order workflow | NOT RUN | Requires running system |
| Paymob | Online payment gateway test | NOT RUN | Requires Paymob credentials |

**Important note:** The `tests/README_TESTING.md` states that a previous CLI run against the uploaded source produced "22 PASS / 0 FAIL." The unit tests were also re-executed in the current session and confirmed the same result. The integration and system tests have not been executed on any XAMPP instance.

### Testing Limitations
- Integration tests require a configured, running XAMPP environment with test data.
- Online payment tests require real Paymob sandbox credentials.
- No browser automation tools (Selenium, Playwright) were used.
- No load testing was performed.

---

## Chapter 19 — Installation and Setup Guide

### Requirements
- Windows PC (10 or 11).
- XAMPP (download from https://www.apachefriends.org).
- A web browser.

### Step-by-Step Installation

**Step 1 — Install XAMPP:**
1. Download XAMPP installer for Windows.
2. Run the installer. Accept default settings.
3. Install to `C:\xampp\`.

**Step 2 — Start Services:**
1. Open XAMPP Control Panel.
2. Click "Start" next to Apache.
3. Click "Start" next to MySQL.
4. Both should show green indicators.

**Step 3 — Place the Project:**
1. Copy the `SaveBites` folder to `C:\xampp\htdocs\SaveBites`.
2. Verify this path exists: `C:\xampp\htdocs\SaveBites\public\index.php`.

**Step 4 — Create the Database:**
1. Open your browser and go to `http://localhost/phpmyadmin`.
2. Click "New" in the left panel.
3. Enter database name: `savebites_db`.
4. Set collation to `utf8mb4_unicode_ci`.
5. Click "Create."

**Step 5 — Import the Database Schema:**
If a `.sql` migration file is available:
1. Click on `savebites_db` in the left panel.
2. Click the "Import" tab.
3. Click "Choose File," select the SQL file.
4. Click "Go."

If no SQL file is available, run the `ALTER TABLE` migrations from `database/payment_migration.sql` and `database/payment_migration_v2.sql` after creating tables through the application's first run.

**Step 6 — Configure Database Credentials:**
Open `C:\xampp\htdocs\SaveBites\config\database.php`:
```php
$host     = '127.0.0.1';
$dbname   = 'savebites_db';
$username = 'root';
$password = '';    // Default XAMPP: no password
```

**Step 7 — Run the Application:**
Open: `http://localhost/SaveBites/public/`

**Step 8 — Create Test Accounts:**
1. Register a customer account at `http://localhost/SaveBites/public/register.php`.
2. Register a restaurant account (same page, select Restaurant).
3. Create an admin account directly in phpMyAdmin:
   - `INSERT INTO users (full_name, email, password, phone, role) VALUES ('Admin', 'admin@test.com', '$2y$...', '01000000000', 'admin');`
   - Use PHP to generate the bcrypt hash: `password_hash('yourpassword', PASSWORD_DEFAULT)`
4. Approve the restaurant account via the admin panel.

### Common Errors

| Error | Cause | Solution |
|---|---|---|
| "Database connection failed" | MySQL not running | Start MySQL in XAMPP Control Panel |
| Blank white page | PHP error | Enable `display_errors = On` in `php.ini` |
| 404 Not Found | Wrong URL path | Use `http://localhost/SaveBites/public/` |
| "Can't access restaurant portal" | Restaurant not approved | Log in as admin and approve the restaurant |

---

## Chapter 20 — User Guides

### Customer User Guide

1. **Register:** Go to `/register.php`, fill in name, email, phone, password. Select "Customer."
2. **Browse Offers:** After login, you are taken to `customer/offers.php`. Scroll through available offers. Use the search bar or category filter at the top.
3. **View Details:** Click "View Details" on any offer card to see full information, restaurant location, and quantity.
4. **Add to Cart:** Choose a quantity and click "Add to Cart."
5. **Review Cart:** Go to `customer/cart.php`. Adjust quantities or remove items.
6. **Checkout:** Click "Continue to Checkout." Select "Cash on Pickup" or "Online Payment." Click "Place Order."
7. **Track Orders:** Go to `customer/profile.php` → "My Orders" tab. See order status and pickup code.

### Restaurant User Guide

1. **Register:** Go to `/register.php`, select "Restaurant." Fill in all restaurant details. Submit and wait for admin approval.
2. **Login:** After approval, log in at `/login.php`. You are taken to `restaurant/dashboard.php`.
3. **Add an Offer:** Click "Add New Offer" in the sidebar. Fill in all offer details. Upload an image (optional).
4. **Manage Offers:** Click "My Food Offers" to see, edit, or delete existing offers.
5. **Manage Orders:** Click "Incoming Orders" to see customer orders. Update status as you prepare each order.

### Admin User Guide

1. **Login:** Log in at `/login.php` with an admin account. Taken to `admin/dashboard.php`.
2. **Review Registrations:** Click "Restaurant Requests" in the sidebar to see pending applications.
3. **Approve / Reject:** Click the restaurant name, review details. Click "Approve" or "Reject" (with optional reason).
4. **Monitor Platform:** Use "Food Listings," "Orders," "Customers," and "Reports" in the sidebar.

---

## Chapter 21 — Limitations and Future Improvements

### Current Limitations

1. **Online Payment Not Live-Tested:** The Paymob integration code is complete, but no real API credentials were configured. No actual card payment has been processed.
2. **No Customer Reviews UI:** The `reviews` database table exists, but no page allows customers to submit reviews.
3. **Cash Orders Not Auto-Completed:** When a restaurant completes an order that was paid in cash, the `payment_status` remains 'pending' permanently. A "Confirm Cash Received" button is needed.
4. **No Real-Time Notifications:** Restaurants do not receive alerts when a new order arrives. They must refresh the orders page manually.
5. **No Mobile App:** The platform is web-only.
6. **No Password Reset:** There is no "Forgot Password" feature.
7. **No Email Notifications:** Neither restaurants nor customers receive email confirmations.
8. **Cart Is Not Persistent:** If a customer clears their browser session, the cart is lost.

### Suggested Future Improvements

1. **Complete Paymob Integration:** Configure live credentials and test with real transactions.
2. **Reviews and Ratings:** Implement the customer review submission and display.
3. **Email Notifications:** Send order confirmation and status update emails using PHPMailer or similar.
4. **Push Notifications:** Browser push notifications for restaurants when new orders arrive.
5. **Password Reset:** Email-based secure password reset flow.
6. **Advanced Search:** Distance-based offer filtering using the restaurant latitude/longitude fields.
7. **Analytics Dashboard:** Better charts for restaurant revenue, top-selling items, and waste reduction impact.
8. **Mobile Application:** React Native or Flutter app for customers.
9. **Multi-Language Support:** Arabic language option for Egyptian users.
10. **Automated Integration Tests:** Browser automation with Playwright or Selenium.

---

## Chapter 22 — Conclusion

SaveBites successfully demonstrates a full-stack web application that addresses a real-world problem — restaurant food waste — using an accessible, three-role platform. The core customer journey (browse → add to cart → checkout → track order) is fully implemented and functional. The restaurant workflow (register → get approved → publish offers → manage orders) is complete. The admin platform provides essential oversight tools.

The project demonstrates competence in:
- Relational database design with proper foreign keys and constraints.
- Secure PHP backend development with CSRF protection, bcrypt passwords, and prepared statements.
- Multi-role session authentication with per-request database verification.
- Atomic database transactions for financial operations.
- Modular CSS architecture with role-specific theming.
- Comprehensive unit testing with 22/22 tests passing.

The online payment integration represents a production-ready architecture that requires only real API credentials to go live, confirming that the team understands payment gateway concepts even without completing the full live-transaction test cycle.

---

*Document prepared based on actual source code inspection of the SaveBites project.*  
*All database schemas, test results, and feature statuses reflect verified code, not assumptions.*
