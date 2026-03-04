-- Timber & Plywood Business Management System
-- Demo Database Initialization Script
-- This script creates the necessary tables and populates them with sample data for demonstration purposes.

CREATE DATABASE IF NOT EXISTS `timber_db`;
USE `timber_db`;

-- Drop tables if they exist to start fresh
DROP TABLE IF EXISTS `activity_logs`, `password_resets`, `api_tokens`, `customer_notes`, `inventory_logs`, `invoice_items`, `invoices`, `order_images`, `order_items`, `orders`, `cart_items`, `product_images`, `products`, `customer_images`, `customers`, `users`, `categories`, `settings`;

-- users: Stores login information for staff and customers.
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL, -- Increased length for hashed passwords
  `phone` VARCHAR(20),
  `role` ENUM('Super Admin', 'Admin / Owner', 'Manager', 'Sales Person', 'Customer', 'Sub-user') NOT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `customer_id` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- customers: Stores details about business partners (dealers, retailers).
CREATE TABLE `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `legalName` VARCHAR(255),
  `gstin` VARCHAR(15) UNIQUE,
  `address` TEXT,
  `contactPerson` VARCHAR(100),
  `phone` VARCHAR(20),
  `email` VARCHAR(100),
  `type` ENUM('Dealer', 'Retailer') NOT NULL,
  `creditLimit` DECIMAL(12, 2) DEFAULT 0.00,
  `outstandingBalance` DECIMAL(12, 2) DEFAULT 0.00,
  `status` ENUM('Approved', 'Pending Approval') NOT NULL DEFAULT 'Pending Approval',
  `pricing_type` TINYINT NOT NULL DEFAULT 1,
  `sales_person_id` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`sales_person_id`) REFERENCES `users`(`id`)
);

-- categories: Stores product categories.
CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE
);

-- products: Stores product catalog information.
CREATE TABLE `products` (
  `id` VARCHAR(50) PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `category_id` INT,
  `stock` INT NOT NULL,
  `price` DECIMAL(10, 2) NOT NULL,
  `price_tier_1` DECIMAL(10, 2) NOT NULL,
  `price_tier_2` DECIMAL(10, 2) NOT NULL,
  `price_tier_3` DECIMAL(10, 2) NOT NULL,
  `price_tier_4` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
  `priceUnit` VARCHAR(20),
  `gstRate` INT,
  `reorderLevel` INT DEFAULT 10,
  `primary_image_path` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`)
);

-- product_images: Stores additional gallery images for products.
CREATE TABLE `product_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` VARCHAR(50) NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
);

-- orders: Stores customer orders.
CREATE TABLE `orders` (
  `id` VARCHAR(50) PRIMARY KEY,
  `customer_id` INT,
  `customerName` VARCHAR(255),
  `order_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `amount` DECIMAL(12, 2),
  `status` ENUM('Created', 'Approved', 'Invoiced', 'Dispatched', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Created',
  `paymentStatus` ENUM('Credit', 'Paid') NOT NULL DEFAULT 'Credit',
  `sales_person_id` INT,
  `salesPerson` VARCHAR(100),
  `pricing_type` TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`),
  FOREIGN KEY (`sales_person_id`) REFERENCES `users`(`id`)
);

-- order_items: Links products to orders.
CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` VARCHAR(50),
  `product_id` VARCHAR(50),
  `productName` VARCHAR(255),
  `quantity` INT,
  `unitPrice` DECIMAL(10, 2),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`),
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
);


-- order_images: Stores images uploaded for orders by admins/sales/customers.
CREATE TABLE `order_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` VARCHAR(50) NOT NULL,
  `uploaded_by` INT,
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
);

-- customer_images: Stores images uploaded by/for customers.
CREATE TABLE `customer_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT NOT NULL,
  `uploaded_by` INT,
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
);

-- cart_items: Stores mobile cart lines for customer users.
CREATE TABLE `cart_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `product_id` VARCHAR(50) NOT NULL,
  `quantity` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_user_product` (`user_id`, `product_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
);

-- invoices: Stores invoices generated from orders.
CREATE TABLE `invoices` (
  `id` VARCHAR(50) PRIMARY KEY,
  `order_id` VARCHAR(50),
  `customer_id` INT,
  `issue_date` DATE,
  `due_date` DATE,
  `sub_total` DECIMAL(12, 2),
  `cgst` DECIMAL(12, 2),
  `sgst` DECIMAL(12, 2),
  `grand_total` DECIMAL(12, 2),
  `status` ENUM('Paid', 'Due', 'Overdue') NOT NULL DEFAULT 'Due',
  `pricing_type` TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`)
);

-- invoice_items: Placeholder for future detailed invoice line items if they differ from order items.
CREATE TABLE `invoice_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` VARCHAR(50),
  `description` VARCHAR(255),
  `amount` DECIMAL(10, 2),
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`)
);

