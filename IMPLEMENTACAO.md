# Guia de Implementação do SGE

## Visão Geral

Este documento fornece instruções para configurar e implementar o Sistema de Gestão Escolar (SGE).

## Estrutura do Projeto

```
/workspace
├── backend/                 # Backend PHP (Laravel)
│   ├── app/
│   │   ├── Controllers/    # Controladores da API
│   │   ├── Models/         # Modelos Eloquent
│   │   └── Services/       # Serviços de negócio
│   ├── database/
│   │   └── migrations/     # Scripts SQL
│   ├── routes/
│   │   └── api.php         # Rotas da API
│   └── composer.json
│
├── node-server/            # Servidor Node.js (Socket.IO)
│   ├── controllers/
│   ├── middleware/
│   ├── routes/
│   ├── sockets/
│   ├── server.js
│   └── package.json
│
└── frontend/               # Interface Web
    ├── assets/
    │   ├── css/
    │   └── js/
    └── views/
        └── layouts/
```

## Pré-requisitos

- **PHP**: 8.0 ou superior
- **Node.js**: 18.x ou superior
- **MySQL**: 8.0 ou PostgreSQL 14+
- **Composer**: Última versão
- **npm/yarn**: Incluído com Node.js

## Configuração do Ambiente

### 1. Banco de Dados

```bash
# Criar banco de dados
mysql -u root -p -e "CREATE DATABASE sge_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Executar migração
mysql -u root -p sge_db < /workspace/backend/database/migrations/001_initial_schema.sql
```

### 2. Backend PHP

```bash
cd /workspace/backend

# Instalar dependências
composer install

# Copiar arquivo de ambiente
cp .env.example .env

# Configurar variáveis de ambiente no .env:
# - DB_DATABASE=sge_db
# - DB_USERNAME=root
# - DB_PASSWORD=sua_senha

# Gerar chave da aplicação
php artisan key:generate

# Rodar servidor de desenvolvimento
php artisan serve --host=0.0.0.0 --port=8000
```

### 3. Servidor Node.js

```bash
cd /workspace/node-server

# Instalar dependências
npm install

# Copiar arquivo de ambiente
cp .env.example .env

# Configurar variáveis no .env:
# - JWT_SECRET=sua_chave_secreta
# - DB_PASSWORD=sua_senha

# Rodar servidor
npm start
# Ou em modo desenvolvimento:
npm run dev
```

### 4. Frontend

O frontend pode ser servido diretamente pelo PHP ou por um servidor web:

```bash
# Usando PHP server (já incluso no backend)
# Acessar: http://localhost:8000

# Ou usar live server para desenvolvimento
npx live-server /workspace/frontend --port=3001
```

## Endpoints da API

### Autenticação
- `POST /api/auth/login` - Login de usuário
- `POST /api/auth/register` - Registro de novo usuário
- `POST /api/auth/logout` - Logout
- `GET /api/auth/me` - Dados do usuário atual

### Alunos
- `GET /api/students` - Listar alunos
- `GET /api/students/{id}` - Detalhes do aluno
- `POST /api/students` - Cadastrar aluno
- `PUT /api/students/{id}` - Atualizar aluno
- `DELETE /api/students/{id}` - Remover aluno
- `POST /api/students/{id}/transfer` - Transferir aluno

### Professores
- `GET /api/teachers` - Listar professores
- `GET /api/teachers/{id}` - Detalhes do professor
- `POST /api/teachers` - Cadastrar professor
- `PUT /api/teachers/{id}` - Atualizar professor
- `DELETE /api/teachers/{id}` - Remover professor

### Turmas
- `GET /api/classes` - Listar turmas
- `GET /api/classes/{id}` - Detalhes da turma
- `POST /api/classes` - Criar turma
- `PUT /api/classes/{id}` - Atualizar turma
- `DELETE /api/classes/{id}` - Remover turma

### Notas
- `GET /api/grades` - Listar notas
- `POST /api/grades` - Lançar nota
- `PUT /api/grades/{id}` - Atualizar nota
- `POST /api/grades/bulk` - Lançar múltiplas notas

### Frequência
- `GET /api/attendance` - Listar frequência
- `POST /api/attendance` - Registrar presença
- `POST /api/attendance/bulk` - Registrar múltiplas presenças
- `POST /api/attendance/{id}/justify` - Justificar falta

### Financeiro
- `GET /api/invoices` - Listar faturas
- `POST /api/invoices` - Criar fatura
- `GET /api/payments` - Listar pagamentos
- `POST /api/payments` - Registrar pagamento

## Socket.IO Events

### Client → Server
- `authenticate` - Autenticar conexão socket
- `send_notification` - Enviar notificação
- `send_message` - Enviar mensagem
- `join_class` - Entrar em sala de turma
- `grade_update` - Atualizar nota
- `attendance_update` - Atualizar frequência
- `send_announcement` - Enviar anúncio

### Server → Client
- `authenticated` - Confirmação de autenticação
- `notification` - Nova notificação
- `new_message` - Nova mensagem
- `announcement` - Novo anúncio
- `academic_update` - Atualização académica
- `user_online` - Usuário online
- `user_offline` - Usuário offline

## Módulos Implementados

### ✅ Fase 1 - Autenticação e Usuários
- [x] Modelo de dados completo
- [x] Controle de acesso baseado em roles (RBAC)
- [x] JWT authentication
- [x] Controller de autenticação
- [x] Logs de atividade

### ✅ Fase 2 - Alunos e Professores
- [x] CRUD completo de alunos
- [x] CRUD completo de professores
- [x] Associação com encarregados
- [x] Upload de documentos
- [x] Transferência entre turmas

### 🔄 Fase 3 - Académico
- [x] Estrutura de cursos e disciplinas
- [x] Gestão de turmas
- [x] Ano letivo e períodos
- [ ] Lançamento de notas (em progresso)
- [ ] Boletins escolares

### 🔄 Fase 4 - Financeiro
- [x] Modelo de faturas e pagamentos
- [x] Tipos de propinas
- [ ] Emissão de faturas
- [ ] Integração Multicaixa

### 🔄 Fase 5 - Comunicação
- [x] Servidor Socket.IO configurado
- [x] Handlers de eventos
- [ ] Interface de mensagens
- [ ] Notificações push

## Próximos Passos

1. **Completar Controllers Pendentes**
   - TeacherController
   - ClassController
   - GradeController
   - AttendanceController
   - InvoiceController
   - PaymentController

2. **Implementar Views**
   - Dashboard
   - Listagem de alunos
   - Formulários de cadastro
   - Relatórios

3. **Testes**
   - Testes unitários (PHPUnit)
   - Testes de integração
   - Testes end-to-end

4. **Segurança**
   - Rate limiting
   - CORS configuration
   - Input validation adicional
   - HTTPS setup

5. **Deploy**
   - Docker configuration
   - CI/CD pipeline
   - Production environment setup

## Troubleshooting

### Erro: "Token expirado"
- Verifique se o relógio do servidor está sincronizado
- Aumente o tempo de expiração no config/auth.php

### Erro: "Connection refused" no Socket.IO
- Verifique se o servidor Node está rodando
- Confira as portas no .env
- Verifique firewall

### Erro: "Access denied for user"
- Verifique credenciais do banco no .env
- Confirme permissões do usuário MySQL

## Suporte

Para dúvidas ou problemas, consulte:
- Documentação Laravel: https://laravel.com/docs
- Documentação Socket.IO: https://socket.io/docs/
- Bootstrap Docs: https://getbootstrap.com/docs/

---

**Versão**: 1.0.0  
**Última atualização**: 2024
