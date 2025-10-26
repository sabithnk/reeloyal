// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const searchBox = document.getElementById('search-orders');
const statusFilter = document.getElementById('status-filter');
const dateRange = document.getElementById('date-range');
const ordersContainer = document.getElementById('orders-container');
const paginationContainer = document.getElementById('orders-pagination');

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
        day: 'numeric'
    });
};

const getUrlParams = () => {
    const params = new URLSearchParams(window.location.search);
    return {
        page: parseInt(params.get('page')) || 1,
        search: params.get('search') || '',
        status: params.get('status') || '',
        start_date: params.get('start_date') || '',
        end_date: params.get('end_date') || ''
    };
};

const updateUrlParams = (params) => {
    const url = new URL(window.location.href);
    Object.entries(params).forEach(([key, value]) => {
        if (value) {
            url.searchParams.set(key, value);
        } else {
            url.searchParams.delete(key);
        }
    });
    window.history.pushState({}, '', url);
};

// API Functions
const fetchOrders = async (params) => {
    try {
        const queryParams = new URLSearchParams({
            page: params.page,
            search: params.search,
            status: params.status,
            start_date: params.start_date,
            end_date: params.end_date
        });
        const response = await fetch(`${API_BASE_URL}/orders?${queryParams}`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching orders:', error);
        return { data: [], meta: { current_page: 1, last_page: 1 } };
    }
};

// Render Functions
const renderOrderCard = (order) => {
    return `
        <div class="order-card">
            <div class="order-header">
                <div class="order-info">
                    <h3>Order #${order.order_number}</h3>
                    <p class="order-date">${formatDate(order.created_at)}</p>
                </div>
                <div class="order-status">
                    <span class="status-badge ${order.status.toLowerCase()}">${order.status}</span>
                </div>
            </div>
            <div class="order-details">
                <div class="store-info">
                    <img src="${order.store.logo || '/images/store-placeholder.png'}" alt="${order.store.name}">
                    <span>${order.store.name}</span>
                </div>
                <div class="order-summary">
                    <p>${order.items.length} items</p>
                    <p class="order-total">${formatPrice(order.total_amount)}</p>
                </div>
            </div>
            <div class="order-actions">
                <a href="/order/${order.id}" class="view-order">View Details</a>
                ${order.status === 'pending' ? `
                    <button class="cancel-order" data-order-id="${order.id}">Cancel Order</button>
                ` : ''}
            </div>
        </div>
    `;
};

const renderPagination = (currentPage, lastPage) => {
    const pages = [];
    for (let i = 1; i <= lastPage; i++) {
        pages.push(`
            <button class="page-button ${i === currentPage ? 'active' : ''}" 
                    data-page="${i}">${i}</button>
        `);
    }
    return pages.join('');
};

// Event Handlers
const handleSearch = (event) => {
    const params = getUrlParams();
    params.search = event.target.value;
    params.page = 1;
    updateUrlParams(params);
    loadOrders();
};

const handleStatusFilter = (event) => {
    const params = getUrlParams();
    params.status = event.target.value;
    params.page = 1;
    updateUrlParams(params);
    loadOrders();
};

const handleDateRange = (event) => {
    const params = getUrlParams();
    const [startDate, endDate] = event.target.value.split(' to ');
    params.start_date = startDate;
    params.end_date = endDate;
    params.page = 1;
    updateUrlParams(params);
    loadOrders();
};

const handlePagination = (event) => {
    if (!event.target.matches('.page-button')) return;
    
    const params = getUrlParams();
    params.page = parseInt(event.target.dataset.page);
    updateUrlParams(params);
    loadOrders();
};

const handleCancelOrder = async (event) => {
    if (!event.target.matches('.cancel-order')) return;

    const orderId = event.target.dataset.orderId;
    if (!confirm('Are you sure you want to cancel this order?')) return;

    try {
        const response = await fetch(`${API_BASE_URL}/orders/${orderId}/cancel`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (response.ok) {
            loadOrders();
        } else {
            alert('Failed to cancel order. Please try again.');
        }
    } catch (error) {
        console.error('Error canceling order:', error);
        alert('An error occurred. Please try again.');
    }
};

// Load Functions
const loadOrders = async () => {
    const params = getUrlParams();
    const { data: orders, meta } = await fetchOrders(params);

    ordersContainer.innerHTML = orders.map(renderOrderCard).join('');
    paginationContainer.innerHTML = renderPagination(meta.current_page, meta.last_page);

    // Set initial values
    searchBox.value = params.search;
    statusFilter.value = params.status;
    if (params.start_date && params.end_date) {
        dateRange.value = `${params.start_date} to ${params.end_date}`;
    }
};

// Initialize
const initialize = async () => {
    await loadOrders();

    // Add event listeners
    searchBox.addEventListener('input', handleSearch);
    statusFilter.addEventListener('change', handleStatusFilter);
    dateRange.addEventListener('change', handleDateRange);
    paginationContainer.addEventListener('click', handlePagination);
    document.addEventListener('click', handleCancelOrder);
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 