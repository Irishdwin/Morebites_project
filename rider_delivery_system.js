// Rider Delivery System
// Connects rider dashboard to delivery management system

class RiderDeliverySystem {
    constructor() {
        this.currentRider = null;
        this.availableOrders = [];
        this.assignedOrders = [];
        this.completedOrders = [];
        this.refreshInterval = null;
        this.init();
    }

    init() {
        console.log('Rider Delivery System initialized');
        this.loadRiderData();
        this.setupEventListeners();
        this.startAutoRefresh();
    }

    loadRiderData() {
        try {
            // Get rider data from localStorage/sessionStorage
            const userData = localStorage.getItem('morebites_user') || sessionStorage.getItem('morebites_user');
            
            if (userData) {
                const user = JSON.parse(userData);
                
                // Check if user is a rider (RoleID = 3)
                if (user.roleID === 3) {
                    this.currentRider = {
                        riderID: user.userID,
                        fullName: user.fullName,
                        email: user.email
                    };
                    
                    console.log('Rider data loaded:', this.currentRider);
                    this.loadAvailableOrders();
                    this.loadAssignedOrders();
                } else {
                    console.error('User is not a rider, redirecting...');
                    this.redirectToAppropriateDashboard(user.roleID);
                }
            } else {
                console.error('No user data found, redirecting to login...');
                window.location.href = '../../login.html';
            }
        } catch (error) {
            console.error('Error loading rider data:', error);
            this.showError('Failed to load rider data. Please log in again.');
        }
    }

    async loadAvailableOrders() {
        try {
            const response = await fetch('/new_morebites/Api/Rider/get_available_orders.php?status=available');
            const data = await response.json();
            
            if (data.success) {
                this.availableOrders = data.data;
                this.displayAvailableOrders();
                console.log('Available orders loaded:', this.availableOrders.length);
            } else {
                console.error('Failed to load available orders:', data.message);
                this.showError('Failed to load available orders');
            }
        } catch (error) {
            console.error('Error loading available orders:', error);
            this.showError('Failed to load available orders');
        }
    }

    async loadAssignedOrders() {
        if (!this.currentRider) return;
        
        try {
            const response = await fetch(`/new_morebites/Api/Rider/get_available_orders.php?status=assigned&rider_id=${this.currentRider.riderID}`);
            const data = await response.json();
            
            if (data.success) {
                this.assignedOrders = data.data;
                this.displayAssignedOrders();
                console.log('Assigned orders loaded:', this.assignedOrders.length);
            } else {
                console.error('Failed to load assigned orders:', data.message);
            }
        } catch (error) {
            console.error('Error loading assigned orders:', error);
        }
    }

    async loadCompletedOrders() {
        if (!this.currentRider) return;
        
        try {
            const response = await fetch(`/new_morebites/Api/Rider/get_available_orders.php?status=completed&rider_id=${this.currentRider.riderID}`);
            const data = await response.json();
            
            if (data.success) {
                this.completedOrders = data.data;
                this.displayCompletedOrders();
                console.log('Completed orders loaded:', this.completedOrders.length);
            } else {
                console.error('Failed to load completed orders:', data.message);
            }
        } catch (error) {
            console.error('Error loading completed orders:', error);
        }
    }

