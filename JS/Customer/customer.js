// MoreBites Customer JavaScript Module
class CustomerManager {
    constructor() {
        this.cart = this.loadCart();
        this.customerId = this.getCurrentCustomerId();
        this.products = [];
        this.categories = [];
        this.currentOrder = null;
    }

    // Cart Management
    loadCart() {
        const saved = localStorage.getItem('morebites_cart');
        return saved ? JSON.parse(saved) : [];
    }

    saveCart() {
        localStorage.setItem('morebites_cart', JSON.stringify(this.cart));
    }

    addToCart(product, size, quantity = 1) {
        const cartItem = {
            productId: product.ProductID,
            productName: product.ProductName,
            price: product.Price,
            size: size,
            quantity: quantity,
            image: product.ImagePath || '../../images/placeholder-product.jpg'
        };

        const existingItem = this.cart.find(item => 
            item.productId === cartItem.productId && item.size === cartItem.size
        );

        if (existingItem) {
            existingItem.quantity += quantity;
        } else {
            this.cart.push(cartItem);
        }

        this.saveCart();
        this.updateCartDisplay();
        this.showNotification('Item added to cart!', 'success');
    }

    removeFromCart(index) {
        this.cart.splice(index, 1);
        this.saveCart();
        this.updateCartDisplay();
        this.showNotification('Item removed from cart', 'info');
    }

    updateCartQuantity(index, quantity) {
        if (quantity <= 0) {
            this.removeFromCart(index);
        } else {
            this.cart[index].quantity = quantity;
            this.saveCart();
            this.updateCartDisplay();
        }
    }

    clearCart() {
        this.cart = [];
        this.saveCart();
        this.updateCartDisplay();
    }

    // Product Management
    async loadProducts() {
        try {
            const response = await fetch('../../Api/master_files/list_products.php');
            const data = await response.json();
            
            if (data.success) {
                this.products = data.data || [];
                this.displayProducts();
            } else {
                this.showError('Failed to load products');
            }
        } catch (error) {
            console.error('Error loading products:', error);
            this.showError('Error loading products');
        }
    }

    async loadCategories() {
        try {
            const response = await fetch('../../Api/master_files/list_categories.php');
            const data = await response.json();
            
            if (data.success) {
                this.categories = data.data || [];
                this.displayCategories();
            }
        } catch (error) {
            console.error('Error loading categories:', error);
        }
    }

