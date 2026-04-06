/**
 * SGE - Sistema de Gestão Escolar
 * Main Application JavaScript
 */

// Configuration
const API_BASE_URL = 'http://localhost:8000/api';
const SOCKET_URL = 'http://localhost:3000';

// Global state
let currentUser = null;
let socket = null;

/**
 * Initialize application on DOM load
 */
document.addEventListener('DOMContentLoaded', () => {
    initializeApp();
});

/**
 * Initialize the application
 */
async function initializeApp() {
    // Check for stored token
    const token = localStorage.getItem('auth_token');
    
    if (token) {
        try {
            await loadCurrentUser();
            initializeSocket();
        } catch (error) {
            console.error('Failed to initialize app:', error);
            logout();
        }
    }
}

/**
 * Load current user from API
 */
async function loadCurrentUser() {
    const token = localStorage.getItem('auth_token');
    
    const response = await fetch(`${API_BASE_URL}/auth/me`, {
        headers: {
            'Authorization': `Bearer ${token}`,
            'Content-Type': 'application/json'
        }
    });
    
    if (!response.ok) {
        throw new Error('Failed to load user');
    }
    
    const data = await response.json();
    currentUser = data.data;
    
    // Update UI with user info
    updateUserInterface();
}

/**
 * Update user interface with current user data
 */
function updateUserInterface() {
    if (!currentUser) return;
    
    // Update user name in navbar
    const userNameEl = document.getElementById('userName');
    if (userNameEl) {
        userNameEl.textContent = currentUser.name || currentUser.email;
    }
    
    // Update notification badge
    updateNotificationBadge();
}

/**
 * Initialize Socket.IO connection
 */
function initializeSocket() {
    if (!currentUser) return;
    
    socket = io(SOCKET_URL, {
        auth: {
            token: localStorage.getItem('auth_token')
        }
    });
    
    socket.on('connect', () => {
        console.log('Socket connected:', socket.id);
        
        // Authenticate with socket
        socket.emit('authenticate', {
            userId: currentUser.id,
            role: currentUser.role?.name
        });
    });
    
    socket.on('authenticated', (data) => {
        console.log('Socket authenticated:', data);
    });
    
    socket.on('notification', (notification) => {
        handleNewNotification(notification);
    });
    
    socket.on('new_message', (message) => {
        handleNewMessage(message);
    });
    
    socket.on('announcement', (announcement) => {
        handleAnnouncement(announcement);
    });
    
    socket.on('disconnect', () => {
        console.log('Socket disconnected');
    });
    
    socket.on('connect_error', (error) => {
        console.error('Socket connection error:', error);
    });
}

/**
 * Handle new notification from socket
 */
function handleNewNotification(notification) {
    // Show toast
    showToast(notification.title, notification.message, 'info');
    
    // Update badge
    updateNotificationBadge();
    
    // Add to dropdown
    addNotificationToDropdown(notification);
}

/**
 * Handle new message from socket
 */
function handleNewMessage(message) {
    showToast('Nova Mensagem', message.subject || 'Você recebeu uma nova mensagem', 'info');
}

/**
 * Handle announcement from socket
 */
function handleAnnouncement(announcement) {
    showToast('📢 ' + announcement.title, announcement.content, 'info');
}

/**
 * Update notification badge count
 */
async function updateNotificationBadge() {
    try {
        const token = localStorage.getItem('auth_token');
        const response = await fetch(`${API_BASE_URL}/notifications/unread`, {
            headers: {
                'Authorization': `Bearer ${token}`
            }
        });
        
        if (response.ok) {
            const data = await response.json();
            const count = data.data?.length || 0;
            
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                badge.textContent = count;
                badge.style.display = count > 0 ? 'inline' : 'none';
            }
        }
    } catch (error) {
        console.error('Failed to update notification badge:', error);
    }
}

/**
 * Add notification to dropdown
 */
function addNotificationToDropdown(notification) {
    const dropdown = document.getElementById('notificationsDropdown');
    if (!dropdown) return;
    
    const item = document.createElement('a');
    item.className = 'dropdown-item notification-item' + (notification.isRead ? '' : ' unread');
    item.innerHTML = `
        <div class="d-flex justify-content-between">
            <strong>${notification.title}</strong>
            <small class="notification-time">${formatDate(notification.createdAt)}</small>
        </div>
        <div class="text-muted small">${notification.message}</div>
    `;
    
    dropdown.insertBefore(item, dropdown.lastElementChild);
}

