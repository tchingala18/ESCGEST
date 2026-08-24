# SGE - Sistema de Gestão Escolar

Plataforma integrada para administração de instituições de ensino.

## 📋 Índice

- [Visão Geral](#visão-geral)
- [Tecnologias](#tecnologias)
- [Instalação com XAMPP](#instalação-com-xampp)
- [Estrutura do Projeto](#estrutura-do-projeto)
- [API Endpoints](#api-endpoints)
- [Socket.IO Events](#socketio-events)
- [Credenciais de Demo](#credenciais-de-demo)

## 🎯 Visão Geral

O SGE é um sistema completo que inclui:

- ✅ Gestão Académica (Alunos, Professores, Turmas, Notas)
- ✅ Gestão Financeira (Propinas, Faturas, Pagamentos)
- ✅ Comunicação (Notificações em Tempo Real, Chat)
- ✅ Relatórios e Estatísticas
- ✅ Multi-perfis de Usuário (RBAC)

## 🛠️ Tecnologias

### Backend
- **PHP 7.4+** (Compatível com XAMPP)
- **PDO** para acesso ao banco de dados
- **REST API** JSON

### Node.js Server
- **Express** + **Socket.IO**
- Notificações em tempo real

### Frontend
- **HTML5** + **CSS3** + **Bootstrap 5**
- **JavaScript Vanilla**
- **Chart.js** para gráficos
- **Socket.IO Client**

### Banco de Dados
- **MySQL** (via XAMPP)

## 📦 Instalação com XAMPP

### Passo 1: Instalar XAMPP

1. Baixe o XAMPP em [https://www.apachefriends.org](https://www.apachefriends.org)
2. Instale no diretório padrão:
   - Windows: `C:\xampp`
   - Linux: `/opt/lampp`
   - macOS: `/Applications/XAMPP`

### Passo 2: Configurar Banco de Dados

1. Inicie o **Apache** e **MySQL** no painel XAMPP
2. Acesse o phpMyAdmin: `http://localhost/phpmyadmin`
3. Crie um novo banco de dados chamado `sge_db`
4. Importe o schema SQL:
   - Clique no banco `sge_db`
   - Vá na aba "SQL"
   - Copie e cole o conteúdo de `/workspace/sge/backend/database/migrations/001_initial_schema.sql`
   - Execute

### Passo 3: Configurar Backend PHP

1. Copie a pasta `sge` para o diretório `htdocs` do XAMPP:
   ```
   C:\xampp\htdocs\sge
   ```

2. Crie o arquivo `.env.php` em `backend/`:
   ```php
   <?php
   putenv('DB_HOST=localhost');
   putenv('DB_PORT=3306');
   putenv('DB_DATABASE=sge_db');
   putenv('DB_USERNAME=root');
   putenv('DB_PASSWORD=');
   ?>
   ```

### Passo 4: Configurar Servidor Node.js (Opcional)

Para funcionalidades em tempo real:

```bash
cd node-server
npm install
npm start
```

### Passo 5: Acessar o Sistema

1. **Frontend**: `http://localhost/sge/frontend/views/pages/login.html`
2. **API**: `http://localhost/sge/backend/routes/api.php`
3. **Socket Server**: `http://localhost:3000` (se executando Node.js)

## 📁 Estrutura do Projeto

```
sge/
├── backend/
│   ├── app/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   └── StudentController.php
│   │   └── Models/
│   │       ├── User.php
│   │       └── Student.php
│   ├── config/
│   │   └── database.php
│   ├── database/
│   │   └── migrations/
│   │       └── 001_initial_schema.sql
│   ├── routes/
│   │   └── api.php
│   └── .env.example
├── node-server/
│   ├── sockets/
│   │   └── socketHandler.js
│   ├── server.js
│   └── package.json
└── frontend/
    ├── assets/
    │   ├── css/
    │   │   └── style.css
    │   └── js/
    │       └── app.js
    └── views/
        ├── pages/
        │   ├── login.html
        │   └── dashboard.html
        └── layouts/
```

## 🔌 API Endpoints

### Autenticação
| Método | Endpoint | Descrição |
|--------|----------|-----------|
| POST | `/auth/login` | Login de usuário |
| POST | `/auth/logout` | Logout |
| GET | `/auth/check` | Verificar autenticação |
| POST | `/auth/register` | Registrar usuário |

### Alunos
| Método | Endpoint | Descrição |
|--------|----------|-----------|
| GET | `/students` | Listar alunos |
| GET | `/students/{id}` | Buscar aluno por ID |
| POST | `/students` | Criar aluno |
| PUT | `/students/{id}` | Atualizar aluno |
| DELETE | `/students/{id}` | Remover aluno |
| GET | `/students/{id}/history` | Histórico escolar |
| GET | `/students/{id}/grades` | Notas do aluno |
| GET | `/students/{id}/attendance` | Frequência |
| GET | `/students/{id}/statistics` | Estatísticas |

## 🔔 Socket.IO Events

### Client → Server
- `notification:send` - Enviar notificação
- `chat:message` - Enviar mensagem
- `grade:new` - Nova nota publicada
- `announcement:new` - Novo anúncio

### Server → Client
- `notification:receive` - Receber notificação
- `chat:new-message` - Nova mensagem
- `grade:published` - Nota publicada
- `announcement:published` - Anúncio publicado

## 👤 Credenciais de Demo

**Administrador:**
- Email: `admin@sge.local`
- Senha: `admin123`

## 🚀 Roadmap

- [ ] Fase 1: ✅ Autenticação + Gestão de Usuários
- [ ] Fase 2: 🔄 Alunos + Professores
- [ ] Fase 3: ⏳ Académico + Avaliações
- [ ] Fase 4: ⏳ Financeiro
- [ ] Fase 5: ⏳ Comunicação + Relatórios

## 📞 Suporte

Para dúvidas ou problemas, consulte a documentação completa ou entre em contato com a equipe de desenvolvimento.

---

**SGE v1.0** - Sistema de Gestão Escolar © 2025