    displayProducts(products = this.products) {
        const container = document.getElementById('productsGrid');
        if (!container) return;

        if (products.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-pizza-slice"></i>
                    <h3>No products available</h3>
                    <p>Please check back later for our delicious menu!</p>
                </div>
            `;
            return;
        }

        container.innerHTML = products.map(product => {
            const isPizza = (product.CategoryName || '').toLowerCase() === 'pizza' ||
                            (product.ProductName || '').toLowerCase().includes('pizza');

            // Group variants (same name/category) to build size selector for pizzas
            let sizeSelectorHtml = '';
            let priceHtml = `₱${product.Price?.toFixed(2) || '0.00'}`;
            if (isPizza) {
                const variants = this.products.filter(p => 
                    (p.ProductName || '').toLowerCase() === (product.ProductName || '').toLowerCase() &&
                    (p.CategoryName || '') === (product.CategoryName || '')
                );

                if (variants.length > 0) {
                    const selectId = `size-${product.ProductID}`;
                    sizeSelectorHtml = `
                        <label class="size-label" for="${selectId}">Size</label>
                        <select class="size-select" id="${selectId}">
                            ${variants.map(v => `
                                <option value="${v.ProductID}|${v.Price}" ${v.ProductID === product.ProductID ? 'selected' : ''}>
                                    ${v.SizeName || 'Regular'} - ₱${parseFloat(v.Price || 0).toFixed(2)}
                                </option>
                            `).join('')}
                        </select>`;

                    // Display price of selected variant by default (base product)
                    priceHtml = `₱${parseFloat(product.Price || 0).toFixed(2)}`;
                }
            }

            return `
            <div class="product-card" data-product-id="${product.ProductID}">
                <div class="product-image">
                    <img src="${product.ImagePath || '../../images/placeholder-product.jpg'}" 
                         alt="${product.ProductName}" 
                         onerror="this.src='../../images/placeholder-product.jpg'">
                </div>
                <div class="product-info">
                    <h3 class="product-name">${product.ProductName}</h3>
                    <p class="product-description">${product.Description || ''}</p>
                    <div class="product-details">
                        <span class="product-category">${product.CategoryName || 'Uncategorized'}</span>
                        <span class="product-size">${product.SizeName || 'Regular'}</span>
                    </div>
                    <div class="product-price">${priceHtml}</div>
                    <div class="product-actions">
                        ${sizeSelectorHtml}
                        <div class="quantity-controls">
                            <button class="qty-btn" onclick="customerManager.decreaseQuantity(${product.ProductID})">-</button>
                            <input type="number" class="qty-input" id="qty-${product.ProductID}" value="1" min="1" max="10">
                            <button class="qty-btn" onclick="customerManager.increaseQuantity(${product.ProductID})">+</button>
                        </div>
                        <button class="add-to-cart-btn" onclick="customerManager.addToCartFromProduct(${product.ProductID})">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    displayCategories() {
        const container = document.getElementById('categoriesContainer');
        if (!container) return;

        container.innerHTML = `
            <button class="category-btn active" data-category="all">All Items</button>
            ${this.categories.map(category => `
                <button class="category-btn" data-category="${category.CategoryID}">
                    ${category.CategoryName}
                </button>
            `).join('')}
        `;

        // Add event listeners
        container.querySelectorAll('.category-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                container.querySelectorAll('.category-btn').forEach(b => b.classList.remove('active'));
                e.target.classList.add('active');
                this.filterProductsByCategory(e.target.dataset.category);
            });
        });
    }

    filterProductsByCategory(categoryId) {
        if (categoryId === 'all') {
            this.displayProducts();
        } else {
            const filtered = this.products.filter(product => product.CategoryID == categoryId);
            this.displayProducts(filtered);
        }
    }

    // Cart Display
    updateCartDisplay() {
        const cartCount = document.getElementById('cartCount');
        const cartTotal = document.getElementById('cartTotal');
        const cartItems = document.getElementById('cartItems');

        if (cartCount) {
            cartCount.textContent = this.cart.reduce((sum, item) => sum + item.quantity, 0);
        }

        if (cartTotal) {
            const total = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            cartTotal.textContent = `₱${total.toFixed(2)}`;
        }

        if (cartItems) {
            this.displayCartItems();
        }
    }

    displayCartItems() {
        const container = document.getElementById('cartItems');
        if (!container) return;

        if (this.cart.length === 0) {
            container.innerHTML = `
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <p>Your cart is empty</p>
                </div>
            `;
            return;
        }

        container.innerHTML = this.cart.map((item, index) => `
            <div class="cart-item">
                <img src="${item.image}" alt="${item.productName}" class="cart-item-image">
                <div class="cart-item-info">
                    <h4>${item.productName}</h4>
                    <p>Size: ${item.size}</p>
                    <p>₱${item.price.toFixed(2)} each</p>
                </div>
                <div class="cart-item-controls">
                    <button class="qty-btn" onclick="customerManager.updateCartQuantity(${index}, ${item.quantity - 1})">-</button>
                    <span class="qty-display">${item.quantity}</span>
                    <button class="qty-btn" onclick="customerManager.updateCartQuantity(${index}, ${item.quantity + 1})">+</button>
                    <button class="remove-btn" onclick="customerManager.removeFromCart(${index})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <div class="cart-item-total">
                    ₱${(item.price * item.quantity).toFixed(2)}
                </div>
            </div>
        `).join('');
    }

    // Order Management
    async placeOrder(orderData) {
        try {
            const orderPayload = {
                CustomerID: this.customerId,
                OrderItems: this.cart.map(item => ({
                    ProductID: item.productId,
                    Quantity: item.quantity,
                    Price: item.price
                })),
                DeliveryAddress: orderData.address,
                ContactNumber: orderData.contact,
                PaymentMethod: orderData.paymentMethod,
                SpecialInstructions: orderData.instructions || ''
            };

            const response = await fetch('../../Api/Orders/create_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(orderPayload)
            });

            const data = await response.json();
            
            if (data.success) {
                this.currentOrder = data.data;
                this.clearCart();
                this.showNotification('Order placed successfully!', 'success');
                return data.data;
            } else {
                this.showError('Failed to place order: ' + data.message);
                return null;
            }
        } catch (error) {
            console.error('Error placing order:', error);
            this.showError('Error placing order. Please try again.');
            return null;
        }
    }

    async loadOrderHistory() {
        try {
            const response = await fetch(`../../Api/Orders/list_orders.php?customer_id=${this.customerId}`);
            const data = await response.json();
            
            if (data.success) {
                return data.data || [];
            } else {
                this.showError('Failed to load order history');
                return [];
            }
        } catch (error) {
            console.error('Error loading order history:', error);
            this.showError('Error loading order history');
            return [];
        }
    }

    // Utility Functions
    getCurrentCustomerId() {
        return localStorage.getItem('customerId') || sessionStorage.getItem('customerId');
    }

    addToCartFromProduct(productId) {
        const product = this.products.find(p => p.ProductID == productId);
        if (!product) return;

        const sizeSelect = document.getElementById(`size-${productId}`);
        const qtyInput = document.getElementById(`qty-${productId}`);
        const quantity = qtyInput ? parseInt(qtyInput.value) : 1;

        // If size dropdown contains variant mapping (value "ProductID|Price"), use the selected variant
        if (sizeSelect && sizeSelect.value.includes('|')) {
            const [variantIdStr, variantPriceStr] = sizeSelect.value.split('|');
            const variantId = parseInt(variantIdStr);
            const variant = this.products.find(p => p.ProductID == variantId) || product;
            const sizeName = variant.SizeName || 'Regular';
            const imagePath = variant.ImagePath || product.ImagePath;

            const cartItem = {
                productId: variant.ProductID,
                productName: `${product.ProductName} (${sizeName})`,
                price: parseFloat(variantPriceStr || variant.Price || product.Price),
                size: sizeName,
                quantity: quantity,
                image: imagePath || '../../images/placeholder-product.jpg'
            };

            const existing = this.cart.find(i => i.productId == cartItem.productId);
            if (existing) {
                existing.quantity += quantity;
            } else {
                this.cart.push(cartItem);
            }
            this.saveCart();
            this.updateCartDisplay();
            this.showNotification(`${cartItem.productName} added to cart!`, 'success');
            return;
        }

        // Fallback to generic size handling
        const size = sizeSelect ? sizeSelect.value : 'regular';
        this.addToCart(product, size, quantity);
    }

    increaseQuantity(productId) {
        const qtyInput = document.getElementById(`qty-${productId}`);
        if (qtyInput) {
            const current = parseInt(qtyInput.value);
            if (current < 10) {
                qtyInput.value = current + 1;
            }
        }
    }

    decreaseQuantity(productId) {
        const qtyInput = document.getElementById(`qty-${productId}`);
        if (qtyInput) {
            const current = parseInt(qtyInput.value);
            if (current > 1) {
                qtyInput.value = current - 1;
            }
        }
    }

    // UI Helpers
    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        `;

        // Add to page
        document.body.appendChild(notification);

        // Show notification
        setTimeout(() => notification.classList.add('show'), 100);

        // Remove after 3 seconds
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    showError(message) {
        this.showNotification(message, 'error');
    }

    // Search functionality
    searchProducts(query) {
        const filtered = this.products.filter(product => 
            product.ProductName.toLowerCase().includes(query.toLowerCase()) ||
            product.Description?.toLowerCase().includes(query.toLowerCase())
        );
        this.displayProducts(filtered);
    }

    // Initialize
    init() {
        this.updateCartDisplay();
        this.loadProducts();
        this.loadCategories();
    }
}

// Global instance
const customerManager = new CustomerManager();

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    customerManager.init();
});

// Export for use in other files
window.CustomerManager = CustomerManager;
window.customerManager = customerManager;
