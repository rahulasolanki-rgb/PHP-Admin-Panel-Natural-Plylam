-- Timber & Plywood Management System - Database Initialization (Demo Data)
-- This script creates the required schema and seeds it with initial sample data.
-- To run: mysql -u <user> -p <database_name> < init-demo.sql

-- Drop tables in reverse order of dependency to avoid foreign key constraints
DROP TABLE IF EXISTS `api_tokens`;
DROP TABLE IF EXISTS `tally_sync_logs`;
DROP TABLE IF EXISTS `tally_config`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `inventory_logs`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `product_variants`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `customer_notes`;
DROP TABLE IF EXISTS `sub_users`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `customers`;


-- Create `customers` table first as it's a dependency for `users` and `orders`
CREATE TABLE `customers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `gstin` varchar(15) DEFAULT NULL,
  `legalName` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `status` varchar(50) NOT NULL,
  `type` enum('Dealer','Retailer') DEFAULT 'Dealer',
  `region` enum('North','South','Central','West') DEFAULT 'South',
  `creditLimit` decimal(10,2) DEFAULT '0.00',
  `outstandingBalance` decimal(10,2) DEFAULT '0.00',
  `lastOrderDate` date DEFAULT NULL,
  `contactPerson` varchar(255) DEFAULT NULL,
  `sales_person_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Create `users` table
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  `customer_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Now we can add the foreign key constraint to `customers`
ALTER TABLE `customers` ADD CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`sales_person_id`) REFERENCES `users` (`id`);

-- Create `products` table
CREATE TABLE `products` (
  `id` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` enum('Plywood','Timber','Veneer') NOT NULL,
  `stock` int NOT NULL DEFAULT '0',
  `price` decimal(10,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  `priceUnit` enum('per piece','per sqft','per cft') NOT NULL DEFAULT 'per piece',
  `unitOfMeasure` enum('Pcs','Sheets','Cft') NOT NULL DEFAULT 'Sheets',
  `gstRate` int NOT NULL DEFAULT '18',
  `reorderLevel` int NOT NULL DEFAULT '10',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Create `orders` table
CREATE TABLE `orders` (
  `id` varchar(50) NOT NULL,
  `customerName` varchar(255) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(50) NOT NULL,
  `paymentStatus` varchar(50) NOT NULL,
  `salesPerson` varchar(255) NOT NULL,
  `customer_id` int NOT NULL,
  `sales_person_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `sales_person_id` (`sales_person_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`sales_person_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Create `order_items` table
CREATE TABLE `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` varchar(50) NOT NULL,
  `product_id` varchar(50) NOT NULL,
  `productName` varchar(255) NOT NULL,
  `quantity` int NOT NULL,
  `unitPrice` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Create remaining tables
CREATE TABLE `activity_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `action` varchar(50) NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `customer_notes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `customer_id` int NOT NULL,
  `user_id` int NOT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `customer_notes_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `customer_notes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `inventory_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` varchar(50) NOT NULL,
  `adjusted_by` int NOT NULL,
  `change` int NOT NULL,
  `new_stock` int NOT NULL,
  `reason` varchar(255) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `adjusted_by` (`adjusted_by`),
  CONSTRAINT `inventory_logs_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `inventory_logs_ibfk_2` FOREIGN KEY (`adjusted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `invoices` (
  `id` varchar(50) NOT NULL,
  `order_id` varchar(50) NOT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `sub_total` decimal(10,2) NOT NULL,
  `cgst` decimal(10,2) NOT NULL,
  `sgst` decimal(10,2) NOT NULL,
  `grand_total` decimal(10,2) NOT NULL,
  `status` varchar(20) NOT NULL,
  `customer_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tally_config` (
  `id` int NOT NULL DEFAULT '1',
  `ip_address` varchar(100) DEFAULT NULL,
  `port` int DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `auto_sync_enabled` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tally_sync_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `type` varchar(20) NOT NULL,
  `description` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `api_tokens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `api_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;


-- --- SEED DATA ---
-- Insert Customers
INSERT INTO `customers` (`id`, `name`, `gstin`, `legalName`, `address`, `email`, `phone`, `status`, `type`, `region`, `creditLimit`, `outstandingBalance`, `lastOrderDate`, `contactPerson`)
VALUES
  (101, 'BuildRight Constructions', '29ABCDE1234F1Z5', 'BUILDRIGHT CONSTRUCTIONS PVT LTD', '123 MG Road, Bangalore', 'contact@buildright.com', '9876543210', 'Approved', 'Dealer', 'South', 250000.00, 85000.00, '2024-07-25', 'Priya Singh'),
  (102, 'Fine Woodworks', '27ZYXWV9876G2Z4', 'Fine Woodworks Ltd', '456 Industrial Area, Mumbai', 'info@finewoodworks.com', '8765432109', 'Approved', 'Retailer', 'West', 100000.00, 0.00, '2024-07-18', 'Sunil Mehta'),
  (103, 'Elegant Interiors', '36KLMNO5432H3Z1', 'Elegant Interiors LLC', '789 Commercial Street, Delhi', 'elegant@interiors.co', '7654321098', 'Pending Approval', 'Dealer', 'North', 0.00, 0.00, NULL, 'Deepa Sharma');

-- Insert Users
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `role`, `status`, `customer_id`)
VALUES
  (1, 'Admin User', 'admin@timberinc.com', '9876543210', 'password123', 'Super Admin', 'Active', NULL),
  (2, 'Sales Manager', 'manager@timberinc.com', '9876543211', 'password123', 'Manager', 'Active', NULL),
  (3, 'Ravi Kumar', 'ravi.k@timberinc.com', '9876543212', 'password123', 'Sales Person', 'Active', NULL),
  (4, 'Priya Singh (BuildRight)', 'priya.s@buildright.com', '9876543213', 'password123', 'Customer', 'Active', 101),
  (5, 'Anil Desai (BuildRight)', 'anil.d@buildright.com', '9876543214', 'password123', 'Sub-user', 'Active', 101);

-- Link sales person to customers
UPDATE `customers` SET `sales_person_id` = 3 WHERE `id` IN (101, 102);

-- Insert Products
INSERT INTO `products` (`id`, `name`, `category`, `stock`, `price`, `status`, `priceUnit`, `unitOfMeasure`, `gstRate`, `reorderLevel`)
VALUES
  ('PLY-001', '18mm Gurjan Plywood (8x4)', 'Plywood', 150, 2200.00, 'Active', 'per piece', 'Sheets', 18, 20),
  ('PLY-002', '12mm Commercial Plywood (8x4)', 'Plywood', 8, 1600.00, 'Active', 'per piece', 'Sheets', 18, 10),
  ('TIM-001', 'Teak Wood Plank (8ft)', 'Timber', 45, 3500.00, 'Active', 'per cft', 'Cft', 12, 15),
  ('VNR-001', 'Oak Wood Veneer Sheet', 'Veneer', 0, 800.00, 'Inactive', 'per sqft', 'Sheets', 5, 5);

-- Insert Orders
INSERT INTO `orders` (`id`, `customerName`, `order_date`, `amount`, `status`, `paymentStatus`, `salesPerson`, `customer_id`, `sales_person_id`)
VALUES
  ('ORD-24001', 'BuildRight Constructions', '2024-07-25 00:00:00', 85000.00, 'Dispatched', 'Credit', 'Ravi Kumar', 101, 3),
  ('ORD-24002', 'Fine Woodworks', '2024-07-18 00:00:00', 16000.00, 'Completed', 'Paid', 'Ravi Kumar', 102, 3),
  ('ORD-24003', 'BuildRight Constructions', '2024-08-01 00:00:00', 22000.00, 'Approved', 'Credit', 'Ravi Kumar', 101, 3),
  ('ORD-24004', 'Elegant Interiors', '2024-08-02 00:00:00', 16000.00, 'Created', 'Credit', 'Unassigned', 103, NULL);

-- Insert Order Items
INSERT INTO `order_items` (`order_id`, `product_id`, `productName`, `quantity`, `unitPrice`)
VALUES
  ('ORD-24001', 'PLY-001', '18mm Gurjan Plywood (8x4)', 25, 2200.00),
  ('ORD-24001', 'TIM-001', 'Teak Wood Plank (8ft)', 10, 3500.00),
  ('ORD-24002', 'PLY-002', '12mm Commercial Plywood (8x4)', 10, 1600.00),
  ('ORD-24003', 'PLY-001', '18mm Gurjan Plywood (8x4)', 10, 2200.00),
  ('ORD-24004', 'PLY-002', '12mm Commercial Plywood (8x4)', 10, 1600.00);

-- Insert Inventory Logs
INSERT INTO `inventory_logs` (`product_id`, `adjusted_by`, `change`, `new_stock`, `reason`, `timestamp`)
VALUES
  ('PLY-001', 1, 50, 150, 'New stock arrival', '2024-07-20 10:00:00');

-- Insert Activity Logs
INSERT INTO `activity_logs` (`user_id`, `action`, `description`, `timestamp`)
VALUES
  (1, 'LOGIN', 'Logged in successfully.', '2024-08-02 10:00:00'),
  (2, 'ORDER_APPROVED', 'Approved order ORD-24003.', '2024-08-02 09:30:00'),
  (3, 'ORDER_CREATED', 'Placed new order ORD-24003 for BuildRight Constructions.', '2024-08-01 14:12:00'),
  (1, 'USER_UPDATED', 'Updated role for Priya Singh to Customer.', '2024-08-01 11:00:00');

-- Insert Tally Sync Logs
INSERT INTO `tally_sync_logs` (`type`, `description`, `timestamp`)
VALUES
  ('Import', 'Manual sync triggered. Imported 15 Customers and 42 Products.', '2024-08-01 10:05:00'),
  ('Import', 'Daily auto-sync completed successfully.', '2024-07-31 02:00:00'),
  ('Export', 'Exported 5 invoices for Tally.', '2024-07-30 15:20:00'),
  ('Error', 'Failed to connect to Tally API. Please check credentials.', '2024-07-30 11:00:00');