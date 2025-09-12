-- Add status field to product table
ALTER TABLE `product` ADD COLUMN `Status` ENUM('Active', 'Discontinued', 'Out of Stock') DEFAULT 'Active' AFTER `Description`;

-- Update existing products to be Active
UPDATE `product` SET `Status` = 'Active' WHERE `Status` IS NULL;
