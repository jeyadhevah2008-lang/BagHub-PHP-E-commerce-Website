# BagHub — Online Bag E-commerce Website (PHP + MySQL)

**BagHub** is a full-stack online bag store built with **plain PHP**, **MySQL (PDO prepared statements)**, **Tailwind CSS (CDN)**, and the **Montserrat** font. It features a responsive customer storefront and a protected admin panel (`/admin`).

---

## Login Credentials

### Admin Panel (`/admin/login.php`)
- **Email:** `admin@baghub.in`
- **Password:** `Admin@123`

### Demo Customer Account (`/login.php`)
- **Email:** `aarav@example.com`
- **Password:** `Customer@123`

---

## Features

### Customer Website
- **Home (`index.php`):** Responsive navbar with BagHub logo, search bar, wishlist and cart icons with live counters; hero banner with **Shop Now** button; 5 category cards (**Backpacks, Handbags, Laptop Bags, Travel Bags, Wallets**); best sellers & new arrivals sections; promo banner; footer.
- **Shop (`shop.php`):** Loads all bags from MySQL with category filter pills & dropdown, min/max price range (₹), sorting (**Newest**, **Price: Low to High**, **Price: High to Low**), and search by name.
- **Product Details (`product.php`):** High-resolution bag image, category & best seller badges, price in ₹, strikethrough MRP & discount badge, full description, live stock status, quantity picker capped by stock, **Add to Cart** and **Add to Wishlist** buttons, plus related products.
- **Register & Login (`register.php`, `login.php`, `logout.php`):** Customer registration and login using `password_hash()` and `password_verify()` with session regeneration.
- **Cart (`cart.php`, `cart_action.php`):** Stored in the PHP session. Update quantities, remove items, clear cart, and view subtotal, savings, delivery fee (**FREE above ₹999**, otherwise ₹99), and grand total.
- **Wishlist (`wishlist.php`, `wishlist_action.php`):** Saved in MySQL for logged-in customers. Toggle hearts anywhere, remove items, or move items straight to the cart.
- **Checkout (`checkout.php`, `order_placed.php`):** Validated form for **name, phone (10 digits), address, and pincode (6 digits)**. Processes the order inside a PDO transaction (verifies stock with row locks, computes authoritative prices, decrements stock, clears cart) and renders the **Order Placed** confirmation page.
- **My Orders (`my_orders.php`):** Customers can review their past orders, items, shipping info, totals, and live order statuses (`Pending`, `Shipped`, `Delivered`, `Cancelled`).

### Admin Panel (`/admin`)
- **Protected Separate Admin Auth (`admin/login.php`, `admin/logout.php`):** Separate `admins` table and isolated session keys; every admin page is guarded with `require_admin()`.
- **Dashboard (`admin/index.php`):** KPI cards for **Total Sales (₹)**, **Total Orders**, **Total Products**, and **Total Customers**, plus recent orders and low stock alerts.
- **Products (`admin/products.php`, `admin/product_form.php`, `admin/product_delete.php`):** Add, edit, and delete bags with **image upload** (JPG/PNG/WebP up to 5 MB, MIME-validated, stored safely in `uploads/products/`) or Unsplash/Pexels image URL, price, discount, stock, category, and best seller toggle.
- **Categories (`admin/categories.php`):** Add, edit, and delete categories (prevents deleting categories that still contain products).
- **Orders (`admin/orders.php`, `admin/order_view.php`):** Filter orders by status, inspect full order details and line items, and update statuses (`Pending`, `Shipped`, `Delivered`, `Cancelled`).
- **Customers (`admin/customers.php`):** List all registered customers with phone, join date, order count, and total spent in ₹.

---

