# SaveBites – Presentation Speaker Script

*A natural spoken script for every slide. Sounds like a real student, not a report.*

---

## Slide 1 — Title Slide
**"SaveBites – Surplus Food Marketplace"**

*What to say:*  
"Good morning everyone. My name is [your name], and today I'm going to present SaveBites — a web platform we built to connect restaurants with customers who want to buy leftover food at a discounted price. Our main goal is to reduce food waste while making quality food more affordable."

---

## Slide 2 — The Problem
**"Restaurants throw away good food every day"**

*What to say:*  
"Let me start with the problem. Every evening when a restaurant closes, there's food left over — food that was cooked that day, that is perfectly fine to eat, but that gets thrown in the bin because there's no customer for it at that moment. This happens every single day, in almost every restaurant. It's a financial loss for the restaurant, and it's food that could have fed someone. That's the problem SaveBites solves."

*If asked about statistics:*  
"Globally, about one-third of all food produced is wasted. We don't claim a specific Egyptian number, but the problem is well documented. Any restaurant owner will confirm they deal with surplus food daily."

---

## Slide 3 — Why It Matters
**"Three problems, one solution"**

*What to say:*  
"The food waste problem actually creates three separate issues at once. For restaurants: they spent money making that food and they lose all of it. For customers: a lot of people are looking for good food at a lower price — especially students. For the environment: food waste in landfills produces methane, which contributes to climate change. SaveBites addresses all three with one platform."

---

## Slide 4 — Our Solution
**"A digital food rescue marketplace"**

*What to say:*  
"Our solution is simple: a website where restaurants can publish their surplus food offers before closing time, and customers can browse, buy, and pick them up. The restaurant recovers some money instead of losing everything. The customer eats well for less. No food is wasted."

---

## Slide 5 — A Real Example
**"Imagine this scenario..."**

*What to say:*  
"Imagine a pizza restaurant on a Tuesday evening. They made 20 extra pizzas. Without SaveBites, those pizzas go in the bin. With SaveBites, the manager posts them at 50% off — EGP 40 instead of EGP 80. A customer nearby sees the offer on her phone, adds two pizzas to her cart, selects Cash on Pickup, and collects them on her way home. The restaurant made EGP 80 it would have lost. The customer saved EGP 80. No waste."

---

## Slide 6 — Project Objectives
**"What we set out to build"**

*What to say:*  
"We had six clear objectives: build a three-role web platform — customer, restaurant, and admin; allow restaurants to easily publish offers with prices and expiry times; give customers a way to browse, search, and filter those offers; implement a secure checkout with Cash on Pickup; lay the groundwork for online payment through Paymob; and test our business logic with automated unit tests."

---

## Slide 7 — Target Users
**"Three types of users"**

*What to say:*  
"SaveBites has three types of users. First, customers — regular people looking for affordable food. Second, restaurant owners — who want to reduce waste and earn something from their surplus. Third, the admin — who approves restaurants before they can list anything, ensuring quality control on the platform."

---

## Slide 8 — System Features Overview
**"What the system does"**

*What to say:*  
"The main features are: user registration and login with role detection, a restaurant approval workflow, food offer creation with categories and images, a customer marketplace with search and filter, a shopping cart, checkout with payment method selection, order tracking, and a full admin panel. I'll walk through each of these in detail."

---

## Slide 9 — Customer Journey
**"How a customer uses SaveBites"**

*What to say:*  
"A customer visits the website, registers with their name and email, and immediately starts browsing available offers. They can search for specific food — say, 'burger' — or filter by category, like Pizza or Desserts. When they find something they like, they click View Details, choose a quantity, and add it to their cart. At checkout, they select payment method and place the order. They receive a pickup code and collect their food from the restaurant."

---

## Slide 10 — Restaurant Journey
**"How a restaurant uses SaveBites"**

*What to say:*  
"A restaurant owner registers and waits for admin approval. This is an important step — we don't allow just anyone to list food on the platform. After approval, they log in to their restaurant portal, see their statistics on the dashboard, and go to Add New Offer. They fill in the food name, category, original price, discounted price, quantity, and expiry time — and optionally upload a photo. That's it. The offer goes live immediately."

---

## Slide 11 — Admin Responsibilities
**"Ensuring platform quality"**

*What to say:*  
"The admin is the gatekeeper of the platform. They see every new restaurant registration and decide whether to approve or reject it. This prevents fake restaurants or misuse. The admin can also view all food listings, all orders, all customers, and generate reports. They cannot place orders or list food themselves — their role is purely oversight."

---

## Slide 12 — System Workflow Diagram
**"End-to-end flow"**

