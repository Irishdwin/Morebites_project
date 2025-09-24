// MoreBites Customer Dashboard JavaScript Functionality
// Extracted from Html/Customer/dashboard.html

// Global variables
let products = [];
let categories = [];
let cart = [];
let currentCustomer = null;

// Product modal variables
let currentPopupProduct = null;
let popupQuantity = 1;
let selectedPopupSize = null;
let popupAction = null; // 'addtocart' or 'buynow'

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('MoreBites Customer Dashboard loaded successfully');
    
    // Load data
    loadProductsFromAPI();
    loadCustomerFromStorage();
    loadCartFromStorage();
    updateCartDisplay();
    
    // Setup event listeners
    setupEventListeners();
});

// Load customer from localStorage
function loadCustomerFromStorage() {
    const savedCustomer = localStorage.getItem('currentCustomer');
    if (savedCustomer) {
        currentCustomer = JSON.parse(savedCustomer);
        updateCustomerDisplay();
    }
}

// Update customer display in header
function updateCustomerDisplay() {
    const customerInfo = document.getElementById('customerInfo');
    const customerName = document.getElementById('customerName');
    
    if (currentCustomer && customerInfo && customerName) {
        customerName.textContent = currentCustomer.FullName || 'Customer';
        customerInfo.style.display = 'flex';
    } else if (customerInfo && customerName) {
        customerName.textContent = 'Guest';
        customerInfo.style.display = 'flex';
    }
}

// Get current customer ID
async function getCurrentCustomerId() {
    if (currentCustomer && currentCustomer.CustomerID) {
        return currentCustomer.CustomerID;
    }
    return null;
}

// Authenticate customer
async function authenticateCustomer(customerData) {
    try {
        const response = await fetch('../../Api/Customer/customer_auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(customerData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentCustomer = data.data;
            localStorage.setItem('currentCustomer', JSON.stringify(currentCustomer));
            updateCustomerDisplay();
            return currentCustomer.CustomerID;
        } else {
            throw new Error(data.message || 'Authentication failed');
        }
    } catch (error) {
        console.error('Authentication error:', error);
        throw error;
    }
}

// Setup event listeners
function setupEventListeners() {
    // Search input
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', searchProducts);
    }
    
    // Checkout form
    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', handleCheckout);
    }
    
    // Profile hover functionality
    setupProfileHover();
    
    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            if (event.target === modal) {
                modal.classList.remove('active');
            }
        });
    });
}

// Setup profile hover functionality
function setupProfileHover() {
    const profileButton = document.getElementById('profileButton');
    const profileMenu = document.getElementById('profileMenu');
    let hoverTimeout;
    
    if (profileButton && profileMenu) {
        // Show menu on hover
        profileButton.addEventListener('mouseenter', function() {
            clearTimeout(hoverTimeout);
            profileMenu.style.display = 'block';
        });
        
        // Hide menu when mouse leaves
        profileButton.addEventListener('mouseleave', function() {
            hoverTimeout = setTimeout(() => {
                profileMenu.style.display = 'none';
            }, 200);
        });
        
        // Keep menu open when hovering over it
        profileMenu.addEventListener('mouseenter', function() {
            clearTimeout(hoverTimeout);
        });
        
        // Hide menu when mouse leaves the menu
        profileMenu.addEventListener('mouseleave', function() {
            profileMenu.style.display = 'none';
        });
    }
}

// Load products from API
async function loadProductsFromAPI() {
    try {
        console.log('Loading products from API...');
        const response = await fetch('../../Api/master_files/list_products.php');
        const data = await response.json();
        
        console.log('Products API response:', data);
        
        if (data.success) {
            products = data.data || [];
            console.log('Products loaded:', products.length);
            displayProducts(products);
            loadCategories();
        } else {
            console.error('Failed to load products:', data.message);
            showErrorMessage('Failed to load menu items. Please refresh the page.');
        }
    } catch (error) {
        console.error('Error loading products:', error);
        showErrorMessage('Error loading menu items. Please check your connection.');
    }
}

// Load categories
async function loadCategories() {
    try {
        const response = await fetch('../../Api/master_files/list_categories.php');
        const data = await response.json();
        
        if (data.success) {
            categories = data.data || [];
            displayCategories();
        } else {
            console.error('Failed to load categories:', data.message);
        }
    } catch (error) {
        console.error('Error loading categories:', error);
    }
}

