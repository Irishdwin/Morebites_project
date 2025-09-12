-- MoreBites Database Schema Updates
-- Add missing tables and columns for complete system functionality

-- Add notifications table
CREATE TABLE IF NOT EXISTS notifications (
    NotificationID INT AUTO_INCREMENT PRIMARY KEY,
    UserID INT NOT NULL,
    UserType ENUM('customer', 'rider', 'admin') NOT NULL,
    Title VARCHAR(255) NOT NULL,
    Message TEXT NOT NULL,
    Type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    OrderID INT NULL,
    IsRead BOOLEAN DEFAULT FALSE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (UserID, UserType),
    INDEX idx_order (OrderID),
    INDEX idx_created (CreatedAt)
);

-- Add IsOnline column to rider table
ALTER TABLE rider ADD COLUMN IF NOT EXISTS IsOnline BOOLEAN DEFAULT FALSE;

-- Add DeliveryFee column to delivery table
ALTER TABLE delivery ADD COLUMN IF NOT EXISTS DeliveryFee DECIMAL(10,2) DEFAULT 0.00;

-- Add StartTime and EndTime columns to delivery table
ALTER TABLE delivery ADD COLUMN IF NOT EXISTS StartTime TIMESTAMP NULL;
ALTER TABLE delivery ADD COLUMN IF NOT EXISTS EndTime TIMESTAMP NULL;

-- Add Distance column to delivery table
ALTER TABLE delivery ADD COLUMN IF NOT EXISTS Distance DECIMAL(8,2) NULL;

-- Add PaymentReference column to payment table
ALTER TABLE payment ADD COLUMN IF NOT EXISTS PaymentReference VARCHAR(255) NULL;

-- Add PaymentDate column to payment table
ALTER TABLE payment ADD COLUMN IF NOT EXISTS PaymentDate TIMESTAMP NULL;

-- Add ChefName column to kitchen table
ALTER TABLE kitchen ADD COLUMN IF NOT EXISTS ChefName VARCHAR(100) NULL;

-- Add StartTime and EndTime columns to kitchen table
ALTER TABLE kitchen ADD COLUMN IF NOT EXISTS StartTime TIMESTAMP NULL;
ALTER TABLE kitchen ADD COLUMN IF NOT EXISTS EndTime TIMESTAMP NULL;

-- Add SpecialInstructions column to orders table
ALTER TABLE orders ADD COLUMN IF NOT EXISTS SpecialInstructions TEXT NULL;

-- Add ContactNumber column to orders table
ALTER TABLE orders ADD COLUMN IF NOT EXISTS ContactNumber VARCHAR(20) NULL;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_orders_date ON orders(OrderDate);
CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(StatusID);
CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders(CustomerID);
CREATE INDEX IF NOT EXISTS idx_delivery_rider ON delivery(RiderID);
CREATE INDEX IF NOT EXISTS idx_delivery_status ON delivery(StatusID);
CREATE INDEX IF NOT EXISTS idx_kitchen_status ON kitchen(StatusID);
CREATE INDEX IF NOT EXISTS idx_payment_order ON payment(OrderID);

-- Insert default delivery fees
UPDATE delivery SET DeliveryFee = 25.00 WHERE DeliveryFee IS NULL OR DeliveryFee = 0;

-- Insert sample notifications
INSERT INTO notifications (UserID, UserType, Title, Message, Type, OrderID) VALUES
(1, 'admin', 'New Order Received', 'Order #1001 has been placed and is waiting for processing', 'info', 1001),
(1, 'admin', 'Order Ready', 'Order #1001 is ready for delivery assignment', 'success', 1001),
(2, 'customer', 'Order Confirmed', 'Your order #1001 has been confirmed and is being prepared', 'success', 1001),
(2, 'customer', 'Order Out for Delivery', 'Your order #1001 is out for delivery', 'info', 1001),
(2, 'customer', 'Order Delivered', 'Your order #1001 has been delivered successfully', 'success', 1001);

-- Update existing orders with contact numbers if missing
UPDATE orders SET ContactNumber = '09123456789' WHERE ContactNumber IS NULL OR ContactNumber = '';

-- Update existing kitchen records with chef names
UPDATE kitchen SET ChefName = 'Chef Maria' WHERE ChefName IS NULL OR ChefName = '';

-- Update existing delivery records with start times
UPDATE delivery SET StartTime = NOW() WHERE StartTime IS NULL AND StatusID = 4;

-- Update existing payment records with payment dates
UPDATE payment SET PaymentDate = NOW() WHERE PaymentDate IS NULL AND PaymentStatus = 'Completed';