/**
 * Login function
 */
async function login(email, password) {
    try {
        const response = await fetch(`${API_BASE_URL}/auth/login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ email, password })
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.errors?.email?.[0] || 'Login falhou');
        }
        
        // Store token and user data
        localStorage.setItem('auth_token', data.data.access_token);
        currentUser = data.data.user;
        
        // Initialize app
        await initializeApp();
        
        return { success: true };
    } catch (error) {
        return { success: false, error: error.message };
    }
}

/**
 * Logout function
 */
function logout() {
    // Clear storage
    localStorage.removeItem('auth_token');
    localStorage.removeItem('user');
    
    // Disconnect socket
    if (socket) {
        socket.disconnect();
    }
    
    // Redirect to login
    window.location.href = '/login.html';
}

/**
 * Show toast notification
 */
function showToast(title, message, type = 'info') {
    const toastEl = document.getElementById('liveToast');
    const toastTitle = document.getElementById('toastTitle');
    const toastMessage = document.getElementById('toastMessage');
    
    if (!toastEl) return;
    
    toastTitle.textContent = title;
    toastMessage.textContent = message;
    
    // Remove old bg classes
    toastEl.classList.remove('bg-success', 'bg-danger', 'bg-warning', 'bg-info');
    
    // Add appropriate class
    if (type === 'success') toastEl.classList.add('bg-success', 'text-white');
    else if (type === 'danger') toastEl.classList.add('bg-danger', 'text-white');
    else if (type === 'warning') toastEl.classList.add('bg-warning');
    else if (type === 'info') toastEl.classList.add('bg-info', 'text-white');
    
    const toast = new bootstrap.Toast(toastEl);
    toast.show();
}

/**
 * API request helper
 */
async function apiRequest(endpoint, options = {}) {
    const token = localStorage.getItem('auth_token');
    
    const defaultOptions = {
        headers: {
            'Authorization': `Bearer ${token}`,
            'Content-Type': 'application/json'
        }
    };
    
    const mergedOptions = {
        ...defaultOptions,
        ...options,
        headers: {
            ...defaultOptions.headers,
            ...(options.headers || {})
        }
    };
    
    const response = await fetch(`${API_BASE_URL}${endpoint}`, mergedOptions);
    
    if (!response.ok) {
        const error = await response.json().catch(() => ({ message: 'Request failed' }));
        throw new Error(error.message || error.errors || 'Request failed');
    }
    
    return response.json();
}

/**
 * Format date for display
 */
function formatDate(dateString) {
    if (!dateString) return '';
    
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;
    
    // Less than a minute
    if (diff < 60000) return 'Agora mesmo';
    
    // Less than an hour
    if (diff < 3600000) {
        const minutes = Math.floor(diff / 60000);
        return `${minutes}m atrás`;
    }
    
    // Less than a day
    if (diff < 86400000) {
        const hours = Math.floor(diff / 3600000);
        return `${hours}h atrás`;
    }
    
    // Less than a week
    if (diff < 604800000) {
        const days = Math.floor(diff / 86400000);
        return `${days}d atrás`;
    }
    
    // Otherwise show date
    return date.toLocaleDateString('pt-AO');
}

/**
 * Format currency (Angolan Kwanza)
 */
function formatCurrency(value) {
    return new Intl.NumberFormat('pt-AO', {
        style: 'currency',
        currency: 'AOA'
    }).format(value);
}

/**
 * Show loading overlay
 */
function showLoading() {
    const overlay = document.createElement('div');
    overlay.className = 'loading-overlay';
    overlay.id = 'loadingOverlay';
    overlay.innerHTML = `
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Carregando...</span>
        </div>
    `;
    document.body.appendChild(overlay);
}

/**
 * Hide loading overlay
 */
function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.remove();
    }
}

/**
 * Confirm action dialog
 */
function confirmAction(message = 'Tem certeza?') {
    return new Promise((resolve) => {
        if (window.confirm(message)) {
            resolve(true);
        } else {
            resolve(false);
        }
    });
}

// Export functions for use in other scripts
window.SGE = {
    login,
    logout,
    apiRequest,
    showToast,
    formatDate,
    formatCurrency,
    showLoading,
    hideLoading,
    confirmAction,
    currentUser,
    socket
};
