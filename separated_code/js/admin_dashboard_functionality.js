// MoreBites Admin Dashboard JavaScript Functionality
// Extracted from Html/Admin/dashboard.html

// Global variables
let products = [];
let categories = [];
let customers = [];
let riders = [];
let orders = [];
let kitchenOrders = [];
let deliveryOrders = [];
let orderMonitoringInterval;

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    console.log('MoreBites Admin Dashboard loaded successfully');
    
    // Check if products section exists
    const productsSection = document.getElementById('products');
    const productsGrid = document.getElementById('products-grid');
    console.log('Products section exists:', !!productsSection);
    console.log('Products grid exists:', !!productsGrid);
    
    // Initialize product management functions
    initializeProductSearchAndFilter();
    
    // Load initial data
    fetchCustomers();
    fetchRiders();
    fetchProducts();
    fetchCategories();
    loadDashboardStats();
    loadRecentOrders();
    
    // Start real-time monitoring
    startOrderMonitoring();
    
    // Setup form event listeners
    setupFormEventListeners();
});

// Setup form event listeners
function setupFormEventListeners() {
    const productForm = document.getElementById('productForm');
    if (productForm) {
        productForm.addEventListener('submit', function(e) {
            e.preventDefault();
            saveProduct();
        });
        console.log('Product form event listener added');
    } else {
        console.warn('Product form not found');
    }
}

// Section Management
function showSection(sectionName) {
    // Hide all sections
    const sections = document.querySelectorAll('.content-section');
    sections.forEach(section => section.classList.remove('active'));
    
    // Remove active class from all menu items
    const menuItems = document.querySelectorAll('.menu-item');
    menuItems.forEach(item => item.classList.remove('active'));
    
    // Show selected section
    const targetSection = document.getElementById(sectionName);
    if (targetSection) {
        targetSection.classList.add('active');
    }
    
    // Add active class to clicked menu item
    const targetMenuItem = document.querySelector(`[onclick="showSection('${sectionName}')"]`);
    if (targetMenuItem) {
        targetMenuItem.classList.add('active');
    }
    
    // Load section-specific data
    switch(sectionName) {
        case 'overview':
            loadDashboardStats();
            loadRecentOrders();
            break;
        case 'orders':
            loadOrders();
            break;
        case 'kitchen':
            loadKitchenOrders();
            break;
        case 'delivery':
            loadDeliveryOrders();
            loadAvailableRiders();
            break;
        case 'products':
            fetchProducts();
            break;
        case 'customers':
            fetchCustomers();
            break;
        case 'riders':
            fetchRiders();
            break;
        case 'payments':
            loadPayments();
            break;
        case 'reports':
            loadReports();
            break;
    }
}

// Dashboard Stats
async function loadDashboardStats() {
    try {
        const response = await fetch('../../Api/Admin/dashboard_stats.php');
        const data = await response.json();
        
        if (data.success) {
            document.getElementById('todayOrders').textContent = data.data.todayOrders || 0;
            document.getElementById('todayRevenue').textContent = `₱${parseFloat(data.data.todayRevenue || 0).toFixed(2)}`;
            document.getElementById('kitchenOrders').textContent = data.data.kitchenOrders || 0;
            document.getElementById('deliveryOrders').textContent = data.data.deliveryOrders || 0;
        }
    } catch (error) {
        console.error('Error loading dashboard stats:', error);
    }
}

// Recent Orders
async function loadRecentOrders() {
    try {
        const response = await fetch('../../Api/Orders/list_orders.php?limit=10');
        const data = await response.json();
        
        if (data.success) {
            displayRecentOrders(data.data || []);
        }
    } catch (error) {
        console.error('Error loading recent orders:', error);
        document.getElementById('recentOrdersTable').innerHTML = '<tr><td colspan="6" class="text-center">Error loading orders</td></tr>';
    }
}

function displayRecentOrders(orders) {
    const tbody = document.getElementById('recentOrdersTable');
    
    if (!orders || orders.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">No recent orders</td></tr>';
        return;
    }
    
    tbody.innerHTML = orders.map(order => `
        <tr>
            <td>#${order.OrderID}</td>
            <td>${order.CustomerName || 'N/A'}</td>
            <td>${order.ItemCount || 0} items</td>
            <td>₱${parseFloat(order.TotalAmount || 0).toFixed(2)}</td>
            <td><span class="status-badge status-${order.StatusID}">${order.StatusName || 'Unknown'}</span></td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="viewOrderDetails(${order.OrderID})">
                    <i class="fas fa-eye"></i>
                </button>
                ${order.StatusID == 1 ? `<button class="btn btn-sm btn-success" onclick="sendToKitchen(${order.OrderID})">Kitchen</button>` : ''}
            </td>
        </tr>
    `).join('');
}

