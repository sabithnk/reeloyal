// Business Hierarchy Management
document.addEventListener('DOMContentLoaded', function() {
    // Initialize variables
    let currentPage = 1;
    let selectedHierarchies = new Set();
    let filters = {
        search: '',
        type: '',
        status: ''
    };

    // Set up event listeners
    setupEventListeners();
    
    // Load initial data
    loadBusinesses();
    loadHierarchyTree();

    // Set up real-time updates
    setupRealTimeUpdates();
});

// Set up event listeners
function setupEventListeners() {
    // Search input
    document.getElementById('searchInput').addEventListener('input', debounce(function(e) {
        filters.search = e.target.value;
        currentPage = 1;
        loadBusinesses();
    }, 300));

    // Type filter
    document.getElementById('typeFilter').addEventListener('change', function(e) {
        filters.type = e.target.value;
        currentPage = 1;
        loadBusinesses();
    });

    // Status filter
    document.getElementById('statusFilter').addEventListener('change', function(e) {
        filters.status = e.target.value;
        currentPage = 1;
        loadBusinesses();
    });

    // Apply filters button
    document.getElementById('applyFiltersBtn').addEventListener('click', function() {
        currentPage = 1;
        loadBusinesses();
    });

    // Select all checkbox
    document.getElementById('selectAll').addEventListener('change', function(e) {
        const checkboxes = document.querySelectorAll('input[name="hierarchy_ids[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = e.target.checked;
            if (e.target.checked) {
                selectedHierarchies.add(checkbox.value);
            } else {
                selectedHierarchies.delete(checkbox.value);
            }
        });
        updateBulkActions();
    });

    // Create hierarchy button
    document.getElementById('createHierarchyBtn').addEventListener('click', function() {
        loadBusinessOptions();
        const modal = new bootstrap.Modal(document.getElementById('createHierarchyModal'));
        modal.show();
    });

    // Create hierarchy form submission
    document.getElementById('saveHierarchyBtn').addEventListener('click', function() {
        const form = document.getElementById('createHierarchyForm');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        if (data.settings) {
            try {
                data.settings = JSON.parse(data.settings);
            } catch (e) {
                data.settings = {};
            }
        }
        
        createHierarchy(data);
    });

    // Edit hierarchy form submission
    document.getElementById('updateHierarchyBtn').addEventListener('click', function() {
        const form = document.getElementById('editHierarchyForm');
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        const id = document.getElementById('editHierarchyId').value;
        
        if (data.settings) {
            try {
                data.settings = JSON.parse(data.settings);
            } catch (e) {
                data.settings = {};
            }
        }
        
        updateHierarchy(id, data);
    });

    // Confirm delete button
    document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
        if (selectedHierarchies.size > 0) {
            deleteHierarchies(Array.from(selectedHierarchies));
        }
    });
}

// Load businesses
function loadBusinesses() {
    const tableBody = document.getElementById('businessTableBody');
    tableBody.innerHTML = '<tr><td colspan="7" class="text-center">Loading...</td></tr>';
    
    const queryParams = new URLSearchParams({
        page: currentPage,
        ...filters
    });

    fetch(`/api/admin/businesses?${queryParams}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderBusinesses(data.data);
                renderPagination(data.meta);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error loading businesses:', error);
            showNotification('Error loading businesses', 'error');
        });
}

// Load hierarchy tree
function loadHierarchyTree() {
    const treeContainer = document.getElementById('hierarchyTree');
    treeContainer.innerHTML = '<div class="loading"></div>';

    fetch('/api/admin/business-hierarchy/tree')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderHierarchyTree(data.data);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error loading hierarchy tree:', error);
            showNotification('Error loading hierarchy tree', 'error');
        });
}

// Render businesses
function renderBusinesses(businesses) {
    const tableBody = document.getElementById('businessTableBody');
    
    if (businesses.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center">
                    <div class="empty-state">
                        <i class="fas fa-building"></i>
                        <h3>No Businesses Found</h3>
                        <p>Create your first business to get started</p>
                        <button class="btn btn-primary" id="createFirstBusinessBtn">
                            <i class="fas fa-plus"></i> Create Business
                        </button>
                    </div>
                </td>
            </tr>
        `;
        
        document.getElementById('createFirstBusinessBtn').addEventListener('click', function() {
            window.location.href = '/admin/businesses/create';
        });
        
        return;
    }
    
    tableBody.innerHTML = businesses.map(business => `
        <tr>
            <td>
                <input type="checkbox" class="form-check-input" name="hierarchy_ids[]" value="${business.id}">
            </td>
            <td>${business.name}</td>
            <td>${formatBusinessType(business.type)}</td>
            <td>${business.parent ? business.parent.name : 'None'}</td>
            <td>${business.children_count}</td>
            <td>
                <span class="status-badge ${business.status}">
                    ${formatStatus(business.status)}
                </span>
            </td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-sm btn-outline-primary" onclick="viewBusiness(${business.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-success" onclick="editHierarchy(${business.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteHierarchy(${business.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');

    // Add event listeners to checkboxes
    document.querySelectorAll('input[name="hierarchy_ids[]"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                selectedHierarchies.add(this.value);
            } else {
                selectedHierarchies.delete(this.value);
            }
            updateBulkActions();
        });
    });
}

// Render hierarchy tree
function renderHierarchyTree(data) {
    const treeContainer = document.getElementById('hierarchyTree');
    
    if (!data || data.length === 0) {
        treeContainer.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-sitemap"></i>
                <h3>No Hierarchy Found</h3>
                <p>Create your first hierarchy relationship to get started</p>
            </div>
        `;
        return;
    }

    const treeData = {
        id: 'root',
        name: 'Business Hierarchy',
        children: data
    };

    new OrgChart({
        element: treeContainer,
        data: treeData,
        nodeContent: 'name',
        nodeTemplate: (node) => `
            <div class="node">
                <div class="title">${node.name}</div>
                <div class="content">
                    <div>Type: ${formatBusinessType(node.type)}</div>
                    <div>Status: ${formatStatus(node.status)}</div>
                </div>
            </div>
        `
    });
}