-- inventory_logs: Tracks manual stock adjustments.
CREATE TABLE `inventory_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` VARCHAR(50),
  `adjusted_by` INT,
  `change` INT,
  `new_stock` INT,
  `reason` VARCHAR(255),
  `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
  FOREIGN KEY (`adjusted_by`) REFERENCES `users`(`id`)
);

-- customer_notes: Stores notes about customers, for CRM purposes.
CREATE TABLE `customer_notes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_id` INT,
  `user_id` INT,
  `note` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
);

-- api_tokens: Stores API authentication tokens for mobile apps.
CREATE TABLE `api_tokens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `token` VARCHAR(255) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `expires_at` TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
);



-- password_resets: Stores one-time password reset tokens.
CREATE TABLE `password_resets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `token_hash` CHAR(64) NOT NULL UNIQUE,
  `expires_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- activity_logs: Tracks user actions within the system.
CREATE TABLE `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `action` VARCHAR(100),
  `description` TEXT,
  `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
);


-- settings: Stores company, integrations, and pricing label configuration.
CREATE TABLE `settings` (
  `id` INT PRIMARY KEY DEFAULT 1,
  `company_name` VARCHAR(255),
  `gstin` VARCHAR(20),
  `phone` VARCHAR(20),
  `address` TEXT,
  `logo_url` VARCHAR(255),
  `tally_ip` VARCHAR(50),
  `tally_port` VARCHAR(10),
  `tally_company` VARCHAR(255),
  `pricing_label_1` VARCHAR(50) NOT NULL DEFAULT 'Retail',
  `pricing_label_2` VARCHAR(50) NOT NULL DEFAULT 'Bulk',
  `pricing_label_3` VARCHAR(50) NOT NULL DEFAULT 'Wholesale',
  `pricing_label_4` VARCHAR(50) NOT NULL DEFAULT 'Distributor'
);

-- --- Insert Demo Data ---

-- Hashed password for 'password123' is '$2y$10$9G2p1H1gL6mJ5Z9eZ4X.L.jF3n8bN6P/a3yY0z8x7t.R4P0lO3wIe'

-- Create Settings
INSERT INTO `settings` (`id`, `company_name`, `gstin`, `phone`, `address`, `logo_url`, `tally_ip`, `tally_port`, `tally_company`, `pricing_label_1`, `pricing_label_2`, `pricing_label_3`, `pricing_label_4`) VALUES
(1, 'Timber Inc.', '29AAAAA0000A1Z5', '9988776655', '123 Industrial Area, Bangalore, 560001', '', '192.168.1.100', '9000', 'Natural Plylam (23-24)', 'Retail', 'Bulk', 'Wholesale', 'Distributor');

-- Create Users
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `status`) VALUES
(1, 'Admin User', 'admin@timberinc.com', '$2y$10$9G2p1H1gL6mJ5Z9eZ4X.L.jF3n8bN6P/a3yY0z8x7t.R4P0lO3wIe', '9876543210', 'Super Admin', 'Active'),
(2, 'Manager User', 'manager@timberinc.com', '$2y$10$9G2p1H1gL6mJ5Z9eZ4X.L.jF3n8bN6P/a3yY0z8x7t.R4P0lO3wIe', '9876543211', 'Manager', 'Active'),
(3, 'Sales Person User', 'sales@timberinc.com', '$2y$10$9G2p1H1gL6mJ5Z9eZ4X.L.jF3n8bN6P/a3yY0z8x7t.R4P0lO3wIe', '9876543212', 'Sales Person', 'Active');

-- Create Customers
INSERT INTO `customers` (`id`, `name`, `legalName`, `gstin`, `address`, `contactPerson`, `phone`, `email`, `type`, `creditLimit`, `outstandingBalance`, `status`, `pricing_type`, `sales_person_id`) VALUES
(1, 'BuildRight Constructions', 'BuildRight Constructions Pvt Ltd', '29AABCU9567M1Z5', '123 MG Road, Bangalore', 'Priya Singh', '9988776655', 'priya.s@buildright.com', 'Dealer', 500000.00, 125000.00, 'Approved', 1, 3),
(2, 'Elegant Interiors', 'Elegant Interiors LLP', '32BBBFG4589K1Z3', '456 Residency Road, Bangalore', 'Mike Ross', '9988776644', 'mike.r@elegant.com', 'Retailer', 100000.00, 0.00, 'Approved', 2, 3),
(3, 'New Age Developers', 'New Age Developers Inc', '27CCCHJ7894L1Z2', '789 Koramangala, Bangalore', 'Sarah Jenkins', '9988776633', 'sarah.j@newage.com', 'Dealer', 200000.00, 35000.00, 'Pending Approval', 3, 3);

-- Create Customer Users (for mobile app login)
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `role`, `status`, `customer_id`) VALUES
('Priya Singh (BuildRight)', 'priya.s@buildright.com', '$2y$10$9G2p1H1gL6mJ5Z9eZ4X.L.jF3n8bN6P/a3yY0z8x7t.R4P0lO3wIe', '9988776655', 'Customer', 'Active', 1),
('Mike Ross (Elegant)', 'mike.r@elegant.com', '$2y$10$9G2p1H1gL6mJ5Z9eZ4X.L.jF3n8bN6P/a3yY0z8x7t.R4P0lO3wIe', '9988776644', 'Customer', 'Active', 2);

