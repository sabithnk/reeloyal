// API Base URL
const API_BASE_URL = '/api';

// Authentication Module
const Auth = {
    getToken() {
        return localStorage.getItem('token');
    },

    setToken(token) {
        localStorage.setItem('token', token);
    },

    removeToken() {
        localStorage.removeItem('token');
    },

    getHeaders() {
        return {
            'Authorization': `Bearer ${this.getToken()}`,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        };
    }
};

// Chapters Module
const Chapters = {
    currentPage: 1,
    itemsPerPage: 10,
    filters: {
        status: 'all',
        sortBy: 'name',
        sortOrder: 'asc'
    },

    selectedChapters: new Set(),

    async loadChapters() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.itemsPerPage,
                status: this.filters.status,
                sort_by: this.filters.sortBy,
                sort_order: this.filters.sortOrder
            });

            const response = await fetch(`${API_BASE_URL}/chapters?${queryParams}`, {
                headers: Auth.getHeaders()
            });

            if (!response.ok) {
                throw new Error('Failed to load chapters');
            }

            const data = await response.json();
            this.renderChapters(data.data);
            this.renderPagination(data.meta);
        } catch (error) {
            console.error('Error loading chapters:', error);
            this.showError('Failed to load chapters. Please try again.');
        }
    },

    renderChapters(chapters) {
        const tbody = document.querySelector('.chapters-table tbody');
        tbody.innerHTML = '';

        chapters.forEach(chapter => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="checkbox" class="chapter-checkbox" value="${chapter.id}" 
                           onchange="Chapters.toggleChapterSelection(${chapter.id}, this.checked)">
                </td>
                <td>
                    <div class="chapter-info">
                        <h3>${chapter.name}</h3>
                        <p>${chapter.description || 'No description'}</p>
                    </div>
                </td>
                <td>
                    <span class="status-badge ${chapter.status.toLowerCase()}">
                        ${chapter.status}
                    </span>
                </td>
                <td>
                    <span class="member-count">${chapter.members_count}</span>
                </td>
                <td>
                    <span class="business-count">${chapter.businesses_count}</span>
                </td>
                <td>${new Date(chapter.created_at).toLocaleDateString()}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-action edit" onclick="Chapters.editChapter(${chapter.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-action delete" onclick="Chapters.deleteChapter(${chapter.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });

        this.updateMergeButton();
    },

    toggleChapterSelection(chapterId, checked) {
        if (checked) {
            this.selectedChapters.add(chapterId);
        } else {
            this.selectedChapters.delete(chapterId);
        }
        this.updateMergeButton();
    },

    updateMergeButton() {
        const mergeButton = document.querySelector('.btn-merge-chapters');
        mergeButton.disabled = this.selectedChapters.size !== 2;
    },

    async openMergeModal() {
        if (this.selectedChapters.size !== 2) {
            return;
        }

        try {
            const [sourceId, targetId] = Array.from(this.selectedChapters);
            const sourceChapter = await this.fetchChapterDetails(sourceId);
            const targetChapter = await this.fetchChapterDetails(targetId);

            const sourceSelect = document.querySelector('#sourceChapter');
            const targetSelect = document.querySelector('#targetChapter');

            // Clear existing options
            sourceSelect.innerHTML = '<option value="">Select source chapter</option>';
            targetSelect.innerHTML = '<option value="">Select target chapter</option>';

            // Add options
            const sourceOption = document.createElement('option');
            sourceOption.value = sourceId;
            sourceOption.textContent = `${sourceChapter.name} (${sourceChapter.members_count} members)`;
            sourceSelect.appendChild(sourceOption);

            const targetOption = document.createElement('option');
            targetOption.value = targetId;
            targetOption.textContent = `${targetChapter.name} (${targetChapter.members_count} members)`;
            targetSelect.appendChild(targetOption);

            this.openModal('mergeModal');
        } catch (error) {
            console.error('Error preparing merge modal:', error);
            this.showError('Failed to prepare merge options. Please try again.');
        }
    },

    async fetchChapterDetails(chapterId) {
        const response = await fetch(`${API_BASE_URL}/chapters/${chapterId}`, {
            headers: Auth.getHeaders()
        });

        if (!response.ok) {
            throw new Error('Failed to fetch chapter details');
        }

        return response.json();
    },

    async mergeChapters(formData) {
        try {
            const response = await fetch(`${API_BASE_URL}/chapters/merge`, {
                method: 'POST',
                headers: Auth.getHeaders(),
                body: JSON.stringify(formData)
            });

            if (!response.ok) {
                throw new Error('Failed to merge chapters');
            }

            const data = await response.json();
            this.showSuccess('Chapters merged successfully');
            this.closeModal('mergeModal');
            this.selectedChapters.clear();
            this.loadChapters();
        } catch (error) {
            console.error('Error merging chapters:', error);
            this.showError('Failed to merge chapters. Please try again.');
        }
    },

    renderPagination(meta) {
        const pagination = document.querySelector('.pagination');
        const pageInfo = document.querySelector('.page-info');
        
        // Update page info
        pageInfo.textContent = `Showing ${meta.from} to ${meta.to} of ${meta.total} chapters`;

        // Update pagination buttons
        const prevButton = document.querySelector('.btn-page[data-action="prev"]');
        const nextButton = document.querySelector('.btn-page[data-action="next"]');

        prevButton.disabled = meta.current_page === 1;
        nextButton.disabled = meta.current_page === meta.last_page;

        // Update current page
        this.currentPage = meta.current_page;
    },

    async loadUsers() {
        try {
            const response = await fetch(`${API_BASE_URL}/users`, {
                headers: Auth.getHeaders()
            });

            if (!response.ok) {
                throw new Error('Failed to load users');
            }

            const data = await response.json();
            this.populateUserSelect(data.data);
        } catch (error) {
            console.error('Error loading users:', error);
            this.showError('Failed to load users. Please try again.');
        }
    },

    populateUserSelect(users) {
        const select = document.querySelector('#members');
        select.innerHTML = '';

        users.forEach(user => {
            const option = document.createElement('option');
            option.value = user.id;
            option.textContent = `${user.first_name} ${user.last_name} (${user.email})`;
            select.appendChild(option);
        });
    },

    async createChapter(formData) {
        try {
            const response = await fetch(`${API_BASE_URL}/chapters`, {
                method: 'POST',
                headers: Auth.getHeaders(),
                body: JSON.stringify(formData)
            });

            if (!response.ok) {
                throw new Error('Failed to create chapter');
            }

            const data = await response.json();
            this.showSuccess('Chapter created successfully');
            this.closeModal('chapterModal');
            this.loadChapters();
        } catch (error) {
            console.error('Error creating chapter:', error);
            this.showError('Failed to create chapter. Please try again.');
        }
    },

    async updateChapter(id, formData) {
        try {
            const response = await fetch(`${API_BASE_URL}/chapters/${id}`, {
                method: 'PUT',
                headers: Auth.getHeaders(),
                body: JSON.stringify(formData)
            });

            if (!response.ok) {
                throw new Error('Failed to update chapter');
            }

            const data = await response.json();
            this.showSuccess('Chapter updated successfully');
            this.closeModal('chapterModal');
            this.loadChapters();
        } catch (error) {
            console.error('Error updating chapter:', error);
            this.showError('Failed to update chapter. Please try again.');
        }
    },

    async deleteChapter(id) {
        if (!confirm('Are you sure you want to delete this chapter?')) {
            return;
        }

        try {
            const response = await fetch(`${API_BASE_URL}/chapters/${id}`, {
                method: 'DELETE',
                headers: Auth.getHeaders()
            });

            if (!response.ok) {
                throw new Error('Failed to delete chapter');
            }

            this.showSuccess('Chapter deleted successfully');
            this.loadChapters();
        } catch (error) {
            console.error('Error deleting chapter:', error);
            this.showError('Failed to delete chapter. Please try again.');
        }
    },

    async editChapter(id) {
        try {
            const response = await fetch(`${API_BASE_URL}/chapters/${id}`, {
                headers: Auth.getHeaders()
            });

            if (!response.ok) {
                throw new Error('Failed to load chapter details');
            }

            const chapter = await response.json();
            this.populateEditForm(chapter);
            this.openModal('chapterModal');
        } catch (error) {
            console.error('Error loading chapter details:', error);
            this.showError('Failed to load chapter details. Please try again.');
        }
    },

    populateEditForm(chapter) {
        const form = document.querySelector('#chapterForm');
        form.querySelector('[name="name"]').value = chapter.name;
        form.querySelector('[name="description"]').value = chapter.description || '';
        form.querySelector('[name="status"]').value = chapter.status;
        
        // Set selected members
        const membersSelect = form.querySelector('[name="members[]"]');
        if (chapter.members) {
            Array.from(membersSelect.options).forEach(option => {
                option.selected = chapter.members.some(member => member.id === parseInt(option.value));
            });
        }

        form.dataset.chapterId = chapter.id;
    },

    // Modal Management
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.add('show');
    },

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('show');
    },

    // Filter Management
    updateFilters() {
        this.filters.status = document.querySelector('[name="status"]').value;
        this.filters.sortBy = document.querySelector('[name="sort_by"]').value;
        this.filters.sortOrder = document.querySelector('[name="sort_order"]').value;
        this.currentPage = 1;
        this.loadChapters();
    },

    // Notification Management
    showSuccess(message) {
        // Implement your success notification here
        console.log(message);
        alert(message);
    },

    showError(message) {
        // Implement your error notification here
        console.error(message);
        alert(message);
    }
};

