// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const notificationsList = document.querySelector('.notifications-list');
const notificationsEmpty = document.querySelector('.notifications-empty');
const paginationContainer = document.querySelector('.pagination');
const markAllReadBtn = document.getElementById('markAllRead');
const clearAllBtn = document.getElementById('clearAll');
const filterBtns = document.querySelectorAll('.filter-btn');
const notificationsCount = document.querySelector('.notifications-count');

// State
let currentPage = 1;
let currentFilter = 'all';
let currentType = null;

// Utility Functions
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;

    // Less than 24 hours
    if (diff < 24 * 60 * 60 * 1000) {
        const hours = Math.floor(diff / (60 * 60 * 1000));
        if (hours === 0) {
            const minutes = Math.floor(diff / (60 * 1000));
            return `${minutes} minute${minutes !== 1 ? 's' : ''} ago`;
        }
        return `${hours} hour${hours !== 1 ? 's' : ''} ago`;
    }

    // Less than 7 days
    if (diff < 7 * 24 * 60 * 60 * 1000) {
        const days = Math.floor(diff / (24 * 60 * 60 * 1000));
        return `${days} day${days !== 1 ? 's' : ''} ago`;
    }

    // Otherwise, show the date
    return date.toLocaleDateString();
}

function getNotificationIcon(type) {
    switch (type) {
        case 'order_status':
            return 'fas fa-box';
        case 'product_restock':
            return 'fas fa-undo';
        case 'price_change':
            return 'fas fa-tag';
        default:
            return 'fas fa-bell';
    }
}

// API Functions
async function fetchNotifications() {
    try {
        const params = new URLSearchParams({
            page: currentPage
        });

        if (currentFilter === 'unread') {
            params.append('read', 'false');
        }

        if (currentType) {
            params.append('type', currentType);
        }

        const response = await fetch(`${API_BASE_URL}/notifications?${params}`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) {
            throw new Error('Failed to fetch notifications');
        }

        return await response.json();
    } catch (error) {
        console.error('Error fetching notifications:', error);
        return null;
    }
}

