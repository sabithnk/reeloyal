// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const categoryImage = document.getElementById('category-image');
const categoryName = document.getElementById('category-name');
const categoryDescription = document.getElementById('category-description');
const searchBox = document.getElementById('search-box');
const sortSelect = document.getElementById('sort-by');
const minPriceInput = document.getElementById('min-price');
const maxPriceInput = document.getElementById('max-price');
const ratingInputs = document.querySelectorAll('input[name="rating"]');
const productsGrid = document.getElementById('products-grid');
const paginationContainer = document.getElementById('pagination');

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
        search: params.get('search') || '',
        min_price: params.get('min_price') || '',
        max_price: params.get('max_price') || '',
        rating: params.get('rating') || ''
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
const fetchCategory = async (categoryId) => {
    try {
        const response = await fetch(`${API_BASE_URL}/categories/${categoryId}`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching category:', error);
        return null;
    }
};

const fetchProducts = async (categoryId, params) => {
    try {
        const queryParams = new URLSearchParams({
            page: params.page,
            sort: params.sort,
            search: params.search,
            min_price: params.min_price,
            max_price: params.max_price,
            rating: params.rating
        });
        const response = await fetch(`${API_BASE_URL}/categories/${categoryId}/products?${queryParams}`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching products:', error);
        return { data: [], meta: { current_page: 1, last_page: 1 } };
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
    const params = getUrlParams();
    params.search = searchBox.value.trim();
    params.page = 1;
    updateUrlParams(params);
    loadProducts();
};

const handleSort = (event) => {
    const params = getUrlParams();
    params.sort = event.target.value;
    params.page = 1;
    updateUrlParams(params);
    loadProducts();
};

const handlePriceFilter = () => {
    const params = getUrlParams();
    params.min_price = minPriceInput.value;
    params.max_price = maxPriceInput.value;
    params.page = 1;
    updateUrlParams(params);
    loadProducts();
};

const handleRatingFilter = (event) => {
    const params = getUrlParams();
    params.rating = event.target.value;
    params.page = 1;
    updateUrlParams(params);
    loadProducts();
};

const handlePagination = (event) => {
    if (!event.target.matches('.page-button')) return;
    
    const params = getUrlParams();
    params.page = parseInt(event.target.dataset.page);
    updateUrlParams(params);
    loadProducts();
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
const loadCategory = async (categoryId) => {
    const category = await fetchCategory(categoryId);
    if (category) {
        categoryImage.src = category.image || '/images/category-placeholder.png';
        categoryImage.alt = category.name;
        categoryName.textContent = category.name;
        categoryDescription.textContent = category.description || '';
    }
};

const loadProducts = async () => {
    const categoryId = window.location.pathname.split('/').pop();
    const params = getUrlParams();
    const { data: products, meta } = await fetchProducts(categoryId, params);

    productsGrid.innerHTML = products.map(renderProductCard).join('');
    paginationContainer.innerHTML = renderPagination(meta.current_page, meta.last_page);

    // Set initial values
    searchBox.value = params.search;
    sortSelect.value = params.sort;
    minPriceInput.value = params.min_price;
    maxPriceInput.value = params.max_price;
    if (params.rating) {
        const radio = document.querySelector(`input[name="rating"][value="${params.rating}"]`);
        if (radio) radio.checked = true;
    }
};

// Initialize
const initialize = async () => {
    const categoryId = window.location.pathname.split('/').pop();
    
    // Load category details
    await loadCategory(categoryId);
    
    // Load products
    await loadProducts();

    // Add event listeners
    searchBox.addEventListener('input', handleSearch);
    sortSelect.addEventListener('change', handleSort);
    minPriceInput.addEventListener('change', handlePriceFilter);
    maxPriceInput.addEventListener('change', handlePriceFilter);
    ratingInputs.forEach(input => {
        input.addEventListener('change', handleRatingFilter);
    });
    paginationContainer.addEventListener('click', handlePagination);
    document.addEventListener('click', handleAddToCart);
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 