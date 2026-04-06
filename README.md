# SGE - Sistema de Gestão Escolar

Plataforma integrada para administração de instituições de ensino.

## 🎯 Objetivos

- Centralizar dados escolares
- Automatizar processos
- Melhorar a tomada de decisão
- Garantir rastreabilidade e auditoria

## 🏗️ Arquitetura

### Backend Principal (PHP)
- Framework: Laravel (recomendado) ou PHP puro estruturado
- API RESTful
- Gestão de módulos académicos, financeiros e administrativos

### Serviços Complementares (Node.js + Express)
- Notificações em tempo real (WebSocket/Socket.io)
- API de mensagens
- Integrações externas

### Frontend
- HTML5 + CSS3 + Bootstrap 5
- JavaScript (Vanilla ou Vue.js opcional)
- Responsivo (mobile-first)

### Base de Dados
- MySQL ou PostgreSQL

## 📦 Módulos do Sistema

1. **Gestão de Alunos** - Cadastro, matrícula, histórico escolar
2. **Professores** - Cadastro, disciplinas, carga horária
3. **Académico** - Cursos, disciplinas, turmas, calendário
4. **Avaliações** - Lançamento de notas, boletins
5. **Frequência** - Registro de presença, relatórios
6. **Financeiro** - Propinas, faturas, pagamentos
7. **Encarregados** - Cadastro, portal do encarregado
8. **Comunicação** - Mensagens, notificações em tempo real
9. **Documentos** - Emissão de declarações, certificados
10. **Relatórios** - Académicos, financeiros, estatísticos
11. **Usuários e Permissões** - RBAC, logs, auditoria
12. **Configurações** - Parâmetros do sistema

## 🚀 Instalação

### Pré-requisitos
- PHP 8.0+
- Node.js 18+
- MySQL 8.0+ ou PostgreSQL 14+
- Composer
- npm/yarn

### Backend PHP
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

### Node.js Server
```bash
cd node-server
npm install
npm start
```

### Frontend
Acessar diretamente via servidor web ou usar live server.

## 🔒 Segurança

- Hash de senhas (bcrypt)
- Proteção CSRF
- Validação de inputs
- Sanitização SQL
- Controle de sessão
- Autenticação JWT

## 📊 Roadmap

- [ ] Fase 1: Autenticação + Gestão de usuários
- [ ] Fase 2: Alunos + Professores
- [ ] Fase 3: Académico + Avaliações
- [ ] Fase 4: Financeiro
- [ ] Fase 5: Comunicação + Relatórios

## 🧩 Tecnologias

| Componente | Tecnologia |
|------------|-----------|
| Backend PHP | Laravel |
| Backend Node | Express + Socket.io |
| Frontend | Bootstrap 5 + JS |
| Database | MySQL |
| Charts | Chart.js |

## 📄 Licença

MIT
