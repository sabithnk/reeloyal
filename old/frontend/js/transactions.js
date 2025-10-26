// API Base URL
const API_BASE_URL = '/api';

// State Management
let currentPage = 1;
let totalPages = 1;
let currentFilters = {
    startDate: '',
    endDate: '',
    type: '',
    status: '',
    minAmount: '',
    maxAmount: '',
    search: ''
};

// Authentication
function getAuthHeaders() {
    const token = localStorage.getItem('auth_token');
    return {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json'
    };
}

// Error handling
function showError(message) {
    // Implement your error notification system here
    console.error(message);
    alert(message);
}

function showSuccess(message) {
    // Implement your success notification system here
    console.log(message);
    alert(message);
}

// Initialize the page
document.addEventListener('DOMContentLoaded', () => {
    initializeFilters();
    loadTransactions();
    initializeEventListeners();
});

// Initialize filters
function initializeFilters() {
    // Set default date range to last 30 days
    const endDate = new Date();
    const startDate = new Date();
    startDate.setDate(startDate.getDate() - 30);

    document.getElementById('startDate').value = startDate.toISOString().split('T')[0];
    document.getElementById('endDate').value = endDate.toISOString().split('T')[0];

    currentFilters.startDate = startDate.toISOString().split('T')[0];
    currentFilters.endDate = endDate.toISOString().split('T')[0];
}

// Initialize event listeners
function initializeEventListeners() {
    // Filter event listeners
    document.getElementById('startDate').addEventListener('change', (e) => {
        currentFilters.startDate = e.target.value;
    });

    document.getElementById('endDate').addEventListener('change', (e) => {
        currentFilters.endDate = e.target.value;
    });

    document.getElementById('transactionType').addEventListener('change', (e) => {
        currentFilters.type = e.target.value;
    });

    document.getElementById('transactionStatus').addEventListener('change', (e) => {
        currentFilters.status = e.target.value;
    });

    document.getElementById('minAmount').addEventListener('change', (e) => {
        currentFilters.minAmount = e.target.value;
    });

    document.getElementById('maxAmount').addEventListener('change', (e) => {
        currentFilters.maxAmount = e.target.value;
    });

    // Search event listener
    document.querySelector('.search-bar input').addEventListener('input', (e) => {
        currentFilters.search = e.target.value;
        debounce(loadTransactions, 500)();
    });

    // Filter buttons
    document.querySelector('.btn-apply-filters').addEventListener('click', () => {
        currentPage = 1;
        loadTransactions();
    });

    document.querySelector('.btn-reset-filters').addEventListener('click', () => {
        resetFilters();
    });

    // Pagination
    document.getElementById('prevPage').addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            loadTransactions();
        }
    });

    document.getElementById('nextPage').addEventListener('click', () => {
        if (currentPage < totalPages) {
            currentPage++;
            loadTransactions();
        }
    });

    // Export button
    document.querySelector('.btn-export').addEventListener('click', exportTransactions);

    // Refresh button
    document.querySelector('.btn-refresh').addEventListener('click', () => {
        loadTransactions();
    });
}

// Reset filters
function resetFilters() {
    currentFilters = {
        startDate: document.getElementById('startDate').value,
        endDate: document.getElementById('endDate').value,
        type: '',
        status: '',
        minAmount: '',
        maxAmount: '',
        search: ''
    };

    document.getElementById('transactionType').value = '';
    document.getElementById('transactionStatus').value = '';
    document.getElementById('minAmount').value = '';
    document.getElementById('maxAmount').value = '';
    document.querySelector('.search-bar input').value = '';

    currentPage = 1;
    loadTransactions();
}

// Load transactions
async function loadTransactions() {
    const tableBody = document.getElementById('transactionsTableBody');
    tableBody.innerHTML = '<tr><td colspan="8" class="loading"></td></tr>';

    try {
        const queryParams = new URLSearchParams({
            page: currentPage,
            ...currentFilters
        });

        const response = await fetch(`${API_BASE_URL}/transactions?${queryParams}`, {
            headers: getAuthHeaders()
        });

        const data = await response.json();

        if (response.ok) {
            renderTransactions(data.transactions);
            updatePagination(data.meta);
        } else {
            showError(data.message || 'Failed to load transactions');
        }
    } catch (error) {
        showError('Error loading transactions');
    }
}

