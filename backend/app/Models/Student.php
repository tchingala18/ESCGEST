<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'registration_number',
        'name',
        'birth_date',
        'gender',
        'document_type',
        'document_number',
        'nationality',
        'address',
        'city',
        'province',
        'phone',
        'email',
        'photo',
        'medical_info',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'birth_date' => 'date',
    ];

    /**
     * Get the user associated with the student.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the guardians for the student.
     */
    public function guardians()
    {
        return $this->belongsToMany(Guardian::class, 'student_guardian')
                    ->withPivot('is_primary');
    }

    /**
     * Get the primary guardian for the student.
     */
    public function primaryGuardian()
    {
        return $this->guardians()->wherePivot('is_primary', true)->first();
    }

    /**
     * Get the enrollments for the student.
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Get the current enrollment.
     */
    public function currentEnrollment()
    {
        return $this->enrollments()
                    ->where('status', 'enrolled')
                    ->latest('enrollment_date')
                    ->first();
    }

    /**
     * Get the classes for the student through enrollments.
     */
    public function classes()
    {
        return $this->belongsToMany(ClassModel::class, 'enrollments')
                    ->withPivot(['academic_year_id', 'status', 'enrollment_date']);
    }

    /**
     * Get the grades for the student.
     */
    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Get the attendances for the student.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get the invoices for the student.
     */
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Get the documents for the student.
     */
    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Get the full age of the student.
     */
    public function getAgeAttribute(): int
    {
        return $this->birth_date->age;
    }

    /**
     * Get the formatted birth date.
     */
    public function getFormattedBirthDateAttribute(): string
    {
        return $this->birth_date->format('d/m/Y');
    }

    /**
     * Check if student is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Scope a query to only include active students.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Generate registration number.
     */
    public static function generateRegistrationNumber(): string
    {
        $year = date('Y');
        $lastStudent = self::whereYear('created_at', $year)
                            ->orderBy('id', 'desc')
                            ->first();
        
        $nextNumber = $lastStudent ? intval(substr($lastStudent->registration_number, -4)) + 1 : 1;
        
        return sprintf('%s/%04d', $year, $nextNumber);
    }
}