// Display categories
function displayCategories() {
    const container = document.getElementById('categoryButtons');
    if (!container) return;
    
    // Keep the "All Items" button and add category buttons
    const allButton = container.querySelector('.category-btn');
    container.innerHTML = allButton ? allButton.outerHTML : `
        <button class="category-btn active" onclick="filterCategory('all')">
            <i class="fas fa-th-large"></i> All Items
        </button>
    `;
    
    categories.forEach(category => {
        const button = document.createElement('button');
        button.className = 'category-btn';
        button.onclick = () => filterCategory(category.CategoryName);
        button.innerHTML = `
            <i class="fas fa-tag"></i> ${category.CategoryName}
        `;
        container.appendChild(button);
    });
}

// Display products
function displayProducts(productsToShow) {
    const grid = document.getElementById('productsGrid');
    if (!grid) return;
    
    if (!productsToShow || productsToShow.length === 0) {
        grid.innerHTML = `
            <div class="no-products">
                <i class="fas fa-pizza-slice"></i>
                <h3>No products available</h3>
                <p>Please check back later for delicious menu items!</p>
            </div>
        `;
        return;
    }
    
    grid.innerHTML = productsToShow.map(product => `
        <div class="product-card" data-product-id="${product.ProductID}">
            <div class="product-image">
                <img src="${product.ImagePath ? '../../' + product.ImagePath : '../../images/placeholder-product.jpg'}" 
                     alt="${product.ProductName}" 
                     onerror="this.src='../../images/placeholder-product.jpg'">
                <div class="product-badge">
                    <span class="product-category">${product.CategoryName || 'Menu Item'}</span>
                </div>
            </div>
            <div class="product-info">
                <h4 class="product-name">${product.ProductName}</h4>
                <p class="product-description">${product.Description || 'Delicious and fresh!'}</p>
                <div class="product-details">
                    <span class="product-size">
                        <i class="fas fa-expand-arrows-alt"></i> ${product.SizeName || 'Regular'}
                    </span>
                </div>
                <div class="product-footer">
                    <div class="product-price">₱${parseFloat(product.Price || 0).toFixed(2)}</div>
                    <div class="product-actions">
                        <button class="btn btn-primary add-to-cart-btn" onclick="addToCart(${product.ProductID})">
                            <i class="fas fa-plus"></i> Add to Cart
                        </button>
                        <button class="btn btn-success buy-now-btn" onclick="buyNow(${product.ProductID})">
                            <i class="fas fa-bolt"></i> Buy Now
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

// Filter products by category
function filterCategory(category) {
    // Update active button
    const buttons = document.querySelectorAll('.category-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    
    const clickedButton = event ? event.target.closest('.category-btn') : 
                         document.querySelector('.category-btn');
    if (clickedButton) {
        clickedButton.classList.add('active');
    }
    
    // Filter products
    let filteredProducts = products;
    
    if (category !== 'all') {
        filteredProducts = products.filter(product => 
            product.CategoryName && product.CategoryName.toLowerCase() === category.toLowerCase()
        );
    }
    
    displayProducts(filteredProducts);
}

// Search products
function searchProducts() {
    const searchTerm = document.getElementById('searchInput')?.value.toLowerCase() || '';
    console.log('Searching for:', searchTerm);
    
    if (!searchTerm) {
        displayProducts(products);
        return;
    }
    
    const filteredProducts = products.filter(product => {
        const nameMatch = product.ProductName.toLowerCase().includes(searchTerm);
        const descriptionMatch = product.Description && 
                                product.Description.toLowerCase().includes(searchTerm);
        const categoryMatch = product.CategoryName && 
                             product.CategoryName.toLowerCase().includes(searchTerm);
        
        console.log(`Product: ${product.ProductName}, Name: ${nameMatch}, Desc: ${descriptionMatch}, Cat: ${categoryMatch}`);
        return nameMatch || descriptionMatch || categoryMatch;
    });
    
    console.log('Filtered products:', filteredProducts.length);
    displayProducts(filteredProducts);
}

// Cart Management
function addToCart(productId) {
    showProductPopup(productId, 'addtocart');
}

function buyNow(productId) {
    showProductPopup(productId, 'buynow');
}

function showProductPopup(productId, action = 'addtocart') {
    const product = products.find(p => p.ProductID == productId);
    if (!product) {
        console.error('Product not found:', productId);
        return;
    }
    
    currentPopupProduct = product;
    popupQuantity = 1;
    selectedPopupSize = null;
    popupAction = action;
    
    // For separated code, we'll use a simple alert-based modal
    const message = action === 'addtocart' 
        ? `Add "${product.ProductName}" to cart?` 
        : `Buy "${product.ProductName}" now?`;
    
    if (confirm(message)) {
        if (action === 'addtocart') {
            addToCartDirect(product);
        } else {
            buyNowDirect(product);
        }
    }
}

function addToCartDirect(product) {
    // Check if product already in cart
    const existingItem = cart.find(item => item.ProductID == product.ProductID);
    
    if (existingItem) {
        existingItem.Quantity += 1;
    } else {
        cart.push({
            ProductID: product.ProductID,
            ProductName: product.ProductName,
            Price: parseFloat(product.Price),
            Quantity: 1,
            ImagePath: product.ImagePath
        });
    }
    
    saveCartToStorage();
    updateCartDisplay();
    showAddToCartAnimation(product.ProductID);
    
    // Show success message
    showNotification(`${product.ProductName} added to cart!`, 'success');
}

function buyNowDirect(product) {
    // Add to cart first
    addToCartDirect(product);
    
    // Then redirect to checkout (simplified for separated code)
    alert('Redirecting to checkout...');
    // In real implementation, this would redirect to checkout page
}

function removeFromCart(productId) {
    cart = cart.filter(item => item.ProductID != productId);
    saveCartToStorage();
    updateCartDisplay();
}

function updateCartQuantity(productId, newQuantity) {
    if (newQuantity <= 0) {
        removeFromCart(productId);
        return;
    }
    
    const item = cart.find(item => item.ProductID == productId);
    if (item) {
        item.Quantity = parseInt(newQuantity);
        saveCartToStorage();
        updateCartDisplay();
    }
}

function clearCart() {
    cart = [];
    saveCartToStorage();
    updateCartDisplay();
}

// Cart Display
function updateCartDisplay() {
    updateCartCount();
    updateCartItems();
    updateCartSummary();
}

function updateCartCount() {
    const cartCount = document.getElementById('cartCount');
    if (cartCount) {
        const totalItems = cart.reduce((sum, item) => sum + item.Quantity, 0);
        cartCount.textContent = totalItems;
        cartCount.style.display = totalItems > 0 ? 'block' : 'none';
    }
}

function updateCartItems() {
    const cartItems = document.getElementById('cartItems');
    if (!cartItems) return;
    
    if (cart.length === 0) {
        cartItems.innerHTML = `
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <p>Your cart is empty</p>
                <p>Add some delicious items to get started!</p>
            </div>
        `;
        return;
    }
    
    cartItems.innerHTML = cart.map(item => `
        <div class="cart-item">
            <div class="item-image">
                <img src="${item.ImagePath ? '../../' + item.ImagePath : '../../images/placeholder-product.jpg'}" 
                     alt="${item.ProductName}">
            </div>
            <div class="item-details">
                <h4>${item.ProductName}</h4>
                <p class="item-price">₱${item.Price.toFixed(2)} each</p>
            </div>
            <div class="item-controls">
                <div class="quantity-controls">
                    <button onclick="updateCartQuantity(${item.ProductID}, ${item.Quantity - 1})">
                        <i class="fas fa-minus"></i>
                    </button>
                    <span class="quantity">${item.Quantity}</span>
                    <button onclick="updateCartQuantity(${item.ProductID}, ${item.Quantity + 1})">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                <button class="remove-btn" onclick="removeFromCart(${item.ProductID})">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
}

function updateCartSummary() {
    const cartSummary = document.getElementById('cartSummary');
    if (!cartSummary) return;
    
    if (cart.length === 0) {
        cartSummary.style.display = 'none';
        return;
    }
    
    cartSummary.style.display = 'block';
    
    const subtotal = cart.reduce((sum, item) => sum + (item.Price * item.Quantity), 0);
    const deliveryFee = 50; // Fixed delivery fee
    const total = subtotal + deliveryFee;
    
    document.getElementById('cartSubtotal').textContent = `₱${subtotal.toFixed(2)}`;
    document.getElementById('deliveryFee').textContent = `₱${deliveryFee.toFixed(2)}`;
    document.getElementById('cartTotal').textContent = `₱${total.toFixed(2)}`;
}

// Cart Storage
function saveCartToStorage() {
    localStorage.setItem('morebites_cart', JSON.stringify(cart));
}

function loadCartFromStorage() {
    const savedCart = localStorage.getItem('morebites_cart');
    if (savedCart) {
        cart = JSON.parse(savedCart);
    }
}

// Cart Toggle
function toggleCart() {
    const cartSidebar = document.getElementById('cartSidebar');
    const cartOverlay = document.getElementById('cartOverlay');
    
    if (cartSidebar && cartOverlay) {
        const isOpen = cartSidebar.classList.contains('active');
        
        if (isOpen) {
            cartSidebar.classList.remove('active');
            cartOverlay.classList.remove('active');
        } else {
            cartSidebar.classList.add('active');
            cartOverlay.classList.add('active');
            updateCartDisplay(); // Refresh cart display when opening
        }
    }
}

// Checkout Process
function showCheckoutForm() {
    if (cart.length === 0) {
        showNotification('Your cart is empty!', 'warning');
        return;
    }
    
    const modal = document.getElementById('checkoutModal');
    if (modal) {
        modal.classList.add('active');
        populateCheckoutSummary();
        
        // Pre-fill customer information if available
        if (currentCustomer) {
            document.getElementById('customerFullName').value = currentCustomer.FullName || '';
            document.getElementById('customerPhone').value = currentCustomer.Phone || '';
            document.getElementById('customerEmail').value = currentCustomer.Email || '';
            document.getElementById('deliveryAddress').value = currentCustomer.Address || '';
        }
    }
    
    // Close cart sidebar
    toggleCart();
}

function populateCheckoutSummary() {
    const checkoutItems = document.getElementById('checkoutItems');
    const subtotal = cart.reduce((sum, item) => sum + (item.Price * item.Quantity), 0);
    const deliveryFee = 50;
    const total = subtotal + deliveryFee;
    
    if (checkoutItems) {
        checkoutItems.innerHTML = cart.map(item => `
            <div class="checkout-item">
                <span class="item-name">${item.ProductName} x${item.Quantity}</span>
                <span class="item-total">₱${(item.Price * item.Quantity).toFixed(2)}</span>
            </div>
        `).join('');
    }
    
    document.getElementById('checkoutSubtotal').textContent = `₱${subtotal.toFixed(2)}`;
    document.getElementById('checkoutDeliveryFee').textContent = `₱${deliveryFee.toFixed(2)}`;
    document.getElementById('checkoutTotal').textContent = `₱${total.toFixed(2)}`;
}

// Handle checkout form submission
async function handleCheckout(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    // Show loading
    showLoadingOverlay(true);
    
    try {
        // Authenticate customer first
        const customerData = {
            fullName: formData.get('fullName'),
            phone: formData.get('phone'),
            email: formData.get('email') || '',
            address: formData.get('address')
        };
        
        const customerId = await authenticateCustomer(customerData);
        
        // Prepare order data
        const orderData = {
            CustomerID: customerId,
            DeliveryAddress: formData.get('address'),
            DeliveryInstructions: formData.get('instructions') || '',
            PaymentMethod: formData.get('paymentMethod'),
            Items: cart.map(item => ({
                ProductID: item.ProductID,
                Quantity: item.Quantity,
                Price: item.Price
            }))
        };
        
        // Create order
        const response = await fetch('../../Api/Orders/create_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(orderData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Order successful
            const orderId = data.orderId || data.data?.OrderID;
            showOrderConfirmation(orderId);
            clearCart();
            closeCheckoutModal();
        } else {
            throw new Error(data.message || 'Failed to place order');
        }
    } catch (error) {
        console.error('Checkout error:', error);
        showNotification('Error placing order: ' + error.message, 'error');
    } finally {
        showLoadingOverlay(false);
    }
}

// Order Confirmation
function showOrderConfirmation(orderId) {
    const modal = document.getElementById('orderConfirmationModal');
    if (modal) {
        modal.classList.add('active');
        
        const orderIdElement = document.getElementById('confirmationOrderId');
        const totalElement = document.getElementById('confirmationTotal');
        
        if (orderIdElement) {
            orderIdElement.textContent = `#${orderId}`;
        }
        
        if (totalElement) {
            const total = cart.reduce((sum, item) => sum + (item.Price * item.Quantity), 0) + 50;
            totalElement.textContent = `₱${total.toFixed(2)}`;
        }
    }
}

// Modal Management
function closeCheckoutModal() {
    const modal = document.getElementById('checkoutModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

function closeOrderConfirmationModal() {
    const modal = document.getElementById('orderConfirmationModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

// Loading Overlay
function showLoadingOverlay(show) {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.style.display = show ? 'flex' : 'none';
    }
}

// Animations
function showAddToCartAnimation(productId) {
    const productCard = document.querySelector(`[data-product-id="${productId}"]`);
    if (productCard) {
        productCard.classList.add('added-to-cart');
        setTimeout(() => {
            productCard.classList.remove('added-to-cart');
        }, 600);
    }
}

// Notifications
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas ${getNotificationIcon(type)}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Style the notification
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${getNotificationColor(type)};
        color: white;
        padding: 15px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        z-index: 10000;
        min-width: 300px;
        animation: slideInRight 0.3s ease-out;
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}

function getNotificationIcon(type) {
    switch(type) {
        case 'success': return 'fa-check-circle';
        case 'error': return 'fa-exclamation-circle';
        case 'warning': return 'fa-exclamation-triangle';
        default: return 'fa-info-circle';
    }
}

function getNotificationColor(type) {
    switch(type) {
        case 'success': return '#28a745';
        case 'error': return '#dc3545';
        case 'warning': return '#ffc107';
        default: return '#17a2b8';
    }
}

function showErrorMessage(message) {
    const grid = document.getElementById('productsGrid');
    if (grid) {
        grid.innerHTML = `
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Oops! Something went wrong</h3>
                <p>${message}</p>
                <button class="btn btn-primary" onclick="loadProductsFromAPI()">
                    <i class="fas fa-refresh"></i> Try Again
                </button>
            </div>
        `;
    }
}

// Utility Functions
function viewOrderHistory() {
    // Navigate to order history page
    window.location.href = 'order_history.html';
}

// CSS Animations (to be added to CSS)
const animationCSS = `
@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.added-to-cart {
    transform: scale(1.05);
    transition: transform 0.6s ease;
}

.product-card {
    transition: all 0.3s ease;
}

.notification {
    animation: slideInRight 0.3s ease-out;
}
`;

// Add animations to page
if (!document.getElementById('customerAnimations')) {
    const style = document.createElement('style');
    style.id = 'customerAnimations';
    style.textContent = animationCSS;
    document.head.appendChild(style);
}

// Profile Management Functions
function showMyAccount() {
    // Close the dropdown menu first
    const profileMenu = document.getElementById('profileMenu');
    if (profileMenu) {
        profileMenu.style.display = 'none';
    }
    
    // For the separated code version, we'll show customer info in an alert
    // In the full implementation, this would open a profile management modal
    if (currentCustomer) {
        alert(`My Account\n\nName: ${currentCustomer.FullName}\nEmail: ${currentCustomer.Email}\nPhone: ${currentCustomer.Phone}\nAddress: ${currentCustomer.Address}\n\nNote: Full profile management modal would open here in the complete implementation.`);
    } else {
        alert('No customer data found. Please log in first.');
    }
}

function customerLogout() {
    if (confirm('Are you sure you want to logout?')) {
        // Clear customer data
        currentCustomer = null;
        localStorage.removeItem('currentCustomer');
        sessionStorage.removeItem('currentCustomer');
        
        // Update profile display
        updateCustomerDisplay();
        
        // Clear cart
        cart = [];
        localStorage.removeItem('morebites_cart');
        updateCartDisplay();
        
        // Show notification
        showNotification('You have been logged out successfully', 'success');
        
        // Redirect to login page after a short delay
        setTimeout(() => {
            window.location.href = '../../login.html';
        }, 1500);
    }
}
