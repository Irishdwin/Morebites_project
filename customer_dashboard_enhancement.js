// Customer Dashboard Enhancement
// Ensures each customer gets their own personalized dashboard

class CustomerDashboardManager {
    constructor() {
        this.currentCustomer = null;
        this.init();
    }

    init() {
        console.log('Customer Dashboard Manager initialized');
        this.loadCustomerData();
        this.setupEventListeners();
    }

    async loadCustomerData() {
        try {
            // First, check if we have user data from login
            const userData = localStorage.getItem('morebites_user') || sessionStorage.getItem('morebites_user');
            
            if (userData) {
                const user = JSON.parse(userData);
                console.log('User data found:', user);
                
                // Check if user is a customer (RoleID = 2)
                if (user.roleID === 2) {
                    // Load customer-specific data
                    await this.loadCustomerProfile(user);
                } else {
                    console.error('User is not a customer, redirecting...');
                    this.redirectToAppropriateDashboard(user.roleID);
                    return;
                }
            } else {
                console.error('No user data found, redirecting to login...');
                window.location.href = '../../login.html';
                return;
            }
        } catch (error) {
            console.error('Error loading customer data:', error);
            this.showError('Failed to load customer data. Please log in again.');
            setTimeout(() => {
                window.location.href = '../../login.html';
            }, 2000);
        }
    }

    async loadCustomerProfile(user) {
        try {
            // Get customer data from database using user's email
            const response = await fetch('/new_morebites/Api/Customer/get_customer_profile.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    email: user.email,
                    userID: user.userID
                })
            });

            const data = await response.json();
            
            if (data.success) {
                // Store customer data
                this.currentCustomer = data.customer;
                localStorage.setItem('morebites_customer', JSON.stringify(this.currentCustomer));
                
                // Update profile display
                this.updateProfileDisplay();
                
                console.log('Customer profile loaded:', this.currentCustomer);
            } else {
                console.error('Failed to load customer profile:', data.message);
                // Fallback: use user data from login
                this.currentCustomer = {
                    FullName: user.fullName,
                    Email: user.email,
                    CustomerID: user.userID
                };
                this.updateProfileDisplay();
                console.log('Using fallback customer data:', this.currentCustomer);
            }
        } catch (error) {
            console.error('Error loading customer profile:', error);
            // Fallback: use user data from login
            this.currentCustomer = {
                FullName: user.fullName,
                Email: user.email,
                CustomerID: user.userID
            };
            this.updateProfileDisplay();
            console.log('Using fallback customer data due to error:', this.currentCustomer);
        }
    }

    updateProfileDisplay() {
        if (!this.currentCustomer) return;

        // Update profile name in header
        const profileNameElement = document.getElementById('profileName');
        if (profileNameElement) {
            profileNameElement.textContent = this.currentCustomer.FullName || 'Customer';
        }

        // Update welcome message
        const welcomeElement = document.getElementById('welcomeMessage');
        if (welcomeElement) {
            welcomeElement.textContent = `Welcome back, ${this.currentCustomer.FullName}!`;
        }

        // Update any other customer-specific displays
        this.updateCustomerSpecificElements();
    }

    updateCustomerSpecificElements() {
        // Update customer info in various parts of the dashboard
        const customerNameElements = document.querySelectorAll('.customer-name');
        customerNameElements.forEach(element => {
            element.textContent = this.currentCustomer.FullName;
        });

        const customerEmailElements = document.querySelectorAll('.customer-email');
        customerEmailElements.forEach(element => {
            element.textContent = this.currentCustomer.Email;
        });

        const customerPhoneElements = document.querySelectorAll('.customer-phone');
        customerPhoneElements.forEach(element => {
            element.textContent = this.currentCustomer.Phone;
        });

        const customerAddressElements = document.querySelectorAll('.customer-address');
        customerAddressElements.forEach(element => {
            element.textContent = this.currentCustomer.Address;
        });
    }

    redirectToAppropriateDashboard(roleID) {
        switch (roleID) {
            case 1: // Admin
                window.location.href = '/new_morebites/Html/Admin/dashboard.html';
                break;
            case 3: // Rider
                window.location.href = '/new_morebites/Html/Rider/dashboard.html';
                break;
            default:
                window.location.href = '../../login.html';
        }
    }

    setupEventListeners() {
        // Add event listeners for customer-specific functionality
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-action="update-profile"]')) {
                e.preventDefault();
                this.updateCustomerProfile();
            }
        });
    }

    async updateCustomerProfile() {
        if (!this.currentCustomer) {
            this.showError('No customer data available');
            return;
        }

        try {
            const response = await fetch('/new_morebites/Api/Customer/update_customer_profile.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.currentCustomer)
            });

            const data = await response.json();
            
            if (data.success) {
                this.showSuccess('Profile updated successfully!');
                // Reload customer data
                await this.loadCustomerProfile(JSON.parse(localStorage.getItem('morebites_user') || sessionStorage.getItem('morebites_user')));
            } else {
                this.showError(data.message || 'Failed to update profile');
            }
        } catch (error) {
            console.error('Error updating customer profile:', error);
            this.showError('Failed to update profile. Please try again.');
        }
    }

    showSuccess(message) {
        this.showNotification(message, 'success');
    }

    showError(message) {
        this.showNotification(message, 'error');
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

    // Get current customer data
    getCurrentCustomer() {
        return this.currentCustomer;
    }

    // Update customer data
    updateCustomerData(newData) {
        this.currentCustomer = { ...this.currentCustomer, ...newData };
        localStorage.setItem('morebites_customer', JSON.stringify(this.currentCustomer));
        this.updateProfileDisplay();
    }
}

// Initialize the customer dashboard manager
window.customerDashboardManager = new CustomerDashboardManager();

// Override the original loadCustomerFromStorage function
window.loadCustomerFromStorage = function() {
    // This will be handled by the CustomerDashboardManager
    console.log('Customer data loading handled by CustomerDashboardManager');
};

// Export for use in other files
if (typeof module !== 'undefined' && module.exports) {
    module.exports = CustomerDashboardManager;
}
