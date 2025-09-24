# Customer Dashboard Flow - MoreBites

## Overview

When a customer logs in, they are redirected to their **personalized customer dashboard** where:
- **Profile Name**: Shows the specific customer's name who logged in
- **Products**: Fetches from the admin's product catalog (shared across all customers)

## Complete Flow

### 1. **Customer Login** 🔐
```
Customer enters credentials → Login API → Authentication successful → Redirect to dashboard
```

### 2. **Dashboard Initialization** 🚀
When the customer dashboard loads, it performs two key actions:

```javascript
document.addEventListener('DOMContentLoaded', function() {
    loadCustomerFromStorage();    // Loads the logged-in customer's data
    loadProductsFromAPI();        // Loads products from admin's catalog
});
```

### 3. **Personalized Profile Loading** 👤

#### **Customer Data Source**
- **Storage**: `localStorage.getItem('morebites_customer')`
- **Data**: Customer's personal information (name, email, phone, address, etc.)

#### **Profile Display Update**
```javascript
function loadCustomerFromStorage() {
    const saved = localStorage.getItem('morebites_customer');
    if (saved) {
        currentCustomer = JSON.parse(saved);
        updateProfileDisplay(); // Updates the profile name in header
    }
}

function updateProfileDisplay() {
    const profileNameElement = document.getElementById('profileName');
    if (profileNameElement && currentCustomer) {
        profileNameElement.textContent = currentCustomer.FullName || 'Customer';
    } else if (profileNameElement) {
        profileNameElement.textContent = 'Guest';
    }
}
```

### 4. **Shared Product Catalog Loading** 🛍️

#### **Product Data Source**
- **API Endpoint**: `/new_morebites/Api/master_files/list_products.php`
- **Database**: Admin's product catalog (same for all customers)
- **Access**: All customers see the same products

#### **Product Loading Process**
```javascript
function loadProductsFromAPI() {
    console.log('Loading products from API...');
    fetch('/new_morebites/Api/master_files/list_products.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                products = data.data || []; // Shared product data
                displayProducts(products); // Same products for all customers
                loadCategories(); // Load categories after products
            }
        });
}
```

## Key Features

### **Personalized Elements** ✅
- [x] **Customer Name**: Shows in header profile section
- [x] **Profile Modal**: Displays customer's personal information
- [x] **Shopping Cart**: Individual cart per customer
- [x] **Order History**: Customer-specific orders
- [x] **Checkout Data**: Pre-filled with customer's information

### **Shared Elements** ✅
- [x] **Product Catalog**: Same products for all customers
- [x] **Product Categories**: Shared category filters
- [x] **Product Images**: Same images for all customers
- [x] **Pricing**: Consistent pricing across all customers
- [x] **Product Availability**: Same inventory for all customers

## Data Flow Architecture

```
┌─────────────────┐    ┌──────────────────┐    ┌─────────────────┐
│   Customer A    │    │   Admin Products │    │   Customer B    │
│                 │    │                  │    │                 │
│ • Name: John    │    │ • Pizza Menu     │    │ • Name: Jane    │
│ • Cart: Pizza   │◄───┤ • Same products  ├───►│ • Cart: Burger  │
│ • Address: NYC  │    │ • for everyone   │    │ • Address: LA   │
└─────────────────┘    └──────────────────┘    └─────────────────┘
```

## Example Scenarios

### **Scenario 1: John Doe Logs In**
1. **Login**: John enters his credentials
2. **Dashboard Loads**: 
   - Profile shows "John Doe" in header
   - Products load from admin's catalog
3. **Shopping**: John sees same products as all customers
4. **Cart**: John's individual cart with his items

### **Scenario 2: Jane Smith Logs In**
1. **Login**: Jane enters her credentials  
2. **Dashboard Loads**:
   - Profile shows "Jane Smith" in header
   - Products load from admin's catalog (same as John's)
3. **Shopping**: Jane sees same products as John
4. **Cart**: Jane's individual cart (separate from John's)

## Technical Implementation

### **Customer Data Storage**
```javascript
// Customer-specific data in localStorage
localStorage.setItem('morebites_customer', JSON.stringify({
    CustomerID: 123,
    FullName: "John Doe",
    Email: "john@example.com",
    Phone: "1234567890",
    Address: "123 Main St"
}));
```

### **Product Data Loading**
```javascript
// Shared product data from API
fetch('/new_morebites/Api/master_files/list_products.php')
    .then(response => response.json())
    .then(data => {
        products = data.data; // Same products for all customers
        displayProducts(products);
    });
```

### **Profile Display Logic**
```html
<!-- Header profile section -->
<span id="profileName">John Doe</span> <!-- Shows logged-in customer's name -->

<!-- Profile modal -->
<div id="profileModal">
    <input id="profileFullName" value="John Doe">
    <input id="profileEmail" value="john@example.com">
    <!-- Customer's personal information -->
</div>
```

## Benefits

### **For Customers** 🎯
- **Personalized Experience**: See their name and information
- **Individual Shopping**: Each customer has their own cart and orders
- **Consistent Catalog**: Same products available to everyone
- **Easy Navigation**: Familiar interface with personal touches

### **For Business** 💼
- **Centralized Inventory**: Single product database to manage
- **Consistent Pricing**: Same prices for all customers
- **Scalable**: Easy to add new products for all customers
- **Cost-Effective**: Shared resources, personalized experience

## Database Schema

### **Customer-Specific Tables**
```sql
-- Individual customer data
customer (CustomerID, FullName, Email, Phone, Address, UserID, CreatedAt)

-- Customer orders
orders (OrderID, CustomerID, OrderDate, TotalAmount, Status)

-- Order items
order_items (OrderItemID, OrderID, ProductID, Quantity, Price)
```

### **Shared Tables**
```sql
-- Admin's product catalog (shared)
products (ProductID, ProductName, Price, CategoryID, Description, ImagePath)

-- Product categories (shared)
categories (CategoryID, CategoryName, Description)
```

## Conclusion

The MoreBites customer dashboard successfully provides:
- **Personalized customer experience** with individual profile information
- **Shared product catalog** from admin's inventory
- **Individual shopping carts** and order history
- **Consistent product availability** across all customer accounts

This architecture ensures each customer feels like they have their own personalized dashboard while maintaining operational efficiency through shared product management.

---

*Last Updated: December 2024*
*Version: 1.0*
