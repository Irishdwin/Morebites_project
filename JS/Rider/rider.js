// MoreBites Rider JavaScript Module
class RiderManager {
    constructor() {
        this.riderId = this.getCurrentRiderId();
        this.availableDeliveries = [];
        this.currentDeliveries = [];
        this.isOnline = true;
        this.stats = {
            availableDeliveries: 0,
            currentDeliveries: 0,
            completedToday: 0,
            earningsToday: 0
        };
    }

    // Initialize
    init() {
        if (!this.riderId) {
            alert('Please login as a rider');
            window.location.href = '../login_signup/signup.html';
            return;
        }
        
        this.loadDashboardData();
        this.setupEventListeners();
        
        // Auto-refresh every 30 seconds
        setInterval(() => this.loadDashboardData(), 30000);
    }

    setupEventListeners() {
        // Status toggle
        const statusToggle = document.getElementById('statusToggle');
        if (statusToggle) {
            statusToggle.addEventListener('click', () => this.toggleStatus());
        }
    }

    // Status Management
    toggleStatus() {
        this.isOnline = !this.isOnline;
        const toggle = document.getElementById('statusToggle');
        
        if (this.isOnline) {
            toggle.className = 'status-toggle status-online';
            toggle.innerHTML = '<i class="fas fa-circle"></i> Online';
        } else {
            toggle.className = 'status-toggle status-offline';
            toggle.innerHTML = '<i class="fas fa-circle"></i> Offline';
        }
        
        this.updateRiderStatus();
    }

