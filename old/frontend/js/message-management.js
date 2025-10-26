class MessageManagement {
    constructor() {
        this.messages = [];
        this.currentPage = 1;
        this.perPage = 20;
        this.filters = {
            type: '',
            priority: '',
            status: '',
            search: ''
        };
        this.sortBy = 'created_at';
        this.sortDirection = 'desc';
        this.currentView = 'inbox'; // inbox, sent, drafts
        this.initializeEventListeners();
        this.loadMessages();
        this.startUnreadCountPolling();
    }

    initializeEventListeners() {
        // Filter listeners
        document.getElementById('messageTypeFilter')?.addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.loadMessages();
        });

        document.getElementById('messagePriorityFilter')?.addEventListener('change', (e) => {
            this.filters.priority = e.target.value;
            this.loadMessages();
        });

        document.getElementById('messageStatusFilter')?.addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.loadMessages();
        });

        document.getElementById('messageSearch')?.addEventListener('input', debounce((e) => {
            this.filters.search = e.target.value;
            this.loadMessages();
        }, 300));

        // Sort listeners
        document.getElementById('messageSort')?.addEventListener('change', (e) => {
            const [field, direction] = e.target.value.split('_');
            this.sortBy = field;
            this.sortDirection = direction;
            this.loadMessages();
        });

        // View switchers
        document.getElementById('inboxTab')?.addEventListener('click', () => {
            this.currentView = 'inbox';
            this.loadMessages();
        });

        document.getElementById('sentTab')?.addEventListener('click', () => {
            this.currentView = 'sent';
            this.loadMessages();
        });

        document.getElementById('draftsTab')?.addEventListener('click', () => {
            this.currentView = 'drafts';
            this.loadMessages();
        });

        // Form submission
        document.getElementById('messageForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleMessageSubmit(e.target);
        });

        // Modal events
        const messageModal = document.getElementById('messageModal');
        if (messageModal) {
            messageModal.addEventListener('hidden.bs.modal', () => {
                this.resetMessageForm();
            });
        }
    }

    async loadMessages() {
        try {
            const response = await fetch(`/api/messages/${this.currentView}?${new URLSearchParams({
                page: this.currentPage,
                per_page: this.perPage,
                ...this.filters,
                sort_by: this.sortBy,
                sort_direction: this.sortDirection
            })}`);

            if (!response.ok) throw new Error('Failed to load messages');

            const data = await response.json();
            this.messages = data.data;
            this.renderMessages();
            this.renderPagination(data.meta);
        } catch (error) {
            console.error('Error loading messages:', error);
            showToast('Error loading messages', 'error');
        }
    }

    renderMessages() {
        const container = document.getElementById('messagesContainer');
        if (!container) return;

        container.innerHTML = this.messages.map(message => `
            <div class="message-card ${message.read_at ? '' : 'unread'}" data-message-id="${message.uuid}">
                <div class="message-header">
                    <div class="message-type">
                        <i class="${message.getTypeIcon()}"></i>
                        <span class="badge bg-${message.getPriorityClass()}">${message.priority}</span>
                    </div>
                    <div class="message-date">
                        ${formatDate(message.created_at)}
                    </div>
                </div>
                <div class="message-body">
                    <h5 class="message-subject">${message.subject}</h5>
                    <p class="message-preview">${message.content.substring(0, 100)}${message.content.length > 100 ? '...' : ''}</p>
                </div>
                <div class="message-footer">
                    <div class="message-sender">
                        ${this.currentView === 'inbox' ? `From: ${message.sender.name}` : `To: ${message.recipient?.name || 'Chapter Members'}`}
                    </div>
                    <div class="message-actions">
                        <button class="btn btn-sm btn-primary" onclick="messageManagement.viewMessage('${message.uuid}')">
                            <i class="fas fa-eye"></i> View
                        </button>
                        ${this.currentView === 'drafts' ? `
                            <button class="btn btn-sm btn-success" onclick="messageManagement.editMessage('${message.uuid}')">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        ` : ''}
                        <button class="btn btn-sm btn-danger" onclick="messageManagement.deleteMessage('${message.uuid}')">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    renderPagination(meta) {
        const container = document.getElementById('paginationContainer');
        if (!container) return;

        const totalPages = Math.ceil(meta.total / meta.per_page);
        let paginationHtml = '';

        if (totalPages > 1) {
            paginationHtml = `
                <nav aria-label="Message pagination">
                    <ul class="pagination justify-content-center">
                        <li class="page-item ${meta.current_page === 1 ? 'disabled' : ''}">
                            <a class="page-link" href="#" onclick="event.preventDefault(); messageManagement.changePage(${meta.current_page - 1})">
                                Previous
                            </a>
                        </li>
            `;

            for (let i = 1; i <= totalPages; i++) {
                paginationHtml += `
                    <li class="page-item ${meta.current_page === i ? 'active' : ''}">
                        <a class="page-link" href="#" onclick="event.preventDefault(); messageManagement.changePage(${i})">
                            ${i}
                        </a>
                    </li>
                `;
            }

            paginationHtml += `
                        <li class="page-item ${meta.current_page === totalPages ? 'disabled' : ''}">
                            <a class="page-link" href="#" onclick="event.preventDefault(); messageManagement.changePage(${meta.current_page + 1})">
                                Next
                            </a>
                        </li>
                    </ul>
                </nav>
            `;
        }

        container.innerHTML = paginationHtml;
    }

    async handleMessageSubmit(form) {
        try {
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch('/api/messages', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            if (!response.ok) throw new Error('Failed to send message');

            const result = await response.json();
            showToast('Message sent successfully', 'success');
            bootstrap.Modal.getInstance(document.getElementById('messageModal')).hide();
            this.loadMessages();
        } catch (error) {
            console.error('Error sending message:', error);
            showToast('Error sending message', 'error');
        }
    }

    async viewMessage(messageId) {
        try {
            const response = await fetch(`/api/messages/${messageId}`);
            if (!response.ok) throw new Error('Failed to load message');

            const data = await response.json();
            const message = data.data;

            // Mark as read if it's an inbox message
            if (this.currentView === 'inbox' && !message.read_at) {
                await this.markAsRead(messageId);
            }

            // Show message in modal
            const modal = new bootstrap.Modal(document.getElementById('messageViewModal'));
            document.getElementById('messageViewContent').innerHTML = `
                <div class="message-view">
                    <div class="message-view-header">
                        <h4>${message.subject}</h4>
                        <div class="message-meta">
                            <span class="badge bg-${message.getPriorityClass()}">${message.priority}</span>
                            <span class="message-date">${formatDate(message.created_at)}</span>
                        </div>
                    </div>
                    <div class="message-view-body">
                        <div class="message-sender">
                            ${this.currentView === 'inbox' ? `From: ${message.sender.name}` : `To: ${message.recipient?.name || 'Chapter Members'}`}
                        </div>
                        <div class="message-content">
                            ${message.content}
                        </div>
                    </div>
                    ${message.parent_id ? `
                        <div class="message-thread">
                            <h5>Message Thread</h5>
                            <div id="messageThread"></div>
                        </div>
                    ` : ''}
                    <div class="message-actions">
                        ${!message.parent_id ? `
                            <button class="btn btn-primary" onclick="messageManagement.replyToMessage('${message.uuid}')">
                                <i class="fas fa-reply"></i> Reply
                            </button>
                        ` : ''}
                        <button class="btn btn-danger" onclick="messageManagement.deleteMessage('${message.uuid}')">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            `;

            if (message.parent_id) {
                this.loadMessageThread(messageId);
            }

            modal.show();
        } catch (error) {
            console.error('Error viewing message:', error);
            showToast('Error loading message', 'error');
        }
    }

    async loadMessageThread(messageId) {
        try {
            const response = await fetch(`/api/messages/${messageId}/thread`);
            if (!response.ok) throw new Error('Failed to load message thread');

            const data = await response.json();
            const thread = data.data;

            document.getElementById('messageThread').innerHTML = thread.map(message => `
                <div class="thread-message ${message.uuid === messageId ? 'active' : ''}">
                    <div class="thread-message-header">
                        <span class="thread-sender">${message.sender.name}</span>
                        <span class="thread-date">${formatDate(message.created_at)}</span>
                    </div>
                    <div class="thread-content">${message.content}</div>
                </div>
            `).join('');
        } catch (error) {
            console.error('Error loading message thread:', error);
            showToast('Error loading message thread', 'error');
        }
    }

    async replyToMessage(messageId) {
        try {
            const response = await fetch(`/api/messages/${messageId}`);
            if (!response.ok) throw new Error('Failed to load message');

            const data = await response.json();
            const message = data.data;

            // Populate reply form
            const form = document.getElementById('messageForm');
            form.querySelector('[name="subject"]').value = `Re: ${message.subject}`;
            form.querySelector('[name="recipient_id"]').value = message.sender_id;
            form.querySelector('[name="chapter_id"]').value = message.chapter_id;
            form.querySelector('[name="type"]').value = 'direct';
            form.querySelector('[name="priority"]').value = message.priority;

            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('messageModal'));
            modal.show();
        } catch (error) {
            console.error('Error preparing reply:', error);
            showToast('Error preparing reply', 'error');
        }
    }

    async deleteMessage(messageId) {
        if (!confirm('Are you sure you want to delete this message?')) return;

        try {
            const response = await fetch(`/api/messages/${messageId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (!response.ok) throw new Error('Failed to delete message');

            showToast('Message deleted successfully', 'success');
            this.loadMessages();
        } catch (error) {
            console.error('Error deleting message:', error);
            showToast('Error deleting message', 'error');
        }
    }

    async markAsRead(messageId) {
        try {
            const response = await fetch(`/api/messages/${messageId}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (!response.ok) throw new Error('Failed to mark message as read');

            this.updateUnreadCount();
        } catch (error) {
            console.error('Error marking message as read:', error);
        }
    }

    async updateUnreadCount() {
        try {
            const response = await fetch('/api/messages/unread-count');
            if (!response.ok) throw new Error('Failed to get unread count');

            const data = await response.json();
            const count = data.data.count;

            const badge = document.getElementById('unreadCountBadge');
            if (badge) {
                badge.textContent = count;
                badge.style.display = count > 0 ? 'inline' : 'none';
            }
        } catch (error) {
            console.error('Error updating unread count:', error);
        }
    }

    startUnreadCountPolling() {
        setInterval(() => this.updateUnreadCount(), 30000); // Poll every 30 seconds
    }

    changePage(page) {
        this.currentPage = page;
        this.loadMessages();
    }

    resetMessageForm() {
        const form = document.getElementById('messageForm');
        if (form) {
            form.reset();
            form.querySelector('[name="type"]').value = 'direct';
            form.querySelector('[name="priority"]').value = 'medium';
            form.querySelector('[name="status"]').value = 'draft';
        }
    }
}

// Initialize message management
const messageManagement = new MessageManagement(); 