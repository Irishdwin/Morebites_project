# 🏗️ MoreBites System Architecture

## 📊 **System Overview Diagram**

```
┌─────────────────────────────────────────────────────────────────┐
│                        MOREBITES SYSTEM                        │
│                    Online Order & Delivery                     │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   CUSTOMERS     │    │     ADMIN       │    │     RIDERS      │
│                 │    │                 │    │                 │
│ • Browse Menu   │    │ • Manage Orders │    │ • View Deliveries│
│ • Place Orders  │    │ • Assign Riders │    │ • Accept Orders │
│ • Track Status  │    │ • Monitor Stats │    │ • Update Status │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         └───────────────────────┼───────────────────────┘
                                 │
                    ┌─────────────────┐
                    │   KITCHEN STAFF │
                    │                 │
                    │ • View Orders   │
                    │ • Update Status │
                    │ • Mark Ready    │
                    └─────────────────┘
                                 │
                    ┌─────────────────┐
                    │   DATABASE      │
                    │                 │
                    │ • Users         │
                    │ • Orders        │
                    │ • Products      │
                    │ • Status        │
                    └─────────────────┘
```

## 🔄 **Order Flow Diagram**

```
CUSTOMER ORDER → ADMIN REVIEW → KITCHEN PREP → RIDER DELIVERY → COMPLETION

1. CUSTOMER PLACES ORDER
   ├── Browse products (Html/Customer/dashboard.html)
   ├── Add to cart
   ├── Checkout form
   └── Order created (Api/Orders/create_order.php)
       └── Status: PENDING

2. ADMIN RECEIVES ORDER
   ├── View in dashboard (Html/Admin/orders.html)
   ├── Review customer details
   └── Assign to kitchen
       └── Status: PREPARING

3. KITCHEN PREPARES ORDER
   ├── View assigned orders (Api/Kitchen/list_kitchen_orders.php)
   ├── Update preparation status
   └── Mark as ready
       └── Status: READY FOR DELIVERY

4. ADMIN ASSIGNS RIDER
   ├── View ready orders
   ├── Select available rider
   └── Assign delivery (Api/Delivery/assign_rider.php)
       └── Status: OUT FOR DELIVERY

5. RIDER DELIVERS ORDER
   ├── Accept delivery (Html/Rider/dashboard.html)
   ├── Pick up order
   ├── Deliver to customer
   └── Mark delivered (Api/Delivery/update_delivery_status.php)
       └── Status: DELIVERED
```

## 📁 **File Structure Diagram**

```
morebites/
├── 🌐 Frontend (Html/)
│   ├── 👤 Customer/
│   │   └── dashboard.html          # Shopping & ordering
│   ├── 👑 Admin/
│   │   ├── dashboard.html          # Main admin panel
│   │   ├── orders.html             # Order management
│   │   └── products.html           # Product management
│   ├── 🚚 Rider/
│   │   └── dashboard.html          # Delivery management
│   └── 🔐 login_signup/
│       └── signup.html             # User registration
│
├── ⚙️ Backend (Api/)
│   ├── 🔐 login_signup/            # Authentication
│   ├── 📦 master_files/            # Product management
│   ├── 🛒 Orders/                  # Order processing
│   ├── 👨‍🍳 Kitchen/                # Kitchen operations
│   ├── 🚚 Delivery/                # Delivery management
│   ├── 📊 Status/                  # Status management
│   └── 👑 Admin/                   # Admin functions
│
├── 💅 Styling (Css/)
│   └── admin_dashboard.css         # Admin interface styles
│
├── 📱 JavaScript (JS/)
│   └── Login_signup/               # Frontend functionality
│
├── 🖼️ Images/
│   ├── logo.jpeg                   # Company logo
│   ├── placeholder-product.jpg     # Default product image
│   └── products/                   # Product images
│
├── 🗄️ Database
│   └── morebites_db-new.sql        # Database schema
│
└── 📚 Documentation
    ├── MOREBITES_SYSTEM_GUIDE.md   # Complete system guide
    ├── ORDER_FLOW_DOCUMENTATION.md # Technical documentation
    └── SYSTEM_ARCHITECTURE.md      # This file
```