    displayAvailableOrders() {
        const container = document.getElementById('availableDeliveries');
        if (!container) return;

        if (this.availableOrders.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No Available Deliveries</h3>
                    <p>Check back soon for new delivery opportunities!</p>
                </div>
            `;
            return;
        }

        container.innerHTML = this.availableOrders.map(order => {
            const timeAgo = this.getTimeAgo(order.OrderDate);
            const isUrgent = timeAgo > 15; // More than 15 minutes old
            
            return `
                <div class="delivery-card ${isUrgent ? 'urgent' : ''}" data-order-id="${order.OrderID}">
                    <div class="delivery-header">
                        <div class="order-id">Order #${order.OrderID}</div>
                        <div class="delivery-time">
                            <i class="fas fa-clock"></i>
                            <span>${timeAgo} mins ago</span>
                        </div>
                    </div>
                    
                    <div class="delivery-info">
                        <div class="customer-info">
                            <i class="fas fa-user"></i>
                            <span>${order.CustomerName}</span>
                        </div>
                        <div class="delivery-address">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>${order.CustomerAddress}</span>
                        </div>
                        <div class="order-total">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>₱${order.TotalAmount.toFixed(2)}</span>
                        </div>
                        <div class="order-items">
                            <i class="fas fa-list"></i>
                            <span>${order.OrderItems}</span>
                        </div>
                    </div>
                    
                    <div class="delivery-actions">
                        <button class="btn btn-primary" onclick="riderDeliverySystem.viewOrderDetails(${order.OrderID})">
                            <i class="fas fa-eye"></i> View Details
                        </button>
                        <button class="btn btn-success" onclick="riderDeliverySystem.acceptDelivery(${order.OrderID})">
                            <i class="fas fa-check"></i> Accept Delivery
                        </button>
                    </div>
                </div>
            `;
        }).join('');
        
        // Also update the dashboard's available deliveries
        this.updateDashboardAvailableDeliveries();
    }

    displayAssignedOrders() {
        // Update the rider dashboard's currentDeliveries array and display
        if (typeof window.currentDeliveries !== 'undefined') {
            // Clear existing current deliveries and add the assigned orders
            window.currentDeliveries = this.assignedOrders.map(order => ({
                OrderID: order.OrderID,
                CustomerName: order.CustomerName || 'Customer',
                CustomerPhone: order.CustomerPhone || 'N/A',
                CustomerAddress: order.CustomerAddress || 'N/A',
                DeliveryFee: order.DeliveryFee || 50,
                Status: 'Accepted',
                PickupTime: new Date(),
                Distance: '2.5 km',
                PaymentMethod: 'Cash on Delivery'
            }));
            
            // Call the dashboard's loadCurrentDeliveries function
            if (typeof window.loadCurrentDeliveries === 'function') {
                window.loadCurrentDeliveries();
            }
        }
        
        console.log('Displaying assigned orders:', this.assignedOrders);
    }
    
    updateDashboardAvailableDeliveries() {
        // Update the rider dashboard's availableDeliveries array and display
        if (typeof window.availableDeliveries !== 'undefined') {
            // Update the available deliveries with data from API
            window.availableDeliveries = this.availableOrders.map(order => ({
                OrderID: order.OrderID,
                CustomerName: order.CustomerName || 'Customer',
                CustomerPhone: order.CustomerPhone || 'N/A',
                CustomerAddress: order.CustomerAddress || 'N/A',
                DeliveryFee: order.DeliveryFee || 50,
                OrderTime: new Date(order.OrderDate || Date.now()),
                EstimatedTime: 20,
                Distance: '2.5 km',
                PaymentMethod: 'Cash on Delivery'
            }));
            
            // Call the dashboard's loadAvailableDeliveries function
            if (typeof window.loadAvailableDeliveries === 'function') {
                window.loadAvailableDeliveries();
            }
        }
    }

    displayCompletedOrders() {
        // This would display completed orders for the rider
        // Implementation depends on the rider dashboard structure
        console.log('Displaying completed orders:', this.completedOrders);
    }

    async acceptDelivery(orderID) {
        if (!this.currentRider) {
            this.showError('Rider data not available');
            return;
        }

        try {
            this.showLoadingState('Accepting delivery...');

            const response = await fetch('/new_morebites/Api/Rider/accept_delivery.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    orderID: orderID,
                    riderID: this.currentRider.riderID,
                    acceptedTime: new Date().toISOString().slice(0, 19).replace('T', ' ')
                })
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                this.showNotification(`Delivery accepted successfully! Order #${orderID}`, 'success');
                
                // Refresh orders
                await this.loadAvailableOrders();
                await this.loadAssignedOrders();
                
                // Update rider status if needed
                this.updateRiderStatus('busy');
            } else {
                this.showNotification(data.message || 'Failed to accept delivery', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Accept delivery error:', error);
            this.showNotification('Failed to accept delivery: ' + error.message, 'error');
        }
    }

    viewOrderDetails(orderID) {
        const order = this.availableOrders.find(o => o.OrderID === orderID) || 
                     this.assignedOrders.find(o => o.OrderID === orderID);
        
        if (!order) {
            this.showError('Order details not found');
            return;
        }

        // Display order details in modal
        this.showOrderDetailsModal(order);
    }

    showOrderDetailsModal(order) {
        // Create or update order details modal
        let modal = document.getElementById('orderDetailsModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'orderDetailsModal';
            modal.className = 'modal';
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 10000;
            `;
            document.body.appendChild(modal);
        }

        modal.innerHTML = `
            <div style="background: white; border-radius: 15px; padding: 30px; max-width: 500px; width: 90%; max-height: 80vh; overflow-y: auto;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="color: #2c3e50;">Order #${order.OrderID} Details</h3>
                    <button onclick="this.closest('.modal').remove()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">&times;</button>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <strong>Customer:</strong>
                        <span>${order.CustomerName}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <strong>Phone:</strong>
                        <span>${order.CustomerPhone}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <strong>Address:</strong>
                        <span>${order.CustomerAddress}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <strong>Total:</strong>
                        <span>₱${order.TotalAmount.toFixed(2)}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <strong>Payment:</strong>
                        <span>${order.PaymentMethod || 'Cash on Delivery'}</span>
                    </div>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <strong>Order Items:</strong>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 10px;">
                        ${order.OrderItems}
                    </div>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button onclick="this.closest('.modal').remove()" style="padding: 10px 20px; border: none; border-radius: 8px; background: #6c757d; color: white; cursor: pointer;">
                        Close
                    </button>
                    ${order.StatusID === 3 ? `
                        <button onclick="riderDeliverySystem.acceptDelivery(${order.OrderID}); this.closest('.modal').remove();" 
                                style="padding: 10px 20px; border: none; border-radius: 8px; background: #28a745; color: white; cursor: pointer;">
                            Accept Delivery
                        </button>
                    ` : ''}
                </div>
            </div>
        `;

        modal.style.display = 'flex';
    }

    updateRiderStatus(status) {
        const statusElement = document.getElementById('riderStatus');
        const statusText = document.getElementById('statusText');
        
        if (statusElement && statusText) {
            if (status === 'busy') {
                statusElement.className = 'rider-status status-busy';
                statusText.textContent = 'Busy';
            } else {
                statusElement.className = 'rider-status status-available';
                statusText.textContent = 'Available';
            }
        }
    }

    startAutoRefresh() {
        // Refresh available orders every 30 seconds
        this.refreshInterval = setInterval(() => {
            this.loadAvailableOrders();
            this.loadAssignedOrders();
        }, 30000);
    }

    stopAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }

    setupEventListeners() {
        // Add event listeners for rider-specific functionality
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-action="accept-delivery"]')) {
                e.preventDefault();
                const orderId = e.target.dataset.orderId;
                this.acceptDelivery(orderId);
            }
        });
    }

    redirectToAppropriateDashboard(roleID) {
        switch (roleID) {
            case 1: // Admin
                window.location.href = '/new_morebites/Html/Admin/dashboard.html';
                break;
            case 2: // Customer
                window.location.href = '/new_morebites/Html/Customer/dashboard.html';
                break;
            default:
                window.location.href = '../../login.html';
        }
    }

    getTimeAgo(orderDate) {
        const now = new Date();
        const orderTime = new Date(orderDate);
        const diffInMinutes = Math.floor((now - orderTime) / (1000 * 60));
        return diffInMinutes;
    }

    // UI Helper Methods
    showLoadingState(message = 'Loading...') {
        let loadingOverlay = document.getElementById('loadingOverlay');
        if (!loadingOverlay) {
            loadingOverlay = document.createElement('div');
            loadingOverlay.id = 'loadingOverlay';
            loadingOverlay.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 9999;
            `;
            document.body.appendChild(loadingOverlay);
        }

        loadingOverlay.innerHTML = `
            <div style="background: white; padding: 30px; border-radius: 10px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                <div style="width: 40px; height: 40px; border: 4px solid #f3f3f3; border-top: 4px solid #667eea; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 15px;"></div>
                <p style="margin: 0; color: #333; font-size: 16px;">${message}</p>
            </div>
        `;

        loadingOverlay.style.display = 'flex';
    }

    hideLoadingState() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.style.display = 'none';
        }
    }

    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 10000;
            max-width: 400px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateX(100%);
            transition: transform 0.3s ease;
        `;

        switch (type) {
            case 'success':
                notification.style.background = '#27ae60';
                break;
            case 'error':
                notification.style.background = '#e74c3c';
                break;
            case 'warning':
                notification.style.background = '#f39c12';
                break;
            default:
                notification.style.background = '#3498db';
        }

        notification.innerHTML = `
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; cursor: pointer; margin-left: auto;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);

        setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 300);
        }, 5000);
    }

    showError(message) {
        this.showNotification(message, 'error');
    }

    showSuccess(message) {
        this.showNotification(message, 'success');
    }
}

// Initialize the rider delivery system
window.riderDeliverySystem = new RiderDeliverySystem();

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = RiderDeliverySystem;
}
