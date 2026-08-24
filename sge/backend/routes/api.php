<?php
/**
 * SGE - Sistema de Gestão Escolar
 * Rotas da API
 */

// Importar controllers
require_once __DIR__ . '/../app/Controllers/AuthController.php';
require_once __DIR__ . '/../app/Controllers/StudentController.php';

// Configurar cabeçalhos CORS (para desenvolvimento)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

// Tratar preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Iniciar sessão
session_start();

/**
 * Router simples para API REST
 */
class Router {
    private $routes = [];
    
    public function addRoute($method, $path, $handler) {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler
        ];
    }
    
    public function dispatch() {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remover base path se existir
        $basePath = '/sge/backend';
        if (strpos($requestUri, $basePath) === 0) {
            $requestUri = substr($requestUri, strlen($basePath));
        }
        
        // Remover query string
        $requestUri = strtok($requestUri, '?');
        
        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }
            
            // Converter rota para regex
            $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[0-9a-zA-Z_-]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';
            
            if (preg_match($pattern, $requestUri, $matches)) {
                // Extrair parâmetros
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                // Chamar handler
                call_user_func_array($route['handler'], $params);
                return;
            }
        }
        
        // Rota não encontrada
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Rota não encontrada'
        ]);
    }
}

// Instanciar router
$router = new Router();

// ============================================
// ROTAS DE AUTENTICAÇÃO
// ============================================
$authController = new AuthController();

$router->addRoute('POST', '/auth/login', [$authController, 'login']);
$router->addRoute('POST', '/auth/logout', [$authController, 'logout']);
$router->addRoute('GET', '/auth/check', [$authController, 'checkAuth']);
$router->addRoute('POST', '/auth/register', [$authController, 'register']);

// ============================================
// ROTAS DE ALUNOS
// ============================================
$studentController = new StudentController();

$router->addRoute('GET', '/students', [$studentController, 'index']);
$router->addRoute('GET', '/students/{id}', [$studentController, 'show']);
$router->addRoute('POST', '/students', [$studentController, 'store']);
$router->addRoute('PUT', '/students/{id}', [$studentController, 'update']);
$router->addRoute('DELETE', '/students/{id}', [$studentController, 'destroy']);

// Rotas específicas de alunos
$router->addRoute('GET', '/students/{id}/history', [$studentController, 'history']);
$router->addRoute('GET', '/students/{id}/grades', [$studentController, 'grades']);
$router->addRoute('GET', '/students/{id}/attendance', [$studentController, 'attendance']);
$router->addRoute('GET', '/students/{id}/statistics', [$studentController, 'statistics']);
$router->addRoute('POST', '/students/enroll', [$studentController, 'enroll']);

// ============================================
// ROTAS PADRÃO
// ============================================
$router->addRoute('GET', '/', function() {
    echo json_encode([
        'name' => 'SGE API',
        'version' => '1.0.0',
        'description' => 'Sistema de Gestão Escolar',
        'endpoints' => [
            'POST /api/auth/login' => 'Autenticar usuário',
            'POST /api/auth/logout' => 'Logout',
            'GET /api/auth/check' => 'Verificar autenticação',
            'GET /api/students' => 'Listar alunos',
            'GET /api/students/{id}' => 'Buscar aluno por ID',
            'POST /api/students' => 'Criar aluno',
            'PUT /api/students/{id}' => 'Atualizar aluno',
            'DELETE /api/students/{id}' => 'Remover aluno',
            'GET /api/students/{id}/history' => 'Histórico escolar',
            'GET /api/students/{id}/grades' => 'Notas do aluno',
            'GET /api/students/{id}/attendance' => 'Frequência do aluno',
            'GET /api/students/{id}/statistics' => 'Estatísticas do aluno'
        ]
    ]);
});

// Dispatch da rota
$router->dispatch();
