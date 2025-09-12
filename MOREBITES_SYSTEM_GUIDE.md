# 🍕 MoreBites System - Complete Guide

## 📋 **System Overview**

**MoreBites** is a comprehensive online order and delivery processing system for a pizza shop located in Macanhan, CDO. It's a complete web-based solution that handles the entire order lifecycle from customer placement to delivery completion.

### **🎯 What Your System Does:**
- **Customer Ordering**: Browse menu, add to cart, place orders
- **Admin Management**: Monitor orders, manage products, assign riders
- **Kitchen Operations**: Track order preparation status
- **Delivery Management**: Assign riders and track deliveries
- **Real-time Updates**: Status updates throughout the order process

---

## 🗂️ **File Structure & Organization**

### **📁 Root Directory**
```
morebites/
├── login.html                    # Main login page
├── morebites_db-new.sql         # Database schema and data
└── ORDER_FLOW_DOCUMENTATION.md  # Technical documentation
```

### **🔧 API Backend (`Api/` folder)**
Your system's backend is organized by functionality:

#### **🔐 Authentication (`Api/login_signup/`)**
- `db.php` - Database connection class
- `login_api.php` - User login endpoint
- `signup_api.php` - User registration endpoint
- `check_email.php` - Email validation endpoint

#### **📦 Product Management (`Api/master_files/`)**
- `list_products.php` - Get all products
- `create_product.php` - Add new products
- `update_product.php` - Edit existing products
- `delete_product.php` - Remove products
- `list_categories.php` - Get product categories
- `create_category.php` - Add new categories
- `list_customers.php` - Get customer list
- `list_riders.php` - Get rider list
- `upload_image.php` - Handle product image uploads

#### **🛒 Order Management (`Api/Orders/`)**
- `create_order.php` - Create new orders
- `list_orders.php` - Get orders (with filters)
- `update_order_status.php` - Update order status

#### **👨‍🍳 Kitchen Management (`Api/Kitchen/`)**
- `list_kitchen_orders.php` - Get orders for kitchen
- `update_kitchen_status.php` - Update preparation status

#### **🚚 Delivery Management (`Api/Delivery/`)**
- `list_delivery_orders.php` - Get delivery orders
- `assign_rider.php` - Assign rider to delivery
- `update_delivery_status.php` - Update delivery status

#### **📊 Status Management (`Api/Status/`)**
- `list_statuses.php` - Get all order statuses

#### **👑 Admin Dashboard (`Api/Admin/`)**
- `dashboard_stats.php` - Get dashboard statistics

### **🎨 Frontend (`Html/` folder)**
User interfaces organized by user type:

#### **👤 Customer Interface (`Html/Customer/`)**
- `dashboard.html` - Main customer interface
  - Browse products
  - Shopping cart
  - Order placement
  - Order tracking

#### **👑 Admin Interface (`Html/Admin/`)**
- `dashboard.html` - Main admin dashboard
- `orders.html` - Order management interface
- `products.html` - Product management interface

#### **🚚 Rider Interface (`Html/Rider/`)**
- `dashboard.html` - Rider delivery dashboard
  - View available deliveries
  - Accept delivery assignments
  - Update delivery status

#### **🔐 Authentication (`Html/login_signup/`)**
- `signup.html` - User registration page

### **💅 Styling (`Css/` folder)**
- `admin_dashboard.css` - Admin interface styling

### **📱 JavaScript (`JS/` folder)**
- `Login_signup/auth.js` - Authentication functions
- `Login_signup/login.js` - Login functionality
- `Login_signup/signup.js` - Registration functionality
- `Login_signup/signupModule.js` - Registration module

### **🖼️ Images (`images/` folder)**
- `logo.jpeg` - Company logo
- `placeholder-product.jpg` - Default product image
- `products/` - Product images directory

---

## 🔄 **Complete Order Flow**

### **1. Customer Places Order**
**File**: `Html/Customer/dashboard.html`
**API**: `Api/Orders/create_order.php`
**Process**:
1. Customer browses products
2. Adds items to cart
3. Fills checkout form
4. Order created with "Pending" status

### **2. Admin Receives Order**
**File**: `Html/Admin/orders.html`
**API**: `Api/Orders/list_orders.php`
**Process**:
1. Admin views pending orders
2. Reviews customer details
3. Assigns to kitchen

### **3. Kitchen Prepares Order**
**API**: `Api/Kitchen/update_kitchen_status.php`
**Process**:
1. Kitchen staff views assigned orders
2. Updates status to "Preparing"
3. Marks as "Ready for Delivery" when done

### **4. Admin Assigns Rider**
**File**: `Html/Admin/orders.html`
**API**: `Api/Delivery/assign_rider.php`
**Process**:
1. Admin views ready orders
2. Assigns available rider
3. Status changes to "Out for Delivery"

### **5. Rider Delivers Order**
**File**: `Html/Rider/dashboard.html`
**API**: `Api/Delivery/update_delivery_status.php`
**Process**:
1. Rider accepts delivery
2. Picks up order
3. Delivers to customer
4. Marks as "Delivered"

