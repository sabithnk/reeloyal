// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const featuredStores = document.getElementById('featured-stores');
const featuredProducts = document.getElementById('featured-products');
const searchBox = document.getElementById('search-box');
const cartCount = document.getElementById('cart-count');
const userMenu = document.getElementById('user-menu');
const userMenuButton = document.getElementById('user-menu-button');

// Utility Functions
const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(price);
};

const formatDate = (date) => {
    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    }).format(new Date(date));
};

// API Functions
const fetchFeaturedStores = async () => {
    try {
        const response = await fetch(`${API_BASE_URL}/stores/featured`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching featured stores:', error);
        return [];
    }
};

const fetchFeaturedProducts = async () => {
    try {
        const response = await fetch(`${API_BASE_URL}/products/featured`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching featured products:', error);
        return [];
    }
};

const fetchCartCount = async () => {
    try {
        const response = await fetch(`${API_BASE_URL}/cart/count`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        const data = await response.json();
        return data.count;
    } catch (error) {
        console.error('Error fetching cart count:', error);
        return 0;
    }
};

// Render Functions
const renderStoreCard = (store) => {
    return `
        <div class="store-card">
            <img src="${store.logo || '/images/store-placeholder.png'}" alt="${store.name}">
            <h3>${store.name}</h3>
            <p class="store-description">${store.description}</p>
            <div class="store-meta">
                <span class="rating">${store.rating} ★</span>
                <span class="products-count">${store.products_count} products</span>
            </div>
            <a href="/store/${store.slug}" class="view-store">View Store</a>
        </div>
    `;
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
                <span class="store-name">${product.store_name}</span>
            </div>
            <button class="add-to-cart" data-product-id="${product.id}">Add to Cart</button>
        </div>
    `;
};

// Event Handlers
const handleSearch = (event) => {
    event.preventDefault();
    const query = searchBox.value.trim();
    if (query) {
        window.location.href = `/search?q=${encodeURIComponent(query)}`;
    }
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
            updateCartCount();
        } else {
            alert('Failed to add product to cart. Please try again.');
        }
    } catch (error) {
        console.error('Error adding to cart:', error);
        alert('An error occurred. Please try again.');
    }
};

const handleUserMenu = (event) => {
    if (event.target === userMenuButton) {
        userMenu.classList.toggle('active');
    } else if (!userMenu.contains(event.target)) {
        userMenu.classList.remove('active');
    }
};

const handleLogout = () => {
    localStorage.removeItem('token');
    window.location.href = '/login';
};

// Load Functions
const loadFeaturedStores = async () => {
    const stores = await fetchFeaturedStores();
    featuredStores.innerHTML = stores.map(renderStoreCard).join('');
};

const loadFeaturedProducts = async () => {
    const products = await fetchFeaturedProducts();
    featuredProducts.innerHTML = products.map(renderProductCard).join('');
};

const updateCartCount = async () => {
    const count = await fetchCartCount();
    cartCount.textContent = count;
    cartCount.style.display = count > 0 ? 'block' : 'none';
};

// Initialize
const initialize = async () => {
    // Load initial data
    await Promise.all([
        loadFeaturedStores(),
        loadFeaturedProducts(),
        updateCartCount()
    ]);

    // Add event listeners
    document.querySelector('.search-form').addEventListener('submit', handleSearch);
    document.addEventListener('click', handleAddToCart);
    document.addEventListener('click', handleUserMenu);
    document.getElementById('logout-button').addEventListener('click', handleLogout);

    // Check authentication status
    const token = localStorage.getItem('token');
    if (token) {
        document.querySelectorAll('.auth-required').forEach(element => {
            element.style.display = 'block';
        });
        document.querySelectorAll('.guest-only').forEach(element => {
            element.style.display = 'none';
        });
    } else {
        document.querySelectorAll('.auth-required').forEach(element => {
            element.style.display = 'none';
        });
        document.querySelectorAll('.guest-only').forEach(element => {
            element.style.display = 'block';
        });
    }
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 