// Orders Management
async function loadOrders() {
    try {
        const statusFilter = document.getElementById('orderStatusFilter')?.value || '';
        const dateFilter = document.getElementById('orderDateFilter')?.value || '';
        
        let url = '../../Api/Orders/list_orders.php?';
        if (statusFilter) url += `status=${statusFilter}&`;
        if (dateFilter) url += `date=${dateFilter}&`;
        
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success) {
            displayOrders(data.data || []);
            orders = data.data || [];
        }
    } catch (error) {
        console.error('Error loading orders:', error);
    }
}

function displayOrders(orders) {
    const tbody = document.getElementById('ordersTable');
    
    if (!orders || orders.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">No orders found</td></tr>';
        return;
    }
    
    tbody.innerHTML = orders.map(order => `
        <tr>
            <td>#${order.OrderID}</td>
            <td>${order.CustomerName || 'N/A'}</td>
            <td>${order.ItemCount || 0} items</td>
            <td>₱${parseFloat(order.TotalAmount || 0).toFixed(2)}</td>
            <td><span class="status-badge status-${order.StatusID}">${order.StatusName || 'Unknown'}</span></td>
            <td>${new Date(order.OrderDate).toLocaleDateString()}</td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="viewOrderDetails(${order.OrderID})">
                    <i class="fas fa-eye"></i>
                </button>
                ${getOrderActionButtons(order)}
            </td>
        </tr>
    `).join('');
}

function getOrderActionButtons(order) {
    let buttons = '';
    
    switch(parseInt(order.StatusID)) {
        case 1: // Pending
            buttons += `<button class="btn btn-sm btn-success" onclick="sendToKitchen(${order.OrderID})">Kitchen</button>`;
            break;
        case 3: // Ready for Delivery
            buttons += `<button class="btn btn-sm btn-warning" onclick="assignRiderToDelivery(${order.OrderID})">Assign Rider</button>`;
            break;
    }
    
    return buttons;
}

// Kitchen Management
async function loadKitchenOrders() {
    try {
        const response = await fetch('../../Api/Kitchen/list_kitchen_orders.php');
        const data = await response.json();
        
        if (data.success) {
            displayKitchenOrders(data.data || []);
            kitchenOrders = data.data || [];
        }
    } catch (error) {
        console.error('Error loading kitchen orders:', error);
    }
}

function displayKitchenOrders(orders) {
    const pendingContainer = document.getElementById('pendingKitchenOrders');
    const preparingContainer = document.getElementById('preparingKitchenOrders');
    const readyContainer = document.getElementById('readyKitchenOrders');
    
    // Clear containers
    if (pendingContainer) pendingContainer.innerHTML = '';
    if (preparingContainer) preparingContainer.innerHTML = '';
    if (readyContainer) readyContainer.innerHTML = '';
    
    orders.forEach(order => {
        const orderCard = createKitchenOrderCard(order);
        
        switch(parseInt(order.StatusID)) {
            case 1:
                if (pendingContainer) pendingContainer.appendChild(orderCard);
                break;
            case 2:
                if (preparingContainer) preparingContainer.appendChild(orderCard);
                break;
            case 3:
                if (readyContainer) readyContainer.appendChild(orderCard);
                break;
        }
    });
}

function createKitchenOrderCard(order) {
    const card = document.createElement('div');
    card.className = 'order-card';
    card.innerHTML = `
        <div class="order-header">
            <span class="order-id">#${order.OrderID}</span>
            <span class="order-time">${new Date(order.OrderDate).toLocaleTimeString()}</span>
        </div>
        <div class="order-items">
            ${order.Items || 'Items loading...'}
        </div>
        <div class="order-actions">
            ${getKitchenActionButtons(order)}
        </div>
    `;
    return card;
}

function getKitchenActionButtons(order) {
    switch(parseInt(order.StatusID)) {
        case 1:
            return `<button class="btn btn-sm btn-primary" onclick="updateKitchenStatus(${order.OrderID}, 2)">Start Prep</button>`;
        case 2:
            return `<button class="btn btn-sm btn-success" onclick="updateKitchenStatus(${order.OrderID}, 3)">Mark Ready</button>`;
        case 3:
            return `<span class="status-badge status-ready">Ready for Pickup</span>`;
        default:
            return '';
    }
}

// Delivery Management
let availableRiders = [];
let currentDeliveryOrder = null;

async function loadDeliveryOrders() {
    try {
        const response = await fetch('../../Api/Delivery/list_delivery_orders.php');
        const data = await response.json();
        
        if (data.success) {
            displayDeliveryOrders(data.data || []);
            deliveryOrders = data.data || [];
            updateDeliveryStats();
        }
    } catch (error) {
        console.error('Error loading delivery orders:', error);
    }
}