    async updateRiderStatus() {
        try {
            await fetch('../../Api/Rider/update_rider_status.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    RiderID: this.riderId,
                    IsOnline: this.isOnline ? 1 : 0
                })
            });
        } catch (error) {
            console.error('Error updating rider status:', error);
        }
    }

    // Data Loading
    async loadDashboardData() {
        if (!this.isOnline) return;
        
        await Promise.all([
            this.loadAvailableDeliveries(),
            this.loadCurrentDeliveries(),
            this.loadRiderStats()
        ]);
    }

    async loadAvailableDeliveries() {
        try {
            const response = await fetch('../../Api/Delivery/list_delivery_orders.php?status=3');
            const data = await response.json();
            
            if (data.success) {
                this.availableDeliveries = data.data || [];
                this.renderAvailableDeliveries();
            } else {
                console.error('Failed to load available deliveries:', data.message);
            }
        } catch (error) {
            console.error('Error loading available deliveries:', error);
        }
    }

    async loadCurrentDeliveries() {
        try {
            const response = await fetch(`../../Api/Delivery/list_delivery_orders.php?rider_id=${this.riderId}&status=4`);
            const data = await response.json();
            
            if (data.success) {
                this.currentDeliveries = data.data || [];
                this.renderCurrentDeliveries();
            } else {
                console.error('Failed to load current deliveries:', data.message);
            }
        } catch (error) {
            console.error('Error loading current deliveries:', error);
        }
    }

    async loadRiderStats() {
        try {
            const response = await fetch(`../../Api/Rider/rider_stats.php?rider_id=${this.riderId}`);
            const data = await response.json();
            
            if (data.success) {
                this.stats = data.data;
                this.updateStats();
            }
        } catch (error) {
            console.error('Error loading rider stats:', error);
        }
    }

    // UI Updates
    updateStats() {
        document.getElementById('availableDeliveries').textContent = this.stats.availableDeliveries || 0;
        document.getElementById('currentDeliveries').textContent = this.stats.currentDeliveries || 0;
        document.getElementById('completedToday').textContent = this.stats.completedToday || 0;
        document.getElementById('earningsToday').textContent = `₱${(this.stats.earningsToday || 0).toFixed(2)}`;
    }

    renderAvailableDeliveries() {
        const container = document.getElementById('availableDeliveriesList');
        
        if (this.availableDeliveries.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-motorcycle"></i>
                    <h4>No available deliveries</h4>
                    <p>Check back later for new delivery opportunities</p>
                </div>
            `;
            return;
        }

        // Sort by priority and time
        this.availableDeliveries.sort((a, b) => {
            const aTime = new Date(a.OrderDate);
            const bTime = new Date(b.OrderDate);
            const now = new Date();
            const aMinutesAgo = (now - aTime) / (1000 * 60);
            const bMinutesAgo = (now - bTime) / (1000 * 60);
            
            if (aMinutesAgo > 30 && bMinutesAgo <= 30) return -1;
            if (aMinutesAgo <= 30 && bMinutesAgo > 30) return 1;
            return aTime - bTime;
        });

        container.innerHTML = this.availableDeliveries.map(delivery => `
            <div class="delivery-card ${this.isUrgent(delivery) ? 'urgent' : ''}" data-order-id="${delivery.OrderID}">
                <div class="delivery-header">
                    <div>
                        <h4>Order #${delivery.OrderID}</h4>
                        <div class="priority-badge priority-${this.getPriority(delivery)}">
                            ${this.getPriorityText(delivery)}
                        </div>
                    </div>
                    <span class="delivery-amount">₱${delivery.TotalAmount?.toFixed(2) || '0.00'}</span>
                </div>
                <div class="delivery-details">
                    <p><i class="fas fa-map-marker-alt"></i> ${delivery.DeliveryAddress}</p>
                    <p><i class="fas fa-phone"></i> ${delivery.ContactNumber}</p>
                    <p><i class="fas fa-clock"></i> ${this.formatTime(delivery.OrderDate)}</p>
                    <p><i class="fas fa-route"></i> Distance: ${delivery.Distance || 'Unknown'}</p>
                </div>
                <div class="delivery-actions">
                    <button class="btn btn-primary" onclick="riderManager.acceptDelivery(${delivery.OrderID})">
                        <i class="fas fa-hand-paper"></i> Accept Delivery
                    </button>
                    <button class="btn btn-secondary" onclick="riderManager.viewDeliveryDetails(${delivery.OrderID})">
                        <i class="fas fa-eye"></i> Details
                    </button>
                </div>
            </div>
        `).join('');
    }

    renderCurrentDeliveries() {
        const container = document.getElementById('currentDeliveriesList');
        
        if (this.currentDeliveries.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-motorcycle"></i>
                    <h4>No current deliveries</h4>
                    <p>You don't have any active deliveries at the moment</p>
                </div>
            `;
            return;
        }

        container.innerHTML = this.currentDeliveries.map(delivery => `
            <div class="delivery-card current">
                <div class="delivery-header">
                    <div>
                        <h4>Order #${delivery.OrderID}</h4>
                        <span class="delivery-status">Out for Delivery</span>
                    </div>
                    <span class="delivery-amount">₱${delivery.TotalAmount?.toFixed(2) || '0.00'}</span>
                </div>
                <div class="delivery-details">
                    <p><i class="fas fa-map-marker-alt"></i> ${delivery.DeliveryAddress}</p>
                    <p><i class="fas fa-phone"></i> ${delivery.ContactNumber}</p>
                    <p><i class="fas fa-clock"></i> Started: ${this.formatTime(delivery.StartTime)}</p>
                    <p><i class="fas fa-route"></i> Distance: ${delivery.Distance || 'Unknown'}</p>
                </div>
                <div class="delivery-actions">
                    <button class="btn btn-success" onclick="riderManager.markDelivered(${delivery.OrderID})">
                        <i class="fas fa-check"></i> Mark Delivered
                    </button>
                    <button class="btn btn-secondary" onclick="riderManager.viewDeliveryDetails(${delivery.OrderID})">
                        <i class="fas fa-eye"></i> View Details
                    </button>
                    <button class="btn btn-warning" onclick="riderManager.contactCustomer(${delivery.OrderID})">
                        <i class="fas fa-phone"></i> Contact
                    </button>
                </div>
            </div>
        `).join('');
    }

    // Delivery Actions
    async acceptDelivery(orderId) {
        if (!confirm('Accept this delivery assignment?')) return;

        try {
            const response = await fetch('../../Api/Delivery/assign_rider.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    OrderID: orderId,
                    RiderID: this.riderId
                })
            });

            const data = await response.json();
            if (data.success) {
                this.showNotification('Delivery accepted successfully!', 'success');
                this.loadDashboardData();
            } else {
                alert('Failed to accept delivery: ' + data.message);
            }
        } catch (error) {
            console.error('Error accepting delivery:', error);
            alert('Error accepting delivery. Please try again.');
        }
    }

    async markDelivered(orderId) {
        if (!confirm('Mark this delivery as completed?')) return;

        try {
            const response = await fetch('../../Api/Delivery/update_delivery_status.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    OrderID: orderId,
                    StatusID: 5 // Delivered
                })
            });

            const data = await response.json();
            if (data.success) {
                this.showNotification('Delivery marked as completed!', 'success');
                this.loadDashboardData();
            } else {
                alert('Failed to mark delivery as completed: ' + data.message);
            }
        } catch (error) {
            console.error('Error marking delivery as completed:', error);
            alert('Error marking delivery as completed. Please try again.');
        }
    }

    viewDeliveryDetails(orderId) {
        const delivery = [...this.availableDeliveries, ...this.currentDeliveries].find(d => d.OrderID == orderId);
        if (delivery) {
            const items = delivery.OrderItems?.map(item => 
                `• ${item.Quantity}x ${item.ProductName} (${item.SizeName}) - ₱${(item.Price * item.Quantity).toFixed(2)}`
            ).join('\n') || 'No items';
            
            alert(`Delivery Details:\n\nOrder ID: ${delivery.OrderID}\nAddress: ${delivery.DeliveryAddress}\nContact: ${delivery.ContactNumber}\nAmount: ₱${delivery.TotalAmount?.toFixed(2)}\n\nItems:\n${items}`);
        }
    }

    contactCustomer(orderId) {
        const delivery = [...this.availableDeliveries, ...this.currentDeliveries].find(d => d.OrderID == orderId);
        if (delivery && delivery.ContactNumber) {
            window.open(`tel:${delivery.ContactNumber}`);
        }
    }

    // Utility Functions
    getCurrentRiderId() {
        return localStorage.getItem('riderId') || sessionStorage.getItem('riderId');
    }

    getPriority(delivery) {
        const orderTime = new Date(delivery.OrderDate);
        const now = new Date();
        const minutesAgo = (now - orderTime) / (1000 * 60);

        if (minutesAgo > 30) return 'high';
        if (minutesAgo > 15) return 'medium';
        return 'low';
    }

    getPriorityText(delivery) {
        const priority = this.getPriority(delivery);
        const texts = {
            high: 'URGENT',
            medium: 'HIGH',
            low: 'NORMAL'
        };
        return texts[priority];
    }

    isUrgent(delivery) {
        const orderTime = new Date(delivery.OrderDate);
        const now = new Date();
        const minutesAgo = (now - orderTime) / (1000 * 60);
        return minutesAgo > 30;
    }

    formatTime(dateString) {
        const date = new Date(dateString);
        return date.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    }

    showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        `;

        document.body.appendChild(notification);
        setTimeout(() => notification.classList.add('show'), 100);
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
}

// Global instance
const riderManager = new RiderManager();

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    riderManager.init();
});

// Export for use in other files
window.RiderManager = RiderManager;
window.riderManager = riderManager;
