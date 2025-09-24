# Order Flow System Integration Guide

## Overview

This guide explains how to implement the complete order flow system where orders progress through different stages: Order Management → Kitchen → Delivery Management.

## Order Flow Stages

### 1. 📋 Order Management
- **Status**: Pending
- **Action**: Send to Kitchen
- **Description**: New orders appear here first

### 2. 👨‍🍳 Kitchen Management  
- **Status**: Preparing
- **Actions**: Start Prep → Mark Ready
- **Description**: Orders are prepared in kitchen

### 3. 🚚 Delivery Management
- **Status**: Ready
- **Action**: Assign Rider
- **Description**: Ready orders assigned to riders

## Complete Flow Process

```
New Order → Order Management → Send to Kitchen → Kitchen Management → Start Prep → Mark Ready → Delivery Management → Assign Rider → Out for Delivery
```

## Technical Implementation

### Order Status Flow
```javascript
const orderStatuses = {
    PENDING: 1,      // New order, waiting to be sent to kitchen
    KITCHEN: 2,      // Order sent to kitchen, preparing
    READY: 3,        // Order ready for delivery
    DELIVERY: 4,     // Order assigned to rider, out for delivery
    DELIVERED: 5     // Order completed
};
```

### API Endpoints

#### Send to Kitchen
```javascript
// Updates order status to "Preparing" and moves to Kitchen Management
PUT /Api/Orders/update_order_status.php
{
    "orderID": 123,
    "statusID": 2,
    "status": "Preparing"
}
```

#### Start Preparation
```javascript
// Records preparation start time in kitchen
POST /Api/Kitchen/start_preparation.php
{
    "orderID": 123,
    "status": "Preparing",
    "startTime": "2024-12-13T10:30:00Z"
}
```

#### Mark Ready
```javascript
// Updates order status to "Ready" and moves to Delivery Management
PUT /Api/Orders/update_order_status.php
{
    "orderID": 123,
    "statusID": 3,
    "status": "Ready",
    "readyTime": "2024-12-13T10:45:00Z"
}
```

#### Assign Rider
```javascript
// Assigns order to rider and updates status to "Out for Delivery"
POST /Api/Delivery/assign_rider.php
{
    "orderID": 123,
    "riderID": 5,
    "statusID": 4,
    "status": "Out for Delivery",
    "assignedTime": "2024-12-13T10:50:00Z"
}
```

## Integration Steps

### Step 1: Include Order Flow Script
Add this to your `Html/Admin/dashboard.html`:

```html
<script src="../../order_flow_management.js"></script>
```

### Step 2: Include API Endpoints
Ensure these API files exist:
- `Api/Kitchen/start_preparation.php`
- `Api/Delivery/assign_rider.php`

### Step 3: Database Tables
Ensure these tables exist for tracking:

```sql
-- Kitchen preparation tracking
CREATE TABLE kitchen_preparation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    OrderID INT,
    StartTime DATETIME,
    Status VARCHAR(50),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Delivery assignment tracking
CREATE TABLE delivery_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    OrderID INT,
    RiderID INT,
    AssignedTime DATETIME,
    Status VARCHAR(50),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

## User Interface Flow

### Order Management Section
- Shows new orders with "Send to Kitchen" button
- Orders have status "Pending"
- Click "Send to Kitchen" moves order to Kitchen Management

### Kitchen Management Section
- Shows orders with "Preparing" status
- "Start Prep" button records preparation start time
- "Mark Ready" button moves order to Delivery Management

### Delivery Management Section
- Shows orders with "Ready" status
- "Assign Rider" button assigns order to available rider
- Order status changes to "Out for Delivery"

## Real-time Updates

The system provides:
- **Automatic UI Updates**: All sections refresh when orders change status
- **Loading States**: Visual feedback during operations
- **Success Notifications**: Confirmation messages for each action
- **Statistics Updates**: Dashboard statistics update automatically

## Testing the Flow

### Manual Testing Steps

1. **Create New Order**:
   - Use admin dashboard to create a new order
   - Order appears in Order Management section

2. **Send to Kitchen**:
   - Click "Send to Kitchen" button
   - Order moves to Kitchen Management section
   - Status changes to "Preparing"

3. **Start Preparation**:
   - In Kitchen Management, click "Start Prep"
   - Preparation start time is recorded
   - Status remains "Preparing"

4. **Mark Ready**:
   - Click "Mark Ready" button
   - Order moves to Delivery Management section
   - Status changes to "Ready"

5. **Assign Rider**:
   - In Delivery Management, click "Assign Rider"
   - Select available rider
   - Status changes to "Out for Delivery"

### Expected Results

- ✅ Orders flow smoothly through all stages
- ✅ Status updates in real-time
- ✅ UI sections update automatically
- ✅ Statistics reflect current order counts
- ✅ Notifications confirm each action

## Benefits

### For Administrators
- **Clear Order Tracking**: See exactly where each order is in the process
- **Efficient Workflow**: Streamlined order management process
- **Real-time Updates**: Always current information
- **Better Control**: Manage kitchen and delivery operations effectively

### For System
- **Organized Process**: Clear separation of order stages
- **Data Tracking**: Complete audit trail of order progress
- **Scalable**: Handles multiple orders efficiently
- **Reliable**: Consistent order flow management

## Troubleshooting

### Common Issues

**Issue**: Orders not moving between sections
**Solution**: Check API endpoints are working and database connections are active

**Issue**: Status not updating
**Solution**: Verify order status updates in database and UI refresh functions

**Issue**: Kitchen/Delivery sections empty
**Solution**: Check if orders have correct status IDs for each section

### Debug Mode

Enable debug logging:

```javascript
// Add this to your admin dashboard
window.orderFlowManager.debugMode = true;
```

## Conclusion

The order flow system provides a complete solution for managing orders from creation to delivery:

- **Order Management**: Handle new orders
- **Kitchen Management**: Track preparation process
- **Delivery Management**: Manage rider assignments
- **Real-time Updates**: Automatic UI synchronization
- **Complete Tracking**: Full audit trail of order progress

This creates an efficient, organized system for managing restaurant orders from start to finish.

---

*Last Updated: December 2024*
*Version: 1.0*
