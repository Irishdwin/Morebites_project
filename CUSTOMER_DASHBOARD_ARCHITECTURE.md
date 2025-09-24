# Customer Dashboard Architecture - MoreBites

## Overview

The MoreBites customer dashboard is designed with a **personalized profile system** and **shared product catalog**. Each customer has their own personalized dashboard experience while accessing the same product inventory.

## Architecture Components

### 1. **Personalized Customer Profile** 👤

Each customer account has its own personalized dashboard that displays:

#### **Profile Information (Personalized)**
- **Customer Name**: Displayed in the header profile section
- **Email Address**: Used for account identification
- **Phone Number**: Customer contact information
- **Address**: Delivery address for orders
- **Customer ID**: Unique identifier for the account
- **Profile Picture**: Optional customer avatar

#### **Implementation Details**
```javascript
// Customer data is loaded from localStorage after login
function loadCustomerFromStorage() {
    const saved = localStorage.getItem('morebites_customer');
    if (saved) {
        currentCustomer = JSON.parse(saved);
        updateProfileDisplay(); // Updates the profile name display
    }
}

// Profile display is updated with customer's personal information
function updateProfileDisplay() {
    const profileNameElement = document.getElementById('profileName');
    if (profileNameElement && currentCustomer) {
        profileNameElement.textContent = currentCustomer.FullName || 'Customer';
    }
}
```

### 2. **Shared Product Catalog** 🛍️

All customers see the **same product inventory** regardless of their account:

#### **Product Data Source**
- **API Endpoint**: `/new_morebites/Api/master_files/list_products.php`
- **Database Table**: `products` table (shared across all customers)
- **Real-time Loading**: Products are fetched from the database on each dashboard load

#### **Implementation Details**
```javascript
// Products are loaded from the shared API
function loadProductsFromAPI() {
    fetch('/new_morebites/Api/master_files/list_products.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                products = data.data || []; // Shared product data
                displayProducts(products); // Same products for all customers
            }
        });
}
```

### 3. **Personalized Shopping Experience** 🛒

While products are shared, each customer has their own:

#### **Individual Shopping Cart**
- **Cart Storage**: `localStorage.getItem('morebites_cart')`
- **Customer-Specific**: Each customer's cart is stored separately
- **Session Persistence**: Cart persists across browser sessions

#### **Order History** (Future Implementation)
- **Customer-Specific Orders**: Each customer will have their own order history
- **Database Storage**: Orders linked to `CustomerID`

## Data Flow Architecture

```
┌─────────────────┐    ┌──────────────────┐    ┌─────────────────┐
│   Customer A    │    │   Shared API     │    │   Customer B    │
│                 │    │                  │    │                 │
│ • Profile: John │    │ • Products API   │    │ • Profile: Jane │
│ • Cart: Pizza   │◄───┤ • Same products  ├───►│ • Cart: Burger  │
│ • Address: NYC  │    │ • for everyone   │    │ • Address: LA   │
└─────────────────┘    └──────────────────┘    └─────────────────┘
```

## Key Features

### **Personalized Elements** ✅
- [x] Customer name in header profile section
- [x] Personal profile modal with customer data
- [x] Individual shopping cart
- [x] Customer-specific checkout information
- [x] Personalized order data (when implemented)

### **Shared Elements** ✅
- [x] Product catalog (same for all customers)
- [x] Product categories and filters
- [x] Product images and descriptions
- [x] Pricing information
- [x] Product availability

## Technical Implementation

### **Authentication Flow**
1. Customer logs in via `login.html`
2. Customer data is stored in `localStorage` as `morebites_customer`
3. Dashboard loads customer-specific data from storage
4. Products are loaded from shared API

### **Data Storage**
```javascript
// Customer-specific data
localStorage.setItem('morebites_customer', JSON.stringify({
    CustomerID: 123,
    FullName: "John Doe",
    Email: "john@example.com",
    Phone: "1234567890",
    Address: "123 Main St"
}));

// Shared product data (loaded from API)
products = [
    { ProductID: 1, ProductName: "Pizza", Price: 150.00 },
    { ProductID: 2, ProductName: "Burger", Price: 120.00 }
];
```

### **Profile Display Logic**
```javascript
// Header profile shows customer's name
<span id="profileName">John Doe</span>

// Profile modal shows customer's personal information
function showMyAccount() {
    // Populate modal with currentCustomer data
    document.getElementById('profileFullName').value = currentCustomer.FullName;
    document.getElementById('profileEmail').value = currentCustomer.Email;
    // ... other personal fields
}
```

## Benefits of This Architecture

### **For Customers** 🎯
- **Personalized Experience**: See their name and information
- **Individual Cart**: Each customer has their own shopping cart
- **Consistent Product Catalog**: Same products available to everyone
- **Easy Navigation**: Familiar interface with personal touches

### **For Business** 💼
- **Centralized Inventory**: Single product database to manage
- **Consistent Pricing**: Same prices for all customers
- **Scalable**: Easy to add new products for all customers
- **Cost-Effective**: Shared resources, personalized experience

## Future Enhancements

### **Planned Features**
- [ ] Customer-specific order history
- [ ] Personalized recommendations
- [ ] Customer loyalty points
- [ ] Individual wishlist/favorites
- [ ] Customer-specific promotions

### **Database Schema**
```sql
-- Shared product data
products (ProductID, ProductName, Price, CategoryID, ...)

-- Customer-specific data
customer (CustomerID, FullName, Email, Phone, Address, ...)
orders (OrderID, CustomerID, OrderDate, TotalAmount, ...)
order_items (OrderItemID, OrderID, ProductID, Quantity, ...)
```

## Conclusion

The MoreBites customer dashboard successfully combines **personalized user experience** with **shared product catalog**, providing each customer with their own personalized dashboard while maintaining a consistent product inventory across all accounts. This architecture ensures scalability, maintainability, and a great user experience.

---

*Last Updated: December 2024*
*Version: 1.0*
