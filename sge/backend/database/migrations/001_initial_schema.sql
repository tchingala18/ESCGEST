-- SGE - Sistema de Gestão Escolar
-- Schema Completo do Banco de Dados
-- Compatible with MySQL 5.7+

CREATE DATABASE IF NOT EXISTS sge_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sge_db;

-- ============================================
-- TABELA: roles (Perfis de Usuário)
-- ============================================
CREATE TABLE roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABELA: permissions (Permissões)
-- ============================================
CREATE TABLE permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    module VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABELA: role_permissions (Relação Role-Permission)
-- ============================================
CREATE TABLE role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- ============================================
-- TABELA: users (Usuários do Sistema)
-- ============================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    role_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    photo VARCHAR(255),
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- ============================================
-- TABELA: academic_years (Anos Letivos)
-- ============================================
CREATE TABLE academic_years (
    id INT PRIMARY KEY AUTO_INCREMENT,
    year INT NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABELA: courses (Cursos)
-- ============================================
CREATE TABLE courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    description TEXT,
    duration_years INT DEFAULT 3,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABELA: subjects (Disciplinas)
-- ============================================
CREATE TABLE subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_id INT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    workload_hours INT NOT NULL,
    semester INT DEFAULT 1,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

-- ============================================
-- TABELA: teachers (Professores)
-- ============================================
CREATE TABLE teachers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    registration_number VARCHAR(50) UNIQUE,
    specialization VARCHAR(100),
    qualification VARCHAR(100),
    hire_date DATE,
    workload_weekly INT,
    status ENUM('active', 'inactive', 'on_leave') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- TABELA: teacher_subjects (Disciplinas dos Professores)
-- ============================================
CREATE TABLE teacher_subjects (
    teacher_id INT NOT NULL,
    subject_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    PRIMARY KEY (teacher_id, subject_id, academic_year_id),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE
);

-- ============================================
-- TABELA: classes (Turmas)
-- ============================================
CREATE TABLE classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    course_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    code VARCHAR(20) NOT NULL,
    room VARCHAR(20),
    shift ENUM('morning', 'afternoon', 'evening', 'night') DEFAULT 'morning',
    max_students INT DEFAULT 30,
    status ENUM('active', 'inactive', 'completed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- ============================================
-- TABELA: guardians (Encarregados de Educação)
-- ============================================
CREATE TABLE guardians (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE,
    name VARCHAR(100) NOT NULL,
    document_type ENUM('BI', 'Passport', 'Carta_Conducao') DEFAULT 'BI',
    document_number VARCHAR(50) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    address TEXT,
    relationship VARCHAR(50),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================
-- TABELA: students (Alunos)
-- ============================================
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guardian_id INT,
    name VARCHAR(100) NOT NULL,
    birth_date DATE NOT NULL,
    gender ENUM('M', 'F') NOT NULL,
    document_type ENUM('BI', 'Passport', 'Certidao_Nascimento') DEFAULT 'Certidao_Nascimento',
    document_number VARCHAR(50) UNIQUE,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    photo VARCHAR(255),
    blood_type VARCHAR(5),
    nationality VARCHAR(50) DEFAULT 'Angolana',
    province VARCHAR(50),
    municipality VARCHAR(50),
    district VARCHAR(50),
    status ENUM('active', 'inactive', 'transferred', 'graduated', 'expelled') DEFAULT 'active',
    enrollment_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (guardian_id) REFERENCES guardians(id) ON DELETE SET NULL
);

-- ============================================
-- TABELA: enrollments (Matrículas)
-- ============================================
CREATE TABLE enrollments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    enrollment_number VARCHAR(50) UNIQUE,
    enrollment_date DATE NOT NULL,
    status ENUM('enrolled', 'cancelled', 'transferred', 'completed') DEFAULT 'enrolled',
    transfer_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- ============================================
-- TABELA: student_subjects (Disciplinas do Aluno)
-- ============================================
CREATE TABLE student_subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    enrollment_id INT NOT NULL,
    subject_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    status ENUM('enrolled', 'approved', 'failed', 'pending') DEFAULT 'enrolled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- ============================================
-- TABELA: evaluation_types (Tipos de Avaliação)
-- ============================================
CREATE TABLE evaluation_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    weight DECIMAL(5,2) DEFAULT 1.00,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABELA: grades (Notas)
-- ============================================
CREATE TABLE grades (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_subject_id INT NOT NULL,
    evaluation_type_id INT NOT NULL,
    value DECIMAL(5,2) NOT NULL,
    max_value DECIMAL(5,2) DEFAULT 20.00,
    date_applied DATE NOT NULL,
    description TEXT,
    applied_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_subject_id) REFERENCES student_subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluation_type_id) REFERENCES evaluation_types(id),
    FOREIGN KEY (applied_by) REFERENCES teachers(id)
);