// Load business options for dropdowns
function loadBusinessOptions() {
    fetch('/api/admin/businesses/list')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const parentSelect = document.getElementById('parentBusiness');
                const childSelect = document.getElementById('childBusiness');
                
                parentSelect.innerHTML = '<option value="">Select Parent Business</option>';
                childSelect.innerHTML = '<option value="">Select Child Business</option>';
                
                data.data.forEach(business => {
                    const option = `<option value="${business.id}">${business.name} (${formatBusinessType(business.type)})</option>`;
                    parentSelect.innerHTML += option;
                    childSelect.innerHTML += option;
                });
            }
        })
        .catch(error => {
            console.error('Error loading business options:', error);
            showNotification('Error loading business options', 'error');
        });
}

// Create hierarchy
function createHierarchy(data) {
    fetch('/api/admin/business-hierarchy', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('createHierarchyModal')).hide();
            showNotification('Hierarchy created successfully', 'success');
            loadBusinesses();
            loadHierarchyTree();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error creating hierarchy:', error);
        showNotification('Error creating hierarchy', 'error');
    });
}

// Update hierarchy
function updateHierarchy(id, data) {
    fetch(`/api/admin/business-hierarchy/${id}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('editHierarchyModal')).hide();
            showNotification('Hierarchy updated successfully', 'success');
            loadBusinesses();
            loadHierarchyTree();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error updating hierarchy:', error);
        showNotification('Error updating hierarchy', 'error');
    });
}

// Delete hierarchy
function deleteHierarchy(id) {
    if (confirm('Are you sure you want to delete this hierarchy relationship?')) {
        fetch(`/api/admin/business-hierarchy/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Hierarchy deleted successfully', 'success');
                loadBusinesses();
                loadHierarchyTree();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting hierarchy:', error);
            showNotification('Error deleting hierarchy', 'error');
        });
    }
}

// Delete multiple hierarchies
function deleteHierarchies(ids) {
    fetch('/api/admin/business-hierarchy/delete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ ids })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal')).hide();
            showNotification('Hierarchies deleted successfully', 'success');
            selectedHierarchies.clear();
            loadBusinesses();
            loadHierarchyTree();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error deleting hierarchies:', error);
        showNotification('Error deleting hierarchies', 'error');
    });
}

// View business details
function viewBusiness(id) {
    window.location.href = `/admin/businesses/${id}`;
}

// Edit hierarchy
function editHierarchy(id) {
    fetch(`/api/admin/business-hierarchy/${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const hierarchy = data.data;
                
                document.getElementById('editHierarchyId').value = hierarchy.id;
                document.getElementById('editParentBusiness').value = hierarchy.parent_business_id;
                document.getElementById('editChildBusiness').value = hierarchy.child_business_id;
                document.getElementById('editRelationshipType').value = hierarchy.relationship_type;
                document.getElementById('editSettings').value = JSON.stringify(hierarchy.settings, null, 2);
                document.getElementById('editIsActive').checked = hierarchy.is_active;
                
                const modal = new bootstrap.Modal(document.getElementById('editHierarchyModal'));
                modal.show();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error loading hierarchy details:', error);
            showNotification('Error loading hierarchy details', 'error');
        });
}

// Set up real-time updates
function setupRealTimeUpdates() {
    const ws = new WebSocket('ws://' + window.location.host + '/ws/hierarchy');
    
    ws.onmessage = function(event) {
        const data = JSON.parse(event.data);
        
        switch (data.type) {
            case 'hierarchy_created':
            case 'hierarchy_updated':
            case 'hierarchy_deleted':
                loadBusinesses();
                loadHierarchyTree();
                showNotification(data.message, 'success');
                break;
                
            case 'hierarchy_error':
                showNotification(data.message, 'error');
                break;
        }
    };
    
    ws.onclose = function() {
        // Attempt to reconnect after 5 seconds
        setTimeout(setupRealTimeUpdates, 5000);
    };
}

// Helper functions
function formatBusinessType(type) {
    const types = {
        'brand_hq': 'Brand HQ',
        'distributor': 'Distributor',
        'retailer': 'Retailer'
    };
    
    return types[type] || type;
}

function formatStatus(status) {
    const statuses = {
        'active': 'Active',
        'inactive': 'Inactive'
    };
    
    return statuses[status] || status;
}

function showNotification(message, type) {
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;
    
    document.body.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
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