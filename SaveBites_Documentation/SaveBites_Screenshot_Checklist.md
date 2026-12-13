# SaveBites – Screenshot Checklist

*Take all screenshots on a running XAMPP instance before the presentation.*  
*Use Chrome or Firefox. Set browser window to 1440×900 for consistency.*

---

## How to Take Screenshots (Windows)
- **Full page:** Press `Win + Shift + S` and drag to select area, OR press `PrtSc` for full screen.
- **Browser tool:** Press `F12` → Three dots → More tools → Capture Screenshot.
- **Recommended tool:** Greenshot (free) for annotated screenshots.

---

## Screenshot List

### SS-01 — Homepage
**URL:** `http://localhost/SaveBites/public/`  
**Action:** Wait for the 3D intro to finish. Take screenshot of the full homepage.  
**Shows:** SaveBites brand, hero section, featured offers.  
**Use in:** Slide 2 (Problem/Solution), Slide 27 (Demo).  
**Filename:** `ss_01_homepage.png`

---

### SS-02 — Cinematic Intro
**URL:** `http://localhost/SaveBites/public/` (clear sessionStorage first)  
**Action:** Open DevTools → Application → Session Storage → delete `sb_intro_seen_v1` → refresh. Take screenshot during the 3D animation.  
**Shows:** 3D food models, SaveBites name animation, progress bar.  
**Use in:** Slide 8 (System Features), Slide 27 (Demo).  
**Filename:** `ss_02_intro_animation.png`

---

### SS-03 — Registration Page (Customer)
**URL:** `http://localhost/SaveBites/public/register.php`  
**Action:** Select "Customer" account type. Take screenshot.  
**Shows:** Registration form, role picker (Customer selected).  
**Use in:** Slide 9 (Customer Journey), Slide 18 (Auth).  
**Filename:** `ss_03_register_customer.png`

---

### SS-04 — Registration Page (Restaurant)
**URL:** `http://localhost/SaveBites/public/register.php`  
**Action:** Select "Restaurant." Take screenshot showing restaurant fields expanded.  
**Shows:** Registration form with restaurant details section visible.  
**Use in:** Slide 10 (Restaurant Journey).  
**Filename:** `ss_04_register_restaurant.png`

---

### SS-05 — Login Page
**URL:** `http://localhost/SaveBites/public/login.php`  
**Action:** Take screenshot of empty login form.  
**Shows:** Clean login UI.  
**Use in:** Slide 18 (Auth and Authorization).  
**Filename:** `ss_05_login.png`

---

### SS-06 — Customer Offers Page
**URL:** `http://localhost/SaveBites/public/customer/offers.php` (logged in as customer)  
**Action:** Take screenshot showing the category filter strip and offer grid.  
**Shows:** Category icons (Meals, Sandwiches, Burgers, etc.) and food offer cards.  
**Use in:** Slide 9 (Customer Journey), Slide 19 (Food Offers), Slide 27 (Demo).  
**Filename:** `ss_06_customer_offers.png`

---

### SS-07 — Offers with Category Filter Active
**URL:** `http://localhost/SaveBites/public/customer/offers.php?cat=Burgers`  
**Action:** Take screenshot showing Burgers category active (darker green) and filtered results.  
**Shows:** Active category state, filtered offer cards.  
**Use in:** Slide 19 (Food Offers), Slide 27 (Demo).  
**Filename:** `ss_07_offers_filtered.png`

---

### SS-08 — Food Details Page
**URL:** `http://localhost/SaveBites/public/customer/foodDetails.php?foodId=N` (use a real food ID)  
**Action:** Take screenshot showing full details including price, restaurant, quantity.  
**Shows:** Food image, discounted price, original price, restaurant info, Add to Cart button.  
**Use in:** Slide 9 (Customer Journey).  
**Filename:** `ss_08_food_details.png`

---

### SS-09 — Shopping Cart
**URL:** `http://localhost/SaveBites/public/customer/cart.php` (with items in cart)  
**Action:** Add 1–2 items, then screenshot the cart page.  
**Shows:** Cart table with item, quantity controls, remove button, total, Checkout button.  
**Use in:** Slide 20 (Cart and Checkout).  
**Filename:** `ss_09_cart.png`

---

### SS-10 — Checkout Page (Payment Cards Visible)
**URL:** `http://localhost/SaveBites/public/customer/checkout.php`  
**Action:** Take screenshot showing both payment option cards (Cash on Pickup + Online Payment).  
**Shows:** Order summary, two payment cards, Place Order button.  
**Use in:** Slide 21 (Payment Methods), Slide 27 (Demo).  
**Filename:** `ss_10_checkout_payment_cards.png`

---

### SS-11 — Checkout — Cash on Pickup Selected
**URL:** Same as SS-10  
**Action:** Click "Cash on Pickup" card to select it (green border appears). Take screenshot.  
**Shows:** Cash card highlighted in green with checkmark visible.  
**Use in:** Slide 21 (Payment Methods).  
**Filename:** `ss_11_checkout_cash_selected.png`

