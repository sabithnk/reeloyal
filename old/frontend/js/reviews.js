// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const reviewsContainer = document.getElementById('reviewsContainer');
const pagination = document.getElementById('pagination');
const ratingFilter = document.getElementById('ratingFilter');
const verifiedFilter = document.getElementById('verifiedFilter');
const sortFilter = document.getElementById('sortFilter');
const reviewForm = document.getElementById('reviewForm');
const starsInput = document.querySelector('.stars-input');
const reviewImages = document.getElementById('reviewImages');
const imagePreview = document.getElementById('imagePreview');

// State
let currentPage = 1;
let selectedRating = 0;
let selectedImages = [];

// Utility Functions
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString(undefined, options);
}

function getUrlParams() {
    const params = new URLSearchParams(window.location.search);
    return {
        page: parseInt(params.get('page')) || 1,
        rating: params.get('rating') || '',
        verified: params.get('verified') === 'true',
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
async function fetchReviews() {
    try {
        const params = getUrlParams();
        const queryParams = new URLSearchParams({
            page: params.page,
            ...(params.rating && { rating: params.rating }),
            ...(params.verified && { verified: true }),
            ...(params.sort && { sort: params.sort })
        });

        const response = await fetch(`${API_BASE_URL}/products/${productId}/reviews?${queryParams}`);
        if (!response.ok) throw new Error('Failed to fetch reviews');
        return await response.json();
    } catch (error) {
        console.error('Error fetching reviews:', error);
        showError('Failed to load reviews. Please try again later.');
    }
}

async function submitReview(formData) {
    try {
        const response = await fetch(`${API_BASE_URL}/products/${productId}/reviews`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: formData
        });

        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.message || 'Failed to submit review');
        }

        return await response.json();
    } catch (error) {
        console.error('Error submitting review:', error);
        showError(error.message || 'Failed to submit review. Please try again later.');
    }
}

async function markHelpful(reviewId) {
    try {
        const response = await fetch(`${API_BASE_URL}/reviews/${reviewId}/helpful`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) throw new Error('Failed to mark review as helpful');
        return await response.json();
    } catch (error) {
        console.error('Error marking review as helpful:', error);
        showError('Failed to mark review as helpful. Please try again later.');
    }
}

async function unmarkHelpful(reviewId) {
    try {
        const response = await fetch(`${API_BASE_URL}/reviews/${reviewId}/helpful`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) throw new Error('Failed to unmark review as helpful');
        return await response.json();
    } catch (error) {
        console.error('Error unmarking review as helpful:', error);
        showError('Failed to unmark review as helpful. Please try again later.');
    }
}

// Render Functions
function renderReviewCard(review) {
    return `
        <div class="review-card" data-review-id="${review.id}">
            <div class="review-header">
                <div class="reviewer-info">
                    <div class="reviewer-avatar">
                        ${review.user.name.charAt(0).toUpperCase()}
                    </div>
                    <div>
                        <div class="reviewer-name">${review.user.name}</div>
                        ${review.is_verified_purchase ? '<span class="verified-badge">✓ Verified Purchase</span>' : ''}
                    </div>
                </div>
                <div class="review-date">${formatDate(review.created_at)}</div>
            </div>
            <div class="review-rating">
                ${'★'.repeat(review.rating)}${'☆'.repeat(5 - review.rating)}
            </div>
            <div class="review-content">${review.comment}</div>
            ${review.images ? `
                <div class="review-images">
                    ${review.images.map(image => `
                        <img src="/storage/${image}" alt="Review image" class="review-image" onclick="showImagePreview(this.src)">
                    `).join('')}
                </div>
            ` : ''}
            <div class="review-actions">
                <button class="helpful-button ${review.is_helpful ? 'active' : ''}" onclick="handleHelpful(${review.id})">
                    <span>Helpful</span>
                    <span>(${review.helpful_count})</span>
                </button>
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
    await loadReviews();
}

async function handleFilterChange() {
    currentPage = 1;
    updateUrlParams({
        page: 1,
        rating: ratingFilter.value,
        verified: verifiedFilter.checked,
        sort: sortFilter.value
    });
    await loadReviews();
}

async function handleHelpful(reviewId) {
    const button = document.querySelector(`[data-review-id="${reviewId}"] .helpful-button`);
    const isHelpful = button.classList.contains('active');

    try {
        if (isHelpful) {
            await unmarkHelpful(reviewId);
            button.classList.remove('active');
        } else {
            await markHelpful(reviewId);
            button.classList.add('active');
        }
        await loadReviews(); // Refresh to update helpful count
    } catch (error) {
        console.error('Error handling helpful:', error);
    }
}

function handleStarClick(rating) {
    selectedRating = rating;
    starsInput.querySelectorAll('.star').forEach((star, index) => {
        star.classList.toggle('active', index < rating);
    });
}

function handleImageSelect(event) {
    const files = Array.from(event.target.files);
    selectedImages = [...selectedImages, ...files];

    // Update preview
    files.forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
            const preview = document.createElement('div');
            preview.className = 'preview-image';
            preview.innerHTML = `
                <img src="${e.target.result}" alt="Preview">
                <div class="remove-image" onclick="removeImage('${file.name}')">×</div>
            `;
            imagePreview.appendChild(preview);
        };
        reader.readAsDataURL(file);
    });
}

function removeImage(fileName) {
    selectedImages = selectedImages.filter(file => file.name !== fileName);
    const preview = imagePreview.querySelector(`[alt="${fileName}"]`).parentElement;
    preview.remove();
}

async function handleReviewSubmit(event) {
    event.preventDefault();

    if (selectedRating === 0) {
        showError('Please select a rating');
        return;
    }

    const formData = new FormData();
    formData.append('rating', selectedRating);
    formData.append('comment', document.getElementById('reviewComment').value);
    selectedImages.forEach(image => {
        formData.append('images[]', image);
    });

    try {
        await submitReview(formData);
        showSuccess('Review submitted successfully');
        reviewForm.reset();
        selectedRating = 0;
        selectedImages = [];
        imagePreview.innerHTML = '';
        starsInput.querySelectorAll('.star').forEach(star => star.classList.remove('active'));
        await loadReviews();
    } catch (error) {
        console.error('Error submitting review:', error);
    }
}

// Load Functions
async function loadReviews() {
    try {
        const data = await fetchReviews();
        if (!data) return;

        reviewsContainer.innerHTML = data.data.map(renderReviewCard).join('');
        renderPagination(data);
    } catch (error) {
        console.error('Error loading reviews:', error);
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    // Set up event listeners
    ratingFilter.addEventListener('change', handleFilterChange);
    verifiedFilter.addEventListener('change', handleFilterChange);
    sortFilter.addEventListener('change', handleFilterChange);
    reviewForm.addEventListener('submit', handleReviewSubmit);
    reviewImages.addEventListener('change', handleImageSelect);

    starsInput.querySelectorAll('.star').forEach((star, index) => {
        star.addEventListener('click', () => handleStarClick(index + 1));
    });

    // Load initial data
    loadReviews();
}); 