-- ============================================
-- TABELA: attendance (Frequência/Assiduidade)
-- ============================================
CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    enrollment_id INT NOT NULL,
    subject_id INT NOT NULL,
    class_date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'justified') DEFAULT 'present',
    justification TEXT,
    justified_by INT,
    justified_at TIMESTAMP NULL,
    recorded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (justified_by) REFERENCES teachers(id),
    FOREIGN KEY (recorded_by) REFERENCES teachers(id)
);

-- ============================================
-- TABELA: payment_methods (Métodos de Pagamento)
-- ============================================
CREATE TABLE payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABELA: invoices (Faturas/Propinas)
-- ============================================
CREATE TABLE invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    reference_number VARCHAR(50) UNIQUE NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'paid', 'partial', 'overdue', 'cancelled') DEFAULT 'pending',
    discount DECIMAL(15,2) DEFAULT 0.00,
    fine DECIMAL(15,2) DEFAULT 0.00,
    total_amount DECIMAL(15,2) NOT NULL,
    issued_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id),
    FOREIGN KEY (issued_by) REFERENCES users(id)
);

-- ============================================
-- TABELA: payments (Pagamentos)
-- ============================================
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    payment_method_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_date DATE NOT NULL,
    transaction_reference VARCHAR(100),
    receipt_number VARCHAR(50) UNIQUE,
    notes TEXT,
    paid_by INT NOT NULL,
    status ENUM('confirmed', 'pending', 'rejected') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id),
    FOREIGN KEY (paid_by) REFERENCES users(id)
);

-- ============================================
-- TABELA: notifications (Notificações)
-- ============================================
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type ENUM('info', 'warning', 'error', 'success') DEFAULT 'info',
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255),
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- TABELA: messages (Mensagens Internas)
-- ============================================
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT,
    subject VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    deleted_by_sender BOOLEAN DEFAULT FALSE,
    deleted_by_receiver BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- TABELA: announcements (Anúncios Institucionais)
-- ============================================
CREATE TABLE announcements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    target_audience ENUM('all', 'students', 'teachers', 'guardians', 'staff') DEFAULT 'all',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    published_by INT NOT NULL,
    published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATE NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (published_by) REFERENCES users(id)
);

-- ============================================
-- TABELA: documents (Documentos)
-- ============================================
CREATE TABLE documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT,
    user_id INT,
    type ENUM('declaration', 'certificate', 'transcript', 'other') NOT NULL,
    title VARCHAR(150) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(100) NOT NULL,
    file_size INT,
    mime_type VARCHAR(50),
    uploaded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- ============================================
-- TABELA: settings (Configurações do Sistema)
-- ============================================
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    key_name VARCHAR(100) NOT NULL UNIQUE,
    value TEXT,
    type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id)
);

-- ============================================
-- TABELA: activity_logs (Logs de Atividade/Auditoria)
-- ============================================
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity VARCHAR(50),
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================
-- DADOS INICIAIS (SEED)
-- ============================================