async function loadAvailableRiders() {
    try {
        const response = await fetch('../../Api/Delivery/get_available_riders.php');
        const data = await response.json();
        
        if (data.success) {
            availableRiders = data.data || [];
            updateAvailableRidersCount();
        }
    } catch (error) {
        console.error('Error loading available riders:', error);
    }
}

function updateDeliveryStats() {
    const readyCount = document.getElementById('readyForDeliveryCount');
    const outCount = document.getElementById('outForDeliveryCount');
    
    if (readyCount) {
        const readyOrders = deliveryOrders.filter(order => order.StatusID === 3 || order.StatusName === 'Ready for Delivery');
        readyCount.textContent = readyOrders.length;
    }
    
    if (outCount) {
        const outOrders = deliveryOrders.filter(order => order.StatusID === 4 || order.StatusName === 'Out for Delivery');
        outCount.textContent = outOrders.length;
    }
}

function updateAvailableRidersCount() {
    const availableCount = document.getElementById('availableRidersCount');
    if (availableCount) {
        availableCount.textContent = availableRiders.length;
    }
}

function refreshDeliveryOrders() {
    loadDeliveryOrders();
    loadAvailableRiders();
}

function displayDeliveryOrders(orders) {
    const readyContainer = document.getElementById('readyForDelivery');
    const outContainer = document.getElementById('outForDelivery');
    
    // Clear containers
    if (readyContainer) readyContainer.innerHTML = '';
    if (outContainer) outContainer.innerHTML = '';
    
    // Filter orders by status
    const readyOrders = orders.filter(order => parseInt(order.StatusID) === 3);
    const outOrders = orders.filter(order => parseInt(order.StatusID) === 4);
    
    // Display ready orders
    if (readyOrders.length === 0) {
        if (readyContainer) readyContainer.innerHTML = '<div class="no-orders">No orders ready for delivery</div>';
    } else {
        readyOrders.forEach(order => {
            const orderCard = createDeliveryOrderCard(order);
            if (readyContainer) readyContainer.appendChild(orderCard);
        });
    }
    
    // Display out for delivery orders
    if (outOrders.length === 0) {
        if (outContainer) outContainer.innerHTML = '<div class="no-orders">No orders out for delivery</div>';
    } else {
        outOrders.forEach(order => {
            const orderCard = createDeliveryOrderCard(order);
            if (outContainer) outContainer.appendChild(orderCard);
        });
    }
}

function createDeliveryOrderCard(order) {
    const card = document.createElement('div');
    card.className = 'delivery-card';
    card.innerHTML = `
        <div class="delivery-header">
            <span class="order-id">#${order.OrderID}</span>
            <span class="customer-name">${order.CustomerName || 'N/A'}</span>
            <span class="order-amount">₱${parseFloat(order.TotalAmount || 0).toFixed(2)}</span>
        </div>
        <div class="delivery-info">
            <p><i class="fas fa-map-marker-alt"></i> ${order.CustomerAddress || 'Address not available'}</p>
            <p><i class="fas fa-phone"></i> ${order.CustomerPhone || 'Phone not available'}</p>
            <p><i class="fas fa-clock"></i> ${new Date(order.OrderDate).toLocaleString()}</p>
            ${order.RiderName ? `<p><i class="fas fa-motorcycle"></i> ${order.RiderName}</p>` : ''}
        </div>
        <div class="delivery-actions">
            ${getDeliveryActionButtons(order)}
        </div>
    `;
    return card;
}

function getDeliveryActionButtons(order) {
    switch(parseInt(order.StatusID)) {
        case 3:
            return `
                <button class="btn btn-sm btn-primary" onclick="openRiderSelectionModal(${order.DeliveryID || order.OrderID})">
                    <i class="fas fa-motorcycle"></i> Assign Rider
                </button>
                <button class="btn btn-sm btn-info" onclick="viewOrderDetails(${order.OrderID})">
                    <i class="fas fa-eye"></i> View Details
                </button>
            `;
        case 4:
            return `
                <span class="rider-info">Rider: ${order.RiderName || 'Unknown'}</span>
                <button class="btn btn-sm btn-success" onclick="updateDeliveryStatus(${order.DeliveryID || order.OrderID}, 5)">
                    <i class="fas fa-check"></i> Mark Delivered
                </button>
                <button class="btn btn-sm btn-info" onclick="viewOrderDetails(${order.OrderID})">
                    <i class="fas fa-eye"></i> View Details
                </button>
            `;
        default:
            return '';
    }
}

