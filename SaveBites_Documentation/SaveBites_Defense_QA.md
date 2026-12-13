# SaveBites – University Defense Questions & Answers

*Prepared from actual project code inspection. All answers reflect the real implementation.*

---

## Category A — General Project Questions

**Q1. What is SaveBites in one sentence?**  
SaveBites is a web platform that connects restaurants with customers who want to buy surplus, unsold food at a discounted price, reducing food waste while saving money.

**Q2. Why did you choose this project?**  
Food waste is a real, local problem. Egyptian restaurants discard significant amounts of perfectly good food every day. We wanted to build something practical that solves a problem people actually face — both restaurant owners losing money and customers looking for affordable food. It also allowed us to practise a full three-role web application with authentication, database transactions, and payment integration.

**Q3. Who are the target users?**  
Three types: (1) Customers looking for discounted food, (2) Restaurant owners who want to reduce waste and recover costs, and (3) an Admin who ensures the platform is used correctly by legitimate restaurants.

**Q4. Does the project work right now?**  
Yes. The core features are fully functional on a local XAMPP installation: registration, login, restaurant approval, offer creation, browsing, cart, Cash on Pickup checkout, and order management. The online payment UI is complete; the Paymob gateway connection is code-complete but requires real API credentials to process live transactions.

---

## Category B — Problem and Solution

**Q5. What problem does SaveBites solve?**  
Two related problems: (1) Restaurants lose money on unsold food — SaveBites lets them recover some cost by selling it at a discount instead of discarding it. (2) Customers want affordable, quality food — SaveBites gives them access to restaurant-quality food at 30–70% off.

**Q6. How much food waste exists in restaurants?**  
Globally, about one-third of all food produced is wasted. Restaurants are a major contributor because demand is unpredictable but preparation must happen in advance. We do not claim a specific Egyptian statistic that we cannot verify.

**Q7. How exactly does SaveBites reduce food waste?**  
By creating a marketplace for surplus food. Without the platform, unsold food at closing time is discarded. With the platform, that food is listed, purchased, and consumed. The reduction is proportional to how many offers customers actually buy.

---

## Category C — Requirements and Analysis

**Q8. What are your functional requirements?**  
We defined 30 functional requirements. The key ones are: user registration and login, restaurant approval, food offer management, customer browsing with search and category filters, cart management, checkout with payment method selection, order tracking, and admin monitoring. See the full table in Chapter 6 of the main documentation.

**Q9. What non-functional requirements did you consider?**  
Security (bcrypt passwords, CSRF protection, prepared statements), reliability (database transactions with rollback), usability (consistent UI across all roles), and maintainability (modular code in `config/` files).

**Q10. Did you use any formal requirements methodology?**  
We identified actors and use cases, defined functional and non-functional requirements, and built the system incrementally based on those requirements.

---

## Category D — PHP and Backend

**Q11. Why did you use PHP?**  
PHP is tightly integrated with XAMPP, requires no build tools, runs directly on Apache, and has excellent built-in support for PDO (database access), session management, file uploads, and password hashing. It is widely taught and allows our whole team to contribute.

**Q12. What is PDO and why do you use it instead of `mysql_query()`?**  
PDO (PHP Data Objects) is PHP's modern database abstraction layer. We use it because it supports prepared statements, which completely prevent SQL injection. `mysql_query()` is deprecated and removed in modern PHP. PDO also allows us to change the database (e.g., to PostgreSQL) with minimal code changes.

**Q13. What is a prepared statement?**  
A prepared statement separates SQL code from data. Instead of building a query by concatenating user input (which allows SQL injection), we write `SELECT * FROM users WHERE email = ?` and pass the value separately. The database driver handles escaping automatically.

**Q14. How does the session system work in SaveBites?**  
PHP sessions store data server-side. When a user logs in, we store their `user_id`, `full_name`, and `role` in `$_SESSION`. On every protected page, we call `savebitesCurrentRole($pdo)` which re-reads the session AND queries the database to verify the user still exists and their role/status is still valid.

**Q15. What is `session_regenerate_id(true)` and why do you call it?**  
It creates a new session ID after login. This prevents "session fixation" attacks, where an attacker tricks a user into using a known session ID, then hijacks the session once the user logs in.

**Q16. How does the cart work in the backend?**  
The cart is a PHP associative array stored entirely in the session: `[food_id => quantity]`. It is never written to the database. The function `savebitesCustomerCart()` reads the session, validates that all entries have integer IDs and positive integer quantities, removes invalid entries, and returns the clean cart. The cart is capped at 50 different items.

---

## Category E — Frontend

**Q17. What front-end technologies did you use?**  
HTML5 for page structure, CSS3 for styling (Flexbox, Grid, CSS custom properties), and vanilla JavaScript (ES6+) for interactivity. No frameworks like React or Vue were used. The cinematic homepage intro uses Three.js r128 (loaded from CDN) for 3D rendering.

**Q18. How do you make the layout responsive?**  
We use CSS Grid for the portal layout (`260px minmax(0,1fr)`) and media queries at 900px and 600px breakpoints. On tablet, the restaurant sidebar collapses to a 72px icon-only strip. On mobile, it becomes a horizontal scrolling strip at the top of the page.

