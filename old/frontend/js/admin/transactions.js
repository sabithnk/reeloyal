class TransactionManagement {
    constructor() {
        this.currentPage = 1;
        this.totalPages = 1;
        this.filters = {
            search: '',
            type: '',
            status: '',
            wallet: '',
            startDate: '',
            endDate: ''
        };
        this.selectedTransaction = null;
        this.initializeEventListeners();
        this.loadTransactions();
        this.loadStatistics();
        this.loadWallets();
    }

    initializeEventListeners() {
        // New Transaction Button
        document.getElementById('newTransactionBtn').addEventListener('click', () => {
            this.showTransactionModal();
        });

        // Export Button
        document.getElementById('exportBtn').addEventListener('click', () => {
            this.exportTransactions();
        });

        // Search Input
        document.getElementById('searchInput').addEventListener('input', (e) => {
            this.filters.search = e.target.value;
            this.currentPage = 1;
            this.loadTransactions();
        });

        // Type Filter
        document.getElementById('typeFilter').addEventListener('change', (e) => {
            this.filters.type = e.target.value;
            this.currentPage = 1;
            this.loadTransactions();
        });

        // Status Filter
        document.getElementById('statusFilter').addEventListener('change', (e) => {
            this.filters.status = e.target.value;
            this.currentPage = 1;
            this.loadTransactions();
        });

        // Wallet Filter
        document.getElementById('walletFilter').addEventListener('change', (e) => {
            this.filters.wallet = e.target.value;
            this.currentPage = 1;
            this.loadTransactions();
        });

        // Date Range Filter
        document.getElementById('applyDateFilter').addEventListener('click', () => {
            this.filters.startDate = document.getElementById('startDate').value;
            this.filters.endDate = document.getElementById('endDate').value;
            this.currentPage = 1;
            this.loadTransactions();
        });

        // Reset Filters
        document.getElementById('resetFilters').addEventListener('click', () => {
            this.resetFilters();
        });

        // Pagination
        document.getElementById('prevPage').addEventListener('click', () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.loadTransactions();
            }
        });

        document.getElementById('nextPage').addEventListener('click', () => {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.loadTransactions();
            }
        });

        // Transaction Form Submit
        document.getElementById('transactionForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.processTransaction();
        });

        // Reverse Form Submit
        document.getElementById('reverseForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.reverseTransaction();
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

        document.getElementById('cancelReverseBtn').addEventListener('click', () => {
            this.hideAllModals();
        });

        // Select All Checkbox
        document.getElementById('selectAll').addEventListener('change', (e) => {
            const checkboxes = document.querySelectorAll('.transaction-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = e.target.checked;
            });
        });
    }

    async loadTransactions() {
        try {
            const queryParams = new URLSearchParams({
                page: this.currentPage,
                ...this.filters
            });

            const response = await fetch(`/api/transactions?${queryParams}`);
            const data = await response.json();

            if (data.success) {
                this.renderTransactions(data.data);
                this.updatePagination(data.meta);
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            this.showError('Failed to load transactions');
            console.error('Error loading transactions:', error);
        }
    }

    async loadStatistics() {
        try {
            const queryParams = new URLSearchParams(this.filters);
            const response = await fetch(`/api/transactions/statistics?${queryParams}`);
            const data = await response.json();

            if (data.success) {
                this.updateStatistics(data.data);
            }
        } catch (error) {
            console.error('Error loading statistics:', error);
        }
    }

    async loadWallets() {
        try {
            const response = await fetch('/api/wallets');
            const data = await response.json();

            if (data.success) {
                this.updateWalletOptions(data.data);
            }
        } catch (error) {
            console.error('Error loading wallets:', error);
        }
    }

    renderTransactions(transactions) {
        const tbody = document.getElementById('transactionsTableBody');
        tbody.innerHTML = '';

        transactions.forEach(transaction => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="checkbox" class="transaction-checkbox" value="${transaction.id}">
                </td>
                <td>${transaction.uuid}</td>
                <td>
                    <span class="type-badge ${transaction.type}">
                        ${transaction.type.charAt(0).toUpperCase() + transaction.type.slice(1)}
                    </span>
                </td>
                <td>${transaction.currency} ${transaction.amount.toFixed(2)}</td>
                <td>${transaction.wallet.uuid}</td>
                <td>${transaction.description}</td>
                <td>
                    <span class="status-badge ${transaction.status}">
                        ${transaction.status.charAt(0).toUpperCase() + transaction.status.slice(1)}
                    </span>
                </td>
                <td>${new Date(transaction.created_at).toLocaleString()}</td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-icon view" onclick="transactionManagement.viewTransaction(${transaction.id})">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${transaction.status === 'completed' ? `
                            <button class="btn-icon reverse" onclick="transactionManagement.showReverseModal(${transaction.id})">
                                <i class="fas fa-undo"></i>
                            </button>
                        ` : ''}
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
        document.getElementById('totalTransactions').textContent = stats.total_transactions;
        document.getElementById('totalCredits').textContent = `$${stats.total_credits.toFixed(2)}`;
        document.getElementById('totalDebits').textContent = `$${stats.total_debits.toFixed(2)}`;
        document.getElementById('netAmount').textContent = `$${stats.net_amount.toFixed(2)}`;
    }

    updateWalletOptions(wallets) {
        const walletSelects = [
            document.getElementById('walletFilter'),
            document.getElementById('wallet')
        ];

        walletSelects.forEach(select => {
            if (select) {
                select.innerHTML = '<option value="">All Wallets</option>';
                wallets.forEach(wallet => {
                    const option = document.createElement('option');
                    option.value = wallet.id;
                    option.textContent = `${wallet.uuid} (${wallet.owner.name})`;
                    select.appendChild(option);
                });
            }
        });
    }

    showTransactionModal() {
        const modal = document.getElementById('transactionModal');
        modal.style.display = 'block';
    }

    showReverseModal(transactionId) {
        this.selectedTransaction = transactionId;
        const modal = document.getElementById('reverseModal');
        modal.style.display = 'block';
    }

    async viewTransaction(transactionId) {
        try {
            const response = await fetch(`/api/transactions/${transactionId}`);
            const data = await response.json();

            if (data.success) {
                this.displayTransactionDetails(data.data);
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            this.showError('Failed to load transaction details');
            console.error('Error loading transaction details:', error);
        }
    }

    displayTransactionDetails(transaction) {
        const modal = document.getElementById('transactionDetailsModal');
        const actions = document.getElementById('transactionActions');

        // Update transaction details
        document.getElementById('detailTransactionId').textContent = transaction.uuid;
        document.getElementById('detailType').textContent = transaction.type;
        document.getElementById('detailAmount').textContent = `${transaction.currency} ${transaction.amount.toFixed(2)}`;
        document.getElementById('detailStatus').textContent = transaction.status;
        document.getElementById('detailWallet').textContent = transaction.wallet.uuid;
        document.getElementById('detailDate').textContent = new Date(transaction.created_at).toLocaleString();
        document.getElementById('detailDescription').textContent = transaction.description;

        // Show/hide reversal section
        const reversalSection = document.getElementById('reversalSection');
        if (transaction.reversal) {
            reversalSection.style.display = 'block';
            document.getElementById('detailReversalDate').textContent = new Date(transaction.reversal.created_at).toLocaleString();
            document.getElementById('detailReversalReason').textContent = transaction.reversal.reason;
        } else {
            reversalSection.style.display = 'none';
        }

        // Update action buttons
        actions.innerHTML = '';
        if (transaction.status === 'completed') {
            const reverseButton = document.createElement('button');
            reverseButton.className = 'btn-danger';
            reverseButton.innerHTML = '<i class="fas fa-undo"></i> Reverse Transaction';
            reverseButton.onclick = () => this.showReverseModal(transaction.id);
            actions.appendChild(reverseButton);
        }

        modal.style.display = 'block';
    }

    hideAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
        this.selectedTransaction = null;
    }

    async processTransaction() {
        try {
            const form = document.getElementById('transactionForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch('/api/transactions', {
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
                this.loadTransactions();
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

    async reverseTransaction() {
        try {
            const form = document.getElementById('reverseForm');
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            const response = await fetch(`/api/transactions/${this.selectedTransaction}/reverse`, {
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
                this.loadTransactions();
                this.loadStatistics();
                this.showSuccess(result.message);
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Failed to reverse transaction');
            console.error('Error reversing transaction:', error);
        }
    }

    async exportTransactions() {
        try {
            const queryParams = new URLSearchParams(this.filters);
            const response = await fetch(`/api/transactions/export?${queryParams}`);
            const blob = await response.blob();
            
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `transactions-${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        } catch (error) {
            this.showError('Failed to export transactions');
            console.error('Error exporting transactions:', error);
        }
    }

    resetFilters() {
        this.filters = {
            search: '',
            type: '',
            status: '',
            wallet: '',
            startDate: '',
            endDate: ''
        };
        document.getElementById('searchInput').value = '';
        document.getElementById('typeFilter').value = '';
        document.getElementById('statusFilter').value = '';
        document.getElementById('walletFilter').value = '';
        document.getElementById('startDate').value = '';
        document.getElementById('endDate').value = '';
        this.currentPage = 1;
        this.loadTransactions();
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

// Initialize the transaction management
const transactionManagement = new TransactionManagement(); 