-- Roles
INSERT INTO roles (name, description) VALUES
('administrator', 'Administrador do Sistema - Acesso Total'),
('director', 'Diretor da Escola - Gestão Geral'),
('teacher', 'Professor - Gestão Académica'),
('student', 'Aluno - Visualização'),
('guardian', 'Encarregado - Acompanhamento'),
('finance', 'Financeiro - Gestão de Pagamentos'),
('secretary', 'Secretaria - Gestão Administrativa');

-- Permissions
INSERT INTO permissions (name, description, module) VALUES
('view_dashboard', 'Acessar dashboard', 'dashboard'),
('manage_users', 'Gerenciar usuários', 'users'),
('manage_roles', 'Gerenciar perfis', 'users'),
('manage_students', 'Gerenciar alunos', 'students'),
('manage_teachers', 'Gerenciar professores', 'teachers'),
('manage_courses', 'Gerenciar cursos', 'academic'),
('manage_subjects', 'Gerenciar disciplinas', 'academic'),
('manage_classes', 'Gerenciar turmas', 'academic'),
('manage_grades', 'Lançar notas', 'academic'),
('manage_attendance', 'Registrar frequência', 'academic'),
('manage_invoices', 'Emitir faturas', 'finance'),
('manage_payments', 'Registrar pagamentos', 'finance'),
('view_reports', 'Visualizar relatórios', 'reports'),
('send_messages', 'Enviar mensagens', 'communication'),
('view_announcements', 'Ver anúncios', 'communication'),
('manage_documents', 'Gerenciar documentos', 'documents'),
('manage_settings', 'Configurar sistema', 'settings');

-- Associar permissões ao administrador (role_id = 1)
INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Ano Letivo Ativo
INSERT INTO academic_years (year, start_date, end_date, is_active) VALUES
(2025, '2025-02-01', '2025-11-30', TRUE);

-- Métodos de Pagamento
INSERT INTO payment_methods (name, code, description) VALUES
('Dinheiro', 'cash', 'Pagamento em dinheiro'),
('Transferência Bancária', 'transfer', 'Transferência bancária'),
('Multicaixa', 'multicaixa', 'Pagamento via Multicaixa (Angola)'),
('Depósito Bancário', 'deposit', 'Depósito em conta bancária'),
('Cartão de Crédito', 'credit_card', 'Pagamento com cartão');

-- Configurações Padrão
INSERT INTO settings (key_name, value, type, description) VALUES
('school_name', 'Escola Modelo', 'string', 'Nome da instituição'),
('school_address', 'Luanda, Angola', 'string', 'Endereço da escola'),
('school_phone', '+244 900 000 000', 'string', 'Telefone de contato'),
('school_email', 'info@escolamodelo.co.ao', 'string', 'Email institucional'),
('max_absences_percentage', '25', 'number', 'Percentual máximo de faltas antes de reprovação'),
('passing_grade', '10', 'number', 'Nota mínima para aprovação (0-20)'),
('currency_symbol', 'Kz', 'string', 'Símbolo da moeda (Kwanza)'),
('enable_online_enrollment', 'true', 'boolean', 'Permitir matrículas online');

-- Tipos de Avaliação
INSERT INTO evaluation_types (name, code, weight, description) VALUES
('Teste 1', 'T1', 0.25, 'Primeiro teste avaliativo'),
('Teste 2', 'T2', 0.25, 'Segundo teste avaliativo'),
('Trabalho', 'TW', 0.20, 'Trabalho de pesquisa/prático'),
('Exame', 'EX', 0.30, 'Exame final');

-- Usuário Administrador Padrão
-- Senha: admin123 (hash bcrypt será gerado na aplicação)
INSERT INTO users (role_id, name, email, password, phone, status) VALUES
(1, 'Administrador Sistema', 'admin@sge.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+244 900 000 000', 'active');

