// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const checkoutForm = document.getElementById('checkout-form');
const shippingInfo = document.getElementById('shipping-info');
const billingInfo = document.getElementById('billing-info');
const paymentMethod = document.getElementById('payment-method');
const orderSummary = document.getElementById('order-summary');
const placeOrderBtn = document.getElementById('place-order');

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

const createOrder = async (orderData) => {
    try {
        const response = await fetch(`${API_BASE_URL}/orders`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify(orderData)
        });
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error creating order:', error);
        return null;
    }
};

// Render Functions
const renderOrderSummary = (items, totals) => {
    return `
        <div class="summary-items">
            ${items.map(item => `
                <div class="summary-item">
                    <span class="item-name">${item.name} × ${item.quantity}</span>
                    <span class="item-price">${formatPrice(item.price * item.quantity)}</span>
                </div>
            `).join('')}
        </div>
        <div class="summary-totals">
            <div class="summary-row">
                <span>Subtotal</span>
                <span>${formatPrice(totals.subtotal)}</span>
            </div>
            <div class="summary-row">
                <span>Shipping</span>
                <span>${formatPrice(totals.shipping)}</span>
            </div>
            <div class="summary-row">
                <span>Tax</span>
                <span>${formatPrice(totals.tax)}</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span>${formatPrice(totals.total)}</span>
            </div>
        </div>
    `;
};

// Event Handlers
const handleSameAsShipping = (event) => {
    const checked = event.target.checked;
    const billingFields = billingInfo.querySelectorAll('input, select');
    
    billingFields.forEach(field => {
        field.disabled = checked;
        if (checked) {
            const shippingField = shippingInfo.querySelector(`[name="${field.name}"]`);
            if (shippingField) {
                field.value = shippingField.value;
            }
        }
    });
};

const handlePaymentMethodChange = (event) => {
    const method = event.target.value;
    const cardFields = document.getElementById('card-fields');
    const paypalFields = document.getElementById('paypal-fields');

    if (method === 'card') {
        cardFields.style.display = 'block';
        paypalFields.style.display = 'none';
    } else if (method === 'paypal') {
        cardFields.style.display = 'none';
        paypalFields.style.display = 'block';
    }
};

const handlePlaceOrder = async (event) => {
    event.preventDefault();

    // Disable the submit button
    placeOrderBtn.disabled = true;
    placeOrderBtn.textContent = 'Processing...';

    try {
        // Get form data
        const formData = new FormData(checkoutForm);
        const orderData = {
            shipping_info: {
                full_name: formData.get('shipping_full_name'),
                address: formData.get('shipping_address'),
                city: formData.get('shipping_city'),
                state: formData.get('shipping_state'),
                zip_code: formData.get('shipping_zip'),
                phone: formData.get('shipping_phone')
            },
            billing_info: formData.get('same_as_shipping') === 'on' ? null : {
                full_name: formData.get('billing_full_name'),
                address: formData.get('billing_address'),
                city: formData.get('billing_city'),
                state: formData.get('billing_state'),
                zip_code: formData.get('billing_zip'),
                phone: formData.get('billing_phone')
            },
            payment_method: formData.get('payment_method'),
            card_info: formData.get('payment_method') === 'card' ? {
                number: formData.get('card_number'),
                expiry: formData.get('card_expiry'),
                cvv: formData.get('card_cvv')
            } : null,
            notes: formData.get('order_notes')
        };

        // Create order
        const order = await createOrder(orderData);
        if (order) {
            // Redirect to order confirmation page
            window.location.href = `/order/${order.id}`;
        } else {
            alert('Failed to create order. Please try again.');
        }
    } catch (error) {
        console.error('Error placing order:', error);
        alert('An error occurred. Please try again.');
    } finally {
        // Re-enable the submit button
        placeOrderBtn.disabled = false;
        placeOrderBtn.textContent = 'Place Order';
    }
};

// Load Functions
const loadOrderSummary = async () => {
    const { items, totals } = await fetchCart();
    orderSummary.innerHTML = renderOrderSummary(items, totals);
};

// Initialize
const initialize = async () => {
    await loadOrderSummary();

    // Add event listeners
    document.getElementById('same_as_shipping').addEventListener('change', handleSameAsShipping);
    paymentMethod.addEventListener('change', handlePaymentMethodChange);
    checkoutForm.addEventListener('submit', handlePlaceOrder);
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 