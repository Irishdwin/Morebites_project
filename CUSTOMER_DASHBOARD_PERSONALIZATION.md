# Customer Dashboard Personalization Guide

## Overview

This guide explains how each customer gets their own personalized dashboard when they log in, ensuring that Irish's account shows Irish's information, John's account shows John's information, etc.

## How It Works

### 1. Login Process
When a customer logs in:
1. **Email/Password Verification**: System verifies credentials
2. **Role Check**: Confirms user is a customer (RoleID = 2)
3. **Dashboard Redirect**: Redirects to customer dashboard
4. **Profile Loading**: Loads customer's personal information

### 2. Customer Dashboard Personalization
Each customer dashboard shows:
- **Personal Profile Name**: Customer's full name in header
- **Personal Information**: Customer's email, phone, address
- **Personal Cart**: Individual shopping cart
- **Personal Order History**: Customer's own orders
- **Shared Product Catalog**: Same products for all customers

## Technical Implementation

### Login API Flow
```php
// Api/login_signup/login_api.php
switch ($role) {
    case 2: // Customer
        $dashboardUrl = '/new_morebites/Html/Customer/dashboard.html';
        break;
}
```

### Customer Profile Loading
```javascript
// customer_dashboard_enhancement.js
async loadCustomerProfile(user) {
    const response = await fetch('/new_morebites/Api/Customer/get_customer_profile.php', {
        method: 'POST',
        body: JSON.stringify({
            email: user.email,
            userID: user.userID
        })
    });
    
    const data = await response.json();
    this.currentCustomer = data.customer;
    this.updateProfileDisplay();
}
```

### Profile Display Update
```javascript
updateProfileDisplay() {
    const profileNameElement = document.getElementById('profileName');
    if (profileNameElement) {
        profileNameElement.textContent = this.currentCustomer.FullName;
    }
}
```

## Customer Examples

### Irish's Dashboard
- **Name**: Irish Cardenas
- **Email**: irish@morebites.com
- **Profile Display**: "Irish Cardenas" in header
- **Personal Data**: Irish's cart, orders, preferences
- **Products**: Same catalog as all customers

### John's Dashboard
- **Name**: John Doe
- **Email**: john@example.com
- **Profile Display**: "John Doe" in header
- **Personal Data**: John's cart, orders, preferences
- **Products**: Same catalog as all customers

### Jane's Dashboard
- **Name**: Jane Smith
- **Email**: jane@example.com
- **Profile Display**: "Jane Smith" in header
- **Personal Data**: Jane's cart, orders, preferences
- **Products**: Same catalog as all customers

## Integration Steps

### Step 1: Include Enhancement Script
Add this to your `Html/Customer/dashboard.html`:

```html
<script src="../../customer_dashboard_enhancement.js"></script>
```

### Step 2: Include API Endpoint
Ensure `Api/Customer/get_customer_profile.php` exists (already created).

### Step 3: That's It!
The system automatically:
- ✅ Loads customer profile on dashboard load
- ✅ Updates profile display with customer's name
- ✅ Shows personal information throughout dashboard
- ✅ Maintains separate data for each customer

## Key Features

### ✅ Personalized Profile
- Each customer sees their own name in the header
- Profile modal shows customer's personal information
- Account statistics are customer-specific

### ✅ Individual Data
- Each customer has their own shopping cart
- Personal order history
- Individual preferences and settings
- Separate customer data storage

### ✅ Shared Products
- All customers see the same product catalog
- Products are fetched from admin's product management
- Consistent product information across all customers

### ✅ Secure Access
- Customers can only access their own data
- Role-based authentication
- Secure profile loading

## Testing

### Manual Testing Steps

1. **Create Test Accounts**:
   - Create account for "Irish Cardenas"
   - Create account for "John Doe"
   - Create account for "Jane Smith"

2. **Test Irish's Login**:
   - Login with irish@morebites.com
   - Verify profile shows "Irish Cardenas"
   - Verify personal information is displayed

3. **Test John's Login**:
   - Logout and login with john@example.com
   - Verify profile shows "John Doe"
   - Verify different personal information

4. **Test Jane's Login**:
   - Logout and login with jane@example.com
   - Verify profile shows "Jane Smith"
   - Verify separate customer data

### Expected Results

- ✅ Each customer sees their own name in the header
- ✅ Profile information is customer-specific
- ✅ Shopping cart is individual to each customer
- ✅ Order history is personal to each customer
- ✅ Product catalog is shared among all customers

## Benefits

### For Customers
- **Personalized Experience**: See their own name and information
- **Individual Data**: Personal cart and order history
- **Consistent Interface**: Same dashboard layout for all
- **Secure Access**: Only their own data is accessible

### For System
- **Scalable**: Supports unlimited customers
- **Secure**: Role-based access control
- **Efficient**: Shared product catalog
- **Maintainable**: Clean separation of personal and shared data

## Troubleshooting

### Common Issues

**Issue**: Profile name not showing
**Solution**: Check if customer profile API is working and customer data exists

**Issue**: Wrong customer data showing
**Solution**: Verify login credentials and customer profile loading

**Issue**: Dashboard not loading
**Solution**: Check browser console for JavaScript errors

### Debug Mode

Enable debug logging:

```javascript
// Add this to your customer dashboard
window.customerDashboardManager.debugMode = true;
```

## Conclusion

The customer dashboard personalization ensures that:
- Each customer gets their own personalized dashboard
- Irish's account shows Irish's information
- John's account shows John's information
- All customers share the same product catalog
- Personal data is secure and individual

This creates a personalized experience while maintaining system efficiency and security.

---

*Last Updated: December 2024*
*Version: 1.0*
