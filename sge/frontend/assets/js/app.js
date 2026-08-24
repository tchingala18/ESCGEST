/**
 * SGE - Sistema de Gestão Escolar
 * Frontend JavaScript - Utilitários e API Client
 */

// ============================================
// CONFIGURAÇÃO GLOBAL
// ============================================
const API_BASE_URL = '/sge/backend/routes/api.php';
const SOCKET_SERVER_URL = 'http://localhost:3000';

let socket = null;
let currentUser = null;

// ============================================
// API CLIENT
// ============================================
const API = {
    /**
     * Fazer requisição GET
     */
    async get(endpoint, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const url = `${API_BASE_URL}${endpoint}${queryString ? '?' + queryString : ''}`;
        
        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: this.getHeaders()
            });
            
            return await response.json();
        } catch (error) {
            console.error('API GET error:', error);
            throw error;
        }
    },
    
    /**
     * Fazer requisição POST
     */
    async post(endpoint, data = {}) {
        try {
            const response = await fetch(`${API_BASE_URL}${endpoint}`, {
                method: 'POST',
                headers: this.getHeaders(),
                body: JSON.stringify(data)
            });
            
            return await response.json();
        } catch (error) {
            console.error('API POST error:', error);
            throw error;
        }
    },
    
    /**
     * Fazer requisição PUT
     */
    async put(endpoint, data = {}) {
        try {
            const response = await fetch(`${API_BASE_URL}${endpoint}`, {
                method: 'PUT',
                headers: this.getHeaders(),
                body: JSON.stringify(data)
            });
            
            return await response.json();
        } catch (error) {
            console.error('API PUT error:', error);
            throw error;
        }
    },
    
    /**
     * Fazer requisição DELETE
     */
    async delete(endpoint) {
        try {
            const response = await fetch(`${API_BASE_URL}${endpoint}`, {
                method: 'DELETE',
                headers: this.getHeaders()
            });
            
            return await response.json();
        } catch (error) {
            console.error('API DELETE error:', error);
            throw error;
        }
    },
    
    /**
     * Obter headers padrão
     */
    getHeaders() {
        const headers = {
            'Content-Type': 'application/json'
        };
        
        const token = localStorage.getItem('sge_token');
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        
        return headers;
    }
};

// ============================================
// SOCKET.IO CLIENT
// ============================================
function initializeSocket(userId) {
    if (!userId) {
        console.warn('User ID não fornecido para Socket.IO');
        return;
    }
    
    try {
        socket = io(SOCKET_SERVER_URL, {
            auth: {
                userId: userId,
                token: localStorage.getItem('sge_token')
            },
            reconnection: true,
            reconnectionAttempts: 5
        });
        
        socket.on('connect', () => {
            console.log('✅ Conectado ao servidor de notificações');
            
            // Entrar em salas baseadas no perfil do usuário
            if (currentUser) {
                socket.emit('room:join', { room: `role:${currentUser.role_name}` });
                socket.emit('room:join', { room: `user:${userId}` });
            }
        });
        
        socket.on('disconnect', () => {
            console.log('❌ Desconectado do servidor de notificações');
        });
        
        socket.on('connect_error', (error) => {
            console.error('Erro de conexão Socket.IO:', error.message);
        });
        
        // Handlers de eventos
        setupSocketEventHandlers();
        
        return socket;
    } catch (error) {
        console.error('Erro ao inicializar Socket.IO:', error);
        return null;
    }
}

function setupSocketEventHandlers() {
    if (!socket) return;
    
    // Notificações
    socket.on('notification:receive', (data) => {
        console.log('📩 Nova notificação:', data);
        showNotification(data.title, data.message, data.type);
        updateNotificationBadge();
    });
    
    // Chat
    socket.on('chat:new-message', (data) => {
        console.log('💬 Nova mensagem:', data);
        // Implementar UI de chat
    });
    
    // Atualizações de notas
    socket.on('grade:published', (data) => {
        console.log('📝 Nova nota publicada:', data);
        showNotification('Nova Nota', 'Uma nova nota foi publicada', 'info');
    });
    
    // Anúncios
    socket.on('announcement:published', (data) => {
        console.log('📢 Novo anúncio:', data);
        showNotification(data.title, data.content, data.priority);
    });
    
    // Status de usuários
    socket.on('user:online', (data) => {
        console.log(`🟢 Usuário ${data.userId} online`);
    });
    
    socket.on('user:offline', (data) => {
        console.log(`🔴 Usuário ${data.userId} offline`);
    });
}

