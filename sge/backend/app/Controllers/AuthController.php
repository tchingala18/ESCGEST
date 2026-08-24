<?php
/**
 * SGE - Sistema de Gestão Escolar
 * Controller: AuthController
 * Responsável por autenticação e sessão
 */

require_once __DIR__ . '/../Models/User.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    /**
     * Exibir formulário de login
     */
    public function showLogin() {
        require_once __DIR__ . '/../../frontend/views/pages/login.html';
    }
    
    /**
     * Processar login
     */
    public function login() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            return;
        }
        
        // Obter dados do POST
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data) {
            $data = $_POST;
        }
        
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        
        // Validação básica
        if (empty($email) || empty($password)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Email e senha são obrigatórios'
            ]);
            return;
        }
        
        // Tentar autenticar
        $user = $this->userModel->authenticate($email, $password);
        
        if ($user) {
            // Iniciar sessão
            session_start();
            
            // Armazenar dados na sessão
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];
            $_SESSION['logged_in'] = true;
            
            // Gerar token JWT (opcional para API)
            $token = $this->generateJWT($user);
            
            echo json_encode([
                'success' => true,
                'message' => 'Login realizado com sucesso',
                'data' => [
                    'user' => $user,
                    'token' => $token,
                    'redirect' => '/sge/frontend/views/pages/dashboard.html'
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Email ou senha inválidos'
            ]);
        }
    }
    
    /**
     * Logout
     */
    public function logout() {
        session_start();
        session_destroy();
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Logout realizado com sucesso',
            'redirect' => '/sge/frontend/views/pages/login.html'
        ]);
    }
    
    /**
     * Verificar se usuário está logado
     */
    public function checkAuth() {
        session_start();
        
        header('Content-Type: application/json');
        
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
            echo json_encode([
                'authenticated' => true,
                'user' => [
                    'id' => $_SESSION['user_id'],
                    'name' => $_SESSION['user_name'],
                    'email' => $_SESSION['user_email'],
                    'role_id' => $_SESSION['role_id'],
                    'role_name' => $_SESSION['role_name']
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode([
                'authenticated' => false,
                'message' => 'Usuário não autenticado'
            ]);
        }
    }
    
    /**
     * Registro de novo usuário
     */
    public function register() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data) {
            $data = $_POST;
        }
        
        // Validação
        $required = ['name', 'email', 'password', 'role_id'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => "Campo {$field} é obrigatório"
                ]);
                return;
            }
        }
        
        // Verificar se email já existe
        if ($this->userModel->emailExists($data['email'])) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Email já cadastrado'
            ]);
            return;
        }
        
        // Criar usuário
        $userId = $this->userModel->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => $data['role_id'],
            'phone' => $data['phone'] ?? null,
            'status' => 'active'
        ]);
        
        if ($userId) {
            echo json_encode([
                'success' => true,
                'message' => 'Usuário criado com sucesso',
                'data' => ['user_id' => $userId]
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Erro ao criar usuário'
            ]);
        }
    }
    
    /**
     * Gerar token JWT simples
     */
    private function generateJWT($user) {
        $header = base64_encode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT'
        ]));
        
        $payload = base64_encode(json_encode([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role_id' => $user['role_id'],
            'exp' => time() + 3600 // 1 hora
        ]));
        
        $signature = hash_hmac('sha256', "{$header}.{$payload}", 'your_secret_key', true);
        $signature = base64_encode($signature);
        
        return "{$header}.{$payload}.{$signature}";
    }
    
    /**
     * Middleware para proteger rotas
     */
    public static function requireAuth($allowedRoles = null) {
        session_start();
        
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            header('Location: /sge/frontend/views/pages/login.html');
            exit;
        }
        
        // Verificar role se especificado
        if ($allowedRoles && !in_array($_SESSION['role_name'], $allowedRoles)) {
            header('HTTP/1.0 403 Forbidden');
            echo 'Acesso negado';
            exit;
        }
    }
}
