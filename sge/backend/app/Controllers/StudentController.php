<?php
/**
 * SGE - Sistema de Gestão Escolar
 * Controller: StudentController
 * CRUD de Alunos
 */

require_once __DIR__ . '/../Models/Student.php';

class StudentController {
    private $studentModel;
    
    public function __construct() {
        $this->studentModel = new Student();
    }
    
    /**
     * Listar todos os alunos (API)
     */
    public function index() {
        header('Content-Type: application/json');
        
        $filters = [
            'status' => $_GET['status'] ?? null,
            'name' => $_GET['name'] ?? null,
            'guardian_id' => $_GET['guardian_id'] ?? null
        ];
        
        // Remover filtros vazios
        $filters = array_filter($filters);
        
        try {
            $students = $this->studentModel->getAll($filters);
            
            echo json_encode([
                'success' => true,
                'data' => $students,
                'count' => count($students)
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Buscar aluno por ID (API)
     */
    public function show($id) {
        header('Content-Type: application/json');
        
        if (!is_numeric($id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID inválido']);
            return;
        }
        
        try {
            $student = $this->studentModel->find($id);
            
            if ($student) {
                echo json_encode(['success' => true, 'data' => $student]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Aluno não encontrado']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * Criar novo aluno (API)
     */
    public function store() {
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
        $required = ['name', 'birth_date', 'gender'];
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
        
        try {
            $studentId = $this->studentModel->create([
                'guardian_id' => $data['guardian_id'] ?? null,
                'name' => $data['name'],
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
                'document_type' => $data['document_type'] ?? 'Certidao_Nascimento',
                'document_number' => $data['document_number'] ?? null,
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'photo' => $data['photo'] ?? null,
                'blood_type' => $data['blood_type'] ?? null,
                'nationality' => $data['nationality'] ?? 'Angolana',
                'province' => $data['province'] ?? null,
                'municipality' => $data['municipality'] ?? null,
                'district' => $data['district'] ?? null,
                'status' => $data['status'] ?? 'active',
                'enrollment_date' => $data['enrollment_date'] ?? date('Y-m-d')
            ]);
            
            if ($studentId) {
                http_response_code(201);
                echo json_encode([
                    'success' => true,
                    'message' => 'Aluno cadastrado com sucesso',
                    'data' => ['student_id' => $studentId]
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Erro ao cadastrar aluno'
                ]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * Atualizar aluno (API)
     */
    public function update($id) {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data) {
            $data = $_POST;
        }
        
        try {
            $success = $this->studentModel->update($id, $data);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Aluno atualizado com sucesso'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Erro ao atualizar aluno'
                ]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * Deletar aluno (API - soft delete)
     */
    public function destroy($id) {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            return;
        }
        
        try {
            $success = $this->studentModel->delete($id);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Aluno removido com sucesso'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Erro ao remover aluno'
                ]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * Obter histórico escolar (API)
     */
    public function history($id) {
        header('Content-Type: application/json');
        
        try {
            $history = $this->studentModel->getAcademicHistory($id);
            
            echo json_encode([
                'success' => true,
                'data' => $history
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * Obter notas do aluno (API)
     */
    public function grades($id) {
        header('Content-Type: application/json');
        
        $academicYearId = $_GET['academic_year_id'] ?? null;
        
        try {
            $grades = $this->studentModel->getGrades($id, $academicYearId);
            
            echo json_encode([
                'success' => true,
                'data' => $grades
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * Obter frequência do aluno (API)
     */
    public function attendance($id) {
        header('Content-Type: application/json');
        
        $subjectId = $_GET['subject_id'] ?? null;
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        
        try {
            $attendance = $this->studentModel->getAttendance($id, $subjectId, $startDate, $endDate);
            
            echo json_encode([
                'success' => true,
                'data' => $attendance
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * Obter estatísticas do aluno (API)
     */
    public function statistics($id) {
        header('Content-Type: application/json');
        
        try {
            $stats = $this->studentModel->getStatistics($id);
            
            echo json_encode([
                'success' => true,
                'data' => $stats
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * Realizar matrícula (API)
     */
    public function enroll() {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido']);
            return;
        }
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        $required = ['student_id', 'class_id', 'academic_year_id'];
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
        
        try {
            $enrollmentId = $this->studentModel->enroll(
                $data['student_id'],
                $data['class_id'],
                $data['academic_year_id']
            );
            
            if ($enrollmentId) {
                http_response_code(201);
                echo json_encode([
                    'success' => true,
                    'message' => 'Matrícula realizada com sucesso',
                    'data' => ['enrollment_id' => $enrollmentId]
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Erro ao realizar matrícula'
                ]);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