*What to say:*  
"This diagram shows the complete system flow. It starts with restaurant registration, goes through admin approval, then offer creation, customer browsing, cart, checkout, order creation, and finally restaurant order management. Every arrow here represents a real action that's implemented and working in the system."

---

## Slide 13 — System Architecture
**"Three-tier architecture"**

*What to say:*  
"SaveBites uses a classic three-tier web architecture. The presentation layer is what the user sees — HTML, CSS, and JavaScript rendered by PHP. The application layer is PHP handling all the business logic: validating input, managing sessions, talking to the database. The data layer is MySQL, storing everything — users, restaurants, offers, orders. The three layers are separated so changes to the UI don't break the database, and vice versa."

---

## Slide 14 — Technology Stack
**"The tools we used"**

*What to say:*  
"Our stack is PHP for the backend, MySQL for the database, HTML/CSS/JavaScript for the frontend, all running on XAMPP locally. We used Three.js for the 3D cinematic intro animation. No frameworks — this is pure PHP and vanilla JavaScript, which means we understand and control every line of code."

*If asked why no framework:*  
"We deliberately chose not to use Laravel or Symfony because we wanted to understand the fundamentals — session management, PDO, authentication logic — from scratch. For a university project, that's the right decision."

---

## Slide 15 — Database Overview
**"8 tables, clearly related"**

*What to say:*  
"Our database has 8 tables: users stores all accounts, restaurants stores restaurant profiles, food_items stores offers, orders and order_items store purchases, payments stores payment records, reviews stores customer feedback (the table exists; the UI is planned for future work), and paymob_webhook_log stores Paymob callback logs."

---

## Slide 16 — ERD Diagram
**"How the tables connect"**

*What to say:*  
"The key relationships are: one user can have one restaurant (one-to-one). One restaurant can have many food items (one-to-many). One user can place many orders. Each order belongs to one restaurant. Each order can have many order items, and each order item points to a food item. This relational structure ensures data consistency — you cannot place an order for a restaurant that doesn't exist."

---

## Slide 17 — Database Relationships Detail
**"Foreign keys and constraints"**

*What to say:*  
"Foreign keys enforce these relationships at the database level. For example, `food_items.restaurant_id` is a foreign key that references `restaurants.restaurant_id`. This means MySQL will reject any attempt to insert a food item with a restaurant ID that doesn't exist in the restaurants table. This protects data integrity even if our PHP code has a bug."

---

## Slide 18 — Authentication and Authorization
**"How we keep the system secure"**

*What to say:*  
"Authentication means verifying who you are. We use bcrypt password hashing — passwords are never stored in plain text. When you log in, PHP compares your input to the stored hash. Authorization means checking what you're allowed to do. We check roles on every single page request — not just at login. If an admin revokes a restaurant's approval, that restaurant loses access on their very next click."

---

## Slide 19 — Food Offers Management
**"How restaurants publish surplus food"**

*What to say:*  
"The offer creation form is fully validated on the server. The discounted price must be strictly lower than the original price — this is enforced in the `savebitesValidateOfferInput()` function. The expiry time must be in the future, compared against MySQL's current time. Images are validated by MIME type, not just file extension, and stored with random filenames to prevent path attacks."

---

## Slide 20 — Shopping Cart and Checkout
**"The core customer transaction"**

*What to say:*  
"The cart is session-based — it lives in the user's PHP session, not in the database. The cart is sanitised every time it's accessed: invalid items are removed, and the quantity can never exceed 50 different items. At checkout, every item is re-validated against live stock. Then we use a database transaction with FOR UPDATE row locks to prevent two customers from buying the last item at the same time."

*If asked about the one-restaurant-per-order rule:*  
"Each restaurant manages its own orders independently. If a customer buys from two restaurants, the system creates two separate orders in the same database transaction — one per restaurant. This keeps order management simple and unambiguous for each restaurant."

---

## Slide 21 — Payment Methods
**"Cash on Pickup and Online Payment"**

*What to say:*  
"We support two payment methods. Cash on Pickup is fully working — the customer pays in cash when they collect their food. Online Payment is integrated with Paymob, Egypt's leading payment gateway. The backend code is complete: it authenticates with Paymob, registers the order, generates a payment key, and redirects the customer. The callback handler verifies the HMAC signature. What's missing is the live API credentials. We were not able to complete a live Paymob transaction during this development phase, but the architecture is correct and ready."

*If asked about being honest about this limitation:*  
"Yes, we are being completely transparent. The UI is there. The code is there. But we cannot claim it works end-to-end without a live test. We think honesty about limitations is more professional than claiming something works when we can't prove it."