-- ============================================
-- ÍNDICES PARA PERFORMANCE
-- ============================================
CREATE INDEX idx_students_status ON students(status);
CREATE INDEX idx_enrollments_student ON enrollments(student_id);
CREATE INDEX idx_enrollments_class ON enrollments(class_id);
CREATE INDEX idx_grades_student_subject ON grades(student_subject_id);
CREATE INDEX idx_attendance_enrollment ON attendance(enrollment_id);
CREATE INDEX idx_invoices_student ON invoices(student_id);
CREATE INDEX idx_invoices_status ON invoices(status);
CREATE INDEX idx_payments_invoice ON payments(invoice_id);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);
CREATE INDEX idx_messages_receiver ON messages(receiver_id, is_read);

-- ============================================
-- VIEW: Resumo de Alunos por Turma
-- ============================================
CREATE OR REPLACE VIEW vw_class_students AS
SELECT 
    c.id AS class_id,
    c.name AS class_name,
    c.code AS class_code,
    co.name AS course_name,
    ay.year AS academic_year,
    COUNT(e.id) AS total_students,
    SUM(CASE WHEN s.status = 'active' THEN 1 ELSE 0 END) AS active_students
FROM classes c
JOIN courses co ON c.course_id = co.id
JOIN academic_years ay ON c.academic_year_id = ay.id
LEFT JOIN enrollments e ON e.class_id = c.id AND e.status = 'enrolled'
LEFT JOIN students s ON e.student_id = s.id
GROUP BY c.id, c.name, c.code, co.name, ay.year;

-- ============================================
-- VIEW: Média de Notas por Aluno
-- ============================================
CREATE OR REPLACE VIEW vw_student_averages AS
SELECT 
    s.id AS student_id,
    s.name AS student_name,
    ss.id AS student_subject_id,
    sub.name AS subject_name,
    AVG(g.value) AS average_grade,
    COUNT(g.id) AS total_evaluations,
    MAX(g.value) AS highest_grade,
    MIN(g.value) AS lowest_grade
FROM students s
JOIN enrollments e ON s.id = e.student_id
JOIN student_subjects ss ON e.id = ss.enrollment_id
JOIN subjects sub ON ss.subject_id = sub.id
LEFT JOIN grades g ON ss.id = g.student_subject_id
WHERE e.status = 'enrolled' AND ss.status = 'enrolled'
GROUP BY s.id, s.name, ss.id, sub.name;

-- ============================================
-- VIEW: Situação Financeira por Aluno
-- ============================================
CREATE OR REPLACE VIEW vw_student_financial_status AS
SELECT 
    s.id AS student_id,
    s.name AS student_name,
    COUNT(i.id) AS total_invoices,
    SUM(i.total_amount) AS total_amount,
    SUM(CASE WHEN i.status = 'paid' THEN i.total_amount ELSE 0 END) AS paid_amount,
    SUM(CASE WHEN i.status IN ('pending', 'overdue') THEN i.total_amount ELSE 0 END) AS pending_amount,
    SUM(CASE WHEN i.status = 'overdue' THEN 1 ELSE 0 END) AS overdue_count
FROM students s
LEFT JOIN invoices i ON s.id = i.student_id
GROUP BY s.id, s.name;

-- ============================================
-- TRIGGER: Atualizar total da fatura após pagamento
-- ============================================
DELIMITER //
CREATE TRIGGER after_payment_insert
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
    DECLARE invoice_total DECIMAL(15,2);
    DECLARE paid_total DECIMAL(15,2);
    
    SELECT total_amount INTO invoice_total FROM invoices WHERE id = NEW.invoice_id;
    SELECT COALESCE(SUM(amount), 0) INTO paid_total FROM payments WHERE invoice_id = NEW.invoice_id AND status = 'confirmed';
    
    IF paid_total >= invoice_total THEN
        UPDATE invoices SET status = 'paid' WHERE id = NEW.invoice_id;
    ELSEIF paid_total > 0 THEN
        UPDATE invoices SET status = 'partial' WHERE id = NEW.invoice_id;
    END IF;
END//
DELIMITER ;

-- ============================================
-- FIM DO SCHEMA
-- ============================================
