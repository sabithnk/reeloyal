// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const orderInfo = document.getElementById('order-info');
const shippingInfo = document.getElementById('shipping-info');
const storeInfo = document.getElementById('store-info');
const orderItems = document.getElementById('order-items');
const orderSummary = document.getElementById('order-summary');
const printBtn = document.getElementById('print-order');
const cancelBtn = document.getElementById('cancel-order');

// Utility Functions
const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(price);
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// API Functions
const fetchOrderDetails = async (orderId) => {
    try {
        const response = await fetch(`${API_BASE_URL}/orders/${orderId}`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching order details:', error);
        return null;
    }
};

const cancelOrder = async (orderId) => {
    try {
        const response = await fetch(`${API_BASE_URL}/orders/${orderId}/cancel`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        return response.ok;
    } catch (error) {
        console.error('Error canceling order:', error);
        return false;
    }
};

// Render Functions
const renderOrderInfo = (order) => {
    return `
        <div class="info-group">
            <h3>Order Information</h3>
            <div class="info-row">
                <span class="label">Order Number:</span>
                <span class="value">${order.order_number}</span>
            </div>
            <div class="info-row">
                <span class="label">Date:</span>
                <span class="value">${formatDate(order.created_at)}</span>
            </div>
            <div class="info-row">
                <span class="label">Status:</span>
                <span class="value status-badge ${order.status.toLowerCase()}">${order.status}</span>
            </div>
            <div class="info-row">
                <span class="label">Payment Status:</span>
                <span class="value status-badge ${order.payment_status.toLowerCase()}">${order.payment_status}</span>
            </div>
            <div class="info-row">
                <span class="label">Payment Method:</span>
                <span class="value">${order.payment_method}</span>
            </div>
            <div class="info-row">
                <span class="label">Shipping Method:</span>
                <span class="value">${order.shipping_method}</span>
            </div>
        </div>
    `;
};

const renderShippingInfo = (shipping) => {
    return `
        <div class="info-group">
            <h3>Shipping Information</h3>
            <div class="info-row">
                <span class="label">Name:</span>
                <span class="value">${shipping.full_name}</span>
            </div>
            <div class="info-row">
                <span class="label">Address:</span>
                <span class="value">${shipping.address}</span>
            </div>
            <div class="info-row">
                <span class="label">City:</span>
                <span class="value">${shipping.city}</span>
            </div>
            <div class="info-row">
                <span class="label">State:</span>
                <span class="value">${shipping.state}</span>
            </div>
            <div class="info-row">
                <span class="label">ZIP Code:</span>
                <span class="value">${shipping.zip_code}</span>
            </div>
            <div class="info-row">
                <span class="label">Phone:</span>
                <span class="value">${shipping.phone}</span>
            </div>
        </div>
    `;
};

const renderStoreInfo = (store) => {
    return `
        <div class="info-group">
            <h3>Store Information</h3>
            <div class="store-header">
                <img src="${store.logo || '/images/store-placeholder.png'}" alt="${store.name}">
                <h4>${store.name}</h4>
            </div>
            <div class="info-row">
                <span class="label">Address:</span>
                <span class="value">${store.address}</span>
            </div>
            <div class="info-row">
                <span class="label">Phone:</span>
                <span class="value">${store.phone}</span>
            </div>
            <div class="info-row">
                <span class="label">Email:</span>
                <span class="value">${store.email}</span>
            </div>
        </div>
    `;
};

const renderOrderItems = (items) => {
    return items.map(item => `
        <div class="order-item">
            <img src="${item.image || '/images/product-placeholder.png'}" alt="${item.name}">
            <div class="item-details">
                <h4>${item.name}</h4>
                <p class="item-price">
                    ${item.sale_price ? `<span class="original-price">${formatPrice(item.price)}</span>` : ''}
                    <span class="current-price">${formatPrice(item.sale_price || item.price)}</span>
                </p>
                <p class="item-quantity">Quantity: ${item.quantity}</p>
            </div>
            <div class="item-total">
                ${formatPrice((item.sale_price || item.price) * item.quantity)}
            </div>
        </div>
    `).join('');
};

const renderOrderSummary = (totals) => {
    return `
        <div class="summary-group">
            <div class="summary-row">
                <span class="label">Subtotal:</span>
                <span class="value">${formatPrice(totals.subtotal)}</span>
            </div>
            <div class="summary-row">
                <span class="label">Shipping:</span>
                <span class="value">${formatPrice(totals.shipping)}</span>
            </div>
            <div class="summary-row">
                <span class="label">Tax:</span>
                <span class="value">${formatPrice(totals.tax)}</span>
            </div>
            <div class="summary-row total">
                <span class="label">Total:</span>
                <span class="value">${formatPrice(totals.total)}</span>
            </div>
        </div>
    `;
};

// Event Handlers
const handlePrint = () => {
    window.print();
};

const handleCancel = async () => {
    if (!confirm('Are you sure you want to cancel this order?')) return;

    const orderId = window.location.pathname.split('/').pop();
    const success = await cancelOrder(orderId);
    
    if (success) {
        window.location.reload();
    } else {
        alert('Failed to cancel order. Please try again.');
    }
};

// Load Functions
const loadOrderDetails = async () => {
    const orderId = window.location.pathname.split('/').pop();
    const order = await fetchOrderDetails(orderId);
    
    if (order) {
        orderInfo.innerHTML = renderOrderInfo(order);
        shippingInfo.innerHTML = renderShippingInfo(order.shipping_address);
        storeInfo.innerHTML = renderStoreInfo(order.store);
        orderItems.innerHTML = renderOrderItems(order.items);
        orderSummary.innerHTML = renderOrderSummary(order.totals);

        // Show/hide cancel button based on order status
        if (order.status === 'pending') {
            cancelBtn.style.display = 'block';
        } else {
            cancelBtn.style.display = 'none';
        }
    }
};

// Initialize
const initialize = () => {
    loadOrderDetails();

    // Add event listeners
    printBtn.addEventListener('click', handlePrint);
    cancelBtn.addEventListener('click', handleCancel);
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 