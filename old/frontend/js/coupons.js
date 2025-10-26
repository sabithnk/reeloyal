// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const couponsList = document.querySelector('.coupons-list');
const couponsEmpty = document.querySelector('.coupons-empty');
const paginationContainer = document.querySelector('.pagination');
const createCouponBtn = document.getElementById('createCoupon');
const searchInput = document.getElementById('searchCoupon');
const filterBtns = document.querySelectorAll('.filter-btn');
const couponModal = document.getElementById('couponModal');
const couponForm = document.getElementById('couponForm');
const modalTitle = document.getElementById('modalTitle');

// State
let currentPage = 1;
let currentFilter = 'all';
let currentType = null;
let currentSearch = '';
let editingCouponId = null;

// Utility Functions
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString();
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

function formatPercentage(value) {
    return `${value}%`;
}

// API Functions
async function fetchCoupons() {
    try {
        const params = new URLSearchParams({
            page: currentPage
        });

        if (currentFilter === 'active') {
            params.append('active', 'true');
        } else if (currentFilter === 'expired') {
            params.append('active', 'false');
        }

        if (currentType) {
            params.append('type', currentType);
        }

        if (currentSearch) {
            params.append('search', currentSearch);
        }

        const response = await fetch(`${API_BASE_URL}/coupons?${params}`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) {
            throw new Error('Failed to fetch coupons');
        }

        return await response.json();
    } catch (error) {
        console.error('Error fetching coupons:', error);
        return null;
    }
}

async function createCoupon(data) {
    try {
        const response = await fetch(`${API_BASE_URL}/coupons`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });

        if (!response.ok) {
            throw new Error('Failed to create coupon');
        }

        return await response.json();
    } catch (error) {
        console.error('Error creating coupon:', error);
        return null;
    }
}

async function updateCoupon(id, data) {
    try {
        const response = await fetch(`${API_BASE_URL}/coupons/${id}`, {
            method: 'PUT',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });

        if (!response.ok) {
            throw new Error('Failed to update coupon');
        }

        return await response.json();
    } catch (error) {
        console.error('Error updating coupon:', error);
        return null;
    }
}