**Q19. How does the tab system on the customer profile page work?**  
JavaScript reads all elements with class `.pf-tab[data-tab]` and `.pf-panel`. When a tab button is clicked, the script adds `pf-panel--hidden` (which applies `display: none !important`) to all panels except the targeted one, and updates `pf-tab--active` on the button. The active tab name is also stored in the URL hash for bookmarking.

---

## Category F — Database and SQL

**Q20. How many tables are in the SaveBites database?**  
Eight: `users`, `restaurants`, `food_items`, `orders`, `order_items`, `payments`, `reviews`, `paymob_webhook_log`.

**Q21. What is a primary key?**  
A primary key is a column (or set of columns) that uniquely identifies each row in a table. In SaveBites, every table has an auto-incrementing integer primary key (e.g., `user_id`, `restaurant_id`). No two rows can have the same primary key value.

**Q22. What is a foreign key?**  
A foreign key is a column in one table that references the primary key of another table. For example, `food_items.restaurant_id` is a foreign key referencing `restaurants.restaurant_id`. It ensures that you cannot add a food item for a restaurant that does not exist.

**Q23. What is the relationship between users and restaurants?**  
One-to-one. Each restaurant account maps to exactly one user account via `restaurants.user_id UNIQUE`. A single user cannot own two restaurants.

**Q24. What is the relationship between restaurants and food_items?**  
One-to-many. One restaurant can have many food items, but each food item belongs to exactly one restaurant. The relationship is enforced by `food_items.restaurant_id` as a foreign key.

**Q25. What is the relationship between orders and order_items?**  
One-to-many. One order can contain many order_items (e.g., 2 pizzas and 1 burger in one order). Each order_item belongs to exactly one order.

**Q26. What is a database transaction and why do you use it at checkout?**  
A transaction is a group of SQL statements that either all succeed or all fail together. At checkout, we need to: create the order, create order items, and deduct stock from food_items. If any one of those steps fails, the whole checkout is rolled back so we do not end up with a partially created order or incorrect stock levels.

**Q27. What does `FOR UPDATE` do in a SQL query?**  
It places a row-level lock on the selected rows. This means if two customers try to buy the last item at exactly the same time, one will wait while the other completes the transaction. Without this lock, both could read "quantity = 1," both could proceed, and you would end up selling the same item twice.

**Q28. What is a soft delete?**  
Instead of permanently removing a record with `DELETE`, we set a `deleted_at` timestamp column. The record stays in the database (so order history remains intact) but is excluded from all queries by adding `WHERE deleted_at IS NULL`. In SaveBites, `food_items.deleted_at` is used for restaurant offer deletion.

---

## Category G — Authentication and Security

**Q29. How are passwords stored?**  
Passwords are hashed using PHP's `password_hash($password, PASSWORD_DEFAULT)`, which uses bcrypt with a work factor of at least 10. The hash is stored in `users.password`. The original password is never stored. During login, `password_verify($input, $hash)` compares the input to the stored hash.

**Q30. What is CSRF and how do you prevent it?**  
CSRF (Cross-Site Request Forgery) is an attack where a malicious website tricks a logged-in user's browser into sending a request to SaveBites (e.g., placing a fake order). We prevent it by embedding a secret random token in every form, stored in the user's session. When the form is submitted, PHP compares the submitted token to the session token using `hash_equals()`. A malicious site cannot know the token, so its forged requests are rejected.

**Q31. How do you prevent SQL injection?**  
All database queries use PDO prepared statements. User input is never concatenated directly into SQL strings. For example: `$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?'); $stmt->execute([$email]);`

