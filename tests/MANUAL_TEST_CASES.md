# SaveBites – Integration and System Test Procedures

Project: SaveBites (Surplus Food Marketplace)
Scope note: Paymob / online card-payment provider testing is excluded.

Execute these procedures on the team's own XAMPP installation after backing up the database and preparing test accounts/data. Record the actual result and mark PASS/FAIL only after execution.

| Test ID | Test scenario | Input / steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| IT-01 | Restaurant offer appears in the customer marketplace | Sign in as an approved, active restaurant. Create a food offer with a future expiry, positive quantity, and discounted price below original price. Sign in as a customer and open the offers page. | The saved offer is visible in the customer marketplace with its expected details. | Not executed on local XAMPP. | Not Run |
| IT-02 | Admin approval controls restaurant access | Register a new restaurant account. Confirm it is pending. Sign in as Admin and approve it. Sign out and sign in as that restaurant. | Pending restaurant access is blocked; after approval, the restaurant can access its portal. | Not executed on local XAMPP. | Not Run |
| IT-03 | Marketplace search and category filter work with database data | As a customer, search for a known food/restaurant term; then select a supported category. | Search results match the food or restaurant term; category filter returns offers in the selected category. | Not executed on local XAMPP. | Not Run |
| ST-01 | End-to-end customer order workflow using Cash on Pickup | Prepare an approved restaurant and an available offer. As a customer, browse the offer, open details, add it to cart, review checkout, select Cash on Pickup, and submit. Then inspect the order and stock in the application/database. | The order and order items are stored, stock is deducted, the cart is cleared, and the customer can see the resulting order. | Not executed on local XAMPP. Checkout is present in code, but README describes cart/checkout/order/reporting as prototype/demo behavior; verify actual behavior before acceptance. | Not Run |

## Execution evidence to capture
- IT-01: restaurant offer form after save and customer marketplace showing the offer.
- IT-02: Admin approval status and the restaurant portal after approval.
- IT-03: search results and category-filtered results.
- ST-01: cart before checkout, successful Cash on Pickup confirmation/order history, and database rows/stock before and after.

Do not include online card payment, Paymob webhook, HMAC, or callback tests; they are outside the agreed scope.
