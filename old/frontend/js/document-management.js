class DocumentManagement {
    constructor() {
        this.documents = [];
        this.currentPage = 1;
        this.perPage = 10;
        this.totalPages = 1;
        this.filters = {
            search: '',
            chapter_id: '',
            type: '',
            is_public: ''
        };
        this.sortBy = 'created_at';
        this.sortDirection = 'desc';
        
        this.initializeEventListeners();
    }

    initializeEventListeners() {
        // Filter listeners
        document.getElementById('documentSearch').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.loadDocuments();
        });

        document.getElementById('documentChapterFilter').addEventListener('change', (e) => {
            this.filters.chapter_id = e.target.value;
            this.loadDocuments();
        });

        document.getElementById('documentTypeFilter').addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.loadDocuments();
        });

        document.getElementById('documentPublicFilter').addEventListener('change', (e) => {
            this.filters.is_public = e.target.value;
            this.loadDocuments();
        });

        // Sort listeners
        document.querySelectorAll('.document-sort').forEach(element => {
            element.addEventListener('click', (e) => {
                const field = e.target.dataset.sort;
                if (this.sortBy === field) {
                    this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sortBy = field;
                    this.sortDirection = 'asc';
                }
                this.loadDocuments();
            });
        });

        // Form submission
        document.getElementById('documentForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleDocumentSubmit(e.target);
        });

        // Modal close
        document.getElementById('documentModal').addEventListener('hidden.bs.modal', () => {
            this.resetDocumentForm();
        });
    }

    async loadDocuments() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                per_page: this.perPage,
                sort_by: this.sortBy,
                sort_direction: this.sortDirection,
                ...this.filters
            });

            const response = await fetch(`/api/documents?${queryParams}`);
            const data = await response.json();

            if (data.success) {
                this.documents = data.data.data;
                this.totalPages = data.data.last_page;
                this.renderDocuments();
                this.renderPagination();
            }
        } catch (error) {
            console.error('Error loading documents:', error);
            showToast('Error loading documents', 'error');
        }
    }

    renderDocuments() {
        const container = document.getElementById('documentsList');
        container.innerHTML = '';

        this.documents.forEach(document => {
            const documentElement = this.createDocumentElement(document);
            container.appendChild(documentElement);
        });
    }

    createDocumentElement(document) {
        const div = document.createElement('div');
        div.className = 'document-card';
        div.innerHTML = `
            <div class="document-header">
                <div class="document-icon">
                    <i class="${document.getFileTypeIcon()}"></i>
                </div>
                <div class="document-info">
                    <h3>${document.name}</h3>
                    <p class="text-muted">${document.description || 'No description available'}</p>
                </div>
                <div class="document-meta">
                    <span class="badge ${document.is_public ? 'bg-success' : 'bg-warning'}">
                        ${document.is_public ? 'Public' : 'Private'}
                    </span>
                </div>
            </div>
            <div class="document-body">
                <div class="document-details">
                    <p><i class="fas fa-file"></i> ${document.file_type.toUpperCase()}</p>
                    <p><i class="fas fa-weight"></i> ${document.file_size}</p>
                    <p><i class="fas fa-download"></i> ${document.download_count} downloads</p>
                    <p><i class="fas fa-user"></i> Uploaded by ${document.creator.name}</p>
                </div>
            </div>
            <div class="document-footer">
                <button class="btn btn-primary btn-sm" onclick="documentManagement.viewDocument(${document.id})">
                    View Details
                </button>
                <button class="btn btn-success btn-sm" onclick="documentManagement.downloadDocument(${document.id})">
                    Download
                </button>
                <button class="btn btn-danger btn-sm" onclick="documentManagement.deleteDocument(${document.id})">
                    Delete
                </button>
            </div>
        `;
        return div;
    }

    renderPagination() {
        const container = document.getElementById('documentsPagination');
        container.innerHTML = '';

        for (let i = 1; i <= this.totalPages; i++) {
            const button = document.createElement('button');
            button.className = `btn ${i === this.currentPage ? 'btn-primary' : 'btn-outline-primary'}`;
            button.textContent = i;
            button.onclick = () => {
                this.currentPage = i;
                this.loadDocuments();
            };
            container.appendChild(button);
        }
    }

    async handleDocumentSubmit(form) {
        try {
            const formData = new FormData(form);
            const documentId = formData.get('document_id');
            const url = documentId ? `/api/documents/${documentId}` : '/api/documents';
            const method = documentId ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method,
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showToast(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('documentModal')).hide();
                this.loadDocuments();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error submitting document:', error);
            showToast('Error submitting document', 'error');
        }
    }

    async viewDocument(documentId) {
        try {
            const response = await fetch(`/api/documents/${documentId}`);
            const data = await response.json();

            if (data.success) {
                const document = data.data;
                this.populateDocumentForm(document);
                const modal = new bootstrap.Modal(document.getElementById('documentModal'));
                modal.show();
            }
        } catch (error) {
            console.error('Error loading document details:', error);
            showToast('Error loading document details', 'error');
        }
    }

    async downloadDocument(documentId) {
        try {
            window.location.href = `/api/documents/${documentId}/download`;
        } catch (error) {
            console.error('Error downloading document:', error);
            showToast('Error downloading document', 'error');
        }
    }

    async deleteDocument(documentId) {
        if (!confirm('Are you sure you want to delete this document?')) {
            return;
        }

        try {
            const response = await fetch(`/api/documents/${documentId}`, {
                method: 'DELETE'
            });
            const data = await response.json();

            if (data.success) {
                showToast(data.message, 'success');
                this.loadDocuments();
            } else {
                showToast(data.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting document:', error);
            showToast('Error deleting document', 'error');
        }
    }

    populateDocumentForm(document) {
        const form = document.getElementById('documentForm');
        form.document_id.value = document.id;
        form.chapter_id.value = document.chapter_id;
        form.name.value = document.name;
        form.description.value = document.description || '';
        form.is_public.checked = document.is_public;
    }

    resetDocumentForm() {
        const form = document.getElementById('documentForm');
        form.reset();
        form.document_id.value = '';
    }
}

// Initialize the document management system
const documentManagement = new DocumentManagement();
documentManagement.loadDocuments(); 