<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;

class Teacher extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'employee_id',
        'first_name',
        'middle_name',
        'last_name',
        'position',
        'contact_number',
        'address',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'teacher_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'teacher_id');
    }

    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(
            Student::class,
            SchoolClass::class,
            'teacher_id',
            'class_id',
            'id',
            'id'
        );
    }

    public function grades(): HasMany|HasManyThrough
    {
        if (Schema::hasColumn('grades', 'teacher_id')) {
            return $this->hasMany(Grade::class, 'teacher_id');
        }

        return $this->hasManyThrough(
            Grade::class,
            SchoolClass::class,
            'teacher_id',
            'class_id',
            'id',
            'id'
        );
    }

    public function attendances(): HasMany|HasManyThrough
    {
        if (Schema::hasColumn('attendances', 'teacher_id')) {
            return $this->hasMany(Attendance::class, 'teacher_id');
        }

        return $this->hasManyThrough(
            Attendance::class,
            SchoolClass::class,
            'teacher_id',
            'class_id',
            'id',
            'id'
        );
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'teacher_id');
    }

    public function gradingConfigurations(): HasMany
    {
        return $this->hasMany(GradingConfiguration::class, 'teacher_id');
    }

    public function assessmentActivities(): HasMany
    {
        return $this->hasMany(AssessmentActivity::class, 'teacher_id');
    }

    public function grade1TermReports(): HasMany|HasManyThrough
    {
        if (Schema::hasColumn('grade1_term_reports', 'teacher_id')) {
            return $this->hasMany(Grade1TermReport::class, 'teacher_id');
        }

        return $this->hasManyThrough(
            Grade1TermReport::class,
            SchoolClass::class,
            'teacher_id',
            'class_id',
            'id',
            'id'
        );
    }

    public function getFullNameAttribute(): string
    {
        return trim(
            $this->first_name.' '.
            ($this->middle_name ? $this->middle_name.' ' : '').
            $this->last_name
        );
    }

    public function isPrincipal(): bool
    {
        return strcasecmp((string) $this->position, 'School Principal') === 0;
    }
}