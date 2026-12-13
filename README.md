# 🍽️ SaveBites – Surplus Food Marketplace

**A Web-Based Food Rescue Platform**

SaveBites is a web application that connects restaurants with customers through discounted surplus-food offers. It helps reduce food waste by giving restaurants a way to sell unsold food at lower prices while allowing customers to enjoy affordable meals.

Instead of throwing away good food at the end of the day, restaurants can publish available offers on SaveBites, and customers can browse, order, and collect their food directly from the restaurant.

---

## 📌 Table of Contents

1. [Project Overview](#-project-overview)
2. [The Problem](#-the-problem)
3. [Our Solution](#-our-solution)
4. [Project Objectives](#-project-objectives)
5. [Main Features](#-main-features)
6. [User Roles](#-user-roles)
7. [How SaveBites Works](#-how-savebites-works)
8. [Technology Stack](#-technology-stack)
9. [Database Design](#-database-design)
10. [Security](#-security)
11. [Project Structure](#-project-structure)
12. [Installation and Setup](#-installation-and-setup)
13. [Testing](#-testing)
14. [Current Limitations](#-current-limitations)
15. [Documentation](#-documentation)
16. [Future Improvements](#-future-improvements)
17. [Team Members](#-team-members)

---

## 🌍 Project Overview

Food waste is a major problem for restaurants and communities. Many restaurants prepare more food than they sell, especially near closing time.

SaveBites provides a digital marketplace where restaurants can publish their remaining food at discounted prices and customers can discover these offers.

The platform includes three main user roles:

- **Customers:** Browse offers, manage their carts, and place pickup orders.
- **Restaurants:** Publish food offers and manage incoming orders.
- **Administrators:** Review restaurant applications and manage the platform.

SaveBites is developed as a local web application using PHP and MySQL/MariaDB.

## ❗ The Problem

SaveBites focuses on three main problems:

- **Food Waste:** Good-quality food may be thrown away simply because it was not sold.
- **Restaurant Losses:** Restaurants lose part of the money spent on ingredients and preparation.
- **Food Affordability:** Customers may want affordable meals but have difficulty finding discounted food nearby.

## 💡 Our Solution

SaveBites connects restaurants and customers through one platform.

Restaurants publish surplus-food offers with discounted prices, quantities, and expiry information. Customers browse available offers, select the food they want, place orders, and collect them from the restaurant.

This creates benefits for both sides:

- Restaurants recover part of the value of unsold food.
- Customers get access to discounted meals.
- Less usable food goes to waste.

## 🎯 Project Objectives

- Reduce avoidable food waste.
- Help restaurants sell surplus food instead of discarding it.
- Provide customers with affordable food options.
- Create an easy-to-use online food marketplace.
- Manage restaurant registration through administrator approval.
- Organize food offers, shopping carts, and pickup orders.
- Provide a structured system with different user roles.

## ✨ Main Features

### 1. Account Management
- Customer and restaurant registration.
- Secure login and logout.
- Role-based access.
- Separate interfaces for each user type.

### 2. Restaurant Approval
- New restaurant registrations start with a pending status.
- Administrators can approve or reject applications.
- Only approved restaurants can access restaurant management features.

### 3. Food Offer Management
- Restaurants can publish surplus-food offers.
- Add food names, descriptions, categories, prices, quantities, expiry information, and images.
- Edit and manage existing offers.
- Remove offers when necessary.

### 4. Food Marketplace
- Browse available food offers.
- Search for food or restaurants.
- Filter offers by category.
- View food details and discounted prices.

### 5. Shopping Cart
- Add food items to the cart.
- Increase or decrease quantities.
- Remove items.
- Validate availability before checkout.

**Important business rule:** Each order belongs to one restaurant. Items from different restaurants must be placed in separate orders.

### 6. Checkout and Orders
- Review selected items before checkout.
- Place pickup orders.
- Track order information.
- Allow restaurants to manage incoming orders and update their status.

### 7. Payment
- Cash on Pickup is the verified checkout flow.
- An online payment option using Paymob is included, but it requires configuration and further testing before it can be considered operational.

### 8. Admin Management
- View platform information.
- Review restaurant applications.
- Approve or reject restaurants.
- Manage customers, offers, and orders.
- Access administrative reports.

---

## 👥 User Roles

| User Role | Main Responsibilities |
|---|---|
| Guest | View public pages and register or log in. |
| Customer | Browse offers, manage cart, place orders, and view order history. |
| Restaurant | Manage food offers, view incoming orders, and update order status. |
| Admin | Manage the platform and approve or reject restaurant applications. |

## 🔄 How SaveBites Works

The main system workflow is:

1. A restaurant owner creates an account.
2. The administrator reviews the restaurant application.
3. Once approved, the restaurant can access its management area.
4. The restaurant publishes available surplus-food offers.
5. Customers browse and select food offers.
6. Customers add their selections to the cart.
7. Customers complete checkout using Cash on Pickup.
8. The restaurant receives the order and prepares it.
9. The customer collects the order from the restaurant.
10. The restaurant updates the order status.

---

## 🛠️ Technology Stack

| Technology | Usage |
|---|---|
| HTML5 | Page structure and content |
| CSS3 | Styling, layouts, and responsive design |
| JavaScript | Interactive elements and client-side behavior |
| PHP | Backend logic, authentication, validation, and application workflows |
| MySQL / MariaDB | Database management |
| Apache | Local web server |
| XAMPP | Local development environment |
| phpMyAdmin | Database administration |

### Application Architecture

SaveBites follows a three-layer web application structure:

- **Presentation Layer:** HTML, CSS, and JavaScript.
- **Application Layer:** PHP handles business logic and application requests.
- **Data Layer:** MySQL/MariaDB stores application data.

---

## 🗄️ Database Design

The application uses a relational database named `savebites_db`.

The main database tables include:

| Table | Purpose |
|---|---|
| `users` | Stores user accounts and roles. |
| `restaurants` | Stores restaurant information and approval status. |
| `food_items` | Stores food offers published by restaurants. |
| `orders` | Stores customer orders and order information. |
| `order_items` | Stores the food items and quantities within each order. |
| `payments` | Stores payment-related records. |
| `reviews` | Stores review-related information. |

### Main Database Relationships

- A user can have an associated restaurant profile.
- A restaurant can publish multiple food offers.
- A customer can place multiple orders.
- Each order belongs to one customer and one restaurant.
- An order can contain multiple order items.
- Each order item refers to a food item.

---

## 🔐 Security

Security is considered throughout the application.

Implemented security measures include:

- Password hashing using PHP `password_hash()`.
- Password verification using `password_verify()`.
- PDO prepared statements for database queries.
- Role-based access control.
- Session management and session ID regeneration.
- CSRF protection for sensitive POST requests.
- Server-side input validation.
- Food-image upload validation.

These measures help protect user accounts, application data, and important system operations.

---

## 📁 Project Structure

The main project folders are organized as follows:

```text
SaveBites/
│
├── config/
│   ├── database.php
│   ├── auth.php
│   ├── customer_cart.php
│   ├── food_offers.php
│   └── payment.php
│
├── public/
│   ├── index.php
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   │
│   ├── admin/
│   ├── customer/
│   ├── restaurant/
│   │
│   └── assets/
│       ├── css/
│       ├── js/
│       └── images/
│
├── tests/
│   ├── unit/
│   ├── integration/
│   ├── evidence/
│   ├── run_unit_tests.php
│   ├── MANUAL_TEST_CASES.md
│   └── README_TESTING.md
│
├── Diagrams/
│
├── Doc/
│
├── PAYMOB_INTEGRATION.md
│
└── README.md
```

*This is a simplified overview of the main folders, not the complete file listing.*

---

## 🚀 Installation and Setup

### Requirements

- Windows operating system.
- XAMPP.
- Apache.
- MySQL or MariaDB.
- PHP.
- Web browser.
- Git (optional).

### Step 1 – Clone the Repository

Open your terminal and run:

```bash
git clone https://github.com/jana-haitham/SaveBites.git
```

### Step 2 – Move the Project

Place the project inside the XAMPP `htdocs` directory:

```text
C:\xampp\htdocs\SaveBites
```

### Step 3 – Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### Step 4 – Configure the Database

1. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

2. Create a database named:

   `savebites_db`

3. Import the project's database schema and required data using your database backup or SQL setup file.

4. Check the database connection settings in:

   `config/database.php`

The default local configuration uses:

```php
$host = '127.0.0.1';
$dbname = 'savebites_db';
$username = 'root';
$password = '';
```

Change these values if your local MySQL configuration is different.

### Step 5 – Run SaveBites

Open your browser and visit:

```text
http://localhost/SaveBites/public/
```

The application should now open in your browser.

---

## 🧪 Testing

SaveBites includes automated unit tests and documented manual test cases.

### Unit Testing

Run the unit test suite from the project root:

```powershell
C:\xampp\php\php.exe tests\run_unit_tests.php
```

The supplied test evidence records:

- **22 tests passed**
- **0 tests failed**

These results cover the included unit-test suite. They do not mean that every browser workflow or external integration has been verified.

### Manual and Integration Testing

Manual test cases are documented in:

`tests/MANUAL_TEST_CASES.md`

Actual results should be recorded after running the tests in the local XAMPP environment.

Paymob online payment testing is excluded from the completed testing results.

---

## ⚠️ Current Limitations

- Online card payment through Paymob still requires valid configuration and further verification.
- The reviews table exists, but a complete customer-facing review interface is not included.
- The application is currently designed for local development using XAMPP.

---

## 📚 Documentation

The repository contains additional materials to help understand and present the project.

### Doc/
Contains:
- Technical Guide.
- Project Presentation.
- Documentation Package Guide.
- PowerPoint presentation.

### Diagrams/
Contains:
- Software Requirements Specification (SRS).
- Context Diagram.
- Data Flow Diagram.
- Use Case Diagram.
- Class Diagram.
- Sequence Diagram.
- Collaboration Diagram.

### tests/
Contains:
- Unit tests.
- Integration test materials.
- Manual test cases.
- Testing report and evidence.

---

## 🔮 Future Improvements

Possible future development includes:

- Completing and verifying Paymob online payments.
- Adding a complete customer review and rating interface.
- Expanding restaurant and customer notifications.
- Improving location-based restaurant discovery.
- Adding more reporting and analytics features.
- Deploying the application to a production server.

---

## 👩‍💻 Team Members

This project was developed by:

| Name | Role |
|---|---|
| Jana Haitham | Project Team Member |
| Loujaina Alber | Project Team Member |
| Dalia Mohamed | Project Team Member |

---

## 🌱 Our Mission

**Save food. Save money. Make a difference.**

SaveBites aims to turn surplus food into an opportunity by connecting restaurants with customers and making affordable food more accessible while reducing unnecessary food waste.

---

**Project:** SaveBites – Surplus Food Marketplace  
**Development Environment:** XAMPP  
**Backend:** PHP  
**Database:** MySQL / MariaDB  
**Repository:** [GitHub – SaveBites](https://github.com/jana-haitham/SaveBites)
