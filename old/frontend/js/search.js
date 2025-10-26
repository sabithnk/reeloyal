// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const searchBox = document.getElementById('search-box');
const searchResults = document.getElementById('search-results');
const filtersContainer = document.getElementById('filters');
const sortSelect = document.getElementById('sort-by');
const paginationContainer = document.getElementById('search-pagination');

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
        q: params.get('q') || '',
        page: parseInt(params.get('page')) || 1,
        sort: params.get('sort') || 'relevance',
        category: params.get('category') || '',
        min_price: params.get('min_price') || '',
        max_price: params.get('max_price') || '',
        rating: params.get('rating') || '',
        store: params.get('store') || ''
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
const fetchSearchResults = async (params) => {
    try {
        const queryParams = new URLSearchParams({
            q: params.q,
            page: params.page,
            sort: params.sort,
            category: params.category,
            min_price: params.min_price,
            max_price: params.max_price,
            rating: params.rating,
            store: params.store
        });
        const response = await fetch(`${API_BASE_URL}/search?${queryParams}`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching search results:', error);
        return { data: [], meta: { current_page: 1, last_page: 1 } };
    }
};

const fetchCategories = async () => {
    try {
        const response = await fetch(`${API_BASE_URL}/categories`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching categories:', error);
        return [];
    }
};

const fetchStores = async () => {
    try {
        const response = await fetch(`${API_BASE_URL}/stores`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching stores:', error);
        return [];
    }
};

// Render Functions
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
                <span class="store-name">${product.store_name}</span>
            </div>
            <button class="add-to-cart" data-product-id="${product.id}">Add to Cart</button>
        </div>
    `;
};

const renderFilters = (categories, stores) => {
    return `
        <div class="filter-group">
            <h3>Categories</h3>
            <div class="filter-options">
                ${categories.map(category => `
                    <label class="filter-option">
                        <input type="checkbox" name="category" value="${category.id}">
                        <span>${category.name}</span>
                    </label>
                `).join('')}
            </div>
        </div>
        <div class="filter-group">
            <h3>Price Range</h3>
            <div class="price-range">
                <input type="number" name="min_price" placeholder="Min">
                <span>to</span>
                <input type="number" name="max_price" placeholder="Max">
            </div>
        </div>
        <div class="filter-group">
            <h3>Rating</h3>
            <div class="filter-options">
                ${[5, 4, 3, 2, 1].map(rating => `
                    <label class="filter-option">
                        <input type="radio" name="rating" value="${rating}">
                        <span>${rating} ★ & Up</span>
                    </label>
                `).join('')}
            </div>
        </div>
        <div class="filter-group">
            <h3>Stores</h3>
            <div class="filter-options">
                ${stores.map(store => `
                    <label class="filter-option">
                        <input type="checkbox" name="store" value="${store.id}">
                        <span>${store.name}</span>
                    </label>
                `).join('')}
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
    event.preventDefault();
    const query = searchBox.value.trim();
    if (query) {
        const params = getUrlParams();
        params.q = query;
        params.page = 1;
        updateUrlParams(params);
        loadSearchResults();
    }
};

const handleSort = (event) => {
    const params = getUrlParams();
    params.sort = event.target.value;
    params.page = 1;
    updateUrlParams(params);
    loadSearchResults();
};

const handleFilter = (event) => {
    const params = getUrlParams();
    const filterType = event.target.name;
    const value = event.target.value;

    if (event.target.type === 'checkbox') {
        const values = Array.from(filtersContainer.querySelectorAll(`[name="${filterType}"]:checked`))
            .map(input => input.value);
        params[filterType] = values.join(',');
    } else {
        params[filterType] = value;
    }

    params.page = 1;
    updateUrlParams(params);
    loadSearchResults();
};

const handlePagination = (event) => {
    if (!event.target.matches('.page-button')) return;
    
    const params = getUrlParams();
    params.page = parseInt(event.target.dataset.page);
    updateUrlParams(params);
    loadSearchResults();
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
const loadSearchResults = async () => {
    const params = getUrlParams();
    const { data: products, meta } = await fetchSearchResults(params);

    searchResults.innerHTML = products.map(renderProductCard).join('');
    paginationContainer.innerHTML = renderPagination(meta.current_page, meta.last_page);

    // Set initial values
    searchBox.value = params.q;
    sortSelect.value = params.sort;

    // Set filter values
    if (params.category) {
        params.category.split(',').forEach(categoryId => {
            const checkbox = filtersContainer.querySelector(`[name="category"][value="${categoryId}"]`);
            if (checkbox) checkbox.checked = true;
        });
    }
    if (params.min_price) {
        filtersContainer.querySelector('[name="min_price"]').value = params.min_price;
    }
    if (params.max_price) {
        filtersContainer.querySelector('[name="max_price"]').value = params.max_price;
    }
    if (params.rating) {
        const radio = filtersContainer.querySelector(`[name="rating"][value="${params.rating}"]`);
        if (radio) radio.checked = true;
    }
    if (params.store) {
        params.store.split(',').forEach(storeId => {
            const checkbox = filtersContainer.querySelector(`[name="store"][value="${storeId}"]`);
            if (checkbox) checkbox.checked = true;
        });
    }
};

// Initialize
const initialize = async () => {
    // Load initial data
    const [categories, stores] = await Promise.all([
        fetchCategories(),
        fetchStores()
    ]);

    // Render filters
    filtersContainer.innerHTML = renderFilters(categories, stores);

    // Load search results
    await loadSearchResults();

    // Add event listeners
    document.querySelector('.search-form').addEventListener('submit', handleSearch);
    sortSelect.addEventListener('change', handleSort);
    filtersContainer.addEventListener('change', handleFilter);
    paginationContainer.addEventListener('click', handlePagination);
    document.addEventListener('click', handleAddToCart);
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 