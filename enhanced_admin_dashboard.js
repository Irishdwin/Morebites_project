// Enhanced Admin Dashboard - Dynamic AJAX Operations
// This file enhances the admin dashboard to make all operations dynamic without page reloads

class AdminDashboardManager {
    constructor() {
        this.currentSection = 'overview';
        this.refreshInterval = null;
        this.autoRefreshEnabled = true;
        this.init();
    }

    init() {
        console.log('Enhanced Admin Dashboard Manager initialized');
        this.setupEventListeners();
        this.startAutoRefresh();
    }

    setupEventListeners() {
        // Add event listeners for dynamic operations
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-action="delete"]')) {
                e.preventDefault();
                this.handleDelete(e.target);
            }
            if (e.target.matches('[data-action="edit"]')) {
                e.preventDefault();
                this.handleEdit(e.target);
            }
            if (e.target.matches('[data-action="add"]')) {
                e.preventDefault();
                this.handleAdd(e.target);
            }
        });
    }

    startAutoRefresh() {
        if (this.autoRefreshEnabled) {
            this.refreshInterval = setInterval(() => {
                this.refreshCurrentSection();
            }, 30000); // Refresh every 30 seconds
        }
    }

    stopAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }

    refreshCurrentSection() {
        console.log('Auto-refreshing current section:', this.currentSection);
        switch (this.currentSection) {
            case 'orders':
                if (typeof loadOrders === 'function') loadOrders();
                break;
            case 'customers':
                if (typeof loadCustomers === 'function') loadCustomers();
                break;
            case 'products':
                if (typeof debouncedFetchProducts === 'function') debouncedFetchProducts();
                break;
            case 'kitchen':
                if (typeof loadKitchenOrders === 'function') loadKitchenOrders();
                break;
            case 'delivery':
                if (typeof loadDeliveryOrders === 'function') loadDeliveryOrders();
                break;
            case 'riders':
                if (typeof loadRiders === 'function') loadRiders();
                break;
        }
    }

    // Enhanced Delete Operations
    async deleteCustomer(customerID) {
        if (!confirm('Are you sure you want to delete this customer? This action cannot be undone and will remove both the customer profile and user account.')) {
            return;
        }

        try {
            // Show loading state
            this.showLoadingState('Deleting customer...');

            const response = await fetch('../../Api/master_files/delete_customer.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ customerID: customerID })
            });

            const result = await response.json();
            this.hideLoadingState();

            if (result.success) {
                // Remove from local array
                const idx = adminCustomers.findIndex(x => x.customerID === customerID);
                if (idx > -1) {
                    adminCustomers.splice(idx, 1);
                    this.renderCustomers();
                }

                // Show success notification
                this.showNotification('Customer deleted successfully', 'success');
                
                // Update statistics
                this.updateCustomerStats();
            } else {
                this.showNotification(result.message || 'Failed to delete customer', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Delete customer error:', error);
            this.showNotification('Failed to delete customer: ' + error.message, 'error');
        }
    }

    async deleteProduct(productId) {
        if (!confirm('Are you sure you want to delete this product?')) {
            return;
        }

        try {
            this.showLoadingState('Deleting product...');

            const response = await fetch('/new_morebites/Api/master_files/delete_product.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ProductID: productId })
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                // Refresh products list
                if (typeof debouncedFetchProducts === 'function') {
                    debouncedFetchProducts();
                }

                this.showNotification('Product deleted successfully', 'success');
                this.updateProductStats();
            } else {
                this.showNotification(data.message || 'Failed to delete product', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Delete product error:', error);
            this.showNotification('Failed to delete product: ' + error.message, 'error');
        }
    }

    async deleteOrder(orderId) {
        if (!confirm('Are you sure you want to delete this order?')) {
            return;
        }

        try {
            this.showLoadingState('Deleting order...');

            const response = await fetch('/new_morebites/Api/Orders/delete_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ orderID: orderId })
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                // Refresh orders list
                if (typeof loadOrders === 'function') {
                    loadOrders();
                }

                this.showNotification('Order deleted successfully', 'success');
                this.updateOrderStats();
            } else {
                this.showNotification(data.message || 'Failed to delete order', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Delete order error:', error);
            this.showNotification('Failed to delete order: ' + error.message, 'error');
        }
    }

    // Enhanced Add Operations
    async addProduct(productData) {
        try {
            this.showLoadingState('Adding product...');

            const response = await fetch('/new_morebites/Api/master_files/create_product.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(productData)
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                // Refresh products list
                if (typeof debouncedFetchProducts === 'function') {
                    debouncedFetchProducts();
                }

                this.showNotification('Product added successfully', 'success');
                this.updateProductStats();
                this.closeModal('productModal');
            } else {
                this.showNotification(data.message || 'Failed to add product', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Add product error:', error);
            this.showNotification('Failed to add product: ' + error.message, 'error');
        }
    }

    async addCategory(categoryData) {
        try {
            this.showLoadingState('Adding category...');

            const response = await fetch('/new_morebites/Api/master_files/create_category.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(categoryData)
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                // Refresh categories
                this.loadCategories();
                this.showNotification('Category added successfully', 'success');
                this.closeModal('categoryModal');
            } else {
                this.showNotification(data.message || 'Failed to add category', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Add category error:', error);
            this.showNotification('Failed to add category: ' + error.message, 'error');
        }
    }

    // Enhanced Update Operations
    async updateProduct(productId, productData) {
        try {
            this.showLoadingState('Updating product...');

            const response = await fetch('/new_morebites/Api/master_files/update_product.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ProductID: productId, ...productData })
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                // Refresh products list
                if (typeof debouncedFetchProducts === 'function') {
                    debouncedFetchProducts();
                }

                this.showNotification('Product updated successfully', 'success');
                this.closeModal('productModal');
            } else {
                this.showNotification(data.message || 'Failed to update product', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Update product error:', error);
            this.showNotification('Failed to update product: ' + error.message, 'error');
        }
    }

    async updateOrderStatus(orderId, status) {
        try {
            this.showLoadingState('Updating order status...');

            const response = await fetch('/new_morebites/Api/Orders/update_order_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ orderID: orderId, status: status })
            });

            const data = await response.json();
            this.hideLoadingState();

            if (data.success) {
                // Refresh orders list
                if (typeof loadOrders === 'function') {
                    loadOrders();
                }

                this.showNotification('Order status updated successfully', 'success');
                this.updateOrderStats();
            } else {
                this.showNotification(data.message || 'Failed to update order status', 'error');
            }
        } catch (error) {
            this.hideLoadingState();
            console.error('Update order status error:', error);
            this.showNotification('Failed to update order status: ' + error.message, 'error');
        }
    }

    // UI Helper Methods
    showLoadingState(message = 'Loading...') {
        // Create or update loading overlay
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
        // Create notification element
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

        // Set background color based on type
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

        // Animate in
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);

        // Auto remove after 5 seconds
        setTimeout(() => {
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 300);
        }, 5000);
    }

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
        }
    }

    // Statistics Update Methods
    updateCustomerStats() {
        // Update customer statistics in the overview section
        const customerCount = adminCustomers ? adminCustomers.length : 0;
        const customerStatsElement = document.querySelector('[data-stat="customers"]');
        if (customerStatsElement) {
            customerStatsElement.textContent = customerCount;
        }
    }

    updateProductStats() {
        // Update product statistics
        // This would need to be implemented based on the current product data
        console.log('Updating product statistics...');
    }

    updateOrderStats() {
        // Update order statistics
        console.log('Updating order statistics...');
    }

    // Enhanced Section Navigation
    showSection(sectionId) {
        console.log('Enhanced showSection called for:', sectionId);
        
        // Update current section
        this.currentSection = sectionId;
        
        // Hide all sections
        const sections = document.querySelectorAll('.content-section');
        sections.forEach(section => {
            section.style.display = 'none';
        });

        // Remove active class from all nav links
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.classList.remove('active');
        });

        // Show selected section
        const targetSection = document.getElementById(sectionId);
        if (targetSection) {
            targetSection.style.display = 'block';
        }

        // Add active class to clicked nav link
        const activeLink = document.querySelector(`[onclick="showSection('${sectionId}')"]`);
        if (activeLink) {
            activeLink.classList.add('active');
        }

        // Load section-specific data
        this.loadSectionData(sectionId);
    }

    loadSectionData(sectionId) {
        switch (sectionId) {
            case 'overview':
                this.loadOverviewData();
                break;
            case 'orders':
                if (typeof loadOrders === 'function') loadOrders();
                break;
            case 'customers':
                if (typeof loadCustomers === 'function') loadCustomers();
                break;
            case 'products':
                if (typeof debouncedFetchProducts === 'function') debouncedFetchProducts();
                break;
            case 'kitchen':
                if (typeof loadKitchenOrders === 'function') loadKitchenOrders();
                break;
            case 'delivery':
                if (typeof loadDeliveryOrders === 'function') loadDeliveryOrders();
                break;
            case 'riders':
                if (typeof loadRiders === 'function') loadRiders();
                break;
        }
    }

    loadOverviewData() {
        // Load overview statistics and recent data
        this.updateCustomerStats();
        this.updateProductStats();
        this.updateOrderStats();
        
        // Load recent orders
        if (typeof loadRecentOrders === 'function') {
            loadRecentOrders();
        }
    }
}

// Initialize the enhanced admin dashboard manager
window.adminDashboardManager = new AdminDashboardManager();

// Override the original showSection function
window.showSection = function(sectionId) {
    window.adminDashboardManager.showSection(sectionId);
};

// Override delete functions to use enhanced versions
window.deleteCustomer = function(customerID) {
    window.adminDashboardManager.deleteCustomer(customerID);
};

window.deleteProduct = function(productId) {
    window.adminDashboardManager.deleteProduct(productId);
};

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AdminDashboardManager;
}
