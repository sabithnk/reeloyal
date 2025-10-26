class ChapterNotifications {
    constructor(options) {
        this.userId = options.userId;
        this.chapterId = options.chapterId;
        this.enableNotifications = options.enableNotifications;
        this.notificationSound = options.notificationSound;
        
        this.notificationContainer = document.getElementById('notificationContainer');
        this.notificationCount = document.getElementById('notificationCount');
        this.notificationList = document.getElementById('notificationList');
        
        this.initialize();
    }

    initialize() {
        // Initialize event listeners
        this.initializeEventListeners();
        
        // Initialize real-time updates
        this.initializeRealTimeUpdates();
        
        // Initialize notifications
        if (this.enableNotifications) {
            this.initializeBrowserNotifications();
        }
        
        // Load initial notifications
        this.loadNotifications();
    }

    initializeEventListeners() {
        // Toggle notification panel
        document.getElementById('notificationToggle')?.addEventListener('click', () => {
            this.toggleNotificationPanel();
        });

        // Mark all as read
        document.getElementById('markAllRead')?.addEventListener('click', () => {
            this.markAllAsRead();
        });

        // Clear all notifications
        document.getElementById('clearAllNotifications')?.addEventListener('click', () => {
            this.clearAllNotifications();
        });
    }

    initializeRealTimeUpdates() {
        // Subscribe to user's notification channel
        Echo.private(`user.${this.userId}`)
            .listen('NewNotification', (e) => {
                this.handleNewNotification(e.notification);
            })
            .listen('NotificationRead', (e) => {
                this.updateNotificationStatus(e.notification);
            });

        // Subscribe to chapter notifications
        Echo.private(`chapter.${this.chapterId}`)
            .listen('ChapterAnnouncement', (e) => {
                this.handleChapterAnnouncement(e.announcement);
            })
            .listen('ChapterEvent', (e) => {
                this.handleChapterEvent(e.event);
            })
            .listen('ChapterMessage', (e) => {
                this.handleChapterMessage(e.message);
            });
    }

    initializeBrowserNotifications() {
        if (!('Notification' in window)) {
            console.log('This browser does not support notifications');
            return;
        }

        Notification.requestPermission().then((permission) => {
            if (permission === 'granted') {
                this.notificationPermission = true;
            }
        });
    }

    async loadNotifications() {
        try {
            const response = await fetch(`/notifications?chapter_id=${this.chapterId}`);
            if (response.ok) {
                const data = await response.json();
                this.renderNotifications(data.notifications);
                this.updateNotificationCount(data.unread_count);
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }

    async markAsRead(notificationId) {
        try {
            const response = await fetch(`/notifications/${notificationId}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                this.updateNotificationStatus({ id: notificationId, read: true });
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    async markAllAsRead() {
        try {
            const response = await fetch(`/notifications/mark-all-read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                this.updateAllNotificationsStatus(true);
            }
        } catch (error) {
            console.error('Error marking all notifications as read:', error);
        }
    }

    async clearAllNotifications() {
        try {
            const response = await fetch(`/notifications/clear-all`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                this.clearNotifications();
            }
        } catch (error) {
            console.error('Error clearing notifications:', error);
        }
    }

    handleNewNotification(notification) {
        this.addNotification(notification);
        this.updateNotificationCount(1, true);
        
        if (this.enableNotifications && this.notificationPermission) {
            this.showBrowserNotification(notification);
        }
        
        if (this.notificationSound) {
            this.playNotificationSound();
        }
    }

    handleChapterAnnouncement(announcement) {
        const notification = {
            type: 'announcement',
            title: 'New Chapter Announcement',
            message: announcement.title,
            data: announcement,
            created_at: new Date().toISOString()
        };
        
        this.handleNewNotification(notification);
    }

    handleChapterEvent(event) {
        const notification = {
            type: 'event',
            title: 'New Chapter Event',
            message: event.title,
            data: event,
            created_at: new Date().toISOString()
        };
        
        this.handleNewNotification(notification);
    }

    handleChapterMessage(message) {
        const notification = {
            type: 'message',
            title: 'New Message',
            message: `${message.user.name}: ${message.content}`,
            data: message,
            created_at: new Date().toISOString()
        };
        
        this.handleNewNotification(notification);
    }

    addNotification(notification) {
        const notificationHtml = this.createNotificationHtml(notification);
        this.notificationList.insertAdjacentHTML('afterbegin', notificationHtml);
    }

    createNotificationHtml(notification) {
        const icon = this.getNotificationIcon(notification.type);
        const timeAgo = this.formatTimeAgo(notification.created_at);
        
        return `
            <div class="notification-item ${notification.read ? 'read' : 'unread'}" data-notification-id="${notification.id}">
                <div class="notification-icon">
                    <i class="fas ${icon}"></i>
                </div>
                <div class="notification-content">
                    <div class="notification-title">${notification.title}</div>
                    <div class="notification-message">${notification.message}</div>
                    <div class="notification-time">${timeAgo}</div>
                </div>
                <div class="notification-actions">
                    <button class="btn btn-sm btn-link mark-read" onclick="chapterNotifications.markAsRead(${notification.id})">
                        <i class="fas fa-check"></i>
                    </button>
                </div>
            </div>
        `;
    }

    getNotificationIcon(type) {
        const icons = {
            announcement: 'fa-bullhorn',
            event: 'fa-calendar',
            message: 'fa-comment',
            default: 'fa-bell'
        };
        
        return icons[type] || icons.default;
    }

    formatTimeAgo(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);
        
        if (seconds < 60) return 'just now';
        
        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return `${minutes}m ago`;
        
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return `${hours}h ago`;
        
        const days = Math.floor(hours / 24);
        if (days < 7) return `${days}d ago`;
        
        return date.toLocaleDateString();
    }

    updateNotificationStatus(notification) {
        const element = this.notificationList.querySelector(`[data-notification-id="${notification.id}"]`);
        if (element) {
            element.classList.remove('unread');
            element.classList.add('read');
        }
    }

    updateAllNotificationsStatus(read) {
        const elements = this.notificationList.querySelectorAll('.notification-item');
        elements.forEach(element => {
            element.classList.remove('unread');
            element.classList.add('read');
        });
    }

    updateNotificationCount(count, increment = false) {
        if (increment) {
            count = parseInt(this.notificationCount.textContent) + count;
        }
        
        this.notificationCount.textContent = count;
        this.notificationCount.style.display = count > 0 ? 'block' : 'none';
    }

    clearNotifications() {
        this.notificationList.innerHTML = '';
        this.updateNotificationCount(0);
    }

    toggleNotificationPanel() {
        this.notificationContainer.classList.toggle('show');
    }

    showBrowserNotification(notification) {
        const browserNotification = new Notification(notification.title, {
            body: notification.message,
            icon: '/images/logo.png'
        });

        browserNotification.onclick = () => {
            window.focus();
            this.handleNotificationClick(notification);
            browserNotification.close();
        };
    }

    playNotificationSound() {
        const audio = new Audio('/sounds/notification.mp3');
        audio.play().catch(error => {
            console.error('Error playing notification sound:', error);
        });
    }

    handleNotificationClick(notification) {
        // Handle notification click based on type
        switch (notification.type) {
            case 'announcement':
                window.location.href = `/chapters/${this.chapterId}/announcements/${notification.data.id}`;
                break;
            case 'event':
                window.location.href = `/chapters/${this.chapterId}/events/${notification.data.id}`;
                break;
            case 'message':
                window.location.href = `/chapters/${this.chapterId}/group-chats/${notification.data.chat_id}`;
                break;
            default:
                window.location.href = `/notifications`;
        }
    }
}

// Initialize notifications when document is ready
document.addEventListener('DOMContentLoaded', () => {
    const notificationContainer = document.getElementById('notificationContainer');
    if (notificationContainer) {
        const notificationOptions = {
            userId: notificationContainer.dataset.userId,
            chapterId: notificationContainer.dataset.chapterId,
            enableNotifications: notificationContainer.dataset.enableNotifications === 'true',
            notificationSound: notificationContainer.dataset.notificationSound === 'true'
        };

        window.chapterNotifications = new ChapterNotifications(notificationOptions);
    }
}); 