async function fetchUnreadCount() {
    try {
        const response = await fetch(`${API_BASE_URL}/notifications/unread-count`, {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) {
            throw new Error('Failed to fetch unread count');
        }

        const data = await response.json();
        return data.count;
    } catch (error) {
        console.error('Error fetching unread count:', error);
        return 0;
    }
}

async function markAsRead(notificationId) {
    try {
        const response = await fetch(`${API_BASE_URL}/notifications/${notificationId}/read`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) {
            throw new Error('Failed to mark notification as read');
        }

        return true;
    } catch (error) {
        console.error('Error marking notification as read:', error);
        return false;
    }
}

async function markAllAsRead() {
    try {
        const response = await fetch(`${API_BASE_URL}/notifications/read-all`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) {
            throw new Error('Failed to mark all notifications as read');
        }

        return true;
    } catch (error) {
        console.error('Error marking all notifications as read:', error);
        return false;
    }
}

async function deleteNotification(notificationId) {
    try {
        const response = await fetch(`${API_BASE_URL}/notifications/${notificationId}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) {
            throw new Error('Failed to delete notification');
        }

        return true;
    } catch (error) {
        console.error('Error deleting notification:', error);
        return false;
    }
}

async function deleteAllNotifications() {
    try {
        const response = await fetch(`${API_BASE_URL}/notifications`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        });

        if (!response.ok) {
            throw new Error('Failed to delete all notifications');
        }

        return true;
    } catch (error) {
        console.error('Error deleting all notifications:', error);
        return false;
    }
}

// Render Functions
function renderNotification(notification) {
    const icon = getNotificationIcon(notification.type);
    const timeAgo = formatDate(notification.created_at);
    const isUnread = !notification.read_at;

    return `
        <div class="notification-item ${isUnread ? 'unread' : ''}" data-id="${notification.id}">
            <div class="notification-icon">
                <i class="${icon}"></i>
            </div>
            <div class="notification-content">
                <div class="notification-title">${notification.title}</div>
                <div class="notification-message">${notification.message}</div>
                <div class="notification-meta">
                    <div class="notification-time">
                        <i class="far fa-clock"></i>
                        ${timeAgo}
                    </div>
                    <div class="notification-actions">
                        ${isUnread ? `
                            <button class="mark-read" title="Mark as read">
                                <i class="fas fa-check"></i>
                            </button>
                        ` : ''}
                        <button class="delete" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function renderPagination(data) {
    const { current_page, last_page } = data;
    let html = '';

    // Previous button
    html += `
        <button class="prev-page" ${current_page === 1 ? 'disabled' : ''}>
            <i class="fas fa-chevron-left"></i>
        </button>
    `;

    // Page numbers
    for (let i = 1; i <= last_page; i++) {
        html += `
            <button class="page-number ${i === current_page ? 'active' : ''}" data-page="${i}">
                ${i}
            </button>
        `;
    }

    // Next button
    html += `
        <button class="next-page" ${current_page === last_page ? 'disabled' : ''}>
            <i class="fas fa-chevron-right"></i>
        </button>
    `;

    paginationContainer.innerHTML = html;
}

// Event Handlers
async function handlePageChange(page) {
    currentPage = page;
    await loadNotifications();
}

async function handleFilterChange(filter) {
    currentFilter = filter;
    currentPage = 1;
    await loadNotifications();
}

async function handleTypeChange(type) {
    currentType = type;
    currentPage = 1;
    await loadNotifications();
}

async function handleMarkAsRead(notificationId) {
    const success = await markAsRead(notificationId);
    if (success) {
        await loadNotifications();
        await updateUnreadCount();
    }
}

async function handleDelete(notificationId) {
    const success = await deleteNotification(notificationId);
    if (success) {
        await loadNotifications();
        await updateUnreadCount();
    }
}

async function handleMarkAllAsRead() {
    const success = await markAllAsRead();
    if (success) {
        await loadNotifications();
        await updateUnreadCount();
    }
}

async function handleClearAll() {
    if (confirm('Are you sure you want to delete all notifications?')) {
        const success = await deleteAllNotifications();
        if (success) {
            await loadNotifications();
            await updateUnreadCount();
        }
    }
}

// Load Functions
async function loadNotifications() {
    const data = await fetchNotifications();
    if (!data) return;

    if (data.data.length === 0) {
        notificationsList.style.display = 'none';
        notificationsEmpty.style.display = 'block';
    } else {
        notificationsList.style.display = 'flex';
        notificationsEmpty.style.display = 'none';
        notificationsList.innerHTML = data.data.map(renderNotification).join('');
    }

    renderPagination(data);
}

async function updateUnreadCount() {
    const count = await fetchUnreadCount();
    notificationsCount.textContent = count;
    notificationsCount.style.display = count > 0 ? 'inline' : 'none';
}

// Event Listeners
document.addEventListener('DOMContentLoaded', async () => {
    await loadNotifications();
    await updateUnreadCount();

    // Filter buttons
    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            if (btn.dataset.filter) {
                handleFilterChange(btn.dataset.filter);
            } else if (btn.dataset.type) {
                handleTypeChange(btn.dataset.type);
            }
        });
    });

    // Mark all as read
    markAllReadBtn.addEventListener('click', handleMarkAllAsRead);

    // Clear all
    clearAllBtn.addEventListener('click', handleClearAll);

    // Pagination
    paginationContainer.addEventListener('click', (e) => {
        const target = e.target.closest('button');
        if (!target) return;

        if (target.classList.contains('prev-page')) {
            handlePageChange(currentPage - 1);
        } else if (target.classList.contains('next-page')) {
            handlePageChange(currentPage + 1);
        } else if (target.classList.contains('page-number')) {
            handlePageChange(parseInt(target.dataset.page));
        }
    });

    // Notification actions
    notificationsList.addEventListener('click', async (e) => {
        const target = e.target.closest('button');
        if (!target) return;

        const notificationItem = target.closest('.notification-item');
        const notificationId = notificationItem.dataset.id;

        if (target.classList.contains('mark-read')) {
            await handleMarkAsRead(notificationId);
        } else if (target.classList.contains('delete')) {
            await handleDelete(notificationId);
        }
    });
}); 