// Render transactions
function renderTransactions(transactions) {
    const tableBody = document.getElementById('transactionsTableBody');
    tableBody.innerHTML = '';

    if (transactions.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="8" class="text-center">No transactions found</td></tr>';
        return;
    }

    transactions.forEach(transaction => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${transaction.id}</td>
            <td>${formatDateTime(transaction.created_at)}</td>
            <td><span class="type-badge type-${transaction.type}">${transaction.type}</span></td>
            <td>${renderEntity(transaction.from)}</td>
            <td>${renderEntity(transaction.to)}</td>
            <td class="amount ${transaction.type}">$${formatAmount(transaction.amount)}</td>
            <td><span class="status-badge status-${transaction.status}">${transaction.status}</span></td>
            <td>
                <div class="action-buttons">
                    <button class="btn-icon" onclick="viewTransaction('${transaction.id}')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </td>
        `;
        tableBody.appendChild(row);
    });
}

// Render entity (user/business/chapter)
function renderEntity(entity) {
    if (!entity) return '-';
    
    return `
        <div class="entity-info">
            <img src="${entity.avatar || '/images/default-avatar.png'}" alt="${entity.name}">
            <div class="entity-details">
                <span class="entity-name">${entity.name}</span>
                <span class="entity-type">${entity.type}</span>
            </div>
        </div>
    `;
}

// Update pagination
function updatePagination(meta) {
    currentPage = meta.current_page;
    totalPages = meta.last_page;

    document.querySelector('.current-page').textContent = currentPage;
    document.querySelector('.total-pages').textContent = totalPages;

    document.getElementById('prevPage').disabled = currentPage === 1;
    document.getElementById('nextPage').disabled = currentPage === totalPages;
}

// View transaction details
async function viewTransaction(id) {
    const modal = document.getElementById('transactionModal');
    modal.style.display = 'block';

    try {
        const response = await fetch(`${API_BASE_URL}/transactions/${id}`, {
            headers: getAuthHeaders()
        });

        const data = await response.json();

        if (response.ok) {
            populateTransactionModal(data);
        } else {
            showError(data.message || 'Failed to load transaction details');
        }
    } catch (error) {
        showError('Error loading transaction details');
    }
}

// Populate transaction modal
function populateTransactionModal(transaction) {
    document.getElementById('modalTransactionId').textContent = transaction.id;
    document.getElementById('modalDateTime').textContent = formatDateTime(transaction.created_at);
    document.getElementById('modalType').textContent = transaction.type;
    document.getElementById('modalAmount').textContent = `$${formatAmount(transaction.amount)}`;
    document.getElementById('modalStatus').textContent = transaction.status;
    document.getElementById('modalFrom').innerHTML = renderEntity(transaction.from);
    document.getElementById('modalTo').innerHTML = renderEntity(transaction.to);
    document.getElementById('modalDescription').textContent = transaction.description || 'No description';
    document.getElementById('modalNotes').value = transaction.notes || '';

    // Save notes event listener
    document.getElementById('saveNotes').onclick = () => saveTransactionNotes(transaction.id);
}

// Save transaction notes
async function saveTransactionNotes(id) {
    const notes = document.getElementById('modalNotes').value;

    try {
        const response = await fetch(`${API_BASE_URL}/transactions/${id}/notes`, {
            method: 'POST',
            headers: {
                ...getAuthHeaders(),
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ notes })
        });

        const data = await response.json();

        if (response.ok) {
            showSuccess('Notes saved successfully');
        } else {
            showError(data.message || 'Failed to save notes');
        }
    } catch (error) {
        showError('Error saving notes');
    }
}

// Export transactions
async function exportTransactions() {
    try {
        const queryParams = new URLSearchParams({
            ...currentFilters,
            export: true
        });

        const response = await fetch(`${API_BASE_URL}/transactions/export?${queryParams}`, {
            headers: getAuthHeaders()
        });

        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `transactions-${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            a.remove();
        } else {
            const data = await response.json();
            showError(data.message || 'Failed to export transactions');
        }
    } catch (error) {
        showError('Error exporting transactions');
    }
}

// Utility functions
function formatDateTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString();
}

function formatAmount(amount) {
    return amount.toFixed(2);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('transactionModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}

// Close modal when clicking close button
document.querySelectorAll('.close-modal').forEach(button => {
    button.addEventListener('click', () => {
        document.getElementById('transactionModal').style.display = 'none';
    });
}); 