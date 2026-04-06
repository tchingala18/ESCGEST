<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::post('/auth/password', [AuthController::class, 'updatePassword']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/statistics', [DashboardController::class, 'statistics']);

    // Students
    Route::prefix('students')->group(function () {
        Route::get('/', [StudentController::class, 'index']);
        Route::get('/statistics', [StudentController::class, 'statistics']);
        Route::get('/{id}', [StudentController::class, 'show']);
        Route::post('/', [StudentController::class, 'store']);
        Route::put('/{id}', [StudentController::class, 'update']);
        Route::delete('/{id}', [StudentController::class, 'destroy']);
        Route::post('/{id}/transfer', [StudentController::class, 'transfer']);
    });

    // Teachers
    Route::prefix('teachers')->group(function () {
        Route::get('/', [TeacherController::class, 'index']);
        Route::get('/statistics', [TeacherController::class, 'statistics']);
        Route::get('/{id}', [TeacherController::class, 'show']);
        Route::post('/', [TeacherController::class, 'store']);
        Route::put('/{id}', [TeacherController::class, 'update']);
        Route::delete('/{id}', [TeacherController::class, 'destroy']);
    });

    // Classes
    Route::prefix('classes')->group(function () {
        Route::get('/', [ClassController::class, 'index']);
        Route::get('/{id}', [ClassController::class, 'show']);
        Route::post('/', [ClassController::class, 'store']);
        Route::put('/{id}', [ClassController::class, 'update']);
        Route::delete('/{id}', [ClassController::class, 'destroy']);
        Route::get('/{id}/students', [ClassController::class, 'students']);
        Route::get('/{id}/teachers', [ClassController::class, 'teachers']);
    });

    // Courses
    Route::prefix('courses')->group(function () {
        Route::get('/', 'CourseController@index');
        Route::get('/{id}', 'CourseController@show');
        Route::post('/', 'CourseController@store');
        Route::put('/{id}', 'CourseController@update');
        Route::delete('/{id}', 'CourseController@destroy');
    });

    // Subjects
    Route::prefix('subjects')->group(function () {
        Route::get('/', 'SubjectController@index');
        Route::get('/{id}', 'SubjectController@show');
        Route::post('/', 'SubjectController@store');
        Route::put('/{id}', 'SubjectController@update');
        Route::delete('/{id}', 'SubjectController@destroy');
    });

    // Academic Years
    Route::prefix('academic-years')->group(function () {
        Route::get('/', 'AcademicYearController@index');
        Route::get('/current', 'AcademicYearController@current');
        Route::get('/{id}', 'AcademicYearController@show');
        Route::post('/', 'AcademicYearController@store');
        Route::put('/{id}', 'AcademicYearController@update');
        Route::post('/{id}/activate', 'AcademicYearController@activate');
    });

    // Grades
    Route::prefix('grades')->group(function () {
        Route::get('/', [GradeController::class, 'index']);
        Route::get('/student/{studentId}', [GradeController::class, 'byStudent']);
        Route::get('/evaluation/{evaluationId}', [GradeController::class, 'byEvaluation']);
        Route::post('/', [GradeController::class, 'store']);
        Route::put('/{id}', [GradeController::class, 'update']);
        Route::post('/bulk', [GradeController::class, 'bulkStore']);
    });

    // Evaluations
    Route::prefix('evaluations')->group(function () {
        Route::get('/', 'EvaluationController@index');
        Route::get('/{id}', 'EvaluationController@show');
        Route::post('/', 'EvaluationController@store');
        Route::put('/{id}', 'EvaluationController@update');
        Route::delete('/{id}', 'EvaluationController@destroy');
    });

    // Attendance
    Route::prefix('attendance')->group(function () {
        Route::get('/', [AttendanceController::class, 'index']);
        Route::get('/student/{studentId}', [AttendanceController::class, 'byStudent']);
        Route::get('/class/{classId}', [AttendanceController::class, 'byClass']);
        Route::post('/', [AttendanceController::class, 'store']);
        Route::post('/bulk', [AttendanceController::class, 'bulkStore']);
        Route::post('/{id}/justify', [AttendanceController::class, 'justify']);
    });

    // Guardians
    Route::prefix('guardians')->group(function () {
        Route::get('/', 'GuardianController@index');
        Route::get('/{id}', 'GuardianController@show');
        Route::post('/', 'GuardianController@store');
        Route::put('/{id}', 'GuardianController@update');
        Route::delete('/{id}', 'GuardianController@destroy');
    });

    // Invoices
    Route::prefix('invoices')->group(function () {
        Route::get('/', [InvoiceController::class, 'index']);
        Route::get('/{id}', [InvoiceController::class, 'show']);
        Route::post('/', [InvoiceController::class, 'store']);
        Route::get('/student/{studentId}', [InvoiceController::class, 'byStudent']);
        Route::get('/overdue', [InvoiceController::class, 'overdue']);
    });

    // Payments
    Route::prefix('payments')->group(function () {
        Route::get('/', [PaymentController::class, 'index']);
        Route::get('/{id}', [PaymentController::class, 'show']);
        Route::post('/', [PaymentController::class, 'store']);
        Route::get('/invoice/{invoiceId}', [PaymentController::class, 'byInvoice']);
        Route::post('/{id}/refund', [PaymentController::class, 'refund']);
    });

    // Fee Types
    Route::prefix('fee-types')->group(function () {
        Route::get('/', 'FeeTypeController@index');
        Route::get('/{id}', 'FeeTypeController@show');
        Route::post('/', 'FeeTypeController@store');
        Route::put('/{id}', 'FeeTypeController@update');
        Route::delete('/{id}', 'FeeTypeController@destroy');
    });

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('/academic/student/{studentId}', [ReportController::class, 'studentReport']);
        Route::get('/academic/class/{classId}', [ReportController::class, 'classReport']);
        Route::get('/financial/monthly', [ReportController::class, 'monthlyFinancial']);
        Route::get('/financial/student/{studentId}', [ReportController::class, 'studentFinancial']);
        Route::get('/attendance/student/{studentId}', [ReportController::class, 'studentAttendance']);
        Route::get('/attendance/class/{classId}', [ReportController::class, 'classAttendance']);
    });

    // Documents
    Route::prefix('documents')->group(function () {
        Route::get('/', 'DocumentController@index');
        Route::get('/{id}', 'DocumentController@show');
        Route::post('/', 'DocumentController@store');
        Route::post('/{id}/approve', 'DocumentController@approve');
        Route::post('/{id}/reject', 'DocumentController@reject');
        Route::delete('/{id}', 'DocumentController@destroy');
    });

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', 'NotificationController@index');
        Route::get('/unread', 'NotificationController@unread');
        Route::post('/{id}/read', 'NotificationController@markAsRead']);
        Route::post('/read-all', 'NotificationController@markAllAsRead');
    });

    // Messages
    Route::prefix('messages')->group(function () {
        Route::get('/', 'MessageController@index');
        Route::get('/sent', 'MessageController@sent');
        Route::get('/{id}', 'MessageController@show');
        Route::post('/', 'MessageController@store');
        Route::delete('/{id}', 'MessageController@destroy');
    });

    // Announcements
    Route::prefix('announcements')->group(function () {
        Route::get('/', 'AnnouncementController@index');
        Route::get('/{id}', 'AnnouncementController@show');
        Route::post('/', 'AnnouncementController@store');
        Route::put('/{id}', 'AnnouncementController@update');
        Route::delete('/{id}', 'AnnouncementController@destroy');
    });

    // Users (Admin only)
    Route::prefix('users')->group(function () {
        Route::get('/', 'UserController@index');
        Route::get('/{id}', 'UserController@show');
        Route::post('/', 'UserController@store');
        Route::put('/{id}', 'UserController@update');
        Route::delete('/{id}', 'UserController@destroy');
        Route::post('/{id}/activate', 'UserController@activate');
        Route::post('/{id}/suspend', 'UserController@suspend');
    });

    // Roles (Admin only)
    Route::prefix('roles')->group(function () {
        Route::get('/', 'RoleController@index');
        Route::get('/{id}', 'RoleController@show');
        Route::post('/', 'RoleController@store');
        Route::put('/{id}', 'RoleController@update');
        Route::delete('/{id}', 'RoleController@destroy');
        Route::post('/{id}/permissions', 'RoleController@syncPermissions');
    });

    // Settings
    Route::prefix('settings')->group(function () {
        Route::get('/', 'SettingController@index');
        Route::put('/', 'SettingController@update');
        Route::get('/school', 'SettingController@schoolInfo');
        Route::put('/school', 'SettingController@updateSchoolInfo');
    });
});
