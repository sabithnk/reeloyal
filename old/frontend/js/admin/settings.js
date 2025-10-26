class SettingsManagement {
    constructor() {
        this.currentSection = 'general';
        this.editor = null;
        this.initializeEventListeners();
        this.initializeCodeMirror();
        this.loadSettings();
    }

    initializeEventListeners() {
        // Navigation
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', () => {
                this.switchSection(item.dataset.section);
            });
        });

        // Save settings
        document.getElementById('saveSettingsBtn').addEventListener('click', () => {
            this.saveSettings();
        });

        // Reset settings
        document.getElementById('resetSettingsBtn').addEventListener('click', () => {
            this.resetSettings();
        });

        // Role management
        document.getElementById('addRoleBtn').addEventListener('click', () => {
            this.showRoleModal();
        });

        document.getElementById('roleForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.saveRole();
        });

        document.getElementById('cancelRoleBtn').addEventListener('click', () => {
            this.hideRoleModal();
        });

        // IP management
        document.getElementById('addIpBtn').addEventListener('click', () => {
            this.showIpModal();
        });

        document.getElementById('ipForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.addIpAddress();
        });

        document.getElementById('cancelIpBtn').addEventListener('click', () => {
            this.hideIpModal();
        });

        // API key regeneration
        document.getElementById('regenerateApiKeyBtn').addEventListener('click', () => {
            this.regenerateApiKey();
        });

        document.getElementById('regenerateApiSecretBtn').addEventListener('click', () => {
            this.regenerateApiSecret();
        });

        // Email template preview
        document.getElementById('previewTemplateBtn').addEventListener('click', () => {
            this.previewTemplate();
        });

        document.getElementById('resetTemplateBtn').addEventListener('click', () => {
            this.resetTemplate();
        });

        // Template search
        document.getElementById('templateSearch').addEventListener('input', (e) => {
            this.searchTemplates(e.target.value);
        });
    }

    initializeCodeMirror() {
        this.editor = CodeMirror.fromTextArea(document.getElementById('templateContent'), {
            mode: 'htmlmixed',
            theme: 'monokai',
            lineNumbers: true,
            autoCloseTags: true,
            autoCloseBrackets: true,
            matchBrackets: true,
            indentUnit: 4,
            lineWrapping: true
        });
    }

    async loadSettings() {
        try {
            const response = await fetch('/api/admin/settings');
            if (!response.ok) {
                throw new Error('Failed to load settings');
            }

            const data = await response.json();
            this.populateSettings(data);
        } catch (error) {
            console.error('Error loading settings:', error);
            this.showError('Failed to load settings. Please try again.');
        }
    }

    populateSettings(data) {
        // General settings
        document.getElementById('siteName').value = data.general.site_name;
        document.getElementById('siteUrl').value = data.general.site_url;
        document.getElementById('timezone').value = data.general.timezone;
        document.getElementById('dateFormat').value = data.general.date_format;
        document.getElementById('currency').value = data.general.currency;
        document.getElementById('maintenanceMode').checked = data.general.maintenance_mode;

        // API settings
        document.getElementById('apiKey').value = data.api.api_key;
        document.getElementById('apiSecret').value = data.api.api_secret;
        document.getElementById('apiRateLimit').value = data.api.rate_limit;
        document.getElementById('apiTimeout').value = data.api.timeout;

        // Populate IP addresses
        this.populateIpAddresses(data.api.allowed_ips);

        // Populate roles
        this.populateRoles(data.roles);

        // Populate email templates
        this.populateTemplates(data.templates);

        // Populate integrations
        this.populateIntegrations(data.integrations);
    }

    async saveSettings() {
        try {
            const settings = this.gatherSettings();
            const response = await fetch('/api/admin/settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(settings)
            });

            if (!response.ok) {
                throw new Error('Failed to save settings');
            }

            this.showSuccess('Settings saved successfully');
        } catch (error) {
            console.error('Error saving settings:', error);
            this.showError('Failed to save settings. Please try again.');
        }
    }

    gatherSettings() {
        return {
            general: {
                site_name: document.getElementById('siteName').value,
                site_url: document.getElementById('siteUrl').value,
                timezone: document.getElementById('timezone').value,
                date_format: document.getElementById('dateFormat').value,
                currency: document.getElementById('currency').value,
                maintenance_mode: document.getElementById('maintenanceMode').checked
            },
            api: {
                rate_limit: document.getElementById('apiRateLimit').value,
                timeout: document.getElementById('apiTimeout').value,
                allowed_ips: this.gatherIpAddresses()
            },
            roles: this.gatherRoles(),
            templates: this.gatherTemplates(),
            integrations: this.gatherIntegrations()
        };
    }

    switchSection(section) {
        // Update navigation
        document.querySelectorAll('.nav-item').forEach(item => {
            item.classList.toggle('active', item.dataset.section === section);
        });

        // Update sections
        document.querySelectorAll('.settings-section').forEach(section => {
            section.classList.remove('active');
        });
        document.getElementById(section).classList.add('active');

        this.currentSection = section;
    }

    // Role Management
    populateRoles(roles) {
        const tbody = document.getElementById('rolesTableBody');
        tbody.innerHTML = '';

        roles.forEach(role => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${role.name}</td>
                <td>${role.users_count}</td>
                <td>
                    <button class="btn-secondary" onclick="settingsManagement.editRole(${role.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-secondary" onclick="settingsManagement.deleteRole(${role.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    showRoleModal(roleId = null) {
        document.getElementById('roleModal').style.display = 'block';
        if (roleId) {
            this.loadRoleData(roleId);
        } else {
            document.getElementById('roleForm').reset();
        }
    }

    hideRoleModal() {
        document.getElementById('roleModal').style.display = 'none';
    }

    async saveRole() {
        try {
            const formData = new FormData(document.getElementById('roleForm'));
            const response = await fetch('/api/admin/roles', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(Object.fromEntries(formData))
            });

            if (!response.ok) {
                throw new Error('Failed to save role');
            }

            this.hideRoleModal();
            this.loadSettings();
            this.showSuccess('Role saved successfully');
        } catch (error) {
            console.error('Error saving role:', error);
            this.showError('Failed to save role. Please try again.');
        }
    }

    // IP Address Management
    populateIpAddresses(ips) {
        const container = document.getElementById('allowedIps');
        container.innerHTML = '';

        ips.forEach(ip => {
            const div = document.createElement('div');
            div.className = 'ip-item';
            div.innerHTML = `
                <div class="ip-info">
                    <div class="ip-address">${ip.address}</div>
                    <div class="ip-description">${ip.description}</div>
                </div>
                <button class="btn-secondary" onclick="settingsManagement.removeIpAddress('${ip.address}')">
                    <i class="fas fa-times"></i>
                </button>
            `;
            container.appendChild(div);
        });
    }

    showIpModal() {
        document.getElementById('ipModal').style.display = 'block';
        document.getElementById('ipForm').reset();
    }

    hideIpModal() {
        document.getElementById('ipModal').style.display = 'none';
    }

    async addIpAddress() {
        try {
            const formData = new FormData(document.getElementById('ipForm'));
            const response = await fetch('/api/admin/settings/ip-addresses', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(Object.fromEntries(formData))
            });

            if (!response.ok) {
                throw new Error('Failed to add IP address');
            }

            this.hideIpModal();
            this.loadSettings();
            this.showSuccess('IP address added successfully');
        } catch (error) {
            console.error('Error adding IP address:', error);
            this.showError('Failed to add IP address. Please try again.');
        }
    }

    // API Key Management
    async regenerateApiKey() {
        try {
            const response = await fetch('/api/admin/settings/regenerate-api-key', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (!response.ok) {
                throw new Error('Failed to regenerate API key');
            }

            const data = await response.json();
            document.getElementById('apiKey').value = data.api_key;
            this.showSuccess('API key regenerated successfully');
        } catch (error) {
            console.error('Error regenerating API key:', error);
            this.showError('Failed to regenerate API key. Please try again.');
        }
    }

    async regenerateApiSecret() {
        try {
            const response = await fetch('/api/admin/settings/regenerate-api-secret', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            });

            if (!response.ok) {
                throw new Error('Failed to regenerate API secret');
            }

            const data = await response.json();
            document.getElementById('apiSecret').value = data.api_secret;
            this.showSuccess('API secret regenerated successfully');
        } catch (error) {
            console.error('Error regenerating API secret:', error);
            this.showError('Failed to regenerate API secret. Please try again.');
        }
    }

    // Email Template Management
    populateTemplates(templates) {
        const tbody = document.getElementById('templatesTableBody');
        tbody.innerHTML = '';

        templates.forEach(template => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${template.name}</td>
                <td>${template.subject}</td>
                <td>${this.formatDate(template.updated_at)}</td>
            `;
            tr.addEventListener('click', () => {
                this.loadTemplate(template);
            });
            tbody.appendChild(tr);
        });
    }

    loadTemplate(template) {
        document.getElementById('currentTemplateName').textContent = template.name;
        document.getElementById('templateSubject').value = template.subject;
        this.editor.setValue(template.content);
    }

    async previewTemplate() {
        try {
            const content = this.editor.getValue();
            const response = await fetch('/api/admin/settings/preview-template', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ content })
            });

            if (!response.ok) {
                throw new Error('Failed to preview template');
            }

            const data = await response.json();
            window.open(data.preview_url, '_blank');
        } catch (error) {
            console.error('Error previewing template:', error);
            this.showError('Failed to preview template. Please try again.');
        }
    }

    // Integration Management
    populateIntegrations(integrations) {
        Object.entries(integrations).forEach(([key, integration]) => {
            const checkbox = document.getElementById(`${key}Enabled`);
            if (checkbox) {
                checkbox.checked = integration.enabled;
            }

            const apiKey = document.getElementById(`${key}Key`);
            if (apiKey) {
                apiKey.value = integration.api_key;
            }

            const secret = document.getElementById(`${key}Secret`);
            if (secret) {
                secret.value = integration.secret;
            }
        });
    }

    // Utility Functions
    formatDate(date) {
        return new Intl.DateTimeFormat('en-US', {
            dateStyle: 'medium',
            timeStyle: 'short'
        }).format(new Date(date));
    }

    showError(message) {
        // Implement error notification
        console.error(message);
    }

    showSuccess(message) {
        // Implement success notification
        console.log(message);
    }
}

// Initialize settings management
const settingsManagement = new SettingsManagement(); 