async function deleteCoupon(id) {
    try {
        const response = await fetch(`${API_BASE_URL}/coupons/${id}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) {
            throw new Error('Failed to delete coupon');
        }

        return true;
    } catch (error) {
        console.error('Error deleting coupon:', error);
        return false;
    }
}

// Render Functions
function renderCoupon(coupon) {
    const value = coupon.type === 'percentage'
        ? formatPercentage(coupon.value)
        : formatCurrency(coupon.value);

    const conditions = [];
    if (coupon.min_order_amount) {
        conditions.push(`Min. order: ${formatCurrency(coupon.min_order_amount)}`);
    }
    if (coupon.max_discount) {
        conditions.push(`Max. discount: ${formatCurrency(coupon.max_discount)}`);
    }
    if (coupon.usage_limit) {
        conditions.push(`Usage limit: ${coupon.usage_count}/${coupon.usage_limit}`);
    }

    return `
        <div class="coupon-card" data-id="${coupon.id}">
            <div class="coupon-header">
                <div class="coupon-code">${coupon.code}</div>
                <div class="coupon-type ${coupon.type}">${coupon.type}</div>
            </div>
            <div class="coupon-details">
                <div class="coupon-value">${value}</div>
                ${conditions.length > 0 ? `
                    <div class="coupon-conditions">
                        ${conditions.join(' • ')}
                    </div>
                ` : ''}
                <div class="coupon-dates">
                    ${coupon.starts_at ? `Starts: ${formatDate(coupon.starts_at)}` : ''}
                    ${coupon.expires_at ? `Expires: ${formatDate(coupon.expires_at)}` : ''}
                </div>
            </div>
            <div class="coupon-footer">
                <div class="coupon-usage">
                    Used ${coupon.usage_count} times
                </div>
                <div class="coupon-actions">
                    <button class="edit" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="delete" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
}

function renderPagination(data) {
    const { current_page, last_page } = data;
    let html = '';

    // Previous button
    html += `
        <button class="prev-page" ${current_page === 1 ? 'disabled' : ''}>
            <i class="fas fa-chevron-left"></i>
        </button>
    `;

    // Page numbers
    for (let i = 1; i <= last_page; i++) {
        html += `
            <button class="page-number ${i === current_page ? 'active' : ''}" data-page="${i}">
                ${i}
            </button>
        `;
    }

    // Next button
    html += `
        <button class="next-page" ${current_page === last_page ? 'disabled' : ''}>
            <i class="fas fa-chevron-right"></i>
        </button>
    `;

    paginationContainer.innerHTML = html;
}

// Event Handlers
async function handlePageChange(page) {
    currentPage = page;
    await loadCoupons();
}

async function handleFilterChange(filter) {
    currentFilter = filter;
    currentPage = 1;
    await loadCoupons();
}

async function handleTypeChange(type) {
    currentType = type;
    currentPage = 1;
    await loadCoupons();
}

async function handleSearch() {
    currentSearch = searchInput.value.trim();
    currentPage = 1;
    await loadCoupons();
}

async function handleCreateCoupon() {
    editingCouponId = null;
    modalTitle.textContent = 'Create Coupon';
    couponForm.reset();
    couponModal.style.display = 'flex';
}

async function handleEditCoupon(couponId) {
    editingCouponId = couponId;
    modalTitle.textContent = 'Edit Coupon';
    // TODO: Fetch coupon details and populate form
    couponModal.style.display = 'flex';
}

async function handleDeleteCoupon(couponId) {
    if (confirm('Are you sure you want to delete this coupon?')) {
        const success = await deleteCoupon(couponId);
        if (success) {
            await loadCoupons();
        }
    }
}

async function handleFormSubmit(e) {
    e.preventDefault();

    const formData = new FormData(couponForm);
    const data = Object.fromEntries(formData.entries());

    // Convert string values to appropriate types
    data.value = parseFloat(data.value);
    data.min_order_amount = data.min_order_amount ? parseFloat(data.min_order_amount) : null;
    data.max_discount = data.max_discount ? parseFloat(data.max_discount) : null;
    data.usage_limit = data.usage_limit ? parseInt(data.usage_limit) : null;
    data.is_active = data.is_active === 'on';

    let success;
    if (editingCouponId) {
        success = await updateCoupon(editingCouponId, data);
    } else {
        success = await createCoupon(data);
    }

    if (success) {
        closeModal();
        await loadCoupons();
    }
}

function closeModal() {
    couponModal.style.display = 'none';
    couponForm.reset();
    editingCouponId = null;
}

// Load Functions
async function loadCoupons() {
    const data = await fetchCoupons();
    if (!data) return;

    if (data.data.length === 0) {
        couponsList.style.display = 'none';
        couponsEmpty.style.display = 'block';
    } else {
        couponsList.style.display = 'grid';
        couponsEmpty.style.display = 'none';
        couponsList.innerHTML = data.data.map(renderCoupon).join('');
    }

    renderPagination(data);
}

// Event Listeners
document.addEventListener('DOMContentLoaded', async () => {
    await loadCoupons();

    // Create coupon button
    createCouponBtn.addEventListener('click', handleCreateCoupon);

    // Search input
    searchInput.addEventListener('input', debounce(handleSearch, 300));

    // Filter buttons
    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            if (btn.dataset.filter) {
                handleFilterChange(btn.dataset.filter);
            } else if (btn.dataset.type) {
                handleTypeChange(btn.dataset.type);
            }
        });
    });

    // Pagination
    paginationContainer.addEventListener('click', (e) => {
        const target = e.target.closest('button');
        if (!target) return;

        if (target.classList.contains('prev-page')) {
            handlePageChange(currentPage - 1);
        } else if (target.classList.contains('next-page')) {
            handlePageChange(currentPage + 1);
        } else if (target.classList.contains('page-number')) {
            handlePageChange(parseInt(target.dataset.page));
        }
    });

    // Coupon actions
    couponsList.addEventListener('click', async (e) => {
        const target = e.target.closest('button');
        if (!target) return;

        const couponCard = target.closest('.coupon-card');
        const couponId = couponCard.dataset.id;

        if (target.classList.contains('edit')) {
            await handleEditCoupon(couponId);
        } else if (target.classList.contains('delete')) {
            await handleDeleteCoupon(couponId);
        }
    });

    // Modal close button
    document.querySelector('.close-modal').addEventListener('click', closeModal);

    // Form submit
    couponForm.addEventListener('submit', handleFormSubmit);
});

// Utility function for debouncing
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
} 