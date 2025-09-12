# MoreBites Order Processing System - Complete Workflow

## System Overview
MoreBites is a comprehensive online order and delivery processing system for a pizza shop located in Macanhan, CDO. The system handles the complete order lifecycle from customer placement to delivery completion.

## Complete Order Flow

### 1. **Customer Places Order**
- **Interface**: Customer Dashboard (`Html/Customer/dashboard.html`)
- **API**: `Api/Orders/create_order.php`
- **Process**:
  - Customer browses products and adds items to cart
  - Customer fills checkout form with delivery details
  - Order is created with status "Pending" (StatusID = 1)
  - Order items are stored in `orderproduct` table
  - Payment record is created in `payment` table
  - Kitchen record is created for order preparation

### 2. **Admin Receives Order**
- **Interface**: Admin Dashboard (`Html/Admin/dashboard.html`)
- **API**: `Api/Orders/list_orders.php` (filter by status)
- **Process**:
  - Admin views pending orders
  - Admin can see customer details and order items
  - Admin assigns order to kitchen for preparation

### 3. **Kitchen Prepares Order**
- **Interface**: Kitchen Management System
- **API**: `Api/Kitchen/list_kitchen_orders.php`
- **Process**:
  - Kitchen staff views assigned orders
  - Order status changes to "Preparing" (StatusID = 2)
  - Chef name is assigned to the order
  - When preparation is complete, status changes to "Ready for Delivery" (StatusID = 3)

### 4. **Order Ready for Delivery**
- **API**: `Api/Kitchen/update_kitchen_status.php`
- **Process**:
  - Kitchen marks order as ready
  - Delivery record is created/updated
  - Order becomes available for rider assignment

### 5. **Admin Assigns Rider**
- **Interface**: Admin Dashboard
- **API**: `Api/Delivery/assign_rider.php`
- **Process**:
  - Admin views orders ready for delivery
  - Admin assigns available rider to the order
  - Order status changes to "Out for Delivery" (StatusID = 4)

### 6. **Rider Delivers Order**
- **Interface**: Rider Dashboard (`Html/Rider/dashboard.html`)
- **API**: `Api/Delivery/list_delivery_orders.php`
- **Process**:
  - Rider receives notification of assigned delivery
  - Rider picks up order from shop
  - Rider delivers to customer
  - Rider marks order as "Delivered" (StatusID = 5)

### 7. **Order Completion**
- **API**: `Api/Delivery/update_delivery_status.php`
- **Process**:
  - Order status updated to "Delivered"
  - Rider returns to shop with payment (if COD)
  - Transaction is complete

## Database Tables and Relationships

### Core Tables:
- **`users`**: User accounts (Admin, Customer, Rider)
- **`customer`**: Customer profile information
- **`rider`**: Rider profile information
- **`orders`**: Main order records
- **`orderproduct`**: Order items and quantities
- **`payment`**: Payment information
- **`status`**: Order status definitions

### Process Tables:
- **`kitchen`**: Kitchen order preparation tracking
- **`delivery`**: Delivery assignment and tracking
- **`product`**: Product catalog
- **`category`**: Product categories
- **`sizes`**: Product sizes

## API Endpoints

### Order Management
- `POST /Api/Orders/create_order.php` - Create new order
- `GET /Api/Orders/list_orders.php` - List orders (with filters)
- `PUT /Api/Orders/update_order_status.php` - Update order status

### Kitchen Management
- `GET /Api/Kitchen/list_kitchen_orders.php` - List kitchen orders
- `PUT /Api/Kitchen/update_kitchen_status.php` - Update kitchen status

### Delivery Management
- `GET /Api/Delivery/list_delivery_orders.php` - List delivery orders
- `POST /Api/Delivery/assign_rider.php` - Assign rider to delivery
- `PUT /Api/Delivery/update_delivery_status.php` - Update delivery status

### Status Management
- `GET /Api/Status/list_statuses.php` - List all order statuses

### Admin Dashboard
- `GET /Api/Admin/dashboard_stats.php` - Get dashboard statistics

## Order Status Flow

1. **Pending** (StatusID = 1) - Order placed, waiting for processing
2. **Preparing** (StatusID = 2) - Order being prepared in kitchen
3. **Ready for Delivery** (StatusID = 3) - Order ready, waiting for rider
4. **Out for Delivery** (StatusID = 4) - Order assigned to rider, in transit
5. **Delivered** (StatusID = 5) - Order successfully delivered
6. **Cancelled** (StatusID = 6) - Order cancelled

## Real-time Notifications

The system includes notification mechanisms for:
- New orders for admin
- Order status updates for customers
- Delivery assignments for riders
- Order ready notifications for riders

## Key Features

### Customer Features:
- Product browsing and search
- Shopping cart management
- Order placement and tracking
- Order history

### Admin Features:
- Order management dashboard
- Kitchen order assignment
- Rider assignment
- System statistics and reporting

### Rider Features:
- Available delivery viewing
- Order acceptance
- Delivery tracking
- Status updates

### Kitchen Features:
- Order preparation queue
- Status updates
- Chef assignment

## Security Considerations

- User authentication and authorization
- Role-based access control
- Input validation and sanitization
- SQL injection prevention
- CORS configuration for API access

## Future Enhancements

- Real-time notifications using WebSockets
- GPS tracking for deliveries
- Customer rating and feedback system
- Inventory management
- Analytics and reporting dashboard
- Mobile app development
