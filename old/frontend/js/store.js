// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const storeLogo = document.getElementById('store-logo');
const storeName = document.getElementById('store-name');
const storeDescription = document.getElementById('store-description');
const storeRating = document.getElementById('store-rating');
const storeAddress = document.getElementById('store-address');
const storePhone = document.getElementById('store-phone');
const storeEmail = document.getElementById('store-email');
const productsContainer = document.getElementById('store-products');
const sortSelect = document.getElementById('sort-by');
const searchInput = document.getElementById('search-products');
const paginationContainer = document.getElementById('products-pagination');

// Utility Functions
const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(price);
};

const getUrlParams = () => {
    const params = new URLSearchParams(window.location.search);
    return {
        page: parseInt(params.get('page')) || 1,
        sort: params.get('sort') || 'newest',
        search: params.get('search') || ''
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
const fetchStoreDetails = async (storeSlug) => {
    try {
        const response = await fetch(`${API_BASE_URL}/stores/${storeSlug}`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching store details:', error);
        return null;
    }
};

const fetchStoreProducts = async (storeSlug, params) => {
    try {
        const queryParams = new URLSearchParams({
            page: params.page,
            sort: params.sort,
            search: params.search
        });
        const response = await fetch(`${API_BASE_URL}/stores/${storeSlug}/products?${queryParams}`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching store products:', error);
        return { data: [], meta: { current_page: 1, last_page: 1 } };
    }
};

// Render Functions
const renderStoreDetails = (store) => {
    storeLogo.src = store.logo || '/images/store-placeholder.png';
    storeLogo.alt = store.name;
    storeName.textContent = store.name;
    storeDescription.textContent = store.description;
    storeRating.textContent = `${store.rating} ★`;
    storeAddress.textContent = store.address;
    storePhone.textContent = store.phone;
    storeEmail.textContent = store.email;
};

const renderProductCard = (product) => {
    const price = product.sale_price || product.price;
    return `
        <div class="product-card">
            <img src="${product.images[0] || '/images/product-placeholder.png'}" alt="${product.name}">
            <h3>${product.name}</h3>
            <div class="product-price">
                ${product.sale_price ? `<span class="original-price">${formatPrice(product.price)}</span>` : ''}
                <span class="current-price">${formatPrice(price)}</span>
            </div>
            <div class="product-meta">
                <span class="rating">${product.rating} ★</span>
            </div>
            <button class="add-to-cart" data-product-id="${product.id}">Add to Cart</button>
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
const handleSort = (event) => {
    const params = getUrlParams();
    params.sort = event.target.value;
    params.page = 1;
    updateUrlParams(params);
    loadStoreProducts();
};

const handleSearch = (event) => {
    const params = getUrlParams();
    params.search = event.target.value;
    params.page = 1;
    updateUrlParams(params);
    loadStoreProducts();
};

const handlePagination = (event) => {
    if (!event.target.matches('.page-button')) return;
    
    const params = getUrlParams();
    params.page = parseInt(event.target.dataset.page);
    updateUrlParams(params);
    loadStoreProducts();
};

const handleAddToCart = async (event) => {
    if (!event.target.matches('.add-to-cart')) return;

    const productId = event.target.dataset.productId;
    try {
        const response = await fetch(`${API_BASE_URL}/cart`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: 1
            })
        });

        if (response.ok) {
            alert('Product added to cart successfully!');
        } else {
            alert('Failed to add product to cart. Please try again.');
        }
    } catch (error) {
        console.error('Error adding to cart:', error);
        alert('An error occurred. Please try again.');
    }
};

// Load Functions
const loadStoreDetails = async () => {
    const storeSlug = window.location.pathname.split('/').pop();
    const store = await fetchStoreDetails(storeSlug);
    if (store) {
        renderStoreDetails(store);
    }
};

const loadStoreProducts = async () => {
    const storeSlug = window.location.pathname.split('/').pop();
    const params = getUrlParams();
    const { data: products, meta } = await fetchStoreProducts(storeSlug, params);

    productsContainer.innerHTML = products.map(renderProductCard).join('');
    paginationContainer.innerHTML = renderPagination(meta.current_page, meta.last_page);
};

// Initialize
const initialize = async () => {
    await loadStoreDetails();
    await loadStoreProducts();

    // Add event listeners
    sortSelect.addEventListener('change', handleSort);
    searchInput.addEventListener('input', handleSearch);
    paginationContainer.addEventListener('click', handlePagination);
    document.addEventListener('click', handleAddToCart);

    // Set initial values
    const params = getUrlParams();
    sortSelect.value = params.sort;
    searchInput.value = params.search;
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 