// ============================================
// UTILITÁRIOS DE UI
// ============================================

/**
 * Mostrar notificação toast
 */
function showNotification(title, message, type = 'info') {
    const container = document.getElementById('notificationContainer') || createNotificationContainer();
    
    const colors = {
        info: 'primary',
        success: 'success',
        warning: 'warning',
        error: 'danger'
    };
    
    const icons = {
        info: 'fa-info-circle',
        success: 'fa-check-circle',
        warning: 'fa-exclamation-triangle',
        error: 'fa-times-circle'
    };
    
    const notification = document.createElement('div');
    notification.className = `alert alert-${colors[type] || 'primary'} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 80px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        <i class="fas ${icons[type] || 'fa-info-circle'} me-2"></i>
        <strong>${title}</strong><br>${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    container.appendChild(notification);
    
    // Auto-dismiss após 5 segundos
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

function createNotificationContainer() {
    const container = document.createElement('div');
    container.id = 'notificationContainer';
    document.body.appendChild(container);
    return container;
}

/**
 * Atualizar badge de notificações
 */
function updateNotificationBadge() {
    const badge = document.getElementById('notificationBadge');
    if (badge) {
        const currentCount = parseInt(badge.textContent) || 0;
        badge.textContent = currentCount + 1;
        badge.classList.add('animate__animated', 'animate__bounceIn');
    }
}

/**
 * Formatador de moeda (Kwanza)
 */
function formatCurrency(value) {
    return new Intl.NumberFormat('pt-AO', {
        style: 'currency',
        currency: 'AOA'
    }).format(value);
}

/**
 * Formatador de data
 */
function formatDate(dateString, options = {}) {
    const defaultOptions = {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    };
    
    return new Date(dateString).toLocaleDateString('pt-AO', { ...defaultOptions, ...options });
}

/**
 * Validador de formulário
 */
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const inputs = form.querySelectorAll('[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
    });
    
    return isValid;
}

/**
 * Mostrar/Esconder loading
 */
function showLoading(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Carregando...</span></div>';
    }
}

function hideLoading(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.innerHTML = '';
    }
}

/**
 * Confirmar ação
 */
function confirmAction(message = 'Tem certeza que deseja continuar?') {
    return confirm(message);
}

/**
 * Exportar tabela para CSV
 */
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        
        cols.forEach(col => {
            rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });
        
        csv.push(rowData.join(','));
    });
    
    downloadCSV(csv.join('\n'), filename);
}

function downloadCSV(csv, filename) {
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.style.display = 'none';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

/**
 * Paginação simples
 */
function paginate(array, page_size, page_number) {
    return array.slice((page_number - 1) * page_size, page_number * page_size);
}

/**
 * Debounce para buscas
 */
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

// ============================================
// AUTENTICAÇÃO
// ============================================

/**
 * Verificar se usuário está autenticado
 */
function isAuthenticated() {
    return localStorage.getItem('sge_user') !== null;
}

/**
 * Obter usuário atual
 */
function getCurrentUser() {
    if (!currentUser) {
        const userData = localStorage.getItem('sge_user');
        currentUser = userData ? JSON.parse(userData) : null;
    }
    return currentUser;
}

/**
 * Verificar permissão por role
 */
function hasRole(allowedRoles) {
    const user = getCurrentUser();
    if (!user) return false;
    
    if (Array.isArray(allowedRoles)) {
        return allowedRoles.includes(user.role_name);
    }
    
    return user.role_name === allowedRoles;
}

/**
 * Logout
 */
function logout() {
    if (socket) {
        socket.disconnect();
    }
    
    localStorage.removeItem('sge_user');
    localStorage.removeItem('sge_token');
    window.location.href = '/sge/frontend/views/pages/login.html';
}

// ============================================
// INICIALIZAÇÃO
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // Carregar usuário atual
    getCurrentUser();
    
    // Verificar autenticação em páginas protegidas
    const isLoginPage = window.location.pathname.includes('login.html');
    if (!isLoginPage && !isAuthenticated()) {
        window.location.href = '/sge/frontend/views/pages/login.html';
    }
});

// Exportar para escopo global
window.API = API;
window.initializeSocket = initializeSocket;
window.showNotification = showNotification;
window.formatCurrency = formatCurrency;
window.formatDate = formatDate;
window.isAuthenticated = isAuthenticated;
window.getCurrentUser = getCurrentUser;
window.hasRole = hasRole;
window.logout = logout;
window.validateForm = validateForm;
window.exportTableToCSV = exportTableToCSV;
window.confirmAction = confirmAction;
