/**
 * Todolog SSE Client - app.js
 */

class TodologSSE {
    constructor() {
        this.eventSource = null;
        this.config = window.todologConfig || {};
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 1000;

        this.init();
    }

    init() {
        if (!this.config.enabled) {
            console.log('Todolog SSE disabled');
            return;
        }

        this.connect();
        this.setupWindowHandlers();
    }

    connect() {
        if (this.eventSource) {
            this.eventSource.close();
        }

        const url = this.config.streamUrl || '/todolog/stream';
        this.eventSource = new EventSource(url);

        this.eventSource.onopen = () => {
            console.log('Todolog SSE connected');
            this.reconnectAttempts = 0;
        };

        this.eventSource.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);
                this.handleMessage(data);
            } catch (e) {
                console.error('Todolog SSE parse error:', e);
            }
        };

        this.eventSource.onerror = (error) => {
            console.error('Todolog SSE error:', error);
            this.handleReconnection();
        };
    }

    handleMessage(data) {
    switch (data.type) {
        case 'connection':
            console.log('✅ Todolog SSE connecté:', data.user_id);
            break;
        case 'heartbeat':
            // Silent heartbeat
            break;
        case 'execute_script':
            // Exécuter le script JavaScript (notifications toast)
            try {
                eval(data.data.script);
            } catch (e) {
                console.error('Erreur exécution script SSE:', e);
            }
            break;
        case 'data':
            // Autres données SSE
            console.log('Données SSE reçues:', data.data);
            break;
        default:
            console.log('Type de message SSE inconnu:', data.type, data);
    }
}

    handleReconnection() {
        if (this.reconnectAttempts >= this.maxReconnectAttempts) {
            console.error('Todolog SSE: Max reconnection attempts reached');
            return;
        }

        this.reconnectAttempts++;
        const delay = this.reconnectDelay * Math.pow(2, this.reconnectAttempts - 1);

        console.log(`Todolog SSE: Reconnecting in ${delay}ms (attempt ${this.reconnectAttempts})`);

        setTimeout(() => {
            this.connect();
        }, delay);
    }

    setupWindowHandlers() {
        window.addEventListener('beforeunload', () => {
            if (this.eventSource) {
                this.eventSource.close();
            }
        });

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                // Page hidden - keep connection but reduce activity
            } else {
                // Page visible - ensure connection is active
                if (!this.eventSource || this.eventSource.readyState === EventSource.CLOSED) {
                    this.connect();
                }
            }
        });
    }

    close() {
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
    }
}

// Global toast function (called by SSE executeScript)
window.showToast = function(options) {
    if (window.ToastNotifications) {
        window.ToastNotifications.show(options);
    } else {
        console.warn('ToastNotifications not loaded');
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.todologConfig !== 'undefined') {
        window.todologSSE = new TodologSSE();
    }
});