-- Create Categories
INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Plywood'),
(2, 'Timber'),
(3, 'Veneer');

-- Create Products
INSERT INTO `products` (`id`, `name`, `category_id`, `stock`, `price`, `price_tier_1`, `price_tier_2`, `price_tier_3`, `price_tier_4`, `status`, `priceUnit`, `gstRate`, `reorderLevel`, `primary_image_path`) VALUES
('PLY-001', '18mm Gurjan Plywood (8x4)', 1, 150, 2200.00, 2200.00, 2150.00, 2100.00, 2050.00, 'Active', 'per piece', 18, 20, NULL),
('PLY-002', '12mm Commercial Plywood', 1, 8, 1400.00, 1400.00, 1375.00, 1350.00, 1325.00, 'Active', 'per piece', 18, 10, NULL),
('TIM-001', 'Teak Wood (CFT)', 2, 50, 4500.00, 4500.00, 4425.00, 4350.00, 4275.00, 'Active', 'per cft', 18, 5, NULL),
('VEN-001', 'Natural Oak Veneer', 3, 300, 80.00, 80.00, 78.00, 76.00, 74.00, 'Active', 'per sqft', 12, 50, NULL);

-- Create Orders
INSERT INTO `orders` (`id`, `customer_id`, `customerName`, `order_date`, `amount`, `status`, `paymentStatus`, `sales_person_id`, `salesPerson`, `pricing_type`) VALUES
('ORD-26001', 1, 'BuildRight Constructions', '2026-07-28 10:00:00', 55000.00, 'Completed', 'Paid', 3, 'Sales Person User', 1),
('ORD-26002', 2, 'Elegant Interiors', '2026-07-29 14:30:00', 16000.00, 'Dispatched', 'Credit', 3, 'Sales Person User', 2),
('ORD-26003', 1, 'BuildRight Constructions', '2026-08-01 11:00:00', 119000.00, 'Approved', 'Credit', 3, 'Sales Person User', 1),
('ORD-26004', 2, 'Elegant Interiors', '2026-08-02 09:15:00', 38000.00, 'Created', 'Credit', 3, 'Sales Person User', 2),
('ORD-26005', 1, 'BuildRight Constructions', '2026-05-15 10:00:00', 74500.00, 'Completed', 'Paid', 3, 'Sales Person User', 1),
('ORD-26006', 2, 'Elegant Interiors', '2026-06-20 14:30:00', 32000.00, 'Completed', 'Paid', 3, 'Sales Person User', 2);

-- Create Order Items
INSERT INTO `order_items` (`order_id`, `product_id`, `productName`, `quantity`, `unitPrice`) VALUES
('ORD-26001', 'PLY-001', '18mm Gurjan Plywood (8x4)', 25, 2200.00),
('ORD-26002', 'VEN-001', 'Natural Oak Veneer', 200, 80.00),
('ORD-26003', 'PLY-001', '18mm Gurjan Plywood (8x4)', 50, 2200.00),
('ORD-26003', 'TIM-001', 'Teak Wood (CFT)', 2, 4500.00),
('ORD-26004', 'PLY-002', '12mm Commercial Plywood', 20, 1400.00),
('ORD-26004', 'VEN-001', 'Natural Oak Veneer', 125, 80.00),
('ORD-26005', 'TIM-001', 'Teak Wood (CFT)', 15, 4500.00),
('ORD-26005', 'PLY-002', '12mm Commercial Plywood', 5, 1400.00),
('ORD-26006', 'VEN-001', 'Natural Oak Veneer', 400, 80.00);


-- Create Invoices
INSERT INTO `invoices` (`id`, `order_id`, `customer_id`, `issue_date`, `due_date`, `sub_total`, `cgst`, `sgst`, `grand_total`, `status`) VALUES
('INV-26001', 'ORD-26001', 1, '2026-07-28', '2026-08-12', 55000.00, 4950.00, 4950.00, 64900.00, 'Paid'),
('INV-26002', 'ORD-26002', 2, '2026-07-30', '2026-08-14', 16000.00, 1440.00, 1440.00, 18880.00, 'Due');

-- Create Inventory Logs
INSERT INTO `inventory_logs` (`product_id`, `adjusted_by`, `change`, `new_stock`, `reason`) VALUES
('PLY-002', 1, -2, 8, 'Stock correction after audit.');

-- Create Customer Notes
INSERT INTO `customer_notes` (`customer_id`, `user_id`, `note`) VALUES
(1, 3, 'Followed up on quote for new project. Seems positive.'),
(2, 3, 'Customer requested samples of new veneer stock.');

-- Create Activity Logs
INSERT INTO `activity_logs` (`user_id`, `action`, `description`) VALUES
(1, 'User Login', 'Admin User logged in from IP 127.0.0.1'),
(3, 'Order Creation', 'Sales Person User created order ORD-26004');
