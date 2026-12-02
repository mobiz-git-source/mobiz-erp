class NotificationManager {
    constructor() {
        this.pollInterval = 30000; // 30 seconds
        this.init();
    }
    
    init() {
        this.updateBadge();
        this.startPolling();
        this.setupEventListeners();
    }
    
    updateBadge() {
        fetch('/notifications/unread-count')
            .then(response => response.json())
            .then(data => {
                const badge = document.getElementById('notification-badge');
                if (badge) {
                    if (data.count > 0) {
                        badge.textContent = data.count > 99 ? '99+' : data.count;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }
            })
            .catch(error => console.error('Error fetching notification count:', error));
    }
    
    startPolling() {
        setInterval(() => this.updateBadge(), this.pollInterval);
    }
    
    setupEventListeners() {
        // Mark all as read when dropdown is opened
        const dropdown = document.getElementById('notification-dropdown');
        if (dropdown) {
            dropdown.addEventListener('show.bs.dropdown', () => {
                this.markAllAsRead();
            });
        }
        
        // Mark individual notification as read
        document.addEventListener('click', (e) => {
            if (e.target.closest('.mark-as-read')) {
                e.preventDefault();
                const id = e.target.closest('.mark-as-read').dataset.id;
                this.markAsRead(id);
            }
        });
    }
    
    markAsRead(id) {
        fetch(`/notifications/${id}/read`, {
            method: 'PUT',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Remove notification from UI
                const notification = document.getElementById(`notification-${id}`);
                if (notification) {
                    notification.remove();
                }
                this.updateBadge();
            }
        });
    }
    
    markAllAsRead() {
        fetch('/notifications/mark-all-read', {
            method: 'PUT',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.updateBadge();
            }
        });
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.notificationManager = new NotificationManager();
});