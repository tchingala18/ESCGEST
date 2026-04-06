<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Guardian;
use App\Models\Enrollment;
use App\Models\ClassModel;
use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StudentController extends Controller
{
    /**
     * Display a listing of students.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Student::with(['user', 'guardians', 'currentEnrollment.class']);

        // Filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('registration_number', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('document_number', 'LIKE', "%{$search}%");
            });
        }

        if ($request->has('class_id')) {
            $query->whereHas('enrollments', function ($q) use ($request) {
                $q->where('class_id', $request->class_id)
                  ->where('status', 'enrolled');
            });
        }

        $perPage = $request->get('per_page', 15);
        $students = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $students
        ]);
    }

    /**
     * Store a newly created student.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'birth_date' => 'required|date',
            'gender' => 'required|in:M,F',
            'document_type' => 'nullable|string|max:20',
            'document_number' => 'nullable|string|max:30|unique:students,document_number',
            'nationality' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:50',
            'province' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100|unique:students,email',
            'medical_info' => 'nullable|string',
            'guardians' => 'nullable|array',
            'class_id' => 'nullable|exists:classes,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Create student
            $studentData = $request->except(['guardians', 'class_id']);
            $studentData['registration_number'] = Student::generateRegistrationNumber();
            $studentData['status'] = 'active';

            $student = Student::create($studentData);

            // Associate guardians
            if ($request->has('guardians')) {
                foreach ($request->guardians as $index => $guardianData) {
                    $guardian = Guardian::firstOrCreate(
                        ['document_number' => $guardianData['document_number']],
                        $guardianData
                    );

                    $student->guardians()->attach($guardian->id, [
                        'is_primary' => $index === 0
                    ]);
                }
            }

            // Create enrollment if class is provided
            if ($request->has('class_id')) {
                $academicYear = AcademicYear::where('is_current', true)->first();
                
                if ($academicYear) {
                    Enrollment::create([
                        'student_id' => $student->id,
                        'class_id' => $request->class_id,
                        'academic_year_id' => $academicYear->id,
                        'enrollment_date' => now(),
                        'status' => 'enrolled'
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Aluno cadastrado com sucesso',
                'data' => $student->load(['guardians', 'currentEnrollment'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erro ao cadastrar aluno',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified student.
     */
    public function show(int $id): JsonResponse
    {
        $student = Student::with([
            'user',
            'guardians',
            'enrollments.class',
            'grades.evaluation',
            'attendances',
            'invoices'
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $student
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $student = Student::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:100',
            'birth_date' => 'sometimes|required|date',
            'gender' => 'sometimes|required|in:M,F',
            'document_type' => 'nullable|string|max:20',
            'document_number' => 'nullable|string|max:30|unique:students,document_number,' . $id,
            'nationality' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:50',
            'province' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100|unique:students,email,' . $id,
            'medical_info' => 'nullable|string',
            'status' => 'sometimes|required|in:active,inactive,transferred,graduated,expelled',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $student->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Aluno atualizado com sucesso',
            'data' => $student->fresh(['guardians', 'currentEnrollment'])
        ]);
    }

    /**
     * Remove the specified student.
     */
    public function destroy(int $id): JsonResponse
    {
        $student = Student::findOrFail($id);

        // Soft delete - change status to inactive
        $student->update(['status' => 'inactive']);

        return response()->json([
            'success' => true,
            'message' => 'Aluno desativado com sucesso'
        ]);
    }

    /**
     * Get student statistics.
     */
    public function statistics(): JsonResponse
    {
        $stats = [
            'total' => Student::count(),
            'active' => Student::where('status', 'active')->count(),
            'inactive' => Student::where('status', 'inactive')->count(),
            'transferred' => Student::where('status', 'transferred')->count(),
            'graduated' => Student::where('status', 'graduated')->count(),
            'by_gender' => [
                'male' => Student::where('gender', 'M')->count(),
                'female' => Student::where('gender', 'F')->count()
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Transfer student to another class.
     */
    public function transfer(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'class_id' => 'required|exists:classes,id',
            'transfer_date' => 'required|date',
            'observations' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $student = Student::findOrFail($id);
            
            // Update current enrollment
            $currentEnrollment = $student->currentEnrollment();
            if ($currentEnrollment) {
                $currentEnrollment->update([
                    'status' => 'transferred',
                    'transfer_date' => $request->transfer_date
                ]);
            }

            // Create new enrollment
            Enrollment::create([
                'student_id' => $student->id,
                'class_id' => $request->class_id,
                'academic_year_id' => $currentEnrollment->academic_year_id,
                'enrollment_date' => $request->transfer_date,
                'status' => 'enrolled',
                'observations' => $request->observations
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transferência realizada com sucesso',
                'data' => $student->fresh(['currentEnrollment'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Erro na transferência',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