---

## 🗄️ **Database Structure**

### **Core Tables**:
- `users` - User accounts (Admin, Customer, Rider)
- `customer` - Customer profile information
- `rider` - Rider profile information
- `orders` - Main order records
- `orderproduct` - Order items and quantities
- `payment` - Payment information
- `status` - Order status definitions

### **Process Tables**:
- `kitchen` - Kitchen order preparation tracking
- `delivery` - Delivery assignment and tracking
- `product` - Product catalog
- `category` - Product categories
- `sizes` - Product sizes

---

## 🚀 **How to Use Your System**

### **For Customers**:
1. **Access**: Go to `Html/Customer/dashboard.html`
2. **Browse**: View available products
3. **Order**: Add items to cart and checkout
4. **Track**: Monitor order status

### **For Admins**:
1. **Dashboard**: `Html/Admin/dashboard.html` - Overview
2. **Orders**: `Html/Admin/orders.html` - Manage orders
3. **Products**: `Html/Admin/products.html` - Manage menu
4. **Monitor**: Track all system activities

### **For Riders**:
1. **Access**: Go to `Html/Rider/dashboard.html`
2. **View**: See available deliveries
3. **Accept**: Take delivery assignments
4. **Update**: Mark deliveries as complete

---

## 🔧 **Key Features**

### **Customer Features**:
- ✅ Product browsing and search
- ✅ Shopping cart management
- ✅ Order placement and tracking
- ✅ Order history
- ✅ Real-time status updates

### **Admin Features**:
- ✅ Order management dashboard
- ✅ Kitchen order assignment
- ✅ Rider assignment
- ✅ System statistics and reporting
- ✅ Product management
- ✅ Customer management

### **Rider Features**:
- ✅ Available delivery viewing
- ✅ Order acceptance
- ✅ Delivery tracking
- ✅ Status updates
- ✅ Performance tracking

### **Kitchen Features**:
- ✅ Order preparation queue
- ✅ Status updates
- ✅ Chef assignment

---

## 📊 **Order Status Flow**

1. **Pending** (StatusID = 1) - Order placed, waiting for processing
2. **Preparing** (StatusID = 2) - Order being prepared in kitchen
3. **Ready for Delivery** (StatusID = 3) - Order ready, waiting for rider
4. **Out for Delivery** (StatusID = 4) - Order assigned to rider, in transit
5. **Delivered** (StatusID = 5) - Order successfully delivered
6. **Cancelled** (StatusID = 6) - Order cancelled

---

## 🛠️ **Technical Details**

### **Backend Technology**:
- **PHP** - Server-side scripting
- **MySQL** - Database management
- **PDO** - Database abstraction layer
- **JSON** - API communication

### **Frontend Technology**:
- **HTML5** - Structure
- **CSS3** - Styling
- **JavaScript** - Interactivity
- **Font Awesome** - Icons

### **API Communication**:
- **RESTful APIs** - Standard HTTP methods
- **JSON** - Data exchange format
- **CORS** - Cross-origin resource sharing

---

## 🔐 **Security Features**

- ✅ User authentication and authorization
- ✅ Role-based access control
- ✅ Input validation and sanitization
- ✅ SQL injection prevention
- ✅ CORS configuration for API access

---

## 📱 **Access Points**

### **Main Entry Points**:
- **Login**: `login.html`
- **Customer**: `Html/Customer/dashboard.html`
- **Admin**: `Html/Admin/dashboard.html`
- **Rider**: `Html/Rider/dashboard.html`

### **API Endpoints**:
- **Base URL**: `http://localhost/new_morebites/Api/`
- **Authentication**: `login_signup/`
- **Orders**: `Orders/`
- **Products**: `master_files/`
- **Kitchen**: `Kitchen/`
- **Delivery**: `Delivery/`

---

## 🎯 **Quick Start Guide**

1. **Setup Database**: Import `morebites_db-new.sql`
2. **Configure**: Update database credentials in `Api/login_signup/db.php`
3. **Access**: Open `login.html` in browser
4. **Login**: Use admin credentials (admin@morebites.com / admin123)
5. **Explore**: Navigate through different user interfaces

---

## 📞 **Support & Maintenance**

### **Common Tasks**:
- **Add Products**: Use `Html/Admin/products.html`
- **View Orders**: Use `Html/Admin/orders.html`
- **Manage Users**: Use admin dashboard
- **Monitor System**: Check dashboard statistics

### **Troubleshooting**:
- Check database connection in `Api/login_signup/db.php`
- Verify file permissions
- Check browser console for JavaScript errors
- Review server error logs

---

## 🚀 **Future Enhancements**

- Real-time notifications using WebSockets
- GPS tracking for deliveries
- Customer rating and feedback system
- Inventory management
- Analytics and reporting dashboard
- Mobile app development

---

**Your MoreBites system is now a complete, professional online order and delivery processing system! 🍕✨**