**Q32. How do you validate file uploads?**  
The `savebitesStoreFoodImage()` function checks: (1) the error code from the upload, (2) that the file was actually uploaded (not just any path), (3) that the file size is ≤5MB, (4) that the detected MIME type (using PHP's `finfo_file()`) is JPEG, PNG, or WebP, and (5) that the MIME type matches `getimagesize()` output. The filename is replaced with a random 32-hex string to prevent path traversal.

---

## Category H — Cart and Checkout

**Q33. How does the shopping cart work?**  
The cart is stored in the PHP session as `$_SESSION['savebites_customer_cart']`, an array of `[food_id => quantity]`. It is validated every time it is accessed: invalid IDs (non-positive integers) and invalid quantities (non-positive or fractional) are removed. The cart is capped at 50 different items.

**Q34. Why can't customers combine items from different restaurants in one order?**  
Because each restaurant manages its own orders independently. A single order record is tied to one restaurant. If a customer buys from two restaurants, two separate order records are created. This keeps order management simple and clear for each restaurant — they only see their own orders and do not need to coordinate with other restaurants.

**Q35. What prevents overselling at checkout?**  
Three mechanisms: (1) When the checkout page loads, cart items are re-validated against live stock. Items that are no longer available are removed. (2) At order creation, each food item is selected with `FOR UPDATE`, which locks the row. (3) The UPDATE statement only proceeds if `quantity >= requested_quantity`. If the row count is 0, the transaction is rolled back with an error.

**Q36. What is the pickup code?**  
When an order is created, PHP generates `strtoupper(bin2hex(random_bytes(4)))` — an 8-character hex string (e.g., "A3F7C2B1"). The customer shows this code to the restaurant when picking up their order. It is stored in `orders.pickup_code` with a UNIQUE constraint.

---

## Category I — Payment

**Q37. What payment methods are supported?**  
Two: Cash on Pickup and Online Payment. Cash on Pickup is fully functional. Online Payment is integrated with Paymob in the code but requires real API credentials to process live transactions.

**Q38. When does an order become 'paid'?**  
For Cash on Pickup: never automatically. The `payment_status` remains 'pending' until a future feature allows the restaurant to confirm cash receipt. For Online Payment: when Paymob sends a callback to `payment_callback.php`, the HMAC is verified, the amount is checked, and if successful, `payment_status` is updated to 'paid'.

**Q39. What is HMAC and why is it used for the Paymob callback?**  
HMAC (Hash-based Message Authentication Code) is a cryptographic signature. Paymob signs its callback using a shared secret (PAYMOB_HMAC_SECRET) and SHA-512. Our server recalculates the expected HMAC from the same data using the same secret. If they match, we know the callback genuinely came from Paymob and was not forged by an attacker.

**Q40. What happens if a customer's payment fails?**  
The order records are saved with `payment_status = 'failed'`. The customer is redirected to `profile.php#orders` with an error message. They can see their order in the "My Orders" tab. The cart has already been cleared at this point.

---

## Category J — Software Testing

**Q41. What is unit testing?**  
Unit testing verifies that individual, isolated pieces of code work correctly. In SaveBites, we test individual functions like `savebitesCartCsrfIsValid()`, `savebitesValidateOfferInput()`, and `savebitesFoodImageUrl()` by calling them with specific inputs and checking that the output matches the expected result.

**Q42. How many unit tests do you have and what do they cover?**  
22 unit tests in `tests/run_unit_tests.php`. They cover: authentication CSRF token generation and validation (UT-01 to UT-04), cart session sanitisation (UT-05 to UT-08), cart CSRF (UT-09 to UT-10), food offer CSRF (UT-11 to UT-12), food categories (UT-13), offer input validation (UT-14 to UT-20), and image URL handling (UT-21 to UT-22).

**Q43. All 22 unit tests pass?**  
Yes. When run with `C:\xampp\php\php.exe tests\run_unit_tests.php`, the output shows: `Passed: 22 | Failed: 0 | Total: 22`.

**Q44. What is the difference between unit testing and integration testing?**  
Unit tests test a single function in isolation, with no database connection. Integration tests test how multiple components work together — for example, testing that a food offer created by a restaurant actually appears in the customer marketplace by running a real database query.

**Q45. Have your integration tests been run?**  
The integration test code exists in `tests/integration/test_marketplace_integration.php`. The `README_NOT_RUN_YET.txt` file explicitly states they have not been executed on a live XAMPP instance. The `MANUAL_TEST_CASES.md` also shows "Not Run" for IT-01 through IT-03 and ST-01. We do not claim they passed.

**Q46. What is a test double / mock?**  
In our unit tests, we cannot call MySQL's `NOW()` function without a database. So we created a `SaveBitesTestPDO` class that extends PDO and returns a fixed date string. This "test double" replaces the real database in tests, making them fast, isolated, and repeatable.

---

## Category K — Architecture and Design

**Q47. What architecture pattern does SaveBites use?**  
A three-tier architecture: Presentation (HTML/CSS/JS rendered by PHP), Application (PHP business logic and config files), and Data (MySQL). This is the classic web application architecture.

**Q48. What design pattern is used in the PHP code?**  
Primarily procedural PHP with shared helper functions. The config files (`auth.php`, `customer_cart.php`, `food_offers.php`) act as a service layer. There are no formal OOP patterns like MVC, though the structure follows a similar separation of concerns.

**Q49. How is the navigation system organised?**  
A single shared component, `public/customer/_nav.php`, is included by all pages (customer, restaurant, homepage). It reads the current user's role and conditionally renders the appropriate navigation links. This prevents duplication and ensures consistency.

---

## Category L — Limitations and Future Work

**Q50. What are the main limitations of the current system?**  
(1) Online payment requires real Paymob credentials — not live-tested. (2) No customer review UI despite the database table existing. (3) No email notifications. (4) No password reset feature. (5) Cash payment status is never automatically confirmed as 'paid'. (6) No real-time order notifications for restaurants.

**Q51. If you had more time, what would you add first?**  
Complete the Paymob live integration — it is the most impactful missing feature. The code is already written; it just needs credentials and a live test run. After that, email notifications so both customers and restaurants are informed automatically.

**Q52. Could this scale to a production system?**  
With additions: HTTPS (SSL certificate), a production server (not XAMPP), database connection pooling, an image CDN, rate limiting on login/registration to prevent brute force, and a proper deployment pipeline. The core architecture is sound for scaling.

---

*All answers are based on direct inspection of the SaveBites source code, database schema, and test files.*
