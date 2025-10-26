class ChapterChat {
    constructor(options) {
        this.chatId = options.chatId;
        this.userId = options.userId;
        this.userName = options.userName;
        this.userAvatar = options.userAvatar;
        this.requireApproval = options.requireApproval;
        this.allowFileSharing = options.allowFileSharing;
        this.allowMentions = options.allowMentions;
        this.enableNotifications = options.enableNotifications;
        
        this.messagesContainer = document.querySelector('.chat-messages');
        this.messageForm = document.querySelector('form[action*="messages"]');
        this.messageInput = this.messageForm.querySelector('textarea[name="content"]');
        this.fileInput = document.getElementById('fileInput');
        this.attachButton = document.getElementById('attachFile');
        
        this.initialize();
    }

    initialize() {
        // Initialize event listeners
        this.initializeEventListeners();
        
        // Initialize file upload handling
        this.initializeFileUpload();
        
        // Initialize real-time updates
        this.initializeRealTimeUpdates();
        
        // Initialize notifications
        if (this.enableNotifications) {
            this.initializeNotifications();
        }
        
        // Scroll to bottom initially
        this.scrollToBottom();
    }

    initializeEventListeners() {
        // Message form submission
        this.messageForm.addEventListener('submit', (e) => this.handleMessageSubmit(e));
        
        // File attachment
        this.attachButton.addEventListener('click', () => this.fileInput.click());
        
        // Message input handling
        this.messageInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.messageForm.dispatchEvent(new Event('submit'));
            }
        });
    }

    initializeFileUpload() {
        if (!this.allowFileSharing) {
            this.attachButton.style.display = 'none';
            return;
        }

        this.fileInput.addEventListener('change', (e) => {
            const files = Array.from(e.target.files);
            if (files.length > 0) {
                this.handleFileUpload(files);
            }
        });
    }

    initializeRealTimeUpdates() {
        // Subscribe to chat channel
        Echo.private(`chapter.chat.${this.chatId}`)
            .listen('NewChatMessage', (e) => {
                this.handleNewMessage(e.message);
            })
            .listen('MessageApproved', (e) => {
                this.handleMessageApproval(e.message);
            })
            .listen('MessageRejected', (e) => {
                this.handleMessageRejection(e.message);
            })
            .listen('ParticipantJoined', (e) => {
                this.handleParticipantJoined(e.participant);
            })
            .listen('ParticipantLeft', (e) => {
                this.handleParticipantLeft(e.participant);
            });
    }

    initializeNotifications() {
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

    async handleMessageSubmit(e) {
        e.preventDefault();
        
        const content = this.messageInput.value.trim();
        if (!content && !this.fileInput.files.length) return;

        const formData = new FormData(this.messageForm);
        
        try {
            const response = await fetch(this.messageForm.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                const data = await response.json();
                
                if (this.requireApproval) {
                    this.addPendingMessage(data.message);
                } else {
                    this.addMessage(data.message);
                }

                this.messageInput.value = '';
                this.fileInput.value = '';
                this.scrollToBottom();
            }
        } catch (error) {
            console.error('Error sending message:', error);
            this.showError('Failed to send message. Please try again.');
        }
    }

    async handleFileUpload(files) {
        const formData = new FormData();
        files.forEach(file => formData.append('attachments[]', file));

        try {
            const response = await fetch(`/chapters/${this.chatId}/messages/upload`, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.messageInput.value += data.attachments.map(a => `[${a.filename}](${a.url})`).join('\n');
            }
        } catch (error) {
            console.error('Error uploading files:', error);
            this.showError('Failed to upload files. Please try again.');
        }
    }

    handleNewMessage(message) {
        if (message.user_id === this.userId) return;
        
        this.addMessage(message);
        this.scrollToBottom();
        
        if (this.enableNotifications && this.notificationPermission) {
            this.showNotification(message);
        }
    }

    handleMessageApproval(message) {
        const pendingMessage = document.querySelector(`[data-message-id="${message.id}"]`);
        if (pendingMessage) {
            pendingMessage.classList.remove('message-pending');
            pendingMessage.classList.add('message-approved');
        }
    }

    handleMessageRejection(message) {
        const pendingMessage = document.querySelector(`[data-message-id="${message.id}"]`);
        if (pendingMessage) {
            pendingMessage.classList.add('message-rejected');
            pendingMessage.querySelector('.message-body').innerHTML += '<div class="text-danger"><small>Message was rejected</small></div>';
        }
    }

    handleParticipantJoined(participant) {
        this.updateParticipantList(participant, 'joined');
    }

    handleParticipantLeft(participant) {
        this.updateParticipantList(participant, 'left');
    }

    addMessage(message) {
        const messageHtml = this.createMessageHtml(message);
        this.messagesContainer.insertAdjacentHTML('beforeend', messageHtml);
    }

    addPendingMessage(message) {
        const messageHtml = this.createMessageHtml(message, true);
        this.messagesContainer.insertAdjacentHTML('beforeend', messageHtml);
    }

    createMessageHtml(message, isPending = false) {
        const isOwnMessage = message.user_id === this.userId;
        const messageClass = isOwnMessage ? 'message-right' : 'message-left';
        const pendingClass = isPending ? 'message-pending' : '';
        
        let attachmentsHtml = '';
        if (message.attachments && message.attachments.length > 0) {
            attachmentsHtml = `
                <div class="message-attachments">
                    ${message.attachments.map(attachment => `
                        <a href="${attachment.url}" class="btn btn-sm btn-light" target="_blank">
                            <i class="fas fa-paperclip"></i> ${attachment.filename}
                        </a>
                    `).join('')}
                </div>
            `;
        }

        return `
            <div class="message ${messageClass} ${pendingClass}" data-message-id="${message.id}">
                <div class="message-header">
                    <strong>${message.user.name}</strong>
                    <small class="text-muted">${this.formatTimestamp(message.created_at)}</small>
                </div>
                <div class="message-body">
                    ${this.formatMessageContent(message.content)}
                </div>
                ${attachmentsHtml}
            </div>
        `;
    }

    formatMessageContent(content) {
        if (this.allowMentions) {
            content = this.formatMentions(content);
        }
        return content;
    }

    formatMentions(content) {
        return content.replace(/@(\w+)/g, '<span class="mention">@$1</span>');
    }

    formatTimestamp(timestamp) {
        const date = new Date(timestamp);
        return date.toLocaleTimeString();
    }

    updateParticipantList(participant, action) {
        const participantList = document.querySelector('.list-group');
        const existingParticipant = participantList.querySelector(`[data-user-id="${participant.user_id}"]`);
        
        if (action === 'joined' && !existingParticipant) {
            const participantHtml = this.createParticipantHtml(participant);
            participantList.insertAdjacentHTML('beforeend', participantHtml);
        } else if (action === 'left' && existingParticipant) {
            existingParticipant.remove();
        }
    }

    createParticipantHtml(participant) {
        return `
            <div class="list-group-item" data-user-id="${participant.user_id}">
                <div class="d-flex align-items-center">
                    <img src="${participant.user.avatar_url}" class="rounded-circle mr-2" width="32" height="32">
                    <div>
                        <h6 class="mb-0">${participant.user.name}</h6>
                        <small class="text-muted">${participant.role}</small>
                    </div>
                </div>
            </div>
        `;
    }

    showNotification(message) {
        const notification = new Notification('New Message', {
            body: `${message.user.name}: ${message.content}`,
            icon: message.user.avatar_url
        });

        notification.onclick = () => {
            window.focus();
            notification.close();
        };
    }

    showError(message) {
        // You can implement your preferred error notification system here
        console.error(message);
    }

    scrollToBottom() {
        this.messagesContainer.scrollTop = this.messagesContainer.scrollHeight;
    }
}

// Initialize chat when document is ready
document.addEventListener('DOMContentLoaded', () => {
    const chatElement = document.querySelector('.chat-messages');
    if (chatElement) {
        const chatOptions = {
            chatId: chatElement.dataset.chatId,
            userId: chatElement.dataset.userId,
            userName: chatElement.dataset.userName,
            userAvatar: chatElement.dataset.userAvatar,
            requireApproval: chatElement.dataset.requireApproval === 'true',
            allowFileSharing: chatElement.dataset.allowFileSharing === 'true',
            allowMentions: chatElement.dataset.allowMentions === 'true',
            enableNotifications: chatElement.dataset.enableNotifications === 'true'
        };

        window.chapterChat = new ChapterChat(chatOptions);
    }
}); 