// Order Actions
async function sendToKitchen(orderId) {
    try {
        const response = await fetch('../../Api/Orders/update_order_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                OrderID: orderId,
                StatusID: 2
            })
        });
        
        const data = await response.json();
        if (data.success) {
            showNotification('Order sent to kitchen successfully!', 'success');
            loadRecentOrders();
            loadOrders();
        }
    } catch (error) {
        console.error('Error sending order to kitchen:', error);
        showNotification('Error sending order to kitchen', 'error');
    }
}

async function updateKitchenStatus(orderId, statusId) {
    try {
        const response = await fetch('../../Api/Kitchen/update_kitchen_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                OrderID: orderId,
                StatusID: statusId
            })
        });
        
        const data = await response.json();
        if (data.success) {
            showNotification('Kitchen status updated successfully!', 'success');
            loadKitchenOrders();
            loadDashboardStats();
        }
    } catch (error) {
        console.error('Error updating kitchen status:', error);
        showNotification('Error updating kitchen status', 'error');
    }
}

// Rider Selection Modal Functions
function openRiderSelectionModal(deliveryId) {
    currentDeliveryOrder = deliveryOrders.find(order => 
        (order.DeliveryID && order.DeliveryID == deliveryId) || 
        (order.OrderID && order.OrderID == deliveryId)
    );
    
    if (!currentDeliveryOrder) {
        showNotification('Order not found', 'error');
        return;
    }
    
    // Populate order info
    const orderInfoContent = document.getElementById('orderInfoContent');
    if (orderInfoContent) {
        orderInfoContent.innerHTML = `
            <div class="order-details">
                <p><strong>Order #${currentDeliveryOrder.OrderID}</strong></p>
                <p><strong>Customer:</strong> ${currentDeliveryOrder.CustomerName || 'N/A'}</p>
                <p><strong>Address:</strong> ${currentDeliveryOrder.CustomerAddress || 'N/A'}</p>
                <p><strong>Phone:</strong> ${currentDeliveryOrder.CustomerPhone || 'N/A'}</p>
                <p><strong>Amount:</strong> ₱${parseFloat(currentDeliveryOrder.TotalAmount || 0).toFixed(2)}</p>
            </div>
        `;
    }
    
    // Load and display available riders
    loadAvailableRidersForModal();
    
    // Show modal
    const modal = document.getElementById('riderSelectionModal');
    if (modal) {
        modal.style.display = 'block';
    }
}

function closeRiderModal() {
    const modal = document.getElementById('riderSelectionModal');
    if (modal) {
        modal.style.display = 'none';
    }
    currentDeliveryOrder = null;
}

async function loadAvailableRidersForModal() {
    try {
        const response = await fetch('../../Api/Delivery/get_available_riders.php');
        const data = await response.json();
        
        if (data.success) {
            displayAvailableRiders(data.data || []);
        } else {
            showNotification('Error loading available riders', 'error');
        }
    } catch (error) {
        console.error('Error loading available riders:', error);
        showNotification('Error loading available riders', 'error');
    }
}

function displayAvailableRiders(riders) {
    const ridersList = document.getElementById('availableRidersList');
    if (!ridersList) return;
    
    if (riders.length === 0) {
        ridersList.innerHTML = '<div class="no-riders">No available riders at the moment</div>';
        return;
    }
    
    ridersList.innerHTML = riders.map(rider => `
        <div class="rider-card" onclick="assignRiderToDelivery(${rider.rider_id})">
            <div class="rider-info">
                <h4>${rider.name}</h4>
                <p><i class="fas fa-phone"></i> ${rider.phone}</p>
                <p><i class="fas fa-motorcycle"></i> Current Deliveries: ${rider.current_deliveries}</p>
                <p><i class="fas fa-trophy"></i> Total Deliveries: ${rider.total_deliveries}</p>
            </div>
            <div class="rider-status ${rider.is_online ? 'online' : 'offline'}">
                ${rider.is_online ? 'Online' : 'Offline'}
            </div>
        </div>
    `).join('');
}

async function assignRiderToDelivery(riderId) {
    if (!currentDeliveryOrder) {
        showNotification('No order selected', 'error');
        return;
    }
    
    try {
        const response = await fetch('../../Api/Delivery/assign_rider.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                delivery_id: currentDeliveryOrder.DeliveryID || currentDeliveryOrder.OrderID,
                rider_id: riderId,
                notes: `Rider assigned on ${new Date().toLocaleString()}`
            })
        });
        
        const data = await response.json();
        if (data.success) {
            showNotification('Rider assigned successfully!', 'success');
            closeRiderModal();
            loadDeliveryOrders();
            loadAvailableRiders();
            loadDashboardStats();
        } else {
            showNotification(data.message || 'Error assigning rider', 'error');
        }
    } catch (error) {
        console.error('Error assigning rider:', error);
        showNotification('Error assigning rider', 'error');
    }
}

