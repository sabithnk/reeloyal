class WalletManagement {
    constructor() {
        this.currentPage = 1;
        this.totalPages = 1;
        this.filters = {
            search: '',
            type: '',
            status: ''
        };
        this.selectedWallet = null;
        this.initializeEventListeners();
        this.loadWallets();
        this.loadStatistics();
    }

    initializeEventListeners() {
        // Add Wallet Button
        document.getElementById('addWalletBtn').addEventListener('click', () => {
            this.showWalletModal();
        });

        // Search Input
        document.getElementById('searchInput').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadWallets();
        });

        // Type Filter
        document.getElementById('typeFilter').addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadWallets();
        });

        // Status Filter
        document.getElementById('statusFilter').addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.currentPage = 1;
            this.loadWallets();
        });

        // Reset Filters
        document.getElementById('resetFilters').addEventListener('click', () => {
            this.resetFilters();
        });

        // Pagination
        document.getElementById('prevPage').addEventListener('click', () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.loadWallets();
            }
        });

        document.getElementById('nextPage').addEventListener('click', () => {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.loadWallets();
            }
        });

        // Wallet Form Submit
        document.getElementById('walletForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.saveWallet();
        });

        // Transaction Form Submit
        document.getElementById('transactionForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.processTransaction();
        });

        // Modal Close Buttons
        document.querySelectorAll('.close-modal').forEach(button => {
            button.addEventListener('click', () => {
                this.hideAllModals();
            });
        });

        // Cancel Buttons
        document.getElementById('cancelBtn').addEventListener('click', () => {
            this.hideAllModals();
        });

        document.getElementById('cancelTransactionBtn').addEventListener('click', () => {
            this.hideAllModals();
        });

        // Delete Confirmation
        document.getElementById('confirmDelete').addEventListener('click', () => {
            this.deleteWallet();
        });

        // Select All Checkbox
        document.getElementById('selectAll').addEventListener('change', (e) => {
            const checkboxes = document.querySelectorAll('.wallet-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = e.target.checked;
            });
        });
    }

    async loadWallets() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                ...this.filters
            });

            const response = await fetch(`/api/wallets?${queryParams}`);
            const data = await response.json();

            if (data.success) {
                this.renderWallets(data.data);
                this.updatePagination(data.meta);
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            this.showError('Failed to load wallets');
            console.error('Error loading wallets:', error);
        }
    }

    async loadStatistics() {
        try {
            const response = await fetch('/api/wallets/statistics');
            const data = await response.json();

            if (data.success) {
                this.updateStatistics(data.data);
            }
        } catch (error) {
            console.error('Error loading statistics:', error);
        }
    }

    renderWallets(wallets) {
        const tbody = document.getElementById('walletsTableBody');
        tbody.innerHTML = '';

        wallets.forEach(wallet => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="checkbox" class="wallet-checkbox" value="${wallet.id}">
                </td>
                <td>${wallet.uuid}</td>
                <td>${wallet.owner.name}</td>
                <td>${wallet.type}</td>
                <td>${wallet.currency} ${wallet.balance.toFixed(2)}</td>
                <td>${wallet.currency}</td>
                <td>
                    <span class="status-badge ${wallet.status}">
                        ${wallet.status.charAt(0).toUpperCase() + wallet.status.slice(1)}
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-icon transaction" onclick="walletManagement.showTransactionModal(${wallet.id})">
                            <i class="fas fa-exchange-alt"></i>
                        </button>
                        <button class="btn-icon edit" onclick="walletManagement.editWallet(${wallet.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-icon delete" onclick="walletManagement.showDeleteModal(${wallet.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    updatePagination(meta) {
        this.totalPages = meta.last_page;
        document.getElementById('pageInfo').textContent = `Page ${this.currentPage} of ${this.totalPages}`;
        document.getElementById('prevPage').disabled = this.currentPage === 1;
        document.getElementById('nextPage').disabled = this.currentPage === this.totalPages;
    }

    updateStatistics(stats) {
        document.getElementById('totalWallets').textContent = stats.total_wallets;
        document.getElementById('totalBalance').textContent = `$${stats.total_balance.toFixed(2)}`;
        document.getElementById('totalTransactions').textContent = stats.total_transactions;
        document.getElementById('transactionVolume').textContent = `$${stats.transaction_volume.toFixed(2)}`;
    }

    showWalletModal(wallet = null) {
        this.selectedWallet = wallet;
        const modal = document.getElementById('walletModal');
        const title = document.getElementById('modalTitle');
        const form = document.getElementById('walletForm');

        title.textContent = wallet ? 'Edit Wallet' : 'Create New Wallet';
        
        if (wallet) {
            form.owner.value = wallet.owner_id;
            form.type.value = wallet.type;
            form.currency.value = wallet.currency;
            form.status.value = wallet.status;
        } else {
            form.reset();
        }

        modal.style.display = 'block';
    }

    showTransactionModal(walletId) {
        this.selectedWallet = walletId;
        const modal = document.getElementById('transactionModal');
        modal.style.display = 'block';
    }

    showDeleteModal(walletId) {
        this.selectedWallet = walletId;
        document.getElementById('deleteModal').style.display = 'block';
    }

    hideAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
        this.selectedWallet = null;
    }

    async saveWallet() {
        try {
            const form = document.getElementById('walletForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const url = this.selectedWallet 
                ? `/api/wallets/${this.selectedWallet}`
                : '/api/wallets';
            
            const method = this.selectedWallet ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                this.hideAllModals();
                this.loadWallets();
                this.loadStatistics();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to save wallet');
            console.error('Error saving wallet:', error);
        }
    }

    async processTransaction() {
        try {
            const form = document.getElementById('transactionForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch(`/api/wallets/${this.selectedWallet}/transactions`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                this.hideAllModals();
                this.loadWallets();
                this.loadStatistics();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to process transaction');
            console.error('Error processing transaction:', error);
        }
    }

    async deleteWallet() {
        try {
            const response = await fetch(`/api/wallets/${this.selectedWallet}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            const result = await response.json();

            if (result.success) {
                this.hideAllModals();
                this.loadWallets();
                this.loadStatistics();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to delete wallet');
            console.error('Error deleting wallet:', error);
        }
    }

    resetFilters() {
        this.filters = {
            search: '',
            type: '',
            status: ''
        };
        document.getElementById('searchInput').value = '';
        document.getElementById('typeFilter').value = '';
        document.getElementById('statusFilter').value = '';
        this.currentPage = 1;
        this.loadWallets();
    }

    showSuccess(message) {
        // Implement your success notification here
        console.log('Success:', message);
    }

    showError(message) {
        // Implement your error notification here
        console.error('Error:', message);
    }
}

// Initialize the wallet management
const walletManagement = new WalletManagement(); 