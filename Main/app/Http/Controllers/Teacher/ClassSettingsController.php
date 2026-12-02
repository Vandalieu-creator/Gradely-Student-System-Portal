<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Support\Facades\Schema;

class ClassSettingsController extends Controller
{
    /**
     * Display the classes and schedules assigned to the logged-in teacher.
     */
    public function index()
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        $classes = $teacher->classes()
            ->with('students')
            ->withCount('students')
            ->orderBy('grade_level')
            ->orderBy('section')
            ->get();

        $schedules = Schema::hasTable('schedules')
            ? Schedule::with('schoolClass')
                ->where(function ($q) use ($teacher, $classes) {
                    $q->where('teacher_id', $teacher->id);
                    if ($classes->isNotEmpty()) {
                        $q->orWhereIn('class_id', $classes->pluck('id'));
                    }
                })
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        return view('teacher.class-settings', compact('classes', 'schedules'));
    }

    /**
     * View an assigned class and its enrolled students.
     */
    public function show($classId)
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        $class = $teacher->classes()
            ->with(['students', 'schedules.teacher'])
            ->withCount('students')
            ->whereKey($classId)
            ->firstOrFail();

        return view('teacher.class-view', compact('class'));
    }
}