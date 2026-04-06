/**
 * Socket.IO Handler for Real-time Notifications and Chat
 */

// Store connected users: userId -> socketId
const connectedUsers = new Map();

// Store user rooms
const userRooms = new Map();

/**
 * Initialize Socket.IO event handlers
 */
export const initializeSocketHandlers = (io, logger) => {
  
  // Middleware for socket authentication
  io.use((socket, next) => {
    const token = socket.handshake.auth.token;
    
    if (!token) {
      return next(new Error('Token não fornecido'));
    }

    // Verify token (you may want to use JWT verify here)
    // For now, we'll accept the connection and validate later
    next();
  });

  io.on('connection', (socket) => {
    logger.info(`🔌 Client connected: ${socket.id}`);

    /**
     * User authentication for socket connection
     */
    socket.on('authenticate', (data) => {
      const { userId, role, token } = data;
      
      if (!userId) {
        socket.emit('auth_error', { message: 'User ID required' });
        return;
      }

      // Store user connection
      connectedUsers.set(userId, socket.id);
      userRooms.set(socket.id, userId);

      // Join user to personal room
      socket.join(`user:${userId}`);
      
      // Join role-based room
      if (role) {
        socket.join(`role:${role}`);
      }

      logger.info(`✅ User ${userId} authenticated on socket ${socket.id}`);
      
      socket.emit('authenticated', {
        success: true,
        userId,
        message: 'Conectado com sucesso'
      });

      // Broadcast online status
      io.emit('user_online', { userId });
    });

    /**
     * Send notification to specific user
     */
    socket.on('send_notification', (data) => {
      const { targetUserId, type, title, message, payload } = data;
      
      if (!targetUserId) {
        socket.emit('error', { message: 'Target user ID required' });
        return;
      }

      const notification = {
        id: Date.now().toString(),
        type,
        title,
        message,
        data: payload,
        createdAt: new Date().toISOString(),
        isRead: false
      };

      // Send to target user
      io.to(`user:${targetUserId}`).emit('notification', notification);
      
      logger.info(`📩 Notification sent to user ${targetUserId}: ${title}`);
      
      socket.emit('notification_sent', {
        success: true,
        notificationId: notification.id
      });
    });

    /**
     * Send message to user
     */
    socket.on('send_message', (data) => {
      const { senderId, recipientId, subject, body } = data;
      
      if (!recipientId) {
        socket.emit('error', { message: 'Recipient ID required' });
        return;
      }

      const message = {
        id: Date.now().toString(),
        senderId,
        recipientId,
        subject,
        body,
        timestamp: new Date().toISOString(),
        isRead: false
      };

      // Send to recipient
      io.to(`user:${recipientId}`).emit('new_message', message);
      
      logger.info(`💬 Message sent from ${senderId} to ${recipientId}`);
      
      socket.emit('message_sent', {
        success: true,
        messageId: message.id
      });
    });

    /**
     * Join class room for real-time updates
     */
    socket.on('join_class', (data) => {
      const { classId } = data;
      
      if (!classId) {
        socket.emit('error', { message: 'Class ID required' });
        return;
      }

      socket.join(`class:${classId}`);
      logger.info(`🏫 Socket ${socket.id} joined class ${classId}`);
      
      socket.emit('joined_class', { classId });
    });

    /**
     * Broadcast grade update to class
     */
    socket.on('grade_update', (data) => {
      const { classId, studentId, evaluationId } = data;
      
      if (!classId) {
        socket.emit('error', { message: 'Class ID required' });
        return;
      }

      const update = {
        type: 'grade_update',
        classId,
        studentId,
        evaluationId,
        timestamp: new Date().toISOString()
      };

      io.to(`class:${classId}`).emit('academic_update', update);
      logger.info(`📊 Grade update broadcasted to class ${classId}`);
    });

    /**
     * Broadcast attendance update
     */
    socket.on('attendance_update', (data) => {
      const { classId, date, updates } = data;
      
      if (!classId) {
        socket.emit('error', { message: 'Class ID required' });
        return;
      }

      const update = {
        type: 'attendance_update',
        classId,
        date,
        count: updates?.length || 0,
        timestamp: new Date().toISOString()
      };

      io.to(`class:${classId}`).emit('academic_update', update);
      logger.info(`📋 Attendance update broadcasted to class ${classId}`);
    });

    /**
     * Send announcement
     */
    socket.on('send_announcement', (data) => {
      const { title, content, targetAudience, priority } = data;
      
      const announcement = {
        id: Date.now().toString(),
        title,
        content,
        targetAudience: targetAudience || 'all',
        priority: priority || 'normal',
        timestamp: new Date().toISOString()
      };

      // Determine target room
      let targetRoom = 'all';
      if (targetAudience && targetAudience !== 'all') {
        targetRoom = `role:${targetAudience}`;
      }

      io.to(targetRoom).emit('announcement', announcement);
      logger.info(`📢 Announcement sent to ${targetRoom}: ${title}`);
    });

    /**
     * Typing indicator for chat
     */
    socket.on('typing', (data) => {
      const { recipientId, isTyping } = data;
      
      if (!recipientId) return;

      socket.to(`user:${recipientId}`).emit('user_typing', {
        userId: userRooms.get(socket.id),
        isTyping
      });
    });

    /**
     * Mark notification as read
     */
    socket.on('mark_read', (data) => {
      const { notificationId } = data;
      
      // Acknowledge receipt
      socket.emit('mark_read_ack', {
        success: true,
        notificationId
      });
    });

    /**
     * Disconnect handling
     */
    socket.on('disconnect', () => {
      const userId = userRooms.get(socket.id);
      
      if (userId) {
        connectedUsers.delete(userId);
        userRooms.delete(socket.id);
        
        logger.info(`❌ User ${userId} disconnected`);
        
        // Broadcast offline status
        io.emit('user_offline', { userId });
      } else {
        logger.info(`❌ Client disconnected: ${socket.id}`);
      }
    });

    /**
     * Error handling
     */
    socket.on('error', (error) => {
      logger.error(`⚠️ Socket error:`, error);
    });
  });

  /**
   * Periodic cleanup of stale connections
   */
  setInterval(() => {
    // Clean up disconnected sockets
    for (const [socketId, userId] of userRooms.entries()) {
      const socket = io.sockets.sockets.get(socketId);
      if (!socket) {
        userRooms.delete(socketId);
        connectedUsers.delete(userId);
      }
    }
  }, 60000); // Every minute

  logger.info('✅ Socket.IO handlers initialized');
};

/**
 * Get online users count
 */
export const getOnlineCount = () => connectedUsers.size;

/**
 * Check if user is online
 */
export const isUserOnline = (userId) => connectedUsers.has(userId);

/**
 * Get connected users map (for debugging)
 */
export const getConnectedUsers = () => new Map(connectedUsers);
