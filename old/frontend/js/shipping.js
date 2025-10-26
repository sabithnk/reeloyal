// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// DOM Elements
const methodsList = document.getElementById('methodsList');
const zonesList = document.getElementById('zonesList');
const ratesList = document.getElementById('ratesList');
const addMethodBtn = document.getElementById('addMethodBtn');
const addZoneBtn = document.getElementById('addZoneBtn');
const addRateBtn = document.getElementById('addRateBtn');
const methodModal = document.getElementById('methodModal');
const zoneModal = document.getElementById('zoneModal');
const rateModal = document.getElementById('rateModal');
const methodForm = document.getElementById('methodForm');
const zoneForm = document.getElementById('zoneForm');
const rateForm = document.getElementById('rateForm');

// State
let methods = [];
let zones = [];
let rates = [];

// Utility Functions
function formatPrice(price) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(price);
}

function showModal(modal) {
    modal.classList.add('active');
}

function closeModal(modal) {
    modal.classList.remove('active');
}

function showError(message) {
    alert(message);
}

// API Functions
async function fetchMethods() {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/methods`);
        if (!response.ok) throw new Error('Failed to fetch shipping methods');
        methods = await response.json();
        renderMethods();
    } catch (error) {
        showError(error.message);
    }
}

async function fetchZones() {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/zones`);
        if (!response.ok) throw new Error('Failed to fetch shipping zones');
        zones = await response.json();
        renderZones();
    } catch (error) {
        showError(error.message);
    }
}

async function fetchRates() {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/rates`);
        if (!response.ok) throw new Error('Failed to fetch shipping rates');
        rates = await response.json();
        renderRates();
    } catch (error) {
        showError(error.message);
    }
}

async function createMethod(data) {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/methods`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) throw new Error('Failed to create shipping method');
        await fetchMethods();
        closeModal(methodModal);
    } catch (error) {
        showError(error.message);
    }
}

async function createZone(data) {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/zones`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) throw new Error('Failed to create shipping zone');
        await fetchZones();
        closeModal(zoneModal);
    } catch (error) {
        showError(error.message);
    }
}

async function createRate(data) {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/rates`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) throw new Error('Failed to create shipping rate');
        await fetchRates();
        closeModal(rateModal);
    } catch (error) {
        showError(error.message);
    }
}

async function updateMethod(id, data) {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/methods/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) throw new Error('Failed to update shipping method');
        await fetchMethods();
    } catch (error) {
        showError(error.message);
    }
}

async function updateZone(id, data) {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/zones/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) throw new Error('Failed to update shipping zone');
        await fetchZones();
    } catch (error) {
        showError(error.message);
    }
}

async function updateRate(id, data) {
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/rates/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });
        if (!response.ok) throw new Error('Failed to update shipping rate');
        await fetchRates();
    } catch (error) {
        showError(error.message);
    }
}

async function deleteMethod(id) {
    if (!confirm('Are you sure you want to delete this shipping method?')) return;
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/methods/${id}`, {
            method: 'DELETE'
        });
        if (!response.ok) throw new Error('Failed to delete shipping method');
        await fetchMethods();
    } catch (error) {
        showError(error.message);
    }
}

async function deleteZone(id) {
    if (!confirm('Are you sure you want to delete this shipping zone?')) return;
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/zones/${id}`, {
            method: 'DELETE'
        });
        if (!response.ok) throw new Error('Failed to delete shipping zone');
        await fetchZones();
    } catch (error) {
        showError(error.message);
    }
}

async function deleteRate(id) {
    if (!confirm('Are you sure you want to delete this shipping rate?')) return;
    try {
        const response = await fetch(`${API_BASE_URL}/shipping/rates/${id}`, {
            method: 'DELETE'
        });
        if (!response.ok) throw new Error('Failed to delete shipping rate');
        await fetchRates();
    } catch (error) {
        showError(error.message);
    }
}

