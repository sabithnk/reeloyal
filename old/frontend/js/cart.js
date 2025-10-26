// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const cartItemsContainer = document.getElementById('cart-items');
const subtotalElement = document.getElementById('subtotal');
const shippingElement = document.getElementById('shipping');
const taxElement = document.getElementById('tax');
const totalElement = document.getElementById('total');
const checkoutBtn = document.getElementById('checkout-btn');
const recommendedProductsContainer = document.getElementById('recommended-products');

// Utility Functions
const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(price);
};

// API Functions
const fetchCart = async () => {
    try {
        const response = await fetch(`${API_BASE_URL}/cart`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching cart:', error);
        return { items: [], totals: { subtotal: 0, shipping: 0, tax: 0, total: 0 } };
    }
};

const updateCartItem = async (itemId, quantity) => {
    try {
        const response = await fetch(`${API_BASE_URL}/cart/${itemId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ quantity })
        });
        return response.ok;
    } catch (error) {
        console.error('Error updating cart item:', error);
        return false;
    }
};

const removeCartItem = async (itemId) => {
    try {
        const response = await fetch(`${API_BASE_URL}/cart/${itemId}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });
        return response.ok;
    } catch (error) {
        console.error('Error removing cart item:', error);
        return false;
    }
};

const fetchRecommendedProducts = async () => {
    try {
        const response = await fetch(`${API_BASE_URL}/products/recommended`);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching recommended products:', error);
        return [];
    }
};

// Render Functions
const renderCartItem = (item) => {
    const price = item.sale_price || item.price;
    return `
        <div class="cart-item" data-item-id="${item.id}">
            <img src="${item.image || '/images/product-placeholder.png'}" alt="${item.name}">
            <div class="item-details">
                <h3>${item.name}</h3>
                <p class="store-name">${item.store_name}</p>
                <div class="item-price">
                    ${item.sale_price ? `<span class="original-price">${formatPrice(item.price)}</span>` : ''}
                    <span class="current-price">${formatPrice(price)}</span>
                </div>
            </div>
            <div class="item-quantity">
                <button class="quantity-btn minus">-</button>
                <input type="number" value="${item.quantity}" min="1" max="${item.stock}">
                <button class="quantity-btn plus">+</button>
            </div>
            <div class="item-total">
                ${formatPrice(price * item.quantity)}
            </div>
            <button class="remove-item">×</button>
        </div>
    `;
};

const renderRecommendedProduct = (product) => {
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

// Event Handlers
const handleQuantityChange = async (event) => {
    if (!event.target.matches('.quantity-btn')) return;

    const cartItem = event.target.closest('.cart-item');
    const itemId = cartItem.dataset.itemId;
    const input = cartItem.querySelector('input');
    let quantity = parseInt(input.value);

    if (event.target.classList.contains('minus')) {
        quantity = Math.max(1, quantity - 1);
    } else if (event.target.classList.contains('plus')) {
        quantity = Math.min(parseInt(input.max), quantity + 1);
    }

    input.value = quantity;
    const success = await updateCartItem(itemId, quantity);
    if (success) {
        loadCart();
    }
};

const handleQuantityInput = async (event) => {
    const input = event.target;
    const cartItem = input.closest('.cart-item');
    const itemId = cartItem.dataset.itemId;
    let quantity = parseInt(input.value);

    if (quantity < 1) {
        quantity = 1;
    } else if (quantity > parseInt(input.max)) {
        quantity = parseInt(input.max);
    }

    input.value = quantity;
    const success = await updateCartItem(itemId, quantity);
    if (success) {
        loadCart();
    }
};

const handleRemoveItem = async (event) => {
    if (!event.target.matches('.remove-item')) return;

    const cartItem = event.target.closest('.cart-item');
    const itemId = cartItem.dataset.itemId;

    const success = await removeCartItem(itemId);
    if (success) {
        loadCart();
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
            loadCart();
        } else {
            alert('Failed to add product to cart. Please try again.');
        }
    } catch (error) {
        console.error('Error adding to cart:', error);
        alert('An error occurred. Please try again.');
    }
};

const handleCheckout = () => {
    window.location.href = '/checkout';
};

// Load Functions
const loadCart = async () => {
    const { items, totals } = await fetchCart();
    
    cartItemsContainer.innerHTML = items.map(renderCartItem).join('');
    subtotalElement.textContent = formatPrice(totals.subtotal);
    shippingElement.textContent = formatPrice(totals.shipping);
    taxElement.textContent = formatPrice(totals.tax);
    totalElement.textContent = formatPrice(totals.total);

    // Disable checkout button if cart is empty
    checkoutBtn.disabled = items.length === 0;
};

const loadRecommendedProducts = async () => {
    const products = await fetchRecommendedProducts();
    recommendedProductsContainer.innerHTML = products.map(renderRecommendedProduct).join('');
};

// Initialize
const initialize = async () => {
    await loadCart();
    await loadRecommendedProducts();

    // Add event listeners
    cartItemsContainer.addEventListener('click', handleQuantityChange);
    cartItemsContainer.addEventListener('change', handleQuantityInput);
    cartItemsContainer.addEventListener('click', handleRemoveItem);
    recommendedProductsContainer.addEventListener('click', handleAddToCart);
    checkoutBtn.addEventListener('click', handleCheckout);
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 