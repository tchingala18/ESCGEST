/**
 * SGE - Sistema de Gestão Escolar
 * Servidor Node.js com Express + Socket.IO
 * Responsável por notificações em tempo real e chat
 */

require('dotenv').config();
const express = require('express');
const http = require('http');
const { Server } = require('socket.io');
const cors = require('cors');
const path = require('path');

// Importar handlers
const socketHandler = require('./sockets/socketHandler');

// Configurar aplicação Express
const app = express();
const server = http.createServer(app);

// Configurar CORS
const corsOptions = {
    origin: process.env.CORS_ORIGIN || 'http://localhost',
    methods: ['GET', 'POST'],
    credentials: true
};

app.use(cors(corsOptions));
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// Servir arquivos estáticos (opcional)
app.use(express.static(path.join(__dirname, '../public')));

// Health check endpoint
app.get('/health', (req, res) => {
    res.json({ 
        status: 'ok', 
        service: 'SGE Real-time Server',
        timestamp: new Date().toISOString()
    });
});

// API endpoints básicos
app.get('/api/info', (req, res) => {
    res.json({
        name: 'SGE Real-time Server',
        version: '1.0.0',
        description: 'Servidor de notificações em tempo real para SGE',
        features: [
            'Notificações em tempo real',
            'Chat interno',
            'Atualizações de notas',
            'Atualizações de frequência',
            'Anúncios institucionais',
            'Status online/offline'
        ]
    });
});

// Configurar Socket.IO
const io = new Server(server, {
    cors: corsOptions,
    pingTimeout: 60000,
    pingInterval: 25000
});

// Middleware de autenticação para Socket.IO
io.use((socket, next) => {
    const token = socket.handshake.auth.token;
    const userId = socket.handshake.auth.userId;
    
    // Em produção, validar token JWT aqui
    if (!userId) {
        return next(new Error('Autenticação requerida'));
    }
    
    // Anexar dados do usuário ao socket
    socket.userId = userId;
    socket.userToken = token;
    
    next();
});

// Registrar handler de sockets
socketHandler(io);

// Gerenciar conexões
io.on('connection', (socket) => {
    console.log(`🔌 Usuário conectado: ${socket.userId}`);
    
    // Adicionar usuário à sala geral
    socket.join('global');
    
    // Emitir evento de usuário online
    io.emit('user:online', {
        userId: socket.userId,
        timestamp: new Date().toISOString()
    });
    
    // Handler de disconnect
    socket.on('disconnect', () => {
        console.log(`❌ Usuário desconectado: ${socket.userId}`);
        
        // Emitir evento de usuário offline
        io.emit('user:offline', {
            userId: socket.userId,
            timestamp: new Date().toISOString()
        });
    });
    
    // Handler de erro
    socket.on('error', (error) => {
        console.error(`Erro no socket ${socket.userId}:`, error);
    });
});

// Iniciar servidor
const PORT = process.env.PORT || 3000;

server.listen(PORT, () => {
    console.log('╔════════════════════════════════════════════════════════╗');
    console.log('║     SGE - Sistema de Gestão Escolar                    ║');
    console.log('║     Servidor Real-time iniciado com sucesso!           ║');
    console.log('╠════════════════════════════════════════════════════════╣');
    console.log(`║     🌐 Servidor: http://localhost:${PORT}                  ║`);
    console.log(`║     🔌 Socket.IO: ws://localhost:${PORT}                   ║`);
    console.log(`║     📊 Ambiente: ${process.env.NODE_ENV || 'development'}                            ║`);
    console.log('╚════════════════════════════════════════════════════════╝');
});

// Lidar com encerramento graceful
process.on('SIGTERM', () => {
    console.log('\n🛑 Recebido SIGTERM, encerrando servidor...');
    server.close(() => {
        console.log('✅ Servidor encerrado');
        process.exit(0);
    });
});

process.on('SIGINT', () => {
    console.log('\n🛑 Recebido SIGINT, encerrando servidor...');
    server.close(() => {
        console.log('✅ Servidor encerrado');
        process.exit(0);
    });
});

module.exports = { app, io, server };