// Render Functions
function renderMethods() {
    methodsList.innerHTML = methods.map(method => `
        <div class="method-item">
            <div class="item-info">
                <h3>${method.name}</h3>
                <p>${method.description || 'No description'}</p>
                <span class="status-badge ${method.is_active ? 'status-active' : 'status-inactive'}">
                    ${method.is_active ? 'Active' : 'Inactive'}
                </span>
            </div>
            <div class="item-actions">
                <button class="btn-secondary" onclick="editMethod(${method.id})">
                    <i class="fas fa-edit"></i> Edit
                </button>
                <button class="btn-secondary" onclick="deleteMethod(${method.id})">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    `).join('');
}

function renderZones() {
    zonesList.innerHTML = zones.map(zone => `
        <div class="zone-item">
            <div class="item-info">
                <h3>${zone.name}</h3>
                <p>${zone.description || 'No description'}</p>
                <p>Countries: ${zone.countries?.join(', ') || 'All'}</p>
                <p>States: ${zone.states?.join(', ') || 'All'}</p>
                <span class="status-badge ${zone.is_active ? 'status-active' : 'status-inactive'}">
                    ${zone.is_active ? 'Active' : 'Inactive'}
                </span>
            </div>
            <div class="item-actions">
                <button class="btn-secondary" onclick="editZone(${zone.id})">
                    <i class="fas fa-edit"></i> Edit
                </button>
                <button class="btn-secondary" onclick="deleteZone(${zone.id})">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    `).join('');
}

function renderRates() {
    ratesList.innerHTML = rates.map(rate => `
        <div class="rate-item">
            <div class="item-info">
                <h3>${rate.method.name} - ${rate.zone.name}</h3>
                <p>Base Rate: ${formatPrice(rate.base_rate)}</p>
                <p>Per Item: ${formatPrice(rate.per_item_rate)}</p>
                <p>Per Weight: ${formatPrice(rate.per_weight_rate)}</p>
                <span class="status-badge ${rate.is_active ? 'status-active' : 'status-inactive'}">
                    ${rate.is_active ? 'Active' : 'Inactive'}
                </span>
            </div>
            <div class="item-actions">
                <button class="btn-secondary" onclick="editRate(${rate.id})">
                    <i class="fas fa-edit"></i> Edit
                </button>
                <button class="btn-secondary" onclick="deleteRate(${rate.id})">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    `).join('');
}

// Event Handlers
addMethodBtn.addEventListener('click', () => {
    methodForm.reset();
    showModal(methodModal);
});

addZoneBtn.addEventListener('click', () => {
    zoneForm.reset();
    showModal(zoneModal);
});

addRateBtn.addEventListener('click', () => {
    rateForm.reset();
    showModal(rateModal);
});

methodForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(methodForm);
    const data = {
        name: formData.get('name'),
        code: formData.get('code'),
        description: formData.get('description'),
        sort_order: parseInt(formData.get('sort_order')),
        is_active: formData.get('is_active') === 'on'
    };
    await createMethod(data);
});

zoneForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(zoneForm);
    const data = {
        name: formData.get('name'),
        description: formData.get('description'),
        countries: formData.getAll('countries[]'),
        states: formData.getAll('states[]'),
        cities: formData.get('cities').split(',').map(city => city.trim()),
        postal_codes: formData.get('postal_codes').split(',').map(code => code.trim()),
        is_active: formData.get('is_active') === 'on'
    };
    await createZone(data);
});

rateForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(rateForm);
    const data = {
        shipping_method_id: parseInt(formData.get('shipping_method_id')),
        shipping_zone_id: parseInt(formData.get('shipping_zone_id')),
        base_rate: parseFloat(formData.get('base_rate')),
        per_item_rate: parseFloat(formData.get('per_item_rate')),
        per_weight_rate: parseFloat(formData.get('per_weight_rate')),
        min_order_amount: formData.get('min_order_amount') ? parseFloat(formData.get('min_order_amount')) : null,
        max_order_amount: formData.get('max_order_amount') ? parseFloat(formData.get('max_order_amount')) : null,
        min_weight: formData.get('min_weight') ? parseInt(formData.get('min_weight')) : null,
        max_weight: formData.get('max_weight') ? parseInt(formData.get('max_weight')) : null,
        estimated_days: formData.get('estimated_days') ? parseInt(formData.get('estimated_days')) : null,
        is_active: formData.get('is_active') === 'on'
    };
    await createRate(data);
});

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    fetchMethods();
    fetchZones();
    fetchRates();
}); 