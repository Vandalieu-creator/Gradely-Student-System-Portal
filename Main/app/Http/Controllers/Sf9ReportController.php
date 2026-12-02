<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class Sf9ReportController extends Controller
{
    public function adminShow(int $studentId): View
    {
        $student = Student::with('schoolClass.teacher')->findOrFail($studentId);

        return $this->renderSf9($student, 'admin');
    }

    public function teacherShow(int $studentId): View
    {
        $teacher = auth('teacher')->user();
        abort_unless((bool) $teacher, 403);

        $student = Student::with('schoolClass.teacher')->findOrFail($studentId);

        abort_unless(
            $student->schoolClass && (int) $student->schoolClass->teacher_id === (int) $teacher->id,
            403,
            'You are not authorized to view this student\'s SF9 report.'
        );

        return $this->renderSf9($student, 'teacher');
    }

    public function studentShow(): View
    {
        $user = auth()->user();
        abort_unless((bool) $user && $user->role === 'student', 403);

        $student = Student::with('schoolClass.teacher')
            ->when($user->lrn, fn ($q) => $q->where('lrn', $user->lrn))
            ->firstOrFail();

        return $this->renderSf9($student, 'student');
    }

    protected function renderSf9(Student $student, string $viewerRole): View
    {
        $schoolClass = $student->schoolClass;
        $isGrade1 = $schoolClass && preg_match('/\b1\b|one/i', (string) $schoolClass->grade_level);

        $gradesBySubject = collect();
        $grade1Reports = collect();

        if ($isGrade1 && $schoolClass && method_exists($schoolClass, 'grade1TermReports')) {
            $grade1Reports = $schoolClass->grade1TermReports()
                ->where('student_id', $student->id)
                ->get();
        } else {
            $grades = Grade::where('student_id', $student->id)
                ->when($schoolClass, fn ($q) => $q->where('class_id', $schoolClass->id))
                ->get();

            $gradesBySubject = $grades->groupBy('subject')->map(function ($rows, $subject) {
                $q1 = $rows->firstWhere('quarter', '1st')?->quarterly_grade;
                $q2 = $rows->firstWhere('quarter', '2nd')?->quarterly_grade;
                $q3 = $rows->firstWhere('quarter', '3rd')?->quarterly_grade;
                $q4 = $rows->firstWhere('quarter', '4th')?->quarterly_grade;

                $available = collect([$q1, $q2, $q3, $q4])->filter(fn ($v) => is_numeric($v));
                $final = $available->isNotEmpty() ? round($available->avg(), 2) : null;

                return [
                    'subject' => $subject,
                    '1st' => $q1,
                    '2nd' => $q2,
                    '3rd' => $q3,
                    '4th' => $q4,
                    'final' => $final,
                    'remarks' => $final === null ? '—' : ($final >= 75 ? 'Passed' : 'Failed'),
                ];
            });
        }

        $generalAverage = $gradesBySubject->pluck('final')->filter(fn ($v) => is_numeric($v))->avg();
        $generalAverage = $generalAverage !== null ? round($generalAverage, 2) : null;

        $attendanceRows = Schema::hasTable('attendances')
            ? Attendance::where('student_id', $student->id)
                ->when($schoolClass, fn ($q) => $q->where('class_id', $schoolClass->id))
                ->get()
            : collect();

        $attendanceSummary = [
            'school_days' => $attendanceRows->count(),
            'present' => $attendanceRows->whereIn('status', ['present', 'late'])->count(),
            'absent' => $attendanceRows->where('status', 'absent')->count(),
            'tardy' => $attendanceRows->where('status', 'late')->count(),
        ];

        $principal = Schema::hasColumn('teachers', 'position')
            ? Teacher::where('position', 'School Principal')->first()
            : null;

        $backUrl = match ($viewerRole) {
            'admin' => route('admin.reports.index', ['class_id' => $schoolClass?->id]),
            'teacher' => route('teacher.grades.index', ['class_id' => $schoolClass?->id]),
            default => route('student.grades'),
        };

        return view('reports.sf9', compact(
            'student',
            'schoolClass',
            'isGrade1',
            'gradesBySubject',
            'grade1Reports',
            'generalAverage',
            'attendanceSummary',
            'principal',
            'viewerRole',
            'backUrl'
        ));
    }
}