/**
 * SGE - Sistema de Gestão Escolar
 * Socket Handler - Gerenciamento de eventos em tempo real
 */

/**
 * Configurar handlers de eventos Socket.IO
 * @param {Server} io - Instância do Socket.IO
 */
module.exports = function(io) {
    
    // ============================================
    // NOTIFICAÇÕES EM TEMPO REAL
    // ============================================
    
    /**
     * Enviar notificação para usuário específico
     * Evento esperado: notification:send
     * Dados: { userId, title, message, type, link }
     */
    io.on('notification:send', (data) => {
        const { userId, title, message, type = 'info', link } = data;
        
        // Emitir para o usuário específico
        io.to(`user:${userId}`).emit('notification:receive', {
            id: Date.now(),
            userId,
            title,
            message,
            type,
            link,
            timestamp: new Date().toISOString(),
            isRead: false
        });
        
        console.log(`📩 Notificação enviada para usuário ${userId}: ${title}`);
    });
    
    /**
     * Enviar notificação para todos os usuários de uma role
     * Evento esperado: notification:broadcast
     * Dados: { role, title, message, type }
     */
    io.on('notification:broadcast', (data) => {
        const { role, title, message, type = 'info' } = data;
        
        // Emitir para sala da role
        io.to(`role:${role}`).emit('notification:receive', {
            id: Date.now(),
            role,
            title,
            message,
            type,
            timestamp: new Date().toISOString()
        });
        
        console.log(`📢 Notificação broadcast para role ${role}: ${title}`);
    });
    
    /**
     * Marcar notificação como lida
     * Evento esperado: notification:mark-read
     * Dados: { notificationId, userId }
     */
    io.on('notification:mark-read', (data) => {
        const { notificationId, userId } = data;
        
        // Confirmar recebimento
        io.to(`user:${userId}`).emit('notification:marked', {
            notificationId,
            timestamp: new Date().toISOString()
        });
    });
    
    // ============================================
    // CHAT INTERNO
    // ============================================
    
    /**
     * Enviar mensagem privada
     * Evento esperado: chat:message
     * Dados: { senderId, receiverId, message }
     */
    io.on('chat:message', (data) => {
        const { senderId, receiverId, message } = data;
        
        // Enviar para o destinatário
        io.to(`user:${receiverId}`).emit('chat:new-message', {
            id: Date.now(),
            senderId,
            receiverId,
            message,
            timestamp: new Date().toISOString(),
            isRead: false
        });
        
        // Confirmar envio ao remetente
        io.to(`user:${senderId}`).emit('chat:message-sent', {
            id: Date.now(),
            receiverId,
            timestamp: new Date().toISOString()
        });
        
        console.log(`💬 Mensagem de ${senderId} para ${receiverId}`);
    });
    
    /**
     * Digitação em andamento
     * Evento esperado: chat:typing
     * Dados: { senderId, receiverId, isTyping }
     */
    io.on('chat:typing', (data) => {
        const { senderId, receiverId, isTyping } = data;
        
        io.to(`user:${receiverId}`).emit('chat:user-typing', {
            senderId,
            isTyping,
            timestamp: new Date().toISOString()
        });
    });
    
    /**
     * Marcar mensagem como lida
     * Evento esperado: chat:mark-read
     * Dados: { messageId, senderId, receiverId }
     */
    io.on('chat:mark-read', (data) => {
        const { messageId, senderId, receiverId } = data;
        
        io.to(`user:${senderId}`).emit('chat:message-read', {
            messageId,
            receiverId,
            timestamp: new Date().toISOString()
        });
    });
    
    // ============================================
    // ATUALIZAÇÕES ACADÉMICAS
    // ============================================
    
    /**
     * Nova nota lançada
     * Evento esperado: grade:new
     * Dados: { studentId, subjectId, grade, teacherId }
     */
    io.on('grade:new', (data) => {
        const { studentId, subjectId, grade, teacherId } = data;
        
        // Notificar aluno
        io.to(`user:${studentId}`).emit('grade:published', {
            studentId,
            subjectId,
            grade,
            teacherId,
            timestamp: new Date().toISOString()
        });
        
        // Notificar encarregado (se houver)
        io.to(`guardian:student:${studentId}`).emit('grade:published', {
            studentId,
            subjectId,
            grade,
            timestamp: new Date().toISOString()
        });
        
        console.log(`📝 Nota publicada para aluno ${studentId}`);
    });
    
    /**
     * Frequência registrada
     * Evento esperado: attendance:recorded
     * Dados: { studentId, status, date, subjectId }
     */
    io.on('attendance:recorded', (data) => {
        const { studentId, status, date, subjectId } = data;
        
        io.to(`user:${studentId}`).emit('attendance:updated', {
            studentId,
            status,
            date,
            subjectId,
            timestamp: new Date().toISOString()
        });
        
        console.log(`✅ Frequência registrada para aluno ${studentId}: ${status}`);
    });
    
    // ============================================
    // ANÚNCIOS INSTITUCIONAIS
    // ============================================
    
    /**
     * Novo anúncio institucional
     * Evento esperado: announcement:new
     * Dados: { title, content, targetAudience, priority }
     */
    io.on('announcement:new', (data) => {
        const { title, content, targetAudience = 'all', priority = 'medium' } = data;
        
        // Determinar salas para emitir
        let rooms = ['global'];
        
        if (targetAudience !== 'all') {
            rooms = [`audience:${targetAudience}`];
        }
        
        rooms.forEach(room => {
            io.to(room).emit('announcement:published', {
                id: Date.now(),
                title,
                content,
                targetAudience,
                priority,
                timestamp: new Date().toISOString()
            });
        });
        
        console.log(`📢 Anúncio publicado: ${title} (público: ${targetAudience})`);
    });
    
    // ============================================
    // STATUS DE USUÁRIOS
    // ============================================
    
    /**
     * Entrar em sala específica (role, turma, etc.)
     * Evento esperado: room:join
     * Dados: { room }
     */
    io.on('room:join', (data) => {
        const { room } = data;
        const userId = this.userId; // Disponível pelo middleware
        
        this.join(room);
        
        console.log(`👤 Usuário ${userId} entrou na sala ${room}`);
        
        // Confirmar entrada
        this.emit('room:joined', {
            room,
            userId,
            timestamp: new Date().toISOString()
        });
    });
    
    /**
     * Sair de sala
     * Evento esperado: room:leave
     * Dados: { room }
     */
    io.on('room:leave', (data) => {
        const { room } = data;
        const userId = this.userId;
        
        this.leave(room);
        
        console.log(`👤 Usuário ${userId} saiu da sala ${room}`);
    });
    
    /**
     * Atualizar status do usuário
     * Evento esperado: status:update
     * Dados: { status, message }
     */
    io.on('status:update', (data) => {
        const { status, message } = data;
        const userId = this.userId;
        
        // Broadcast para todos exceto o remetente
        this.broadcast.emit('status:changed', {
            userId,
            status,
            message,
            timestamp: new Date().toISOString()
        });
    });
    
    // ============================================
    // EVENTOS DO SISTEMA
    // ============================================
    
    /**
     * heartbeat para manter conexão ativa
     * Evento esperado: heartbeat
     */
    io.on('heartbeat', () => {
        this.emit('heartbeat:ack', {
            timestamp: new Date().toISOString()
        });
    });
    
    /**
     * Reconexão solicitada
     * Evento esperado: reconnect
     */
    io.on('reconnect', () => {
        const userId = this.userId;
        
        console.log(`🔄 Usuário ${userId} reconectou`);
        
        // Reenviar estado atual se necessário
        this.emit('reconnect:success', {
            userId,
            timestamp: new Date().toISOString()
        });
    });
    
    console.log('✅ Socket handlers registrados com sucesso');
};