async function updateDeliveryStatus(deliveryId, statusId) {
    try {
        const response = await fetch('../../Api/Delivery/update_delivery_status.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                delivery_id: deliveryId,
                status_id: statusId,
                notes: `Status updated to ${statusId === 5 ? 'Delivered' : 'Out for Delivery'} on ${new Date().toLocaleString()}`
            })
        });
        
        const data = await response.json();
        if (data.success) {
            showNotification('Delivery status updated successfully!', 'success');
            loadDeliveryOrders();
            loadAvailableRiders();
            loadDashboardStats();
        } else {
            showNotification(data.message || 'Error updating delivery status', 'error');
        }
    } catch (error) {
        console.error('Error updating delivery status:', error);
        showNotification('Error updating delivery status', 'error');
    }
}

// Product Management
async function fetchProducts() {
    console.log('Fetching products...');
    try {
        const response = await fetch('../../Api/master_files/list_products.php');
        const data = await response.json();
        console.log('Products API response:', data);
        
        if (data.success) {
            products = data.data || [];
            console.log('Products loaded:', products.length);
            displayProducts(products);
        } else {
            console.error('Failed to fetch products:', data.message);
            displayProducts([]);
        }
    } catch (error) {
        console.error('Error fetching products:', error);
        displayProducts([]);
    }
}

