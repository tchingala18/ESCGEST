<?php
/**
 * SGE - Sistema de Gestão Escolar
 * Model: Student
 */

require_once __DIR__ . '/../config/database.php';

class Student {
    private $db;
    private $table = 'students';
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Buscar aluno por ID
     */
    public function find($id) {
        $sql = "SELECT s.*, g.name as guardian_name, g.phone as guardian_phone
                FROM {$this->table} s
                LEFT JOIN guardians g ON s.guardian_id = g.id
                WHERE s.id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    /**
     * Listar todos os alunos com filtros
     */
    public function getAll($filters = []) {
        $sql = "SELECT s.*, g.name as guardian_name 
                FROM {$this->table} s
                LEFT JOIN guardians g ON s.guardian_id = g.id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND s.status = :status";
            $params['status'] = $filters['status'];
        }
        
        if (!empty($filters['name'])) {
            $sql .= " AND s.name LIKE :name";
            $params['name'] = '%' . $filters['name'] . '%';
        }
        
        if (!empty($filters['guardian_id'])) {
            $sql .= " AND s.guardian_id = :guardian_id";
            $params['guardian_id'] = $filters['guardian_id'];
        }
        
        $sql .= " ORDER BY s.name ASC";
        
        $stmt = $this->db->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value, 
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Cadastrar novo aluno
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} 
                (guardian_id, name, birth_date, gender, document_type, 
                 document_number, address, phone, email, photo, 
                 blood_type, nationality, province, municipality, 
                 district, status, enrollment_date) 
                VALUES (:guardian_id, :name, :birth_date, :gender, 
                        :document_type, :document_number, :address, 
                        :phone, :email, :photo, :blood_type, 
                        :nationality, :province, :municipality, 
                        :district, :status, :enrollment_date)";
        
        $stmt = $this->db->prepare($sql);
        
