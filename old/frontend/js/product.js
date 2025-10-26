// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const productGallery = document.getElementById('product-gallery');
const productName = document.getElementById('product-name');
const productSku = document.getElementById('product-sku');
const productRating = document.getElementById('product-rating');
const productPrice = document.getElementById('product-price');
const productDescription = document.getElementById('product-description');
const productAttributes = document.getElementById('product-attributes');
const quantityInput = document.getElementById('quantity');
const addToCartBtn = document.getElementById('add-to-cart');
const buyNowBtn = document.getElementById('buy-now');
const relatedProductsContainer = document.getElementById('related-products');

// Utility Functions
const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(price);
};

// API Functions
const fetchProductDetails = async (productSlug) => {
    try {
        const response = await fetch(`${API_BASE_URL}/products/${productSlug}`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching product details:', error);
        return null;
    }
};

const fetchRelatedProducts = async (productId, storeId) => {
    try {
        const response = await fetch(`${API_BASE_URL}/products/${productId}/related?store_id=${storeId}`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching related products:', error);
        return [];
    }
};

// Render Functions
const renderProductGallery = (images) => {
    const mainImage = images[0] || '/images/product-placeholder.png';
    const thumbnails = images.slice(1).map(image => `
        <div class="thumbnail">
            <img src="${image}" alt="Product thumbnail">
        </div>
    `).join('');

    return `
        <div class="main-image">
            <img src="${mainImage}" alt="Product image">
        </div>
        <div class="thumbnails">
            ${thumbnails}
        </div>
    `;
};

const renderProductAttributes = (attributes) => {
    return Object.entries(attributes).map(([key, value]) => `
        <div class="attribute">
            <span class="attribute-name">${key}:</span>
            <span class="attribute-value">${value}</span>
        </div>
    `).join('');
};

const renderRelatedProduct = (product) => {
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
            <a href="/product/${product.slug}" class="view-product">View Product</a>
        </div>
    `;
};

// Event Handlers
const handleQuantityChange = (event) => {
    const value = parseInt(event.target.value);
    if (value < 1) {
        event.target.value = 1;
    }
};

const handleAddToCart = async () => {
    const productId = window.location.pathname.split('/').pop();
    const quantity = parseInt(quantityInput.value);

    try {
        const response = await fetch(`${API_BASE_URL}/cart`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: quantity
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

const handleBuyNow = async () => {
    const productId = window.location.pathname.split('/').pop();
    const quantity = parseInt(quantityInput.value);

    try {
        const response = await fetch(`${API_BASE_URL}/cart`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: quantity
            })
        });

        if (response.ok) {
            window.location.href = '/checkout';
        } else {
            alert('Failed to add product to cart. Please try again.');
        }
    } catch (error) {
        console.error('Error adding to cart:', error);
        alert('An error occurred. Please try again.');
    }
};

const handleThumbnailClick = (event) => {
    if (!event.target.matches('.thumbnail img')) return;
    
    const mainImage = document.querySelector('.main-image img');
    mainImage.src = event.target.src;
};

// Load Functions
const loadProductDetails = async () => {
    const productSlug = window.location.pathname.split('/').pop();
    const product = await fetchProductDetails(productSlug);
    
    if (product) {
        productGallery.innerHTML = renderProductGallery(product.images);
        productName.textContent = product.name;
        productSku.textContent = product.sku;
        productRating.textContent = `${product.rating} ★`;
        productPrice.innerHTML = `
            ${product.sale_price ? `<span class="original-price">${formatPrice(product.price)}</span>` : ''}
            <span class="current-price">${formatPrice(product.sale_price || product.price)}</span>
        `;
        productDescription.textContent = product.description;
        productAttributes.innerHTML = renderProductAttributes(product.attributes);

        // Load related products
        const relatedProducts = await fetchRelatedProducts(product.id, product.store_id);
        relatedProductsContainer.innerHTML = relatedProducts.map(renderRelatedProduct).join('');
    }
};

// Initialize
const initialize = () => {
    loadProductDetails();

    // Add event listeners
    quantityInput.addEventListener('change', handleQuantityChange);
    addToCartBtn.addEventListener('click', handleAddToCart);
    buyNowBtn.addEventListener('click', handleBuyNow);
    productGallery.addEventListener('click', handleThumbnailClick);
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 