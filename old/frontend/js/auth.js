// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const authTabs = document.querySelectorAll('.auth-tab');
const loginForm = document.getElementById('login-form');
const registerForm = document.getElementById('register-form');
const forgotPasswordForm = document.getElementById('forgot-password-form');
const resetPasswordForm = document.getElementById('reset-password-form');

// Utility Functions
const showError = (element, message) => {
    const errorElement = element.nextElementSibling;
    if (errorElement && errorElement.classList.contains('error-message')) {
        errorElement.textContent = message;
    } else {
        const error = document.createElement('div');
        error.className = 'error-message';
        error.textContent = message;
        element.parentNode.insertBefore(error, element.nextSibling);
    }
};

const clearError = (element) => {
    const errorElement = element.nextElementSibling;
    if (errorElement && errorElement.classList.contains('error-message')) {
        errorElement.remove();
    }
};

const validateEmail = (email) => {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
};

const validatePassword = (password) => {
    // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
    const re = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d]{8,}$/;
    return re.test(password);
};

// API Functions
const login = async (credentials) => {
    try {
        const response = await fetch(`${API_BASE_URL}/auth/login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(credentials)
        });
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error logging in:', error);
        return null;
    }
};

const register = async (userData) => {
    try {
        const response = await fetch(`${API_BASE_URL}/auth/register`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(userData)
        });
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error registering:', error);
        return null;
    }
};

const forgotPassword = async (email) => {
    try {
        const response = await fetch(`${API_BASE_URL}/auth/forgot-password`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email })
        });
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error requesting password reset:', error);
        return null;
    }
};

const resetPassword = async (token, password) => {
    try {
        const response = await fetch(`${API_BASE_URL}/auth/reset-password`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ token, password })
        });
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error resetting password:', error);
        return null;
    }
};

// Event Handlers
const handleTabClick = (event) => {
    const tab = event.target;
    const formId = tab.dataset.form;
    
    // Update active tab
    authTabs.forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    
    // Show selected form
    [loginForm, registerForm, forgotPasswordForm, resetPasswordForm].forEach(form => {
        form.style.display = form.id === formId ? 'block' : 'none';
    });
};

const handleLogin = async (event) => {
    event.preventDefault();
    
    const email = loginForm.querySelector('[name="email"]').value;
    const password = loginForm.querySelector('[name="password"]').value;
    const remember = loginForm.querySelector('[name="remember"]').checked;
    
    // Clear previous errors
    clearError(loginForm.querySelector('[name="email"]'));
    clearError(loginForm.querySelector('[name="password"]'));
    
    // Validate input
    if (!email) {
        showError(loginForm.querySelector('[name="email"]'), 'Email is required');
        return;
    }
    if (!validateEmail(email)) {
        showError(loginForm.querySelector('[name="email"]'), 'Invalid email format');
        return;
    }
    if (!password) {
        showError(loginForm.querySelector('[name="password"]'), 'Password is required');
        return;
    }
    
    // Attempt login
    const response = await login({ email, password, remember });
    if (response && response.token) {
        localStorage.setItem('token', response.token);
        window.location.href = '/';
    } else {
        showError(loginForm.querySelector('[name="email"]'), 'Invalid email or password');
    }
};

const handleRegister = async (event) => {
    event.preventDefault();
    
    const name = registerForm.querySelector('[name="name"]').value;
    const email = registerForm.querySelector('[name="email"]').value;
    const password = registerForm.querySelector('[name="password"]').value;
    const passwordConfirmation = registerForm.querySelector('[name="password_confirmation"]').value;
    const terms = registerForm.querySelector('[name="terms"]').checked;
    
    // Clear previous errors
    clearError(registerForm.querySelector('[name="name"]'));
    clearError(registerForm.querySelector('[name="email"]'));
    clearError(registerForm.querySelector('[name="password"]'));
    clearError(registerForm.querySelector('[name="password_confirmation"]'));
    
    // Validate input
    if (!name) {
        showError(registerForm.querySelector('[name="name"]'), 'Name is required');
        return;
    }
    if (!email) {
        showError(registerForm.querySelector('[name="email"]'), 'Email is required');
        return;
    }
    if (!validateEmail(email)) {
        showError(registerForm.querySelector('[name="email"]'), 'Invalid email format');
        return;
    }
    if (!password) {
        showError(registerForm.querySelector('[name="password"]'), 'Password is required');
        return;
    }
    if (!validatePassword(password)) {
        showError(registerForm.querySelector('[name="password"]'), 'Password must be at least 8 characters long and contain uppercase, lowercase, and numbers');
        return;
    }
    if (password !== passwordConfirmation) {
        showError(registerForm.querySelector('[name="password_confirmation"]'), 'Passwords do not match');
        return;
    }
    if (!terms) {
        showError(registerForm.querySelector('[name="terms"]'), 'You must agree to the terms and conditions');
        return;
    }
    
    // Attempt registration
    const response = await register({ name, email, password, password_confirmation: passwordConfirmation });
    if (response && response.token) {
        localStorage.setItem('token', response.token);
        window.location.href = '/';
    } else {
        showError(registerForm.querySelector('[name="email"]'), 'Registration failed. Please try again.');
    }
};

const handleForgotPassword = async (event) => {
    event.preventDefault();
    
    const email = forgotPasswordForm.querySelector('[name="email"]').value;
    
    // Clear previous errors
    clearError(forgotPasswordForm.querySelector('[name="email"]'));
    
    // Validate input
    if (!email) {
        showError(forgotPasswordForm.querySelector('[name="email"]'), 'Email is required');
        return;
    }
    if (!validateEmail(email)) {
        showError(forgotPasswordForm.querySelector('[name="email"]'), 'Invalid email format');
        return;
    }
    
    // Attempt password reset request
    const response = await forgotPassword(email);
    if (response && response.message) {
        alert('Password reset instructions have been sent to your email.');
        handleTabClick({ target: document.querySelector('[data-form="login-form"]') });
    } else {
        showError(forgotPasswordForm.querySelector('[name="email"]'), 'Failed to send reset instructions. Please try again.');
    }
};

const handleResetPassword = async (event) => {
    event.preventDefault();
    
    const token = new URLSearchParams(window.location.search).get('token');
    const password = resetPasswordForm.querySelector('[name="password"]').value;
    const passwordConfirmation = resetPasswordForm.querySelector('[name="password_confirmation"]').value;
    
    // Clear previous errors
    clearError(resetPasswordForm.querySelector('[name="password"]'));
    clearError(resetPasswordForm.querySelector('[name="password_confirmation"]'));
    
    // Validate input
    if (!token) {
        alert('Invalid or expired reset token. Please request a new password reset.');
        return;
    }
    if (!password) {
        showError(resetPasswordForm.querySelector('[name="password"]'), 'Password is required');
        return;
    }
    if (!validatePassword(password)) {
        showError(resetPasswordForm.querySelector('[name="password"]'), 'Password must be at least 8 characters long and contain uppercase, lowercase, and numbers');
        return;
    }
    if (password !== passwordConfirmation) {
        showError(resetPasswordForm.querySelector('[name="password_confirmation"]'), 'Passwords do not match');
        return;
    }
    
    // Attempt password reset
    const response = await resetPassword(token, password);
    if (response && response.message) {
        alert('Password has been reset successfully. Please login with your new password.');
        window.location.href = '/login';
    } else {
        showError(resetPasswordForm.querySelector('[name="password"]'), 'Failed to reset password. Please try again.');
    }
};

// Initialize
const initialize = () => {
    // Add event listeners
    authTabs.forEach(tab => tab.addEventListener('click', handleTabClick));
    loginForm.addEventListener('submit', handleLogin);
    registerForm.addEventListener('submit', handleRegister);
    forgotPasswordForm.addEventListener('submit', handleForgotPassword);
    resetPasswordForm.addEventListener('submit', handleResetPassword);
    
    // Check if we're on the reset password page
    const token = new URLSearchParams(window.location.search).get('token');
    if (token) {
        handleTabClick({ target: document.querySelector('[data-form="reset-password-form"]') });
    }
};

// Start the application
document.addEventListener('DOMContentLoaded', initialize); 