-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 13, 2025 at 03:56 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `morebites_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `CategoryID` int(11) NOT NULL,
  `CategoryName` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`CategoryID`, `CategoryName`) VALUES
(1, 'Pizza'),
(2, 'Drinks'),
(3, 'Desserts');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `CustomerID` int(11) NOT NULL,
  `UserID` int(11) DEFAULT NULL,
  `FullName` varchar(100) NOT NULL,
  `Phone` varchar(20) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Address` varchar(255) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`CustomerID`, `UserID`, `FullName`, `Phone`, `Email`, `Address`, `CreatedAt`) VALUES
(23, NULL, 'irish', '09123496660', '', 'indahag', '2025-09-13 00:00:10'),
(35, 48, 'Irishdwin', '09231496666', 'irishdwin@morebites.com', 'COC', '2025-09-13 00:20:49'),
(36, NULL, 'wew', '09123311535', 'asdads@gmail.com', 'coc', '2025-09-13 00:25:28'),
(37, NULL, 'Test Customer', '', 'customer@morebites.com', 'COC', '2025-09-13 00:34:12'),
(41, 56, 'Customer Test', '09234966660', 'customer2@morebites.com', 'COC', '2025-09-13 00:48:43');

-- --------------------------------------------------------

--
-- Table structure for table `delivery`
--

