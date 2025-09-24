// Order Flow Management System
// Handles complete order flow: Order Management → Kitchen → Delivery

class OrderFlowManager {
    constructor() {
        this.orderStatuses = {
            PENDING: 1,      // New order, waiting to be sent to kitchen
            KITCHEN: 2,      // Order sent to kitchen, preparing
            READY: 3,        // Order ready for delivery
            DELIVERY: 4,     // Order assigned to rider, out for delivery
            DELIVERED: 5     // Order completed
        };
        
        this.statusLabels = {
            1: 'Pending',
            2: 'Preparing',
            3: 'Ready',
            4: 'Out for Delivery',
            5: 'Delivered'
        };
        
        this.init();
    }

    init() {
        console.log('Order Flow Manager initialized');
        this.setupEventListeners();
    }

    setupEventListeners() {
        // Add event listeners for order flow actions
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-action="send-to-kitchen"]')) {
                e.preventDefault();
                const orderId = e.target.dataset.orderId;
                this.sendToKitchen(orderId);
            }
            
            if (e.target.matches('[data-action="start-prep"]')) {
                e.preventDefault();
                const orderId = e.target.dataset.orderId;
                this.startPreparation(orderId);
            }
            
            if (e.target.matches('[data-action="mark-ready"]')) {
                e.preventDefault();
                const orderId = e.target.dataset.orderId;
                this.markReady(orderId);
            }
            
            if (e.target.matches('[data-action="assign-rider"]')) {
                e.preventDefault();
                const orderId = e.target.dataset.orderId;
                this.assignRider(orderId);
            }
        });
    }

    // Step 1: Send Order to Kitchen (from Order Management)
    async sendToKitchen(orderId) {
        try {
            console.log('OrderFlowManager.sendToKitchen called with orderId:', orderId);
            console.log('orderId type:', typeof orderId);
            console.log('orderId value:', orderId);
            
            if (!orderId) {
                throw new Error('Order ID is required');
            }
            
            this.showLoadingState('Sending order to kitchen...');

            const requestData = {
                order_id: orderId,
                status_id: this.orderStatuses.KITCHEN,
                status: 'Preparing'
            };
            
            console.log('Sending request data:', requestData);

            const response = await fetch('/new_morebites/Api/Orders/update_order_status.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(requestData)
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                this.showNotification(`Order #${orderId} sent to kitchen successfully!`, 'success');
                
                // Refresh order lists
                this.refreshOrderLists();
                
                // Update statistics
                this.updateOrderStatistics();
            } else {
                this.showNotification(data.message || 'Failed to send order to kitchen', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Send to kitchen error:', error);
            this.showNotification('Failed to send order to kitchen: ' + error.message, 'error');
        }
    }

    // Step 2: Start Preparation (in Kitchen Management)
    async startPreparation(orderId) {
        try {
            this.showLoadingState('Starting preparation...');

            const response = await fetch('/new_morebites/Api/Kitchen/start_preparation.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    orderID: orderId,
                    status: 'Preparing',
                    startTime: new Date().toISOString()
                })
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                this.showNotification(`Order #${orderId} preparation started!`, 'success');
                
                // Refresh kitchen orders
                this.refreshKitchenOrders();
                
                // Update order status in UI
                this.updateOrderStatusInUI(orderId, this.orderStatuses.KITCHEN, 'Preparing');
            } else {
                this.showNotification(data.message || 'Failed to start preparation', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Start preparation error:', error);
            this.showNotification('Failed to start preparation: ' + error.message, 'error');
        }
    }

    // Step 3: Mark Order as Ready (in Kitchen Management)
    async markReady(orderId) {
        try {
            this.showLoadingState('Marking order as ready...');

            const response = await fetch('/new_morebites/Api/Orders/update_order_status.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    order_id: orderId,
                    status_id: this.orderStatuses.READY,
                    status: 'Ready',
                    readyTime: new Date().toISOString()
                })
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                this.showNotification(`Order #${orderId} marked as ready for delivery!`, 'success');
                
                // Refresh all order lists
                this.refreshOrderLists();
                
                // Move order to delivery management
                this.moveToDeliveryManagement(orderId);
                
                // Update statistics
                this.updateOrderStatistics();
            } else {
                this.showNotification(data.message || 'Failed to mark order as ready', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Mark ready error:', error);
            this.showNotification('Failed to mark order as ready: ' + error.message, 'error');
        }
    }

    // Step 4: Assign Rider (in Delivery Management)
    async assignRider(orderId, riderId) {
        try {
            this.showLoadingState('Assigning rider...');

            const response = await fetch('/new_morebites/Api/Delivery/assign_rider.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    orderID: orderId,
                    riderID: riderId,
                    statusID: this.orderStatuses.DELIVERY,
                    status: 'Out for Delivery',
                    assignedTime: new Date().toISOString()
                })
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                this.showNotification(`Order #${orderId} assigned to rider successfully!`, 'success');
                
                // Refresh delivery orders
                this.refreshDeliveryOrders();
                
                // Update statistics
                this.updateOrderStatistics();
            } else {
                this.showNotification(data.message || 'Failed to assign rider', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Assign rider error:', error);
            this.showNotification('Failed to assign rider: ' + error.message, 'error');
        }
    }

    // Helper Methods
    refreshOrderLists() {
        // Refresh all order-related sections
        if (typeof loadOrders === 'function') loadOrders();
        if (typeof loadKitchenOrders === 'function') loadKitchenOrders();
        if (typeof loadDeliveryOrders === 'function') loadDeliveryOrders();
        if (typeof loadRecentOrders === 'function') loadRecentOrders();
    }

    refreshKitchenOrders() {
        if (typeof loadKitchenOrders === 'function') loadKitchenOrders();
    }

    refreshDeliveryOrders() {
        if (typeof loadDeliveryOrders === 'function') loadDeliveryOrders();
    }

    updateOrderStatusInUI(orderId, statusId, statusLabel) {
        // Update order status in the current view
        const statusElements = document.querySelectorAll(`[data-order-id="${orderId}"] .order-status`);
        statusElements.forEach(element => {
            element.textContent = statusLabel;
            element.className = `order-status status-${statusId}`;
        });
    }

    moveToDeliveryManagement(orderId) {
        // This will be handled by the refresh of delivery orders
        console.log(`Order #${orderId} moved to delivery management`);
    }

    updateOrderStatistics() {
        // Update dashboard statistics
        if (typeof loadDashboardStats === 'function') loadDashboardStats();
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

        // Add spin animation if not already added
        if (!document.getElementById('spinAnimation')) {
            const style = document.createElement('style');
            style.id = 'spinAnimation';
            style.textContent = `
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            `;
            document.head.appendChild(style);
        }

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

    // Get order flow status
    getOrderFlowStatus(orderId) {
        // This would typically fetch from the database
        return {
            orderId: orderId,
            currentStatus: this.orderStatuses.PENDING,
            statusLabel: this.statusLabels[this.orderStatuses.PENDING],
            nextAction: 'Send to Kitchen'
        };
    }

    // Get orders by status
    async getOrdersByStatus(statusId) {
        try {
            const response = await fetch(`/new_morebites/Api/Orders/get_orders_by_status.php?status=${statusId}`);
            const data = await response.json();
            return data.success ? data.orders : [];
        } catch (error) {
            console.error('Error fetching orders by status:', error);
            return [];
        }
    }
}

// Initialize the order flow manager
window.orderFlowManager = new OrderFlowManager();

// Override existing functions to use the new order flow manager
window.sendToKitchen = function(orderId) {
    console.log('window.sendToKitchen called with orderId:', orderId);
    console.log('orderId type:', typeof orderId);
    console.log('orderId value:', orderId);
    window.orderFlowManager.sendToKitchen(orderId);
};

window.markReady = function(orderId) {
    window.orderFlowManager.markReady(orderId);
};

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = OrderFlowManager;
}
