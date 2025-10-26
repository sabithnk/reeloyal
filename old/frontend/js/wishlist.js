// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const wishlistContainer = document.getElementById('wishlistContainer');
const pagination = document.getElementById('pagination');
const sortFilter = document.getElementById('sortFilter');
const wishlistCount = document.getElementById('wishlistCount');
const emptyWishlist = document.getElementById('emptyWishlist');

// State
let currentPage = 1;

// Utility Functions
function formatPrice(price) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(price);
}

function getUrlParams() {
    const params = new URLSearchParams(window.location.search);
    return {
        page: parseInt(params.get('page')) || 1,
        sort: params.get('sort') || 'latest'
    };
}

function updateUrlParams(params) {
    const url = new URL(window.location.href);
    Object.entries(params).forEach(([key, value]) => {
        if (value) {
            url.searchParams.set(key, value);
        } else {
            url.searchParams.delete(key);
        }
    });
    window.history.pushState({}, '', url);
}

// API Functions
async function fetchWishlist() {
    try {
        const params = getUrlParams();
        const queryParams = new URLSearchParams({
            page: params.page,
            ...(params.sort && { sort: params.sort })
        });

        const response = await fetch(`${API_BASE_URL}/wishlist?${queryParams}`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) throw new Error('Failed to fetch wishlist');
        return await response.json();
    } catch (error) {
        console.error('Error fetching wishlist:', error);
        showError('Failed to load wishlist. Please try again later.');
    }
}

async function fetchWishlistCount() {
    try {
        const response = await fetch(`${API_BASE_URL}/wishlist/count`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) throw new Error('Failed to fetch wishlist count');
        const data = await response.json();
        wishlistCount.textContent = `${data.count} items`;
    } catch (error) {
        console.error('Error fetching wishlist count:', error);
    }
}

async function removeFromWishlist(productId) {
    try {
        const response = await fetch(`${API_BASE_URL}/wishlist/products/${productId}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) throw new Error('Failed to remove item from wishlist');
        await loadWishlist();
        await fetchWishlistCount();
    } catch (error) {
        console.error('Error removing from wishlist:', error);
        showError('Failed to remove item from wishlist. Please try again later.');
    }
}

async function addToCart(productId) {
    try {
        const response = await fetch(`${API_BASE_URL}/cart`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: 1
            })
        });

        if (!response.ok) throw new Error('Failed to add item to cart');
        showSuccess('Item added to cart');
    } catch (error) {
        console.error('Error adding to cart:', error);
        showError('Failed to add item to cart. Please try again later.');
    }
}

// Render Functions
function renderWishlistItem(item) {
    const product = item.product;
    const mainImage = product.images?.[0] || '/assets/placeholder.png';

    return `
        <div class="wishlist-item" data-product-id="${product.id}">
            <div class="item-image">
                <img src="/storage/${mainImage}" alt="${product.name}">
                <button class="remove-wishlist" onclick="handleRemoveFromWishlist(${product.id})">
                    ×
                </button>
            </div>
            <div class="item-details">
                <div class="store-name">${product.store.name}</div>
                <h3 class="item-name">${product.name}</h3>
                <div class="item-price">${formatPrice(product.price)}</div>
                <div class="item-actions">
                    <button class="add-to-cart" onclick="handleAddToCart(${product.id})">
                        Add to Cart
                    </button>
                </div>
            </div>
        </div>
    `;
}

function renderPagination(data) {
    const { current_page, last_page } = data;
    let paginationHtml = '';

    if (last_page > 1) {
        paginationHtml += `
            <button onclick="handlePageChange(1)" ${current_page === 1 ? 'disabled' : ''}>
                First
            </button>
            <button onclick="handlePageChange(${current_page - 1})" ${current_page === 1 ? 'disabled' : ''}>
                Previous
            </button>
        `;

        for (let i = Math.max(1, current_page - 2); i <= Math.min(last_page, current_page + 2); i++) {
            paginationHtml += `
                <button onclick="handlePageChange(${i})" class="${i === current_page ? 'active' : ''}">
                    ${i}
                </button>
            `;
        }

        paginationHtml += `
            <button onclick="handlePageChange(${current_page + 1})" ${current_page === last_page ? 'disabled' : ''}>
                Next
            </button>
            <button onclick="handlePageChange(${last_page})" ${current_page === last_page ? 'disabled' : ''}>
                Last
            </button>
        `;
    }

    pagination.innerHTML = paginationHtml;
}

// Event Handlers
async function handlePageChange(page) {
    currentPage = page;
    updateUrlParams({ page });
    await loadWishlist();
}

async function handleSortChange() {
    currentPage = 1;
    updateUrlParams({
        page: 1,
        sort: sortFilter.value
    });
    await loadWishlist();
}

async function handleRemoveFromWishlist(productId) {
    if (confirm('Are you sure you want to remove this item from your wishlist?')) {
        await removeFromWishlist(productId);
    }
}

async function handleAddToCart(productId) {
    await addToCart(productId);
}

// Load Functions
async function loadWishlist() {
    try {
        const data = await fetchWishlist();
        if (!data) return;

        if (data.data.length === 0) {
            wishlistContainer.style.display = 'none';
            pagination.style.display = 'none';
            emptyWishlist.style.display = 'block';
        } else {
            wishlistContainer.style.display = 'grid';
            pagination.style.display = 'flex';
            emptyWishlist.style.display = 'none';
            wishlistContainer.innerHTML = data.data.map(renderWishlistItem).join('');
            renderPagination(data);
        }
    } catch (error) {
        console.error('Error loading wishlist:', error);
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    // Set up event listeners
    sortFilter.addEventListener('change', handleSortChange);

    // Load initial data
    loadWishlist();
    fetchWishlistCount();
}); 