---

## Slide 22 — Admin Restaurant Approval
**"Quality control for the platform"**

*What to say:*  
"When a restaurant registers, their account starts with `approval_status = 'pending'`. They cannot log in or access the restaurant portal. The admin reviews the registration in the admin panel and clicks Approve or Reject. If rejected, the admin can enter a reason. After approval, `approval_status` becomes 'approved', and the restaurant can log in. We also check this status on every request — not just at login — so the admin can revoke access at any time."

---

## Slide 23 — Security Implementation
**"Seven layers of protection"**

*What to say:*  
"Security was a core concern throughout development, not an afterthought. We implemented: bcrypt password hashing, PDO prepared statements against SQL injection, CSRF tokens on every form, session regeneration on login to prevent session fixation, role and restaurant-status verification on every request, MIME-type file upload validation, image URL scheme validation to block JavaScript injection, and HMAC verification for Paymob callbacks."

---

## Slide 24 — Testing Strategy
**"How we verified the system"**

*What to say:*  
"We wrote unit tests for every critical business logic function. These tests run from the command line without a database — they use test doubles. We also defined integration and system test cases in `MANUAL_TEST_CASES.md`. The unit tests give us confidence that the core logic is correct. The integration tests would verify the full end-to-end flow but require a running XAMPP system."

---

## Slide 25 — Testing Results
**"22 of 22 unit tests pass"**

*What to say:*  
"Our 22 unit tests cover authentication CSRF, cart session sanitisation, cart CSRF, food offer CSRF, food categories, offer input validation, and image URL handling. All 22 pass. The integration tests — which test the actual website with the real database — have been defined but not yet executed on a live XAMPP instance. We document their status as Not Run, not as Pass."

---

## Slide 26 — Known Limitations
**"What we did not finish"**

*What to say:*  
"We want to be upfront about what is not complete. Online payment requires Paymob credentials to test live. Customer reviews exist in the database but have no UI. There are no email notifications. No password reset feature. Cash payment status is never automatically confirmed as paid. These are real gaps that we know about and have documented."

---

## Slide 27 — Screenshots / Demo
**"The system in action"**

*What to say:*  
"Here you can see the actual SaveBites interface. This is the customer offers page showing the category filter with circular icons — Meals, Sandwiches, Burgers, Bakery and so on. This is the restaurant dashboard. This is the admin approval panel. And this is the checkout page with the two payment cards."

*Note: Actual screenshots should be taken from the running XAMPP instance before the presentation.*

---

## Slide 28 — Future Improvements
**"What comes next"**

*What to say:*  
"The most important next step is completing the Paymob live integration — the code is ready, it just needs credentials. After that: email notifications so customers and restaurants know what's happening; customer reviews so the platform has social proof; a password reset feature; and eventually a mobile app for a better customer experience."

---

## Slide 29 — Conclusion
**"What we built and why it matters"**

*What to say:*  
"SaveBites is a fully functional, three-role web application that addresses a real problem. The core features are working: registration, login, restaurant approval, offer creation, browsing, cart, checkout, and order management. The system is secure. The business logic is tested. The database design is clean. We learned a great deal about full-stack web development, database transactions, security, and the payment gateway ecosystem. We believe SaveBites is a solid foundation for a real product."

---

## Slide 30 — Thank You / Q&A
**"Questions welcome"**

*What to say:*  
"Thank you for your time. I'm happy to answer any questions about the system. If you'd like to see any specific page or feature in action, I can demonstrate it live."

---

## Common Professor Questions — Quick Answers

**"Why PHP and not Node.js or Python?"**  
"PHP is tightly integrated with XAMPP, requires no build tools, and is well-suited for server-rendered web applications. It was the most practical choice for a local university project where the whole team needs to be able to run and modify the code without complex setup."

**"Did you use an MVC framework?"**  
"No. We deliberately chose not to use Laravel because we wanted to understand the fundamentals from scratch — sessions, PDO, file uploads, authentication. The code has a similar separation of concerns to MVC: config/ files act as the service layer, PHP pages handle both controller and view logic, and MySQL is the model."

**"Your online payment doesn't work — how is this a complete project?"**  
"The UI is complete, the backend integration code is complete, the callback handler with HMAC verification is complete. What is missing is live Paymob credentials. This is an external dependency — it requires a business registration and financial verification with Paymob. We documented this honestly. Many production systems have features that are code-complete but require external configuration to activate."

**"What would you do differently?"**  
"We would start with a simple test Paymob account earlier in the development cycle so we could test the payment flow. We would also implement email notifications from the start, since they are expected in any real food ordering platform."