## 🔗 **API Endpoints Map**

```
Authentication:
├── POST /Api/login_signup/login_api.php      # User login
├── POST /Api/login_signup/signup_api.php     # User registration
└── GET  /Api/login_signup/check_email.php    # Email validation

Product Management:
├── GET    /Api/master_files/list_products.php     # Get products
├── POST   /Api/master_files/create_product.php    # Create product
├── PUT    /Api/master_files/update_product.php    # Update product
├── DELETE /Api/master_files/delete_product.php    # Delete product
├── GET    /Api/master_files/list_categories.php   # Get categories
└── POST   /Api/master_files/upload_image.php      # Upload image

Order Management:
├── POST /Api/Orders/create_order.php         # Create order
├── GET  /Api/Orders/list_orders.php          # List orders
└── PUT  /Api/Orders/update_order_status.php  # Update status

Kitchen Management:
├── GET /Api/Kitchen/list_kitchen_orders.php     # Get kitchen orders
└── PUT /Api/Kitchen/update_kitchen_status.php   # Update kitchen status

Delivery Management:
├── GET  /Api/Delivery/list_delivery_orders.php    # Get delivery orders
├── POST /Api/Delivery/assign_rider.php            # Assign rider
└── PUT  /Api/Delivery/update_delivery_status.php  # Update delivery status

System Management:
├── GET /Api/Status/list_statuses.php          # Get all statuses
├── GET /Api/Admin/dashboard_stats.php         # Get dashboard stats
├── GET /Api/master_files/list_customers.php   # Get customers
└── GET /Api/master_files/list_riders.php      # Get riders
```

## 🎯 **User Roles & Permissions**

```
👤 CUSTOMER ROLE:
├── ✅ Browse products
├── ✅ Add to cart
├── ✅ Place orders
├── ✅ Track order status
└── ❌ Access admin functions

👑 ADMIN ROLE:
├── ✅ View all orders
├── ✅ Manage products
├── ✅ Assign riders
├── ✅ Update order status
├── ✅ View system statistics
├── ✅ Manage customers
└── ✅ Manage riders

🚚 RIDER ROLE:
├── ✅ View available deliveries
├── ✅ Accept delivery assignments
├── ✅ Update delivery status
├── ✅ View delivery history
└── ❌ Access admin functions

👨‍🍳 KITCHEN ROLE:
├── ✅ View assigned orders
├── ✅ Update preparation status
├── ✅ Mark orders as ready
└── ❌ Access other functions
```

## 🔄 **Data Flow**

```
1. CUSTOMER INTERACTION:
   Frontend (HTML/JS) → API → Database → Response

2. ADMIN MANAGEMENT:
   Admin Dashboard → API → Database → Real-time Updates

3. KITCHEN OPERATIONS:
   Kitchen Interface → API → Database → Status Updates

4. DELIVERY PROCESS:
   Rider Dashboard → API → Database → Status Updates

5. NOTIFICATIONS:
   Database Changes → API → Frontend → User Notifications
```

## 🛡️ **Security Layers**

```
┌─────────────────────────────────────────┐
│              SECURITY LAYERS            │
├─────────────────────────────────────────┤
│ 1. Frontend Validation (JavaScript)     │
│ 2. API Input Validation (PHP)           │
│ 3. SQL Injection Prevention (PDO)       │
│ 4. CORS Protection                      │
│ 5. Role-based Access Control            │
│ 6. Session Management                   │
│ 7. Database Security                    │
└─────────────────────────────────────────┘
```

This architecture ensures your MoreBites system is scalable, secure, and maintainable! 🚀