## Tech Stack & Security
- **Backend:** Plain PHP 8.0+ (no frameworks)
- **Database:** MySQL 5.7+ / MariaDB 10.3+ via **PDO**
- **Prepared Statements:** Used for every single database query (`ATTR_EMULATE_PREPARES => false`)
- **Security:** `password_hash()` / `password_verify()`, CSRF tokens on all POST forms, output escaping via `htmlspecialchars()`, hardened sessions (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id`), strict image MIME/size validation, and `.htaccess` script blocking inside `uploads/`
- **Frontend:** Tailwind CSS (CDN) + Google Font **Montserrat** only, fully responsive, bag photography sourced from Unsplash and Pexels

---

## Setup Instructions

### 1. Import the Database
1. Start **MySQL** (e.g., via XAMPP Control Panel).
2. Import [`database/baghub.sql`](database/baghub.sql) using either:
   - **phpMyAdmin:** Open `http://localhost/phpmyadmin` → **Import** → choose `database/baghub.sql` → **Go**
   - **CLI:**
     ```bash
     mysql -u root < database/baghub.sql
     ```
   This creates the `baghub` database with all tables, 5 categories, 15 seeded bags, admin account, 2 demo customers, and 2 sample orders.

### 2. Database Configuration (Optional)
By default, [`config/db.php`](config/db.php) connects to:
- Host: `127.0.0.1`
- Port: `3306`
- Database: `baghub`
- User: `root`
- Password: `""` (empty — XAMPP default)

You can override these via environment variables (`BAGHUB_DB_HOST`, `BAGHUB_DB_PORT`, `BAGHUB_DB_NAME`, `BAGHUB_DB_USER`, `BAGHUB_DB_PASS`) or edit `config/db.php`.

### 3. Run Locally
**Option A — Quick Launcher (`npm run dev`):**
A zero-dependency launcher ([`package.json`](package.json) + [`dev.js`](dev.js)) is included purely for convenience — it starts XAMPP MySQL (if not already running) and launches PHP's built-in server:
```bash
npm run dev
```

**Option B — PHP Built-in Server directly:**
```bash
php -S localhost:8000
```
Then open:
- Customer Store: `http://localhost:8000/`
- Admin Panel: `http://localhost:8000/admin/login.php`

**Option C — XAMPP Apache (`htdocs`):**
Copy this folder into `C:\xampp\htdocs\baghub`, start **Apache** and **MySQL** in XAMPP, and open:
- Customer Store: `http://localhost/baghub/`
- Admin Panel: `http://localhost/baghub/admin/login.php`

---

## Folder Structure
```text
├── admin/                  # Protected admin panel
│   ├── includes/           # Admin header (sidebar/topbar) & footer
│   ├── categories.php      # Category CRUD
│   ├── customers.php       # Registered customers list
│   ├── index.php           # Admin dashboard
│   ├── login.php           # Admin login
│   ├── logout.php          # Admin logout
│   ├── order_view.php      # Single order items & status update
│   ├── orders.php          # Orders list & status filter
│   ├── product_delete.php  # Delete product endpoint
│   ├── product_form.php    # Add / edit product with image upload
│   └── products.php        # Products catalog table
├── config/
│   ├── config.php          # Constants, dynamic BASE_URL, session setup
│   └── db.php              # Shared PDO connection
├── database/
│   └── baghub.sql          # Full MySQL schema + seed data
├── includes/
│   ├── footer.php          # Customer footer
│   ├── header.php          # Customer navbar & flash alerts
│   ├── helpers.php         # Auth, CSRF, INR formatting, cart, upload helpers
│   └── product_card.php    # Reusable product card component
├── uploads/
│   ├── .htaccess           # Disables script execution
│   └── products/           # Uploaded product images
├── cart.php                # Session shopping cart
├── cart_action.php         # Cart add/update/remove/clear handler
├── checkout.php            # Validated checkout + PDO transaction
├── index.php               # Home storefront
├── login.php               # Customer login
├── logout.php              # Customer logout
├── my_orders.php           # Customer order history
├── order_placed.php        # Order confirmation page
├── product.php             # Product detail page
├── register.php            # Customer registration
├── shop.php                # Filterable, sortable, searchable shop
├── wishlist.php            # DB-backed customer wishlist
├── wishlist_action.php     # Wishlist toggle/remove/move-to-cart handler
└── README.md
```
