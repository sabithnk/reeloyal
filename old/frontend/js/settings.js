// API Base URL
const API_BASE_URL = '/api';

// State Management
let settings = {
    general: {},
    users: {},
    businesses: {},
    chapters: {},
    transactions: {},
    notifications: {}
};

let originalSettings = {};

// DOM Elements
const settingsNav = document.querySelector('.settings-nav');
const settingsSections = document.querySelector('.settings-sections');
const confirmModal = document.getElementById('confirmModal');
const confirmSaveBtn = document.getElementById('confirmSave');
const resetAllBtn = document.querySelector('.btn-reset-all');
const saveAllBtn = document.querySelector('.btn-save-all');

// Initialize Settings
document.addEventListener('DOMContentLoaded', () => {
    initializeNavigation();
    loadSettings();
    initializeEventListeners();
});

// Navigation
function initializeNavigation() {
    settingsNav.addEventListener('click', (e) => {
        const navItem = e.target.closest('.nav-item');
        if (!navItem) return;

        // Update active state
        document.querySelectorAll('.nav-item').forEach(item => {
            item.classList.remove('active');
        });
        navItem.classList.add('active');

        // Show corresponding section
        const sectionId = navItem.dataset.section;
        document.querySelectorAll('.settings-section').forEach(section => {
            section.classList.remove('active');
        });
        document.getElementById(sectionId).classList.add('active');
    });
}

// Load Settings
async function loadSettings() {
    try {
        const response = await fetch(`${API_BASE_URL}/settings`, {
            headers: getAuthHeaders()
        });

        if (!response.ok) {
            throw new Error('Failed to load settings');
        }

        const data = await response.json();
        settings = data;
        originalSettings = JSON.parse(JSON.stringify(data)); // Deep copy
        populateSettings();
    } catch (error) {
        showError('Failed to load settings. Please try again.');
        console.error('Error loading settings:', error);
    }
}

// Populate Settings
function populateSettings() {
    // General Settings
    populateSection('general', settings.general);
    
    // User Settings
    populateSection('users', settings.users);
    
    // Business Settings
    populateSection('businesses', settings.businesses);
    
    // Chapter Settings
    populateSection('chapters', settings.chapters);
    
    // Transaction Settings
    populateSection('transactions', settings.transactions);
    
    // Notification Settings
    populateSection('notifications', settings.notifications);
}

function populateSection(sectionId, sectionSettings) {
    const section = document.getElementById(sectionId);
    if (!section) return;

    // Handle different input types
    section.querySelectorAll('input, select').forEach(input => {
        const name = input.name;
        if (!name) return;

        if (input.type === 'checkbox') {
            input.checked = sectionSettings[name] || false;
        } else if (input.type === 'number') {
            input.value = sectionSettings[name] || '';
        } else {
            input.value = sectionSettings[name] || '';
        }
    });

    // Handle tags input
    section.querySelectorAll('.tags-input').forEach(tagsInput => {
        const tagsContainer = tagsInput.querySelector('.tags');
        const input = tagsInput.querySelector('input');
        const name = input.name;

        if (sectionSettings[name] && Array.isArray(sectionSettings[name])) {
            tagsContainer.innerHTML = '';
            sectionSettings[name].forEach(tag => {
                addTag(tagsContainer, tag);
            });
        }
    });
}

// Event Listeners
function initializeEventListeners() {
    // Save All Button
    saveAllBtn.addEventListener('click', () => {
        confirmModal.style.display = 'block';
    });

    // Reset All Button
    resetAllBtn.addEventListener('click', () => {
        if (confirm('Are you sure you want to reset all settings to their default values?')) {
            resetAllSettings();
        }
    });

    // Confirm Save Button
    confirmSaveBtn.addEventListener('click', saveAllSettings);

    // Close Modal
    document.querySelectorAll('.close-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            confirmModal.style.display = 'none';
        });
    });

    // Tags Input
    document.querySelectorAll('.tags-input').forEach(tagsInput => {
        const input = tagsInput.querySelector('input');
        const tagsContainer = tagsInput.querySelector('.tags');

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && input.value.trim()) {
                e.preventDefault();
                addTag(tagsContainer, input.value.trim());
                input.value = '';
            }
        });

        // Remove tag
        tagsContainer.addEventListener('click', (e) => {
            if (e.target.classList.contains('fa-times')) {
                e.target.parentElement.remove();
            }
        });
    });

    // Input Changes
    document.querySelectorAll('input, select').forEach(input => {
        input.addEventListener('change', () => {
            saveAllBtn.disabled = false;
        });
    });
}

// Add Tag
function addTag(container, text) {
    const tag = document.createElement('span');
    tag.className = 'tag';
    tag.innerHTML = `${text}<i class="fas fa-times"></i>`;
    container.appendChild(tag);
}

// Save All Settings
async function saveAllSettings() {
    try {
        const updatedSettings = collectSettings();
        
        const response = await fetch(`${API_BASE_URL}/settings`, {
            method: 'PUT',
            headers: {
                ...getAuthHeaders(),
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(updatedSettings)
        });

        if (!response.ok) {
            throw new Error('Failed to save settings');
        }

        settings = updatedSettings;
        originalSettings = JSON.parse(JSON.stringify(updatedSettings));
        confirmModal.style.display = 'none';
        showSuccess('Settings saved successfully');
        saveAllBtn.disabled = true;
    } catch (error) {
        showError('Failed to save settings. Please try again.');
        console.error('Error saving settings:', error);
    }
}

// Collect Settings
function collectSettings() {
    const updatedSettings = {};

    // Collect settings from each section
    document.querySelectorAll('.settings-section').forEach(section => {
        const sectionId = section.id;
        updatedSettings[sectionId] = {};

        // Collect input values
        section.querySelectorAll('input, select').forEach(input => {
            const name = input.name;
            if (!name) return;

            if (input.type === 'checkbox') {
                updatedSettings[sectionId][name] = input.checked;
            } else if (input.type === 'number') {
                updatedSettings[sectionId][name] = parseFloat(input.value) || 0;
            } else {
                updatedSettings[sectionId][name] = input.value;
            }
        });

        // Collect tags
        section.querySelectorAll('.tags-input').forEach(tagsInput => {
            const input = tagsInput.querySelector('input');
            const name = input.name;
            if (!name) return;

            const tags = Array.from(tagsInput.querySelectorAll('.tag'))
                .map(tag => tag.textContent.trim());
            updatedSettings[sectionId][name] = tags;
        });
    });

    return updatedSettings;
}

// Reset All Settings
function resetAllSettings() {
    settings = JSON.parse(JSON.stringify(originalSettings));
    populateSettings();
    saveAllBtn.disabled = true;
    showSuccess('Settings reset to their original values');
}

// Utility Functions
function getAuthHeaders() {
    const token = localStorage.getItem('auth_token');
    return {
        'Authorization': `Bearer ${token}`,
        'Accept': 'application/json'
    };
}

function showError(message) {
    // Implement your error notification system
    console.error(message);
}

function showSuccess(message) {
    // Implement your success notification system
    console.log(message);
} 