---

### SS-12 — Customer Profile — My Orders Tab
**URL:** `http://localhost/SaveBites/public/customer/profile.php#orders`  
**Action:** Click "My Orders" tab. Take screenshot after placing a test order.  
**Shows:** Order list with order number, restaurant, total, status badges, payment info, pickup code.  
**Use in:** Slide 9 (Customer Journey), Slide 20 (Cart/Checkout), Slide 21 (Payment).  
**Filename:** `ss_12_profile_orders.png`

---

### SS-13 — Customer Profile — Overview Tab
**URL:** `http://localhost/SaveBites/public/customer/profile.php#overview`  
**Action:** Click "Overview" tab. Take screenshot.  
**Shows:** Statistics cards (Total Orders, Active Orders, Completed, Total Paid).  
**Use in:** Slide 9 (Customer Journey).  
**Filename:** `ss_13_profile_overview.png`

---

### SS-14 — Restaurant Dashboard
**URL:** `http://localhost/SaveBites/public/restaurant/dashboard.php` (logged in as approved restaurant)  
**Action:** Take screenshot of the full dashboard.  
**Shows:** Orange sidebar, 4 stat cards, Today's Offers table.  
**Use in:** Slide 10 (Restaurant Journey), Slide 27 (Demo).  
**Filename:** `ss_14_restaurant_dashboard.png`

---

### SS-15 — Add New Offer Form
**URL:** `http://localhost/SaveBites/public/restaurant/addOffer.php`  
**Action:** Take screenshot of the empty form.  
**Shows:** All offer input fields including category dropdown.  
**Use in:** Slide 10 (Restaurant Journey), Slide 19 (Food Offers).  
**Filename:** `ss_15_add_offer_form.png`

---

### SS-16 — Restaurant Orders Page
**URL:** `http://localhost/SaveBites/public/restaurant/orders.php`  
**Action:** Take screenshot after a customer has placed a test order.  
**Shows:** Order table with order ID, customer name, items, payment info, status button.  
**Use in:** Slide 10 (Restaurant Journey), Slide 11 (Admin/Restaurant).  
**Filename:** `ss_16_restaurant_orders.png`

---

### SS-17 — Admin Dashboard
**URL:** `http://localhost/SaveBites/public/admin/dashboard.php` (logged in as admin)  
**Action:** Take screenshot.  
**Shows:** Admin panel with stats, charts, dark sidebar.  
**Use in:** Slide 11 (Admin Responsibilities), Slide 27 (Demo).  
**Filename:** `ss_17_admin_dashboard.png`

---

### SS-18 — Admin Restaurant Approval Page
**URL:** `http://localhost/SaveBites/public/admin/restaurants.php?status=pending`  
**Action:** Register a new restaurant to have a pending one, then take screenshot.  
**Shows:** Pending restaurant listed with Approve/Reject buttons.  
**Use in:** Slide 22 (Admin Restaurant Approval), Slide 27 (Demo).  
**Filename:** `ss_18_admin_pending_restaurants.png`

---

### SS-19 — Admin After Approval
**URL:** Same as SS-18, after clicking Approve  
**Action:** Take screenshot showing the restaurant now marked as approved.  
**Shows:** Approval status changed to "Approved."  
**Use in:** Slide 22 (Admin Restaurant Approval).  
**Filename:** `ss_19_admin_after_approval.png`

---

### SS-20 — Unit Test Results (Terminal)
**How:** Open `cmd.exe` or PowerShell in `C:\xampp\htdocs\SaveBites\`, run:  
`C:\xampp\php\php.exe tests\run_unit_tests.php`  
Take a screenshot of the terminal showing all 22 PASS results.  
**Shows:** `Passed: 22 | Failed: 0 | Total: 22`  
**Use in:** Slide 25 (Testing Results).  
**Filename:** `ss_20_unit_tests_pass.png`

---

## Existing Evidence Screenshots (already in tests/evidence/)

| File | Contents |
|---|---|
| `tests/evidence/unit_test_results.png` | Previous unit test run results |
| `tests/evidence/cash_on_pickup_checkout.png` | Checkout page with Cash on Pickup |
| `tests/evidence/marketplace_offers.png` | Customer offers marketplace |
| `tests/evidence/order_confirmation.png` | Order confirmation/profile |
| `tests/evidence/integration_testing_results.png` | Integration test run |

*Use these as backup if live screenshots cannot be taken. Label them as "Previously recorded" in the presentation.*

---

## Screenshot Tips

1. Log out between screenshots that show different roles.
2. Use incognito/private windows to test guest vs. logged-in views simultaneously.
3. Zoom browser to 100% before taking screenshots for consistency.
4. For the admin dashboard, use a test account with actual data (at least 2 restaurants, 5 offers, 3 orders).
5. Always have a test order placed before showing profile/orders screenshots.