// Event Listeners
document.addEventListener('DOMContentLoaded', () => {
    // Load initial data
    Chapters.loadChapters();
    Chapters.loadUsers();

    // Filter change events
    document.querySelectorAll('.filters select').forEach(select => {
        select.addEventListener('change', () => Chapters.updateFilters());
    });

    // Pagination events
    document.querySelector('.btn-page[data-action="prev"]').addEventListener('click', () => {
        if (Chapters.currentPage > 1) {
            Chapters.currentPage--;
            Chapters.loadChapters();
        }
    });

    document.querySelector('.btn-page[data-action="next"]').addEventListener('click', () => {
        Chapters.currentPage++;
        Chapters.loadChapters();
    });

    // Form submissions
    document.getElementById('chapterForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData.entries());
        
        // Handle multiple select values
        data.members = Array.from(formData.getAll('members[]')).map(id => parseInt(id));
        
        if (e.target.dataset.chapterId) {
            Chapters.updateChapter(e.target.dataset.chapterId, data);
        } else {
            Chapters.createChapter(data);
        }
    });

    // Modal close buttons
    document.querySelectorAll('.close-modal').forEach(button => {
        button.addEventListener('click', () => {
            const modal = button.closest('.modal');
            modal.classList.remove('show');
        });
    });

    // Add new chapter button
    document.querySelector('.btn-add-chapter').addEventListener('click', () => {
        const form = document.getElementById('chapterForm');
        form.reset();
        delete form.dataset.chapterId;
        Chapters.openModal('chapterModal');
    });

    // Merge chapters button
    document.querySelector('.btn-merge-chapters').addEventListener('click', () => {
        Chapters.openMergeModal();
    });

    // Merge form submission
    document.getElementById('mergeForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const data = {
            source_chapter_id: parseInt(formData.get('source_chapter')),
            target_chapter_id: parseInt(formData.get('target_chapter')),
            options: {
                merge_members: formData.get('merge_members') === 'on',
                merge_businesses: formData.get('merge_businesses') === 'on',
                merge_transactions: formData.get('merge_transactions') === 'on'
            }
        };
        Chapters.mergeChapters(data);
    });

    // Split Chapter Functionality
    let selectedMembers = new Set();
    let newChapterMembers = new Set();
    let currentChapterMembers = new Map();

    function initializeSplitFunctionality() {
        const splitButton = document.querySelector('.btn-split-chapter');
        const splitModal = document.getElementById('splitModal');
        const splitForm = document.getElementById('splitForm');
        const sourceChapterSelect = document.getElementById('splitSourceChapter');
        const memberSearch = document.getElementById('memberSearch');
        const moveToNewBtn = document.getElementById('moveToNew');
        const moveToCurrentBtn = document.getElementById('moveToCurrent');

        // Enable split button when a chapter is selected
        document.querySelectorAll('.chapter-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', () => {
                const selectedCount = document.querySelectorAll('.chapter-checkbox:checked').length;
                splitButton.disabled = selectedCount !== 1;
            });
        });

        // Open split modal
        splitButton.addEventListener('click', () => {
            const selectedChapter = document.querySelector('.chapter-checkbox:checked');
            if (selectedChapter) {
                const chapterId = selectedChapter.value;
                const chapterName = selectedChapter.closest('tr').querySelector('.chapter-name').textContent;
                sourceChapterSelect.value = chapterId;
                loadChapterMembers(chapterId);
                splitModal.style.display = 'block';
            }
        });

        // Load chapter members
        async function loadChapterMembers(chapterId) {
            try {
                const response = await fetch(`${API_BASE_URL}/chapters/${chapterId}/members`, {
                    headers: Auth.getHeaders()
                });
                const data = await response.json();
                
                if (response.ok) {
                    currentChapterMembers = new Map(data.members.map(member => [
                        member.id,
                        { ...member, selected: false }
                    ]));
                    renderMemberLists();
                    updateSummary();
                } else {
                    showError(data.message || 'Failed to load chapter members');
                }
            } catch (error) {
                showError('Error loading chapter members');
            }
        }

        // Render member lists
        function renderMemberLists() {
            const memberList = document.getElementById('memberList');
            const newMemberList = document.getElementById('newMemberList');
            
            memberList.innerHTML = '';
            newMemberList.innerHTML = '';

            currentChapterMembers.forEach((member, id) => {
                if (!newChapterMembers.has(id)) {
                    const row = createMemberRow(member, false);
                    memberList.appendChild(row);
                }
            });

            newChapterMembers.forEach(id => {
                const member = currentChapterMembers.get(id);
                if (member) {
                    const row = createMemberRow(member, true);
                    newMemberList.appendChild(row);
                }
            });
        }

        // Create member row
        function createMemberRow(member, isNewChapter) {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>
                    <div class="member-info">
                        <span class="member-name">${member.name}</span>
                        <span class="member-email">${member.email}</span>
                    </div>
                </td>
                <td>$${member.contribution.toFixed(2)}</td>
                <td>
                    <button type="button" class="btn-icon ${isNewChapter ? 'move-to-current' : 'move-to-new'}">
                        <i class="fas fa-${isNewChapter ? 'arrow-left' : 'arrow-right'}"></i>
                    </button>
                </td>
            `;

            const moveButton = row.querySelector('.btn-icon');
            moveButton.addEventListener('click', () => {
                if (isNewChapter) {
                    moveToCurrentChapter(member.id);
                } else {
                    moveToNewChapter(member.id);
                }
            });

            return row;
        }

        // Move member to new chapter
        function moveToNewChapter(memberId) {
            newChapterMembers.add(memberId);
            renderMemberLists();
            updateSummary();
        }

        // Move member to current chapter
        function moveToCurrentChapter(memberId) {
            newChapterMembers.delete(memberId);
            renderMemberLists();
            updateSummary();
        }

        // Update summary
        function updateSummary() {
            const currentCount = currentChapterMembers.size - newChapterMembers.size;
            const newCount = newChapterMembers.size;
            let totalContribution = 0;

            newChapterMembers.forEach(id => {
                const member = currentChapterMembers.get(id);
                if (member) {
                    totalContribution += member.contribution;
                }
            });

            document.getElementById('currentMemberCount').textContent = currentCount;
            document.getElementById('newMemberCount').textContent = newCount;
            document.getElementById('totalContribution').textContent = `$${totalContribution.toFixed(2)}`;
        }

        // Search members
        memberSearch.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#memberList tr');
            
            rows.forEach(row => {
                const name = row.querySelector('.member-name').textContent.toLowerCase();
                const email = row.querySelector('.member-email').textContent.toLowerCase();
                const matches = name.includes(searchTerm) || email.includes(searchTerm);
                row.style.display = matches ? '' : 'none';
            });
        });

        // Handle form submission
        splitForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            if (newChapterMembers.size === 0) {
                showError('Please select at least one member for the new chapter');
                return;
            }

            const formData = new FormData(splitForm);
            const data = {
                source_chapter_id: formData.get('source_chapter'),
                new_chapter_name: formData.get('new_chapter_name'),
                new_chapter_description: formData.get('new_chapter_description'),
                member_ids: Array.from(newChapterMembers)
            };

            try {
                const response = await fetch(`${API_BASE_URL}/chapters/split`, {
                    method: 'POST',
                    headers: Auth.getHeaders(),
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (response.ok) {
                    showSuccess('Chapter split successfully');
                    splitModal.style.display = 'none';
                    splitForm.reset();
                    newChapterMembers.clear();
                    loadChapters(); // Refresh the chapters list
                } else {
                    showError(result.message || 'Failed to split chapter');
                }
            } catch (error) {
                showError('Error splitting chapter');
            }
        });

        // Close modal
        document.querySelectorAll('#splitModal .close-modal').forEach(button => {
            button.addEventListener('click', () => {
                splitModal.style.display = 'none';
                splitForm.reset();
                newChapterMembers.clear();
            });
        });
    }

    // Initialize split functionality when the page loads
    initializeSplitFunctionality();
}); 