function displayProducts(productsToShow) {
    const grid = document.getElementById('products-grid');
    if (!grid) {
        console.error('Products grid element not found');
        return;
    }
    
    if (!productsToShow || productsToShow.length === 0) {
        grid.innerHTML = `
            <div class="no-products">
                <i class="fas fa-pizza-slice"></i>
                <h3>No products found</h3>
                <p>Add some delicious items to your menu!</p>
                <button class="btn btn-primary" onclick="window.productManager.openAddProductModal()">
                    <i class="fas fa-plus"></i> Add First Product
                </button>
            </div>
        `;
        return;
    }
    
    grid.innerHTML = productsToShow.map(product => `
        <div class="product-card">
            <div class="product-image">
                <img src="${product.ImagePath ? '../../' + product.ImagePath : '../../images/placeholder-product.jpg'}" 
                     alt="${product.ProductName}" 
                     onerror="this.src='../../images/placeholder-product.jpg'">
            </div>
            <div class="product-info">
                <h4>${product.ProductName}</h4>
                <p class="product-description">${product.Description || 'Delicious and fresh!'}</p>
                <div class="product-details">
                    <span class="product-category">${product.CategoryName || 'Uncategorized'}</span>
                    <span class="product-size">${product.SizeName || 'Regular'}</span>
                </div>
                <div class="product-price">₱${parseFloat(product.Price || 0).toFixed(2)}</div>
                <div class="product-actions">
                    <button class="btn btn-sm btn-primary" onclick="editProduct(${product.ProductID})">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteProduct(${product.ProductID})">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

// Initialize Product Search and Filter
function initializeProductSearchAndFilter() {
    const searchInput = document.getElementById('productSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    
    if (searchInput) {
        searchInput.addEventListener('input', filterProducts);
    }
    
    if (categoryFilter) {
        categoryFilter.addEventListener('change', filterProducts);
    }
}

function searchProducts() {
    filterProducts();
}

function filterProducts() {
    const searchTerm = document.getElementById('productSearch')?.value.toLowerCase() || '';
    const categoryFilter = document.getElementById('categoryFilter')?.value || '';
    
    console.log('Filtering products:', { searchTerm, categoryFilter });
    
    let filteredProducts = products;
    
    if (searchTerm) {
        filteredProducts = filteredProducts.filter(product => 
            product.ProductName.toLowerCase().includes(searchTerm) ||
            (product.Description && product.Description.toLowerCase().includes(searchTerm))
        );
    }
    
    if (categoryFilter) {
        filteredProducts = filteredProducts.filter(product => 
            product.CategoryID == categoryFilter
        );
    }
    
    console.log('Filtered products count:', filteredProducts.length);
    displayProducts(filteredProducts);
}

// Category Management
async function fetchCategories() {
    try {
        const response = await fetch('../../Api/master_files/list_categories.php');
        const data = await response.json();
        
        if (data.success) {
            categories = data.data || [];
            populateCategoryDropdowns();
            displayCategories();
        }
    } catch (error) {
        console.error('Error fetching categories:', error);
    }
}

function populateCategoryDropdowns() {
    const selects = ['productCategory', 'categoryFilter'];
    
    selects.forEach(selectId => {
        const select = document.getElementById(selectId);
        if (select) {
            // Keep the first option and add categories
            const firstOption = select.querySelector('option');
            select.innerHTML = firstOption ? firstOption.outerHTML : '<option value="">Select Category</option>';
            
            categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category.CategoryID;
                option.textContent = category.CategoryName;
                select.appendChild(option);
            });
        }
    });
}

function displayCategories() {
    const tbody = document.getElementById('categoriesTableBody');
    if (!tbody) return;
    
    if (!categories || categories.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center">No categories found</td></tr>';
        return;
    }
    
    tbody.innerHTML = categories.map(category => `
        <tr>
            <td>${category.CategoryID}</td>
            <td>${category.CategoryName}</td>
            <td>${category.ProductCount || 0}</td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="editCategory(${category.CategoryID})">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteCategory(${category.CategoryID})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

// Customer Management
async function fetchCustomers() {
    try {
        const response = await fetch('../../Api/master_files/list_customers.php');
        const data = await response.json();
        
        if (data.success) {
            customers = data.data || [];
            displayCustomers();
        }
    } catch (error) {
        console.error('Error fetching customers:', error);
    }
}

function displayCustomers() {
    const tbody = document.getElementById('customersTable');
    if (!tbody) return;
    
    if (!customers || customers.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">No customers found</td></tr>';
        return;
    }
    
    tbody.innerHTML = customers.map(customer => `
        <tr>
            <td>${customer.CustomerID}</td>
            <td>${customer.FullName}</td>
            <td>${customer.Email || 'N/A'}</td>
            <td>${customer.Phone}</td>
            <td>${customer.Address}</td>
            <td>${customer.OrderCount || 0}</td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="viewCustomerDetails(${customer.CustomerID})">
                    <i class="fas fa-eye"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

// Rider Management
async function fetchRiders() {
    try {
        const response = await fetch('../../Api/master_files/list_riders.php');
        const data = await response.json();
        
        if (data.success) {
            riders = data.data || [];
            displayRiders();
        }
    } catch (error) {
        console.error('Error fetching riders:', error);
    }
}

function displayRiders() {
    const tbody = document.getElementById('ridersTable');
    if (!tbody) return;
    
    if (!riders || riders.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">No riders found</td></tr>';
        return;
    }
    
    tbody.innerHTML = riders.map(rider => `
        <tr>
            <td>${rider.RiderID}</td>
            <td>${rider.FullName}</td>
            <td>${rider.Phone}</td>
            <td><span class="status-badge ${rider.IsOnline ? 'status-online' : 'status-offline'}">${rider.IsOnline ? 'Online' : 'Offline'}</span></td>
            <td>${rider.CurrentOrders || 0}</td>
            <td>${rider.TotalDeliveries || 0}</td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="viewRiderDetails(${rider.RiderID})">
                    <i class="fas fa-eye"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

// Payment Management
async function loadPayments() {
    try {
        const response = await fetch('../../Api/Payment/list_payments.php');
        const data = await response.json();
        
        if (data.success) {
            displayPayments(data.data || []);
        }
    } catch (error) {
        console.error('Error loading payments:', error);
    }
}

function displayPayments(payments) {
    const tbody = document.getElementById('paymentsTable');
    if (!tbody) return;
    
    if (!payments || payments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center">No payments found</td></tr>';
        return;
    }
    
    tbody.innerHTML = payments.map(payment => `
        <tr>
            <td>${payment.PaymentID}</td>
            <td>#${payment.OrderID}</td>
            <td>${payment.CustomerName}</td>
            <td>₱${parseFloat(payment.Amount || 0).toFixed(2)}</td>
            <td>${payment.PaymentMethod}</td>
            <td><span class="status-badge ${payment.Status === 'Completed' ? 'status-completed' : 'status-pending'}">${payment.Status}</span></td>
            <td>${new Date(payment.PaymentDate).toLocaleDateString()}</td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="viewPaymentDetails(${payment.PaymentID})">
                    <i class="fas fa-eye"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

// Reports Management
async function loadReports() {
    try {
        const response = await fetch('../../Api/Reports/sales_report.php');
        const data = await response.json();
        
        if (data.success) {
            displayReports(data.data || {});
        }
    } catch (error) {
        console.error('Error loading reports:', error);
    }
}

function displayReports(reportData) {
    const container = document.getElementById('salesSummary');
    if (!container) return;
    
    container.innerHTML = `
        <div class="report-cards">
            <div class="report-card">
                <h4>Total Sales</h4>
                <p class="report-value">₱${parseFloat(reportData.totalSales || 0).toFixed(2)}</p>
            </div>
            <div class="report-card">
                <h4>Total Orders</h4>
                <p class="report-value">${reportData.totalOrders || 0}</p>
            </div>
            <div class="report-card">
                <h4>Average Order Value</h4>
                <p class="report-value">₱${parseFloat(reportData.averageOrderValue || 0).toFixed(2)}</p>
            </div>
        </div>
    `;
}

// Product Modal Management
window.productManager = {
    openAddProductModal: function() {
        console.log('Opening add product modal...');
        const modal = document.getElementById('productModal');
        if (!modal) {
            console.error('Product modal not found!');
            alert('Product modal not found!');
            return;
        }
        
        modal.classList.add('active');
        document.getElementById('productModalTitle').textContent = 'Add Product';
        document.getElementById('productForm').reset();
        document.getElementById('productForm').dataset.productId = '';
        
        // Reset image preview
        const preview = document.getElementById('previewImg');
        const placeholder = document.getElementById('uploadPlaceholder');
        if (preview) preview.style.display = 'none';
        if (placeholder) placeholder.style.display = 'flex';
        console.log('Add product modal opened successfully');
    },
    
    openAddCategoryModal: function() {
        console.log('Opening add category modal...');
        const modal = document.getElementById('categoryModal');
        if (!modal) {
            console.error('Category modal not found!');
            alert('Category modal not found!');
            return;
        }
        
        modal.classList.add('active');
        document.getElementById('categoryModalTitle').textContent = 'Add Category';
        document.getElementById('categoryForm').reset();
        console.log('Category modal opened successfully');
    },
    
    openCategoryManagement: function() {
        console.log('Opening category management modal...');
        const modal = document.getElementById('categoryManagementModal');
        if (!modal) {
            console.error('Category management modal not found!');
            alert('Category management modal not found!');
            return;
        }
        
        modal.classList.add('active');
        fetchCategories(); // Refresh categories when opening management
        console.log('Category management modal opened successfully');
    }
};

// Product CRUD Operations
async function saveProduct() {
    const form = document.getElementById('productForm');
    const formData = new FormData();
    
    const productId = form.dataset.productId;
    const isEdit = productId && productId !== '';
    
    // Get form values
    const productName = document.getElementById('productName').value;
    const productDescription = document.getElementById('productDescription').value;
    const productPrice = document.getElementById('productPrice').value;
    const productCategory = document.getElementById('productCategory').value;
    const productSize = document.getElementById('productSize').value;
    const productImage = document.getElementById('productImage').files[0];
    
    // Validation
    if (!productName || !productPrice) {
        alert('Please fill in required fields (Name and Price)');
        return;
    }
    
    // Prepare data
    const productData = {
        ProductName: productName,
        Description: productDescription,
        Price: parseFloat(productPrice),
        CategoryID: productCategory || null,
        SizeID: productSize || null
    };
    
    if (isEdit) {
        productData.ProductID = productId;
    }
    
    try {
        let response;
        
        if (productImage) {
            // Upload image first
            const imageFormData = new FormData();
            imageFormData.append('image', productImage);
            
            const imageResponse = await fetch('../../Api/master_files/upload_image.php', {
                method: 'POST',
                body: imageFormData
            });
            
            const imageData = await imageResponse.json();
            if (imageData.success) {
                productData.ImagePath = imageData.imagePath;
            }
        }
        
        // Save/Update product
        const url = isEdit ? '../../Api/master_files/update_product.php' : '../../Api/master_files/create_product.php';
        response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(productData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification(isEdit ? 'Product updated successfully!' : 'Product created successfully!', 'success');
            closeProductModal();
            fetchProducts();
            fetchCategories(); // Refresh categories in case product count changed
        } else {
            throw new Error(data.message || 'Failed to save product');
        }
    } catch (error) {
        console.error('Error saving product:', error);
        showNotification('Error saving product: ' + error.message, 'error');
    }
}

async function deleteProduct(productId) {
    if (!confirm('Are you sure you want to delete this product?')) {
        return;
    }
    
    try {
        const response = await fetch('../../Api/master_files/delete_product.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ ProductID: productId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Product deleted successfully!', 'success');
            fetchProducts();
            fetchCategories();
        } else {
            throw new Error(data.message || 'Failed to delete product');
        }
    } catch (error) {
        console.error('Error deleting product:', error);
        showNotification('Error deleting product: ' + error.message, 'error');
    }
}

// Category CRUD Operations
async function saveCategory() {
    const categoryName = document.getElementById('categoryName').value;
    
    if (!categoryName) {
        alert('Please enter a category name');
        return;
    }
    
    try {
        const response = await fetch('../../Api/master_files/create_category.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ CategoryName: categoryName })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Category created successfully!', 'success');
            closeCategoryModal();
            fetchCategories();
        } else {
            throw new Error(data.message || 'Failed to create category');
        }
    } catch (error) {
        console.error('Error creating category:', error);
        showNotification('Error creating category: ' + error.message, 'error');
    }
}

async function deleteCategory(categoryId) {
    if (!confirm('Are you sure you want to delete this category?')) {
        return;
    }
    
    try {
        const response = await fetch('../../Api/master_files/delete_category.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ CategoryID: categoryId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Category deleted successfully!', 'success');
            fetchCategories();
            fetchProducts(); // Refresh products as their category display might change
        } else {
            throw new Error(data.message || 'Failed to delete category');
        }
    } catch (error) {
        console.error('Error deleting category:', error);
        showNotification('Error deleting category: ' + error.message, 'error');
    }
}

 

// Modal Management
function closeProductModal() {
    const modal = document.getElementById('productModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

function closeCategoryModal() {
    const modal = document.getElementById('categoryModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

function closeCategoryManagementModal() {
    const modal = document.getElementById('categoryManagementModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

function closeOrderDetailsModal() {
    const modal = document.getElementById('orderDetailsModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

// Image Preview
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('previewImg');
            const placeholder = document.getElementById('uploadPlaceholder');
            
            if (preview && placeholder) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                placeholder.style.display = 'none';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Real-time Order Monitoring
function startOrderMonitoring() {
    console.log('Starting order monitoring...');
    let lastOrderCount = 0;
    
    orderMonitoringInterval = setInterval(async () => {
        try {
            const response = await fetch('../../Api/Orders/list_orders.php?status=1&limit=1');
            const data = await response.json();
            
            if (data.success && data.data && data.data.length > 0) {
                const currentOrderCount = data.data.length;
                if (currentOrderCount > lastOrderCount && lastOrderCount > 0) {
                    showNewOrderNotification(data.data[0]);
                }
                lastOrderCount = currentOrderCount;
            }
        } catch (error) {
            console.error('Error monitoring orders:', error);
        }
    }, 5000); // Check every 5 seconds
}

function stopOrderMonitoring() {
    if (orderMonitoringInterval) {
        clearInterval(orderMonitoringInterval);
        console.log('Order monitoring stopped');
    }
}

function showNewOrderNotification(order) {
    const notification = document.createElement('div');
    notification.className = 'order-notification';
    notification.innerHTML = `
        <div class="notification-header">
            <i class="fas fa-bell"></i>
            <strong>New Order Received!</strong>
        </div>
        <div class="notification-body">
            <p>Order #${order.OrderID} from ${order.CustomerName || 'Customer'}</p>
            <p>Amount: ₱${parseFloat(order.TotalAmount || 0).toFixed(2)}</p>
        </div>
    `;
    
    // Style the notification
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #28a745;
        color: white;
        padding: 15px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        z-index: 10000;
        min-width: 300px;
        animation: slideIn 0.3s ease-out;
    `;
    
    document.body.appendChild(notification);
    
    // Remove notification after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

// Notification System
function showNotification(message, type = 'info') {
    const container = document.getElementById('notificationContainer') || document.body;
    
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
    
    container.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

function getNotificationIcon(type) {
    switch(type) {
        case 'success': return 'fa-check-circle';
        case 'error': return 'fa-exclamation-circle';
        case 'warning': return 'fa-exclamation-triangle';
        default: return 'fa-info-circle';
    }
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    stopOrderMonitoring();
});

// Modal click outside to close
window.onclick = function(event) {
    const modals = ['productModal', 'categoryModal', 'categoryManagementModal', 'orderDetailsModal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (event.target === modal) {
            modal.classList.remove('active');
        }
    });
};

// Utility Functions
function viewOrderDetails(orderId) {
    // Implementation for viewing order details
    console.log('Viewing order details for:', orderId);
}

function editProduct(productId) {
    // Implementation for editing products
    console.log('Editing product:', productId);
}

function editCategory(categoryId) {
    // Implementation for editing categories
    console.log('Editing category:', categoryId);
}

function viewCustomerDetails(customerId) {
    // Implementation for viewing customer details
    console.log('Viewing customer details:', customerId);
}

function viewRiderDetails(riderId) {
    // Implementation for viewing rider details
    console.log('Viewing rider details:', riderId);
}

function viewPaymentDetails(paymentId) {
    // Implementation for viewing payment details
    console.log('Viewing payment details:', paymentId);
}

function generateReports() {
    // Implementation for generating reports
    console.log('Generating reports...');
    loadReports();
}
