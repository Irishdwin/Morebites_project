-- Create missing database tables for MoreBites system
-- Run this script to add the missing tables

-- Create delivery_assignments table
CREATE TABLE IF NOT EXISTS `delivery_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `OrderID` int(11) NOT NULL,
  `RiderID` int(11) NOT NULL,
  `AssignedTime` datetime NOT NULL,
  `CompletedTime` datetime DEFAULT NULL,
  `Status` enum('Assigned','Out for Delivery','Delivered') NOT NULL DEFAULT 'Assigned',
  `Notes` text DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_order_assignment` (`OrderID`),
  KEY `idx_rider_id` (`RiderID`),
  KEY `idx_status` (`Status`),
  KEY `idx_assigned_time` (`AssignedTime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create orderitems table (alias for orderproduct)
CREATE TABLE IF NOT EXISTS `orderitems` (
  `OrderItemID` int(11) NOT NULL AUTO_INCREMENT,
  `OrderID` int(11) NOT NULL,
  `ProductID` int(11) NOT NULL,
  `SizeID` int(11) DEFAULT NULL,
  `Quantity` int(11) NOT NULL DEFAULT 1,
  `Subtotal` decimal(10,2) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`OrderItemID`),
  KEY `idx_order_id` (`OrderID`),
  KEY `idx_product_id` (`ProductID`),
  KEY `idx_size_id` (`SizeID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create kitchen_preparation table for tracking kitchen prep
CREATE TABLE IF NOT EXISTS `kitchen_preparation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `OrderID` int(11) NOT NULL,
  `StartTime` datetime NOT NULL,
  `EndTime` datetime DEFAULT NULL,
  `Status` enum('Preparing','Ready','Completed') NOT NULL DEFAULT 'Preparing',
  `ChefName` varchar(100) DEFAULT NULL,
  `Notes` text DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_order_prep` (`OrderID`),
  KEY `idx_status` (`Status`),
  KEY `idx_start_time` (`StartTime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert sample data into orderitems from existing orderproduct data
INSERT IGNORE INTO `orderitems` (`OrderID`, `ProductID`, `SizeID`, `Quantity`, `Subtotal`)
SELECT 
    `OrderID`, 
    `ProductID`, 
    NULL as `SizeID`,  -- Set to NULL since orderproduct doesn't have SizeID
    `Quantity`, 
    `Subtotal`
FROM `orderproduct`;

-- Add some sample delivery assignments for testing
INSERT IGNORE INTO `delivery_assignments` (`OrderID`, `RiderID`, `AssignedTime`, `Status`)
SELECT 
    o.`OrderID`,
    1 as `RiderID`,  -- Assign to rider with UserID 1 (if exists)
    o.`OrderDate` as `AssignedTime`,
    'Assigned' as `Status`
FROM `orders` o
WHERE o.`StatusID` = 4  -- Only orders that are out for delivery
LIMIT 5;

-- Update orders table to ensure proper status values
UPDATE `orders` SET `StatusID` = 3 WHERE `StatusID` = 3;  -- Ready
UPDATE `orders` SET `StatusID` = 4 WHERE `StatusID` = 4;  -- Out for Delivery
UPDATE `orders` SET `StatusID` = 5 WHERE `StatusID` = 5;  -- Delivered

-- Add foreign key constraints (optional, for data integrity)
-- ALTER TABLE `delivery_assignments` 
-- ADD CONSTRAINT `fk_delivery_order` FOREIGN KEY (`OrderID`) REFERENCES `orders`(`OrderID`) ON DELETE CASCADE,
-- ADD CONSTRAINT `fk_delivery_rider` FOREIGN KEY (`RiderID`) REFERENCES `users`(`UserID`) ON DELETE CASCADE;

-- ALTER TABLE `orderitems` 
-- ADD CONSTRAINT `fk_orderitem_order` FOREIGN KEY (`OrderID`) REFERENCES `orders`(`OrderID`) ON DELETE CASCADE,
-- ADD CONSTRAINT `fk_orderitem_product` FOREIGN KEY (`ProductID`) REFERENCES `product`(`ProductID`) ON DELETE CASCADE;

-- ALTER TABLE `kitchen_preparation` 
-- ADD CONSTRAINT `fk_kitchen_order` FOREIGN KEY (`OrderID`) REFERENCES `orders`(`OrderID`) ON DELETE CASCADE;

-- Show the created tables
SHOW TABLES LIKE '%delivery%';
SHOW TABLES LIKE '%order%';
SHOW TABLES LIKE '%kitchen%';