        $stmt->bindParam(':guardian_id', $data['guardian_id'], PDO::PARAM_INT);
        $stmt->bindParam(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindParam(':birth_date', $data['birth_date'], PDO::PARAM_STR);
        $stmt->bindParam(':gender', $data['gender'], PDO::PARAM_STR);
        $stmt->bindParam(':document_type', $data['document_type'], PDO::PARAM_STR);
        $stmt->bindParam(':document_number', $data['document_number'], PDO::PARAM_STR);
        $stmt->bindParam(':address', $data['address'], PDO::PARAM_STR);
        $stmt->bindParam(':phone', $data['phone'], PDO::PARAM_STR);
        $stmt->bindParam(':email', $data['email'], PDO::PARAM_STR);
        $stmt->bindParam(':photo', $data['photo'], PDO::PARAM_STR);
        $stmt->bindParam(':blood_type', $data['blood_type'], PDO::PARAM_STR);
        $stmt->bindParam(':nationality', $data['nationality'], PDO::PARAM_STR);
        $stmt->bindParam(':province', $data['province'], PDO::PARAM_STR);
        $stmt->bindParam(':municipality', $data['municipality'], PDO::PARAM_STR);
        $stmt->bindParam(':district', $data['district'], PDO::PARAM_STR);
        $stmt->bindParam(':status', $data['status'] ?? 'active', PDO::PARAM_STR);
        $stmt->bindParam(':enrollment_date', $data['enrollment_date'], PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Atualizar aluno
     */
    public function update($id, $data) {
        $fields = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $fields[] = "{$key} = :{$key}";
            $values[$key] = $value;
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " 
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        $values['id'] = $id;
        
        foreach ($values as $key => $value) {
            $stmt->bindValue(":{$key}", $value, 
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        
        return $stmt->execute();
    }
    
    /**
     * Deletar aluno (soft delete)
     */
    public function delete($id) {
        return $this->update($id, ['status' => 'inactive']);
    }
    
    /**
     * Matrícula do aluno
     */
    public function enroll($studentId, $classId, $academicYearId) {
        // Gerar número de matrícula
        $enrollmentNumber = 'MAT-' . date('Y') . '-' . str_pad($studentId, 6, '0', STR_PAD_LEFT);
        
        $sql = "INSERT INTO enrollments 
                (student_id, class_id, academic_year_id, enrollment_number, 
                 enrollment_date, status) 
                VALUES (:student_id, :class_id, :academic_year_id, 
                        :enrollment_number, NOW(), 'enrolled')";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->bindParam(':class_id', $classId, PDO::PARAM_INT);
        $stmt->bindParam(':academic_year_id', $academicYearId, PDO::PARAM_INT);
        $stmt->bindParam(':enrollment_number', $enrollmentNumber, PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Obter histórico escolar do aluno
     */
    public function getAcademicHistory($studentId) {
        $sql = "SELECT e.id as enrollment_id, e.enrollment_number, 
                       c.name as class_name, c.code as class_code,
                       co.name as course_name, ay.year as academic_year,
                       e.status as enrollment_status, e.enrollment_date
                FROM enrollments e
                JOIN classes c ON e.class_id = c.id
                JOIN courses co ON c.course_id = co.id
                JOIN academic_years ay ON e.academic_year_id = ay.id
                WHERE e.student_id = :student_id
                ORDER BY ay.year DESC, c.name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notas do aluno
     */
    public function getGrades($studentId, $academicYearId = null) {
        $sql = "SELECT g.*, sub.name as subject_name, 
                       et.name as evaluation_type, et.weight,
                       t.name as teacher_name, u.name as student_name
                FROM grades g
                JOIN student_subjects ss ON g.student_subject_id = ss.id
                JOIN subjects sub ON ss.subject_id = sub.id
                JOIN evaluation_types et ON g.evaluation_type_id = et.id
                JOIN teachers t ON g.applied_by = t.id
                JOIN enrollments e ON ss.enrollment_id = e.id
                JOIN students u ON e.student_id = u.id
                WHERE e.student_id = :student_id";
        
        if ($academicYearId) {
            $sql .= " AND e.academic_year_id = :academic_year_id";
        }
        
        $sql .= " ORDER BY sub.name, et.code";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
        
        if ($academicYearId) {
            $stmt->bindParam(':academic_year_id', $academicYearId, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obter frequência do aluno
     */
    public function getAttendance($studentId, $subjectId = null, $startDate = null, $endDate = null) {
        $sql = "SELECT a.*, sub.name as subject_name, 
                       s.name as student_name,
                       CASE WHEN a.justified_by IS NOT NULL 
                            THEN CONCAT('Justificado por: ', u.name) 
                            ELSE NULL END as justification_info
                FROM attendance a
                JOIN enrollments e ON a.enrollment_id = e.id
                JOIN subjects sub ON a.subject_id = sub.id
                JOIN students s ON e.student_id = s.id
                LEFT JOIN users u ON a.justified_by = u.id
                WHERE e.student_id = :student_id";
        
        $params = [':student_id' => $studentId];
        
        if ($subjectId) {
            $sql .= " AND a.subject_id = :subject_id";
            $params[':subject_id'] = $subjectId;
        }
        
        if ($startDate) {
            $sql .= " AND a.class_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        
        if ($endDate) {
            $sql .= " AND a.class_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $sql .= " ORDER BY a.class_date DESC";
        
        $stmt = $this->db->prepare($sql);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, 
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Estatísticas do aluno
     */
    public function getStatistics($studentId) {
        // Total de matrículas
        $sqlEnrollments = "SELECT COUNT(*) as total FROM enrollments WHERE student_id = :student_id";
        $stmt = $this->db->prepare($sqlEnrollments);
        $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->execute();
        $enrollments = $stmt->fetch()['total'];
        
        // Média geral de notas
        $sqlAverage = "SELECT AVG(g.value) as average 
                       FROM grades g
                       JOIN student_subjects ss ON g.student_subject_id = ss.id
                       JOIN enrollments e ON ss.enrollment_id = e.id
                       WHERE e.student_id = :student_id";
        $stmt = $this->db->prepare($sqlAverage);
        $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->execute();
        $average = $stmt->fetch()['average'] ?? 0;
        
        // Frequência geral
        $sqlAttendance = "SELECT 
                          COUNT(*) as total,
                          SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END) as present,
                          SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                          SUM(CASE WHEN status = 'justified' THEN 1 ELSE 0 END) as justified
                          FROM attendance a
                          JOIN enrollments e ON a.enrollment_id = e.id
                          WHERE e.student_id = :student_id";
        $stmt = $this->db->prepare($sqlAttendance);
        $stmt->bindParam(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->execute();
        $attendance = $stmt->fetch();
        
        return [
            'total_enrollments' => $enrollments,
            'average_grade' => round($average, 2),
            'attendance' => [
                'total' => $attendance['total'] ?? 0,
                'present' => $attendance['present'] ?? 0,
                'absent' => $attendance['absent'] ?? 0,
                'justified' => $attendance['justified'] ?? 0,
                'percentage' => $attendance['total'] > 0 
                    ? round(($attendance['present'] / $attendance['total']) * 100, 2) 
                    : 0
            ]
        ];
    }
}