CREATE TABLE `delivery` (
  `DeliveryID` int(11) NOT NULL,
  `OrderID` int(11) DEFAULT NULL,
  `RiderID` int(11) DEFAULT NULL,
  `StatusID` int(11) DEFAULT NULL,
  `Notes` text DEFAULT NULL,
  `DeliveryFee` decimal(10,2) DEFAULT 0.00,
  `StartTime` timestamp NULL DEFAULT NULL,
  `EndTime` timestamp NULL DEFAULT NULL,
  `Distance` decimal(8,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery`
--

INSERT INTO `delivery` (`DeliveryID`, `OrderID`, `RiderID`, `StatusID`, `Notes`, `DeliveryFee`, `StartTime`, `EndTime`, `Distance`) VALUES
(4, 8, NULL, 3, 'Order ready for delivery - ', 0.00, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `images`
--

CREATE TABLE `images` (
  `ImageID` int(11) NOT NULL,
  `ImageName` varchar(255) NOT NULL,
  `ImagePath` varchar(500) NOT NULL,
  `ImageType` varchar(50) NOT NULL,
  `ImageSize` int(11) NOT NULL,
  `UploadedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `ProductID` int(11) DEFAULT NULL,
  `IsPrimary` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `images`
--

INSERT INTO `images` (`ImageID`, `ImageName`, `ImagePath`, `ImageType`, `ImageSize`, `UploadedAt`, `ProductID`, `IsPrimary`) VALUES
(4, 'product_1757600655_68c2db8f12626.webp', 'images/products/product_1757600655_68c2db8f12626.webp', 'image/webp', 15210, '2025-09-11 14:24:15', 133, 1),
(5, 'product_1757601431_68c2de9751f1d.jpg', 'images/products/product_1757601431_68c2de9751f1d.jpg', 'image/jpeg', 12869, '2025-09-11 14:37:11', 134, 1),
(9, 'product_1757670787_68c3ed83023d1.jpg', 'images/products/product_1757670787_68c3ed83023d1.jpg', 'image/jpeg', 11143, '2025-09-12 09:53:07', 136, 1),
(10, 'product_1757671447_68c3f0178015e.jpg', 'images/products/product_1757671447_68c3f0178015e.jpg', 'image/jpeg', 8969, '2025-09-12 10:04:07', 137, 1);

-- --------------------------------------------------------

--
-- Table structure for table `kitchen`
--

CREATE TABLE `kitchen` (
  `KitchenID` int(11) NOT NULL,
  `OrderID` int(11) DEFAULT NULL,
  `ProductID` int(11) DEFAULT NULL,
  `StatusID` int(11) DEFAULT NULL,
  `ChefName` varchar(100) DEFAULT NULL,
  `StartTime` timestamp NULL DEFAULT NULL,
  `EndTime` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kitchen`
--

INSERT INTO `kitchen` (`KitchenID`, `OrderID`, `ProductID`, `StatusID`, `ChefName`, `StartTime`, `EndTime`) VALUES
(4, 8, NULL, 3, 'Chef Admin', NULL, NULL),
(5, 9, NULL, 1, 'Pending Assignment', NULL, NULL),
(6, 10, NULL, 1, 'Pending Assignment', NULL, NULL),
(7, 11, NULL, 1, 'Pending Assignment', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `NotificationID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `UserType` enum('customer','rider','admin') NOT NULL,
  `Title` varchar(255) NOT NULL,
  `Message` text NOT NULL,
  `Type` enum('info','success','warning','error') DEFAULT 'info',
  `OrderID` int(11) DEFAULT NULL,
  `IsRead` tinyint(1) DEFAULT 0,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`NotificationID`, `UserID`, `UserType`, `Title`, `Message`, `Type`, `OrderID`, `IsRead`, `CreatedAt`) VALUES
(1, 1, 'admin', 'New Order Received', 'Order #1001 has been placed and is waiting for processing', 'info', 1001, 0, '2025-09-06 08:51:07'),
(2, 1, 'admin', 'Order Ready', 'Order #1001 is ready for delivery assignment', 'success', 1001, 0, '2025-09-06 08:51:07'),
(3, 2, 'customer', 'Order Confirmed', 'Your order #1001 has been confirmed and is being prepared', 'success', 1001, 0, '2025-09-06 08:51:07'),
(4, 2, 'customer', 'Order Out for Delivery', 'Your order #1001 is out for delivery', 'info', 1001, 0, '2025-09-06 08:51:07'),
(5, 2, 'customer', 'Order Delivered', 'Your order #1001 has been delivered successfully', 'success', 1001, 0, '2025-09-06 08:51:07');

-- --------------------------------------------------------

--
-- Table structure for table `orderproduct`
--

CREATE TABLE `orderproduct` (
  `OrderProductID` int(11) NOT NULL,
  `ProductID` int(11) DEFAULT NULL,
  `OrderID` int(11) DEFAULT NULL,
  `Quantity` int(11) NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orderproduct`
--

INSERT INTO `orderproduct` (`OrderProductID`, `ProductID`, `OrderID`, `Quantity`, `Subtotal`) VALUES
(5, 137, 8, 1, 150.00),
(6, 137, 9, 1, 150.00),
(7, 134, 10, 1, 199.00),
(8, 136, 11, 1, 150.00);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `OrderID` int(11) NOT NULL,
  `OrderDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `TotalAmount` decimal(10,2) NOT NULL,
  `CustomerID` int(11) DEFAULT NULL,
  `StatusID` int(11) DEFAULT NULL,
  `RiderID` int(11) DEFAULT NULL,
  `SpecialInstructions` text DEFAULT NULL,
  `ContactNumber` varchar(20) DEFAULT NULL,
  `DeliveryAddress` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`OrderID`, `OrderDate`, `TotalAmount`, `CustomerID`, `StatusID`, `RiderID`, `SpecialInstructions`, `ContactNumber`, `DeliveryAddress`) VALUES
(8, '2025-09-13 00:00:10', 120.00, 23, 3, NULL, '', '09123496660', 'indahag'),
(9, '2025-09-13 00:25:28', 120.00, 36, 1, NULL, '', '09123311535', 'coc'),
(10, '2025-09-13 00:34:12', 199.00, 37, 1, NULL, '', '', 'COC'),
(11, '2025-09-13 00:35:02', 150.00, 35, 1, NULL, '', '09231496666', 'COC');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `PaymentID` int(11) NOT NULL,
  `OrderID` int(11) DEFAULT NULL,
  `Method` varchar(50) NOT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `PaymentDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `PaymentReference` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`PaymentID`, `OrderID`, `Method`, `Amount`, `PaymentDate`, `PaymentReference`) VALUES
(4, 8, 'cash', 120.00, '2025-09-13 00:00:10', NULL),
(5, 9, 'cash', 120.00, '2025-09-13 00:25:28', NULL),
(6, 10, 'cash', 199.00, '2025-09-13 00:34:12', NULL),
(7, 11, 'cash', 150.00, '2025-09-13 00:35:02', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `ProductID` int(11) NOT NULL,
  `ProductName` varchar(100) NOT NULL,
  `Price` decimal(10,2) NOT NULL,
  `SizeID` int(11) DEFAULT NULL,
  `Description` text DEFAULT NULL,
  `Status` enum('Active','Discontinued','Out of Stock') DEFAULT 'Active',
  `ImagePath` varchar(255) DEFAULT NULL,
  `CategoryID` int(11) DEFAULT NULL,
  `ImageID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`ProductID`, `ProductName`, `Price`, `SizeID`, `Description`, `Status`, `ImagePath`, `CategoryID`, `ImageID`) VALUES
(133, 'Coca Cola', 25.00, NULL, 'Refreshing cola drink', 'Active', NULL, 2, 4),
(134, 'Peperoni Pizza', 199.00, 1, 'A classic favorite topped with mozzarella cheese and spicy, savory pepperoni slices.', 'Active', NULL, 1, NULL),
(136, 'Pizza Overload', 150.00, 2, 'Yummy!', 'Active', NULL, 1, 9),
(137, 'Cheesy Pizza', 150.00, 2, 'Yummy!', 'Active', NULL, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rider`
--

CREATE TABLE `rider` (
  `RiderID` int(11) NOT NULL,
  `UserID` int(11) DEFAULT NULL,
  `ContactNumber` varchar(20) DEFAULT NULL,
  `IsOnline` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rider`
--

INSERT INTO `rider` (`RiderID`, `UserID`, `ContactNumber`, `IsOnline`) VALUES
(2, 15, '09987654321', 0);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `RoleID` int(11) NOT NULL,
  `RoleName` varchar(50) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`RoleID`, `RoleName`, `CreatedAt`) VALUES
(1, 'Admin', '2025-09-04 08:49:54'),
(2, 'Customer', '2025-09-04 08:49:54'),
(3, 'Rider', '2025-09-04 08:49:54');

-- --------------------------------------------------------

--
-- Table structure for table `sizes`
--

CREATE TABLE `sizes` (
  `SizeID` int(11) NOT NULL,
  `SizeName` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sizes`
--

INSERT INTO `sizes` (`SizeID`, `SizeName`) VALUES
(1, 'Small'),
(2, 'Medium'),
(3, 'Large'),
(4, 'Extra Large'),
(5, 'Regular');

-- --------------------------------------------------------

--
-- Table structure for table `status`
--

CREATE TABLE `status` (
  `StatusID` int(11) NOT NULL,
  `StatusName` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status`
--

INSERT INTO `status` (`StatusID`, `StatusName`) VALUES
(1, 'Pending'),
(2, 'Preparing'),
(3, 'Ready for Delivery'),
(4, 'Out for Delivery'),
(5, 'Delivered'),
(6, 'Cancelled'),
(7, 'Pending'),
(8, 'Preparing'),
(9, 'Ready for Delivery'),
(10, 'Out for Delivery'),
(11, 'Delivered');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `FullName` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `RoleID` int(11) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`UserID`, `FullName`, `Email`, `Password`, `RoleID`, `CreatedAt`) VALUES
(13, 'Admin User', 'admin@morebites.com', '$2y$10$6Om4qpV/h/5APjfHyJkZx.tWhjUabBJa2Oqmsk7ytztvQ2rfRxclC', 1, '2025-09-04 08:53:20'),
(14, 'Test Customer', 'customer@morebites.com', '$2y$10$rQmOo7TegIbjsY7c30vjBOm97cx/sPLTnBht4wp.uNK5LCsAi2qj6', 2, '2025-09-04 08:53:20'),
(15, 'Rider User', 'rider@morebites.com', '$2y$10$OOGTyMLQbO7gNw..TqrXluBMWIQXH3cx33zAmGeB0j8nqqofSsBR2', 3, '2025-09-04 08:53:20'),
(48, 'Irishdwin', 'irishdwin@morebites.com', '$2y$10$N7eBUcaio/Wz5ZJcHwgnDu7gde8XPjv/ZXYsyM5xYKy0i77WWPUk6', 2, '2025-09-13 00:20:49'),
(56, 'Customer Test', 'customer2@morebites.com', '$2y$10$Nkh7v.2HhTvxTi9q.iPrWOlrcg2ihH2sDP2.qDo.wn1ua4HX2GrB6', 2, '2025-09-13 00:48:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`CategoryID`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`CustomerID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD KEY `fk_customer_user` (`UserID`);

--
-- Indexes for table `delivery`
--
ALTER TABLE `delivery`
  ADD PRIMARY KEY (`DeliveryID`),
  ADD KEY `OrderID` (`OrderID`),
  ADD KEY `idx_delivery_rider` (`RiderID`),
  ADD KEY `idx_delivery_status` (`StatusID`);

--
-- Indexes for table `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`ImageID`),
  ADD KEY `ProductID` (`ProductID`);

--
-- Indexes for table `kitchen`
--
ALTER TABLE `kitchen`
  ADD PRIMARY KEY (`KitchenID`),
  ADD KEY `OrderID` (`OrderID`),
  ADD KEY `ProductID` (`ProductID`),
  ADD KEY `idx_kitchen_status` (`StatusID`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`NotificationID`),
  ADD KEY `idx_user` (`UserID`,`UserType`),
  ADD KEY `idx_order` (`OrderID`),
  ADD KEY `idx_created` (`CreatedAt`);

--
-- Indexes for table `orderproduct`
--
ALTER TABLE `orderproduct`
  ADD PRIMARY KEY (`OrderProductID`),
  ADD KEY `ProductID` (`ProductID`),
  ADD KEY `OrderID` (`OrderID`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`OrderID`),
  ADD KEY `RiderID` (`RiderID`),
  ADD KEY `idx_orders_date` (`OrderDate`),
  ADD KEY `idx_orders_status` (`StatusID`),
  ADD KEY `idx_orders_customer` (`CustomerID`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`PaymentID`),
  ADD KEY `idx_payment_order` (`OrderID`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`ProductID`),
  ADD KEY `SizeID` (`SizeID`),
  ADD KEY `CategoryID` (`CategoryID`);

--
-- Indexes for table `rider`
--
ALTER TABLE `rider`
  ADD PRIMARY KEY (`RiderID`),
  ADD KEY `UserID` (`UserID`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`RoleID`),
  ADD UNIQUE KEY `RoleName` (`RoleName`);

--
-- Indexes for table `sizes`
--
ALTER TABLE `sizes`
  ADD PRIMARY KEY (`SizeID`);

--
-- Indexes for table `status`
--
ALTER TABLE `status`
  ADD PRIMARY KEY (`StatusID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD KEY `RoleID` (`RoleID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `CategoryID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `CustomerID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `delivery`
--
ALTER TABLE `delivery`
  MODIFY `DeliveryID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `images`
--
ALTER TABLE `images`
  MODIFY `ImageID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `kitchen`
--
ALTER TABLE `kitchen`
  MODIFY `KitchenID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `NotificationID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `orderproduct`
--
ALTER TABLE `orderproduct`
  MODIFY `OrderProductID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `OrderID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `PaymentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `ProductID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=138;

--
-- AUTO_INCREMENT for table `rider`
--
ALTER TABLE `rider`
  MODIFY `RiderID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `RoleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sizes`
--
ALTER TABLE `sizes`
  MODIFY `SizeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `status`
--
ALTER TABLE `status`
  MODIFY `StatusID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customer`
--
ALTER TABLE `customer`
  ADD CONSTRAINT `fk_customer_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `delivery`
--
ALTER TABLE `delivery`
  ADD CONSTRAINT `delivery_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`),
  ADD CONSTRAINT `delivery_ibfk_2` FOREIGN KEY (`RiderID`) REFERENCES `rider` (`RiderID`),
  ADD CONSTRAINT `delivery_ibfk_3` FOREIGN KEY (`StatusID`) REFERENCES `status` (`StatusID`);

--
-- Constraints for table `images`
--
ALTER TABLE `images`
  ADD CONSTRAINT `images_ibfk_1` FOREIGN KEY (`ProductID`) REFERENCES `product` (`ProductID`) ON DELETE CASCADE;

--
-- Constraints for table `kitchen`
--
ALTER TABLE `kitchen`
  ADD CONSTRAINT `kitchen_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`),
  ADD CONSTRAINT `kitchen_ibfk_2` FOREIGN KEY (`ProductID`) REFERENCES `product` (`ProductID`),
  ADD CONSTRAINT `kitchen_ibfk_3` FOREIGN KEY (`StatusID`) REFERENCES `status` (`StatusID`);

--
-- Constraints for table `orderproduct`
--
ALTER TABLE `orderproduct`
  ADD CONSTRAINT `orderproduct_ibfk_1` FOREIGN KEY (`ProductID`) REFERENCES `product` (`ProductID`),
  ADD CONSTRAINT `orderproduct_ibfk_2` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`CustomerID`) REFERENCES `customer` (`CustomerID`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`StatusID`) REFERENCES `status` (`StatusID`),
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`RiderID`) REFERENCES `rider` (`RiderID`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`);

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`SizeID`) REFERENCES `sizes` (`SizeID`),
  ADD CONSTRAINT `product_ibfk_2` FOREIGN KEY (`CategoryID`) REFERENCES `category` (`CategoryID`);

--
-- Constraints for table `rider`
--
ALTER TABLE `rider`
  ADD CONSTRAINT `rider_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`RoleID`) REFERENCES `roles` (`RoleID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
