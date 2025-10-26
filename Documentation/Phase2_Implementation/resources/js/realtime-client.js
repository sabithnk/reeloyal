/**
 * Real-time Communication Client
 * Replaces Firebase real-time functionality with Laravel Echo + WebSocket
 */

class RealTimeClient {
    constructor() {
        this.echo = null;
        this.connections = new Map();
        this.reconnectAttempts = new Map();
        this.maxReconnectAttempts = 5;
        this.isInitialized = false;
    }

    /**
     * Initialize the real-time client
     */
    async initialize() {
        if (this.isInitialized) {
            return;
        }

        try {
            // Initialize Laravel Echo
            this.echo = new Echo({
                broadcaster: 'pusher',
                key: process.env.MIX_PUSHER_APP_KEY || 'emart-realtime-key',
                cluster: process.env.MIX_PUSHER_APP_CLUSTER || 'mt1',
                forceTLS: false,
                wsHost: window.location.hostname,
                wsPort: 6001,
                forceTLS: false,
                disableStats: true,
                enabledTransports: ['ws', 'wss'],
                auth: {
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'Authorization': 'Bearer ' + this.getAuthToken(),
                    },
                },
            });

            this.isInitialized = true;
            console.log('Real-time client initialized successfully');
            
            // Set up global error handling
            this.setupErrorHandling();
            
        } catch (error) {
            console.error('Failed to initialize real-time client:', error);
            this.fallbackToPolling();
        }
    }

    /**
     * Get authentication token
     */
    getAuthToken() {
        return localStorage.getItem('auth_token') || 
               sessionStorage.getItem('auth_token') || 
               document.querySelector('meta[name="auth-token"]')?.getAttribute('content') || '';
    }

    /**
     * Listen to order updates
     */
    listenToOrderUpdates(orderId, callbacks = {}) {
        if (!this.isInitialized) {
            console.warn('Real-time client not initialized');
            return;
        }

        const channel = this.echo.channel(`order.${orderId}`);
        
        channel.listen('order.status.updated', (e) => {
            console.log('Order status updated:', e);
            if (callbacks.onStatusUpdate) {
                callbacks.onStatusUpdate(e);
            }
        });

        channel.listen('order.assigned', (e) => {
            console.log('Order assigned:', e);
            if (callbacks.onOrderAssigned) {
                callbacks.onOrderAssigned(e);
            }
        });

        channel.listen('driver.location.updated', (e) => {
            console.log('Driver location updated:', e);
            if (callbacks.onDriverLocationUpdate) {
                callbacks.onDriverLocationUpdate(e);
            }
        });

        this.connections.set(`order_${orderId}`, channel);
        
        return channel;
    }

    /**
     * Listen to driver location updates
     */
    listenToDriverLocation(driverId, callbacks = {}) {
        if (!this.isInitialized) {
            console.warn('Real-time client not initialized');
            return;
        }

        const channel = this.echo.channel(`driver.location.${driverId}`);
        
        channel.listen('driver.location.updated', (e) => {
            console.log('Driver location updated:', e);
            if (callbacks.onLocationUpdate) {
                callbacks.onLocationUpdate(e);
            }
        });

        this.connections.set(`driver_${driverId}`, channel);
        
        return channel;
    }

    /**
     * Listen to user notifications
     */
    listenToUserNotifications(userId, callbacks = {}) {
        if (!this.isInitialized) {
            console.warn('Real-time client not initialized');
            return;
        }

        const channel = this.echo.private(`user.${userId}`);
        
        channel.listen('notification.sent', (e) => {
            console.log('Push notification received:', e);
            if (callbacks.onNotification) {
                callbacks.onNotification(e);
            }
        });

        channel.listen('order.status.updated', (e) => {
            console.log('Order update notification:', e);
            if (callbacks.onOrderUpdate) {
                callbacks.onOrderUpdate(e);
            }
        });

        channel.listen('order.assigned', (e) => {
            console.log('Order assignment notification:', e);
            if (callbacks.onOrderAssigned) {
                callbacks.onOrderAssigned(e);
            }
        });

        this.connections.set(`user_${userId}`, channel);
        
        return channel;
    }

    /**
     * Listen to customer-specific updates
     */
    listenToCustomerUpdates(customerId, callbacks = {}) {
        if (!this.isInitialized) {
            console.warn('Real-time client not initialized');
            return;
        }

        const channel = this.echo.private(`customer.${customerId}`);
        
        channel.listen('order.status.updated', (e) => {
            console.log('Customer order update:', e);
            if (callbacks.onOrderUpdate) {
                callbacks.onOrderUpdate(e);
            }
        });

        channel.listen('order.assigned', (e) => {
            console.log('Customer order assigned:', e);
            if (callbacks.onOrderAssigned) {
                callbacks.onOrderAssigned(e);
            }
        });

        this.connections.set(`customer_${customerId}`, channel);
        
        return channel;
    }

    /**
     * Listen to driver-specific updates
     */
    listenToDriverUpdates(driverId, callbacks = {}) {
        if (!this.isInitialized) {
            console.warn('Real-time client not initialized');
            return;
        }

        const channel = this.echo.private(`driver.${driverId}`);
        
        channel.listen('order.assigned', (e) => {
            console.log('Driver order assigned:', e);
            if (callbacks.onOrderAssigned) {
                callbacks.onOrderAssigned(e);
            }
        });

        channel.listen('order.status.updated', (e) => {
            console.log('Driver order update:', e);
            if (callbacks.onOrderUpdate) {
                callbacks.onOrderUpdate(e);
            }
        });

        this.connections.set(`driver_updates_${driverId}`, channel);
        
        return channel;
    }

    /**
     * Update driver location
     */
    async updateDriverLocation(latitude, longitude, orderId = null) {
        try {
            const response = await fetch('/api/drivers/location', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': 'Bearer ' + this.getAuthToken(),
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify({
                    latitude: latitude,
                    longitude: longitude,
                    order_id: orderId,
                }),
            });

            const data = await response.json();
            
            if (response.ok) {
                console.log('Driver location updated successfully:', data);
                return data;
            } else {
                throw new Error(data.error || 'Failed to update driver location');
            }
        } catch (error) {
            console.error('Error updating driver location:', error);
            throw error;
        }
    }

    /**
     * Update order status
     */
    async updateOrderStatus(orderId, status, driverId = null, data = {}) {
        try {
            const response = await fetch(`/api/orders/${orderId}/status`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': 'Bearer ' + this.getAuthToken(),
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify({
                    status: status,
                    driver_id: driverId,
                    data: data,
                }),
            });

            const result = await response.json();
            
            if (response.ok) {
                console.log('Order status updated successfully:', result);
                return result;
            } else {
                throw new Error(result.error || 'Failed to update order status');
            }
        } catch (error) {
            console.error('Error updating order status:', error);
            throw error;
        }
    }

    /**
     * Get nearby drivers
     */
    async getNearbyDrivers(latitude, longitude, radius = 50, serviceType = 'delivery') {
        try {
            const response = await fetch(`/api/drivers/nearby?latitude=${latitude}&longitude=${longitude}&radius=${radius}&service_type=${serviceType}`, {
                headers: {
                    'Authorization': 'Bearer ' + this.getAuthToken(),
                },
            });

            const data = await response.json();
            
            if (response.ok) {
                console.log('Nearby drivers retrieved:', data);
                return data;
            } else {
                throw new Error(data.error || 'Failed to get nearby drivers');
            }
        } catch (error) {
            console.error('Error getting nearby drivers:', error);
            throw error;
        }
    }

    /**
     * Setup error handling
     */
    setupErrorHandling() {
        if (this.echo) {
            this.echo.connector.socket.on('connect_error', (error) => {
                console.error('WebSocket connection error:', error);
                this.handleConnectionError();
            });

            this.echo.connector.socket.on('disconnect', (reason) => {
                console.warn('WebSocket disconnected:', reason);
                this.handleDisconnection(reason);
            });
        }
    }

    /**
     * Handle connection errors
     */
    handleConnectionError() {
        console.log('Attempting to reconnect...');
        
        setTimeout(() => {
            this.reconnect();
        }, 1000);
    }

    /**
     * Handle disconnection
     */
    handleDisconnection(reason) {
        if (reason === 'io server disconnect') {
            // Server disconnected, try to reconnect
            this.reconnect();
        }
    }

    /**
     * Reconnect to WebSocket
     */
    async reconnect() {
        try {
            console.log('Reconnecting to real-time service...');
            
            // Disconnect existing connections
            this.disconnectAll();
            
            // Reinitialize
            this.isInitialized = false;
            await this.initialize();
            
            console.log('Reconnected successfully');
        } catch (error) {
            console.error('Reconnection failed:', error);
            this.fallbackToPolling();
        }
    }

    /**
     * Fallback to polling
     */
    fallbackToPolling() {
        console.log('Falling back to polling mode');
        
        // Implement polling fallback
        this.startPolling();
    }

    /**
     * Start polling for updates
     */
    startPolling() {
        // Poll for order updates every 5 seconds
        setInterval(() => {
            this.pollForUpdates();
        }, 5000);
    }

    /**
     * Poll for updates
     */
    async pollForUpdates() {
        try {
            // Poll for order updates, driver location, etc.
            // This is a simplified implementation
            console.log('Polling for updates...');
        } catch (error) {
            console.error('Polling error:', error);
        }
    }

    /**
     * Disconnect from a specific channel
     */
    disconnect(channelKey) {
        const connection = this.connections.get(channelKey);
        
        if (connection) {
            connection.unsubscribe();
            this.connections.delete(channelKey);
            console.log(`Disconnected from channel: ${channelKey}`);
        }
    }

    /**
     * Disconnect from all channels
     */
    disconnectAll() {
        this.connections.forEach((connection, key) => {
            connection.unsubscribe();
        });
        
        this.connections.clear();
        console.log('Disconnected from all channels');
    }

    /**
     * Get connection status
     */
    getConnectionStatus() {
        if (!this.echo) {
            return 'not_initialized';
        }
        
        return this.echo.connector.socket.connected ? 'connected' : 'disconnected';
    }

    /**
     * Get active connections
     */
    getActiveConnections() {
        return Array.from(this.connections.keys());
    }
}

// Export for use in other modules
window.RealTimeClient = RealTimeClient;

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.realTimeClient = new RealTimeClient();
    window.realTimeClient.initialize();
});

// Example usage:
/*
const client = new RealTimeClient();
await client.initialize();

// Listen to order updates
client.listenToOrderUpdates('order123', {
    onStatusUpdate: (data) => {
        console.log('Order status changed:', data.status);
        updateOrderUI(data);
    },
    onOrderAssigned: (data) => {
        console.log('Order assigned to driver:', data.driver_id);
        showDriverAssignment(data);
    },
    onDriverLocationUpdate: (data) => {
        console.log('Driver location:', data.latitude, data.longitude);
        updateDriverLocationOnMap(data);
    }
});

// Listen to user notifications
client.listenToUserNotifications(userId, {
    onNotification: (data) => {
        console.log('New notification:', data.title);
        showNotification(data);
    }
});
*/ 