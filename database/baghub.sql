-- BagHub E-commerce Database Schema & Seed Data
-- Engine: MySQL 5.7+ / MariaDB 10.3+
-- Import this file via phpMyAdmin or: mysql -u root < database/baghub.sql

CREATE DATABASE IF NOT EXISTS `baghub`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `baghub`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `wishlist`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `admins`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- Separate admin accounts table
-- ---------------------------------------------------------------------------
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Customer accounts table
-- ---------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Bag categories
-- ---------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `image` VARCHAR(500) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Bag products
-- ---------------------------------------------------------------------------
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `stock` INT UNSIGNED NOT NULL DEFAULT 0,
  `image` VARCHAR(500) NOT NULL,
  `is_best_seller` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_products_slug` (`slug`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_best_seller` (`is_best_seller`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Customer wishlist
-- ---------------------------------------------------------------------------
CREATE TABLE `wishlist` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_wishlist_user_product` (`user_id`, `product_id`),
  KEY `idx_wishlist_product` (`product_id`),
  CONSTRAINT `fk_wishlist_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_wishlist_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Orders
-- ---------------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address` TEXT NOT NULL,
  `pincode` VARCHAR(10) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `delivery_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Order line items
-- ---------------------------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `product_image` VARCHAR(500) DEFAULT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================================================
-- Seed Data
-- ===========================================================================

-- Default Admin Account -> email: admin@baghub.in | password: Admin@123
INSERT INTO `admins` (`name`, `email`, `password_hash`) VALUES
('BagHub Admin', 'admin@baghub.in', '$2y$10$LPKNy5CnPpLILBbrF0LVt.8PeF./pgHDgTT0OmJH1.FOYlX45YJ3y');

-- Demo Customer Accounts -> password: Customer@123
INSERT INTO `users` (`name`, `email`, `password_hash`, `phone`) VALUES
('Aarav Sharma', 'aarav@example.com', '$2y$10$4uvVe.WuQw8JsTkx0BfF2uS5oe98bepLFMGHWcT0IhrIuxihchffW', '9876543210'),
('Priya Nair', 'priya@example.com', '$2y$10$4uvVe.WuQw8JsTkx0BfF2uS5oe98bepLFMGHWcT0IhrIuxihchffW', '9123456780');

-- 5 Required Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`) VALUES
(1, 'Backpacks', 'backpacks', 'Ergonomic daily, college, and commuter backpacks.', 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80'),
(2, 'Handbags', 'handbags', 'Refined leather totes, satchels, and everyday handbags.', 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?auto=format&fit=crop&w=900&q=80'),
(3, 'Laptop Bags', 'laptop-bags', 'Padded briefcases and messenger bags built for work.', 'https://images.pexels.com/photos/6804593/pexels-photo-6804593.jpeg?auto=compress&cs=tinysrgb&w=900'),
(4, 'Travel Bags', 'travel-bags', 'Spacious duffles and weekender bags ready for takeoff.', 'https://images.unsplash.com/photo-1565026057447-bc90a3dceb87?auto=format&fit=crop&w=900&q=80'),
(5, 'Wallets', 'wallets', 'Slim RFID-ready leather bifolds and cardholders.', 'https://images.pexels.com/photos/13115904/pexels-photo-13115904.jpeg?auto=compress&cs=tinysrgb&w=900');

-- 15 Seeded Products (3 per category, verified Unsplash & Pexels URLs)
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `description`, `price`, `discount_percent`, `stock`, `image`, `is_best_seller`) VALUES
-- Backpacks
(1, 1, 'Urban Slate Commuter Backpack', 'urban-slate-commuter-backpack', 'Water-resistant 24L commuter backpack crafted with padded 15.6-inch laptop sleeve, hidden anti-theft rear pocket, breathable mesh shoulder straps, and reinforced bottom panel for daily city travel.', 2499.00, 20.00, 25, 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80', 1),
(2, 1, 'Nomad Trail Canvas Rucksack', 'nomad-trail-canvas-rucksack', 'Rugged waxed-canvas rucksack inspired by classic mountaineering packs. Features quick-access side zip, twin bottle sleeves, and an internal organizer pouch for weekend getaways and campus life.', 3199.00, 15.00, 18, 'https://images.unsplash.com/photo-1523469202498-5aca1ea1184b?auto=format&fit=crop&w=900&q=80', 0),
(3, 1, 'Stealth Matte Daypack 20L', 'stealth-matte-daypack-20l', 'Minimalist matte-black everyday backpack with weatherproof zippers, luggage pass-through strap, and soft microfiber sunglasses pocket. Lightweight comfort from morning commute to gym.', 1999.00, 10.00, 32, 'https://images.unsplash.com/photo-1622560480605-d83c853bc5c3?auto=format&fit=crop&w=900&q=80', 1),

-- Handbags
(4, 2, 'Sienna Structured Leather Tote', 'sienna-structured-leather-tote', 'Timeless structured tote in supple pebble-grain faux leather. Spacious main compartment fits a 13-inch tablet, cosmetics pouch, and daily essentials with a magnetic snap and interior zip pocket.', 2899.00, 25.00, 14, 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?auto=format&fit=crop&w=900&q=80', 1),
(5, 2, 'Atelier Cognac Carryall Bag', 'atelier-cognac-carryall-bag', 'Elevated cognac handbag featuring brushed gold hardware, rolled top handles, and a detachable crossbody strap. Designed to transition effortlessly from desk hours to evening dinners.', 3699.00, 10.00, 10, 'https://images.unsplash.com/photo-1605733513597-a8f8341084e6?auto=format&fit=crop&w=900&q=80', 1),
(6, 2, 'Noir Luxe Textured Handbag', 'noir-luxe-textured-handbag', 'Statement crocodile-embossed handbag with crisp architectural lines, soft suede-lined interior, and protective metal base studs. Ideal for formal occasions and smart casual looks.', 4299.00, 30.00, 4, 'https://images.pexels.com/photos/9327164/pexels-photo-9327164.jpeg?auto=compress&cs=tinysrgb&w=900', 0),

-- Laptop Bags
(7, 3, 'Executive Oak Leather Briefcase', 'executive-oak-leather-briefcase', 'Boardroom-ready laptop briefcase crafted from rich oak-toned leather. Includes shock-absorbing 16-inch laptop compartment, document dividers, trolley sleeve, and padded shoulder strap.', 4599.00, 15.00, 12, 'https://images.pexels.com/photos/6804593/pexels-photo-6804593.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
(8, 3, 'Metro Slim Black Work Bag', 'metro-slim-black-work-bag', 'Sleek profile office bag built for modern professionals. Organizes chargers, notebooks, pens, and up to a 15-inch laptop with water-repellent coated exterior and matte alloy buckles.', 2799.00, 20.00, 22, 'https://images.pexels.com/photos/6707629/pexels-photo-6707629.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
(9, 3, 'Heritage Buckle Messenger Bag', 'heritage-buckle-messenger-bag', 'Classic brown leather messenger satchel with magnetic quick-release buckle straps, gusseted front pockets, and comfortable adjustable canvas-backed strap for daily studio or office runs.', 3499.00, 0.00, 9, 'https://images.pexels.com/photos/27867252/pexels-photo-27867252.jpeg?auto=compress&cs=tinysrgb&w=900', 1),

-- Travel Bags
(10, 4, 'Voyager Hard-Shell Cabin Bag', 'voyager-hard-shell-cabin-bag', 'Lightweight cabin-sized travel companion with spacious zippered divider, compression straps, smooth telescoping handle, and TSA-ready lock compatibility for stress-free flights.', 5499.00, 18.00, 8, 'https://images.unsplash.com/photo-1565026057447-bc90a3dceb87?auto=format&fit=crop&w=900&q=80', 1),
(11, 4, 'Weekender Artisan Travel Set', 'weekender-artisan-travel-set', 'Versatile full-capacity weekender bag crafted for 3–5 day road trips and overnight business stays. Wide zip opening makes packing effortless, with separate shoe compartment inside.', 4899.00, 12.00, 6, 'https://images.unsplash.com/photo-1473188588951-666fce8e7c68?auto=format&fit=crop&w=900&q=80', 0),
(12, 4, 'Explorer Carry-On Duffle 45L', 'explorer-carry-on-duffle-45l', 'Durable 45L travel duffle with reinforced grab handles, detachable padded strap, exterior boarding-pass sleeve, and scuff-resistant base built for airports, trains, and weekend escapes.', 3299.00, 25.00, 16, 'https://images.unsplash.com/photo-1547949003-9792a18a2601?auto=format&fit=crop&w=900&q=80', 0),

-- Wallets
(13, 5, 'Espresso Grain Bifold Wallet', 'espresso-grain-bifold-wallet', 'Hand-stitched espresso leather bifold wallet with 8 card slots, 2 full-length currency compartments, quick-access ID window, and built-in RFID blocking lining for everyday security.', 999.00, 15.00, 40, 'https://images.pexels.com/photos/13115904/pexels-photo-13115904.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
(14, 5, 'Obsidian Slim Leather Wallet', 'obsidian-slim-leather-wallet', 'Ultra-slim matte black leather bifold engineered to slip comfortably into front pockets without bulk. Features 6 precision-cut card slots and a crisp double-folded note sleeve.', 799.00, 0.00, 50, 'https://images.pexels.com/photos/7045582/pexels-photo-7045582.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
(15, 5, 'Artisan Cardholder & Wallet', 'artisan-cardholder-wallet', 'Vegetable-tanned leather wallet designed to develop a rich patina with daily use. Compact silhouette holds up to 10 cards and folded cash securely in minimalist style.', 1199.00, 20.00, 3, 'https://images.pexels.com/photos/11440781/pexels-photo-11440781.jpeg?auto=compress&cs=tinysrgb&w=900', 0);

-- Sample wishlist entries
INSERT INTO `wishlist` (`user_id`, `product_id`) VALUES
(1, 7),
(1, 10);

-- Sample past orders so Admin Dashboard & My Orders look populated immediately
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `customer_name`, `phone`, `address`, `pincode`, `subtotal`, `delivery_fee`, `total`, `status`, `created_at`) VALUES
(1, 'BH-20261215-1001', 1, 'Aarav Sharma', '9876543210', '42 Indiranagar 100 Feet Road, Near Metro Station, Bengaluru', '560038', 2848.35, 0.00, 2848.35, 'Delivered', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 'BH-20261218-1002', 2, 'Priya Nair', '9123456780', '18 Marine Drive, Flat 4B, Ernakulam, Kochi', '682031', 2174.25, 0.00, 2174.25, 'Shipped', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `product_image`, `unit_price`, `quantity`, `line_total`) VALUES
(1, 1, 'Urban Slate Commuter Backpack', 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80', 1999.20, 1, 1999.20),
(1, 13, 'Espresso Grain Bifold Wallet', 'https://images.pexels.com/photos/13115904/pexels-photo-13115904.jpeg?auto=compress&cs=tinysrgb&w=900', 849.15, 1, 849.15),
(2, 4, 'Sienna Structured Leather Tote', 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?auto=format&fit=crop&w=900&q=80', 2174.25, 1, 2174.25);
