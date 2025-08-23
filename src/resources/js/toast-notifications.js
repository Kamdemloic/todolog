/**
 * Todolog Toast Notifications
 */

class ToastNotifications {
    constructor() {
        this.config = window.todologConfig?.toast || {};
        this.position = this.config.position || 'bottom-left';
        this.duration = this.config.duration || 5000;
        this.container = null;
        this.toasts = new Map();
        this.toastId = 0;

        this.init();
    }

    init() {
        this.createContainer();
        this.injectStyles();
    }

    createContainer() {
        this.container = document.createElement('div');
        this.container.id = 'todolog-toast-container';
        this.container.className = `todolog-toast-container todolog-toast-${this.position}`;
        document.body.appendChild(this.container);
    }

    show(options) {
        const toast = this.createToast(options);
        this.container.appendChild(toast.element);

        // Animation d'entrée
        requestAnimationFrame(() => {
            toast.element.classList.add('todolog-toast-show');
        });

        // Auto-dismiss
        if (options.duration !== 0) {
            const duration = options.duration || this.duration;
            toast.timeout = setTimeout(() => {
                this.hide(toast.id);
            }, duration);
        }

        return toast.id;
    }

    createToast(options) {
        const id = ++this.toastId;
        const type = options.type || 'info';
        const icon = this.getIcon(type, options.icon);

        const element = document.createElement('div');
        element.className = `todolog-toast todolog-toast-${type}`;
        element.setAttribute('data-toast-id', id);

        element.innerHTML = `
            <div class="todolog-toast-content">
                <div class="todolog-toast-icon">${icon}</div>
                <div class="todolog-toast-text">
                    <div class="todolog-toast-title">${options.title || ''}</div>
                    <div class="todolog-toast-message">${options.message || ''}</div>
                    ${options.user ? `<div class="todolog-toast-user">Par ${options.user}</div>` : ''}
                </div>
                <button class="todolog-toast-close" type="button">×</button>
            </div>
            <div class="todolog-toast-progress"></div>
        `;

        // Close button
        element.querySelector('.todolog-toast-close').addEventListener('click', () => {
            this.hide(id);
        });

        const toast = { id, element, timeout: null };
        this.toasts.set(id, toast);

        return toast;
    }

    hide(id) {
        const toast = this.toasts.get(id);
        if (!toast) return;

        if (toast.timeout) {
            clearTimeout(toast.timeout);
        }

        toast.element.classList.add('todolog-toast-hide');

        setTimeout(() => {
            if (toast.element.parentNode) {
                toast.element.parentNode.removeChild(toast.element);
            }
            this.toasts.delete(id);
        }, 300);
    }

    getIcon(type, customIcon) {
        if (customIcon) return customIcon;

        const icons = {
            success: '✅',
            info: 'ℹ️',
            warning: '⚠️',
            error: '❌'
        };

        return icons[type] || icons.info;
    }

    injectStyles() {
        if (document.getElementById('todolog-toast-styles')) return;

        const style = document.createElement('style');
        style.id = 'todolog-toast-styles';
        style.textContent = `
            .todolog-toast-container {
                position: fixed;
                z-index: 9999;
                pointer-events: none;
                max-width: 400px;
                padding: 16px;
            }

            .todolog-toast-bottom-left {
                bottom: 0;
                left: 0;
            }

            .todolog-toast-bottom-right {
                bottom: 0;
                right: 0;
            }

            .todolog-toast-top-left {
                top: 0;
                left: 0;
            }

            .todolog-toast-top-right {
                top: 0;
                right: 0;
            }

            .todolog-toast {
                background: white;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                margin-bottom: 12px;
                opacity: 0;
                transform: translateX(-100%);
                transition: all 0.3s ease;
                pointer-events: auto;
                position: relative;
                overflow: hidden;
                border-left: 4px solid #ccc;
            }

            .todolog-toast-success {
                border-left-color: #10b981;
            }

            .todolog-toast-info {
                border-left-color: #3b82f6;
            }

            .todolog-toast-warning {
                border-left-color: #f59e0b;
            }

            .todolog-toast-error {
                border-left-color: #ef4444;
            }

            .todolog-toast-show {
                opacity: 1;
                transform: translateX(0);
            }

            .todolog-toast-hide {
                opacity: 0;
                transform: translateX(-100%);
            }

            .todolog-toast-content {
                display: flex;
                align-items: flex-start;
                padding: 16px;
                gap: 12px;
            }

            .todolog-toast-icon {
                font-size: 20px;
                flex-shrink: 0;
            }

            .todolog-toast-text {
                flex: 1;
                min-width: 0;
            }

            .todolog-toast-title {
                font-weight: 600;
                color: #111827;
                margin-bottom: 4px;
            }

            .todolog-toast-message {
                color: #6b7280;
                font-size: 14px;
                line-height: 1.4;
            }

            .todolog-toast-user {
                color: #9ca3af;
                font-size: 12px;
                margin-top: 4px;
                font-style: italic;
            }

            .todolog-toast-close {
                background: none;
                border: none;
                font-size: 20px;
                color: #9ca3af;
                cursor: pointer;
                padding: 0;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .todolog-toast-close:hover {
                color: #374151;
            }

            .todolog-toast-progress {
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
                height: 2px;
                background: rgba(0, 0, 0, 0.1);
            }

            .todolog-toast-progress::after {
                content: '';
                position: absolute;
                left: 0;
                top: 0;
                height: 100%;
                background: currentColor;
                animation: todolog-toast-progress var(--duration, 5s) linear forwards;
            }

            @keyframes todolog-toast-progress {
                from { width: 100%; }
                to { width: 0%; }
            }

            /* Responsive */
            @media (max-width: 480px) {
                .todolog-toast-container {
                    left: 8px !important;
                    right: 8px !important;
                    max-width: none;
                }
            }
        `;

        document.head.appendChild(style);
    }

    clear() {
        this.toasts.forEach(toast => this.hide(toast.id));
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.ToastNotifications = new ToastNotifications();
});
