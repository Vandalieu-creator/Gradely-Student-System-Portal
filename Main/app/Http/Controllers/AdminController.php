<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\StudentImportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $totalTeachers = Teacher::count();
        $totalClasses = SchoolClass::count();
        $totalStudents = Schema::hasColumn('students', 'enrollment_status')
            ? Student::where('enrollment_status', 'enrolled')->count()
            : Student::count();
        $totalSchedules = Schedule::count();

        $todayManila = Carbon::now('Asia/Manila')->toDateString();
        $todayAttendance = Attendance::whereDate('attendance_date', $todayManila)->get();
        $presentToday = $todayAttendance->whereIn('status', ['present', 'late'])->count();
        $attendanceRate = $todayAttendance->count() > 0
            ? round(($presentToday / $todayAttendance->count()) * 100, 1)
            : 100;

        $schoolAverage = Grade::whereIn('quarter', ['1st', '2nd', '3rd'])->avg('quarterly_grade');

        $classes = SchoolClass::with('teacher')
            ->withCount(['students' => function ($q) {
                if (Schema::hasColumn('students', 'enrollment_status')) {
                    $q->where('enrollment_status', 'enrolled');
                }
            }])
            ->orderBy('grade_level')
            ->orderBy('section')
            ->get();

        $recentTeachers = Teacher::withCount('classes')->latest()->take(5)->get();
        $recentStudents = Student::with('schoolClass')->latest()->take(6)->get();

        return view('admin.dashboard', compact(
            'totalTeachers',
            'totalClasses',
            'totalStudents',
            'totalSchedules',
            'attendanceRate',
            'schoolAverage',
            'classes',
            'recentTeachers',
            'recentStudents'
        ));
    }

    public function teachers(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $teachers = Teacher::with('classes')
            ->withCount('classes')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%")
                        ->when(Schema::hasColumn('teachers', 'position'), fn ($p) => $p->orWhere('position', 'like', "%{$search}%"));
                });
            })
            ->when(Schema::hasColumn('teachers', 'position'), function ($q) {
                $q->orderByRaw("CASE WHEN position = 'School Principal' THEN 0 ELSE 1 END");
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $allClasses = SchoolClass::with('teacher')
            ->orderBy('grade_level')
            ->orderBy('section')
            ->get();

        return view('admin.teachers.index', compact('teachers', 'search', 'allClasses'));
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $employeeId = trim((string) $request->input('employee_id'));
        $request->merge(['employee_id' => $employeeId]);

        if ($employeeId !== '') {
            $hasActiveTeacher = DB::table('teachers')
                ->where('employee_id', $employeeId)
                ->when(Schema::hasColumn('teachers', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->exists();

            if (! $hasActiveTeacher) {
                if (Schema::hasColumn('teachers', 'deleted_at')) {
                    DB::table('teachers')
                        ->where('employee_id', $employeeId)
                        ->whereNotNull('deleted_at')
                        ->delete();
                }

                DB::table('users')
                    ->whereRaw('LOWER(TRIM(username)) = ?', [strtolower($employeeId)])
                    ->where('role', 'teacher')
                    ->delete();
            }
        }

        $validated = $request->validate([
            'employee_id' => [
                'required',
                'string',
                'max:50',
                'unique:teachers,employee_id',
                'unique:users,username',
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:60'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $position = trim((string) ($validated['position'] ?? 'Teacher I')) ?: 'Teacher I';

        DB::transaction(function () use ($validated, $position) {
            $user = User::create([
                'name' => trim($validated['first_name'].' '.$validated['last_name']),
                'username' => $validated['employee_id'],
                'email' => null,
                'role' => 'teacher',
                'password' => $validated['password'],
            ]);

            $data = [
                'user_id' => $user->id,
                'employee_id' => $validated['employee_id'],
                'first_name' => $validated['first_name'],
                'middle_name' => $validated['middle_name'] ?? null,
                'last_name' => $validated['last_name'],
                'contact_number' => $validated['contact_number'] ?? null,
                'password' => $validated['password'],
            ];

            if (Schema::hasColumn('teachers', 'position')) {
                $data['position'] = $position;
            }

            if (Schema::hasColumn('teachers', 'address')) {
                $data['address'] = $validated['address'] ?? null;
            }

            Teacher::create($data);
        });

        return back()->with(
            'success',
            "{$position} {$validated['first_name']} {$validated['last_name']} (ID: {$validated['employee_id']}) registered successfully!"
        );
    }

    public function updateTeacher(Request $request, int $teacherId): RedirectResponse
    {
        $teacher = Teacher::findOrFail($teacherId);

        $validated = $request->validate([
            'employee_id' => ['required', 'string', 'max:50', Rule::unique('teachers', 'employee_id')->ignore($teacher->id)],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:60'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $data = [
            'employee_id' => $validated['employee_id'],
            'first_name' => $validated['first_name'],
            'middle_name' => $validated['middle_name'] ?? null,
            'last_name' => $validated['last_name'],
            'contact_number' => $validated['contact_number'] ?? null,
        ];

        if (Schema::hasColumn('teachers', 'position') && filled($validated['position'] ?? null)) {
            $data['position'] = trim((string) $validated['position']);
        }

        if (Schema::hasColumn('teachers', 'address')) {
            $data['address'] = $validated['address'] ?? null;
        }

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $teacher->update($data);

        if ($teacher->user_id) {
            $userUpdate = [
                'name' => trim($validated['first_name'].' '.$validated['last_name']),
                'username' => $validated['employee_id'],
            ];
            if (! empty($validated['password'])) {
                $userUpdate['password'] = Hash::make($validated['password']);
            }
            User::where('id', $teacher->user_id)->update($userUpdate);
        }

        return back()->with('success', "{$teacher->first_name} {$teacher->last_name} updated successfully!");
    }

    public function assignTeacherSection(Request $request, int $teacherId): RedirectResponse
    {
        $teacher = Teacher::findOrFail($teacherId);

        $validated = $request->validate([
            'mode' => ['required', 'in:existing,new'],
            'class_id' => ['required_if:mode,existing', 'nullable', 'exists:classes,id'],
            'grade_level' => ['required_if:mode,new', 'nullable', 'string', 'max:50'],
            'section' => ['required_if:mode,new', 'nullable', 'string', 'max:50'],
            'school_year' => ['nullable', 'string', 'max:30'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        if ($validated['mode'] === 'existing' && ! empty($validated['class_id'])) {
            $schoolClass = SchoolClass::findOrFail($validated['class_id']);
            $schoolClass->update(['teacher_id' => $teacher->id]);

            if (Schema::hasTable('schedules') && Schema::hasColumn('schedules', 'teacher_id')) {
                Schedule::where('class_id', $schoolClass->id)
                    ->whereNull('teacher_id')
                    ->where('is_break', false)
                    ->update(['teacher_id' => $teacher->id]);
            }

            return back()->with('success', "Assigned {$schoolClass->class_name} to {$teacher->first_name} {$teacher->last_name}!");
        }

        $gradeLevel = trim((string) $validated['grade_level']);
        $section = trim((string) $validated['section']);
        $className = "{$gradeLevel} - {$section}";

        SchoolClass::create([
            'teacher_id' => $teacher->id,
            'class_name' => $className,
            'grade_level' => $gradeLevel,
            'section' => $section,
            'school_year' => trim((string) ($validated['school_year'] ?? '2026-2027')) ?: '2026-2027',
            'room' => filled($validated['room'] ?? null) ? trim((string) $validated['room']) : null,
        ]);

        return back()->with('success', "Created & assigned {$className} to {$teacher->first_name} {$teacher->last_name}!");
    }

    public function unassignTeacherSection(int $teacherId, int $classId): RedirectResponse
    {
        $teacher = Teacher::findOrFail($teacherId);
        $schoolClass = SchoolClass::where('id', $classId)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $className = $schoolClass->class_name;
        $schoolClass->update(['teacher_id' => null]);

        if (Schema::hasTable('schedules') && Schema::hasColumn('schedules', 'teacher_id')) {
            Schedule::where('class_id', $schoolClass->id)
                ->where('teacher_id', $teacher->id)
                ->update(['teacher_id' => null]);
        }

        return back()->with('success', "Removed {$className} from {$teacher->first_name} {$teacher->last_name}. The section and its records were preserved.");
    }

    public function destroyTeacher(int $teacherId): RedirectResponse
    {
        $teacher = method_exists(Teacher::class, 'withTrashed')
            ? Teacher::withTrashed()->findOrFail($teacherId)
            : Teacher::findOrFail($teacherId);

        DB::transaction(function () use ($teacher) {
            if (Schema::hasTable('teacher_messages')) {
                DB::table('teacher_messages')->where('teacher_id', $teacher->id)->delete();
            }

            if (Schema::hasTable('assignments') && Schema::hasColumn('assignments', 'teacher_id')) {
                $assignmentIds = DB::table('assignments')
                    ->where('teacher_id', $teacher->id)
                    ->pluck('id');

                if ($assignmentIds->isNotEmpty() && Schema::hasTable('assignment_submissions')) {
                    DB::table('assignment_submissions')
                        ->whereIn('assignment_id', $assignmentIds)
                        ->delete();
                }

                DB::table('assignments')->where('teacher_id', $teacher->id)->delete();
            }

            if (Schema::hasTable('schedules') && Schema::hasColumn('schedules', 'teacher_id')) {
                Schedule::where('teacher_id', $teacher->id)->update(['teacher_id' => null]);
            }

            SchoolClass::where('teacher_id', $teacher->id)->update(['teacher_id' => null]);

            $teacherRecordId = $teacher->id;
            $userId = $teacher->user_id;
            $employeeId = trim((string) $teacher->employee_id);

            if (method_exists($teacher, 'forceDelete')) {
                $teacher->forceDelete();
            } else {
                $teacher->delete();
            }

            if ($userId) {
                DB::table('users')->where('id', $userId)->delete();
            }

            if ($employeeId !== '') {
                DB::table('users')
                    ->whereRaw('LOWER(TRIM(username)) = ?', [strtolower($employeeId)])
                    ->delete();
            }

            if (Schema::hasTable('sessions')) {
                $idsToInvalidate = array_filter([$userId, $teacherRecordId]);
                if (! empty($idsToInvalidate)) {
                    DB::table('sessions')->whereIn('user_id', $idsToInvalidate)->delete();
                }
            }
        });

        return back()->with('success', 'Teacher has been deleted.');
    }

    public function classes(): View
    {
        $classes = SchoolClass::with('teacher')
            ->withCount(['students' => function ($q) {
                if (Schema::hasColumn('students', 'enrollment_status')) {
                    $q->where('enrollment_status', 'enrolled');
                }
            }])
            ->orderBy('grade_level')
            ->orderBy('section')
            ->get();

        $teachers = Teacher::orderBy('last_name')->orderBy('first_name')->get();

        return view('admin.classes.index', compact('classes', 'teachers'));
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'grade_level' => ['required', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'max:30'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        $className = trim($validated['grade_level']).' - '.trim($validated['section']);

        SchoolClass::create([
            'teacher_id' => $validated['teacher_id'] ?? null,
            'class_name' => $className,
            'grade_level' => $validated['grade_level'],
            'section' => $validated['section'],
            'school_year' => $validated['school_year'],
            'room' => $validated['room'] ?? null,
        ]);

        return back()->with('success', "Section {$className} created successfully!");
    }

    public function updateClass(Request $request, int $classId): RedirectResponse
    {
        $schoolClass = SchoolClass::findOrFail($classId);

        $validated = $request->validate([
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'grade_level' => ['required', 'string', 'max:50'],
            'section' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'max:30'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        $className = trim($validated['grade_level']).' - '.trim($validated['section']);
        $newTeacherId = $validated['teacher_id'] ?? null;

        $schoolClass->update([
            'teacher_id' => $newTeacherId,
            'class_name' => $className,
            'grade_level' => $validated['grade_level'],
            'section' => $validated['section'],
            'school_year' => $validated['school_year'],
            'room' => $validated['room'] ?? null,
        ]);

        if ($newTeacherId && Schema::hasTable('schedules') && Schema::hasColumn('schedules', 'teacher_id')) {
            Schedule::where('class_id', $schoolClass->id)
                ->whereNull('teacher_id')
                ->where('is_break', false)
                ->update(['teacher_id' => $newTeacherId]);
        }

        return back()->with('success', "Section {$className} updated successfully!");
    }

    public function destroyClass(int $classId): RedirectResponse
    {
        $schoolClass = SchoolClass::findOrFail($classId);

        $hasRecords =
            $schoolClass->students()->exists() ||
            $schoolClass->attendances()->exists() ||
            $schoolClass->grades()->exists() ||
            $schoolClass->gradingConfigurations()->exists() ||
            $schoolClass->assessmentActivities()->exists() ||
            $schoolClass->assignments()->exists() ||
            $schoolClass->schedules()->exists() ||
            $schoolClass->grade1TermReports()->exists();

        if ($hasRecords) {
            return back()->with(
                'error',
                'This class cannot be deleted because it contains student, academic, assignment, or schedule records. Preserve the class records instead.'
            );
        }

        $name = $schoolClass->class_name;

        $schoolClass->delete();

        return back()->with('success', "Section {$name} deleted successfully.");
    }

    public function students(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $classFilter = $request->query('class_id', '');
        $statusFilter = trim((string) $request->query('status', ''));

        $classes = SchoolClass::with('teacher')->orderBy('grade_level')->orderBy('section')->get();

        $students = Student::with('schoolClass.teacher')
            ->when($classFilter, fn ($q) => $q->where('class_id', $classFilter))
            ->when($statusFilter !== '' && Schema::hasColumn('students', 'enrollment_status'), function ($q) use ($statusFilter) {
                $q->where('enrollment_status', $statusFilter);
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('first_name', 'like', "%{$search}%")
                        ->orWhere('middle_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('lrn', 'like', "%{$search}%");
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $statusCounts = [
            'all' => Student::count(),
            'enrolled' => Schema::hasColumn('students', 'enrollment_status') ? Student::where('enrollment_status', 'enrolled')->count() : Student::count(),
            'transferred_out' => Schema::hasColumn('students', 'enrollment_status') ? Student::where('enrollment_status', 'transferred_out')->count() : 0,
            'dropped' => Schema::hasColumn('students', 'enrollment_status') ? Student::where('enrollment_status', 'dropped')->count() : 0,
            'graduated' => Schema::hasColumn('students', 'enrollment_status') ? Student::where('enrollment_status', 'graduated')->count() : 0,
        ];

        return view('admin.students.index', compact(
            'students',
            'classes',
            'search',
            'classFilter',
            'statusFilter',
            'statusCounts'
        ));
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $lrn = trim((string) $request->input('lrn'));
        $request->merge(['lrn' => $lrn]);

        if ($lrn !== '') {
            $hasActiveStudent = DB::table('students')
                ->where('lrn', $lrn)
                ->when(Schema::hasColumn('students', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->exists();

            if (! $hasActiveStudent) {
                if (Schema::hasColumn('students', 'deleted_at')) {
                    DB::table('students')
                        ->where('lrn', $lrn)
                        ->whereNotNull('deleted_at')
                        ->delete();
                }

                DB::table('users')
                    ->where('lrn', $lrn)
                    ->where('role', 'student')
                    ->delete();
            }
        }

        $validated = $request->validate([
            'lrn' => ['required', 'digits:12', 'unique:students,lrn'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:20'],
            'class_id' => ['required', 'exists:classes,id'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $studentData = [
            'lrn' => $validated['lrn'],
            'first_name' => $validated['first_name'],
            'middle_name' => $validated['middle_name'] ?? null,
            'last_name' => $validated['last_name'],
            'gender' => $validated['gender'] ?? 'Male',
            'class_id' => $validated['class_id'],
        ];

        if (Schema::hasColumn('students', 'enrollment_status')) {
            $studentData['enrollment_status'] = 'enrolled';
        }

        $student = Student::create($studentData);

        $fullName = trim($validated['first_name'].' '.($validated['middle_name'] ? $validated['middle_name'].' ' : '').$validated['last_name']);
        $initialPassword = ! empty($validated['password']) ? $validated['password'] : $validated['lrn'];

        User::updateOrCreate(
            ['lrn' => $validated['lrn']],
            [
                'name' => $fullName,
                'email' => $validated['lrn'].'@student.ginatilan.edu.ph',
                'role' => 'student',
                'password' => Hash::make($initialPassword),
            ]
        );

        return back()->with('success', "Student {$fullName} (LRN: {$student->lrn}) enrolled! Initial password: {$initialPassword}");
    }

    public function updateStudent(Request $request, int $studentId): RedirectResponse
    {
        $student = Student::findOrFail($studentId);

        $validated = $request->validate([
            'lrn' => ['required', 'digits:12', Rule::unique('students', 'lrn')->ignore($student->id)],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:20'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'enrollment_status' => ['nullable', 'in:enrolled,transferred_out,dropped,graduated'],
            'status_remarks' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $oldLrn = $student->lrn;
        $newStatus = $validated['enrollment_status'] ?? ($student->enrollment_status ?? 'enrolled');

        $updateData = [
            'lrn' => $validated['lrn'],
            'first_name' => $validated['first_name'],
            'middle_name' => $validated['middle_name'] ?? null,
            'last_name' => $validated['last_name'],
            'gender' => $validated['gender'] ?? $student->gender,
            'class_id' => $validated['class_id'] ?? $student->class_id,
        ];

        if (Schema::hasColumn('students', 'enrollment_status')) {
            $updateData['enrollment_status'] = $newStatus;
        }

        if (Schema::hasColumn('students', 'status_remarks')) {
            $updateData['status_remarks'] = filled($validated['status_remarks'] ?? null)
                ? trim((string) $validated['status_remarks'])
                : null;
        }

        $student->update($updateData);

        $fullName = trim($validated['first_name'].' '.($validated['middle_name'] ? $validated['middle_name'].' ' : '').$validated['last_name']);
        $user = User::where('lrn', $oldLrn)->first();

        if ($user) {
            $userData = [
                'lrn' => $validated['lrn'],
                'name' => $fullName,
            ];
            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }
            $user->update($userData);

            if ($newStatus !== 'enrolled' && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        $statusLabel = match ($newStatus) {
            'transferred_out' => 'Transferred Out (records preserved)',
            'dropped' => 'Dropped (records preserved)',
            'graduated' => 'Graduated / Completed (records preserved)',
            default => 'Enrolled',
        };

        return back()->with('success', "Student {$fullName} updated — Status: {$statusLabel}.");
    }

    public function destroyStudent(int $studentId): RedirectResponse
    {
        $student = method_exists(Student::class, 'withTrashed')
            ? Student::withTrashed()->findOrFail($studentId)
            : Student::findOrFail($studentId);

        DB::transaction(function () use ($student) {
            $studentRecordId = $student->id;
            $lrn = trim((string) $student->lrn);
            $studentUserId = Schema::hasColumn('students', 'user_id') ? $student->user_id : null;

            $linkedUserIds = DB::table('users')
                ->where(function ($q) use ($lrn, $studentUserId) {
                    if ($lrn !== '') {
                        $q->where('lrn', $lrn)
                          ->orWhereRaw('LOWER(TRIM(email)) = ?', [strtolower($lrn).'@student.ginatilan.edu.ph']);
                    }
                    if ($studentUserId) {
                        $q->orWhere('id', $studentUserId);
                    }
                })
                ->pluck('id')
                ->all();

            if (Schema::hasTable('assignment_submissions') && Schema::hasColumn('assignment_submissions', 'student_id')) {
                DB::table('assignment_submissions')->where('student_id', $studentRecordId)->delete();
            }

            if (Schema::hasTable('grades') && Schema::hasColumn('grades', 'student_id')) {
                DB::table('grades')->where('student_id', $studentRecordId)->delete();
            }

            if (Schema::hasTable('grade1_term_reports') && Schema::hasColumn('grade1_term_reports', 'student_id')) {
                DB::table('grade1_term_reports')->where('student_id', $studentRecordId)->delete();
            }

            if (Schema::hasTable('attendances') && Schema::hasColumn('attendances', 'student_id')) {
                DB::table('attendances')->where('student_id', $studentRecordId)->delete();
            }

            if (Schema::hasTable('teacher_messages')) {
                if (Schema::hasColumn('teacher_messages', 'student_id')) {
                    DB::table('teacher_messages')->where('student_id', $studentRecordId)->delete();
                }
                if (! empty($linkedUserIds) && Schema::hasColumn('teacher_messages', 'user_id')) {
                    DB::table('teacher_messages')->whereIn('user_id', $linkedUserIds)->delete();
                }
            }

            if (method_exists($student, 'forceDelete')) {
                $student->forceDelete();
            } else {
                $student->delete();
            }

            if (! empty($linkedUserIds)) {
                DB::table('users')->whereIn('id', $linkedUserIds)->delete();
            }

            if ($lrn !== '') {
                DB::table('users')->where('lrn', $lrn)->delete();
            }

            if (Schema::hasTable('sessions')) {
                $idsToInvalidate = array_filter(array_merge($linkedUserIds, [$studentRecordId]));
                if (! empty($idsToInvalidate)) {
                    DB::table('sessions')->whereIn('user_id', $idsToInvalidate)->delete();
                }
            }
        });

        return back()->with('success', 'Student has been permanently deleted.');
    }

    public function studentsImport(): View
    {
        $classes = SchoolClass::with('teacher')
            ->orderBy('grade_level')
            ->orderBy('section')
            ->get();

        $gradeLevels = $classes->pluck('grade_level')
            ->filter()
            ->unique()
            ->values();

        $preview = session('student_import_preview');

        return view('admin.students.import', compact('classes', 'gradeLevels', 'preview'));
    }

    public function previewStudentImport(Request $request, StudentImportService $importService): RedirectResponse
    {
        $validated = $request->validate([
            'students_file' => ['required', 'file', 'extensions:csv,txt,xlsx,xls', 'max:5120'],
            'grade_level' => ['nullable', 'string', 'max:50'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
        ]);

        $defaultClassId = ! empty($validated['class_id'])
            ? (int) $validated['class_id']
            : null;

        if ($defaultClassId && ! empty($validated['grade_level'])) {
            $selectedClass = SchoolClass::find($defaultClassId);

            if (
                $selectedClass &&
                strcasecmp(
                    trim((string) $selectedClass->grade_level),
                    trim($validated['grade_level'])
                ) !== 0
            ) {
                return back()
                    ->withErrors([
                        'class_id' => 'The selected section must belong to the selected grade level.',
                    ])
                    ->withInput();
            }
        }

        try {
            $rows = $importService->readStudentsFile($request->file('students_file'));
        } catch (\RuntimeException $exception) {
            return back()
                ->withErrors(['students_file' => $exception->getMessage()])
                ->withInput();
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withErrors([
                    'students_file' => 'The file could not be read. Make sure it is a valid Excel (.xlsx) or CSV file.',
                ])
                ->withInput();
        }

        $preparedRows = $importService->validateRows($rows, $defaultClassId);

        $hasErrors = collect($preparedRows)->contains(
            fn ($row) => ! empty($row['errors'])
        );

        session()->put('student_import_preview', [
            'token' => Str::random(40),
            'file_name' => $request->file('students_file')->getClientOriginalName(),
            'class_id' => $defaultClassId,
            'grade_level' => $validated['grade_level'] ?? '',
            'rows' => $preparedRows,
        ]);

        return redirect()->route('admin.students.import')
            ->with(
                'status',
                $hasErrors
                    ? 'Needs correction: review and fix the highlighted fields below.'
                    : 'Review Imported Students before confirming the import.'
            );
    }

    public function confirmStudentImport(Request $request, StudentImportService $importService): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'rows' => ['required', 'array', 'min:1', 'max:1000'],
        ]);

        $preview = session('student_import_preview');

        if (! is_array($preview) || ! isset($preview['token']) || ! hash_equals((string) $preview['token'], (string) $validated['token'])) {
            return redirect()->route('admin.students.import')
                ->withErrors(['import' => 'Your import preview expired. Please upload the file again.']);
        }

        $rows = [];

        foreach ($request->input('rows', []) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $rows[] = [
                'row_number' => (int) ($row['row_number'] ?? ($index + 2)),
                'lrn' => (string) ($row['lrn'] ?? ''),
                'first_name' => (string) ($row['first_name'] ?? ''),
                'middle_name' => (string) ($row['middle_name'] ?? ''),
                'last_name' => (string) ($row['last_name'] ?? ''),
                'gender' => (string) ($row['gender'] ?? ''),
                'date_of_birth' => (string) ($row['date_of_birth'] ?? ''),
                'address' => (string) ($row['address'] ?? ''),
                'grade_level' => (string) ($row['grade_level'] ?? ''),
                'section' => (string) ($row['section'] ?? ''),
                'teacher_name' => (string) ($row['teacher_name'] ?? ''),
                'teacher_employee_id' => (string) ($row['teacher_employee_id'] ?? ''),
                'school_year' => (string) ($row['school_year'] ?? '2026-2027'),
                'room' => (string) ($row['room'] ?? ''),
                'class_id' => (string) ($row['class_id'] ?? ($preview['class_id'] ?? '')),
            ];
        }

        if ($rows === []) {
            return redirect()->route('admin.students.import')
                ->withErrors(['import' => 'No student rows were submitted. Please upload the file again.']);
        }

        $preparedRows = $importService->validateRows($rows, (int) ($preview['class_id'] ?? 0));
        $hasErrors = collect($preparedRows)->contains(fn ($row) => ! empty($row['errors']));

        if ($hasErrors) {
            session()->put('student_import_preview', array_merge($preview, ['rows' => $preparedRows]));

            return redirect()->route('admin.students.import')
                ->withErrors(['import' => 'Some rows still have errors. Correct the highlighted fields and confirm again.']);
        }

        try {
            $importedCount = $importService->importRows($preparedRows);
        } catch (Throwable $exception) {
            report($exception);

            session()->put('student_import_preview', array_merge($preview, ['rows' => $preparedRows]));

            return redirect()->route('admin.students.import')
                ->withErrors(['import' => 'The import could not be completed. Please review the rows and try again.']);
        }

        session()->forget('student_import_preview');

        return redirect()->route('admin.students.index')
            ->with('success', "{$importedCount} student(s) imported successfully!");
    }

    public function cancelStudentImport(): RedirectResponse
    {
        session()->forget('student_import_preview');

        return redirect()->route('admin.students.import')
            ->with('status', 'Import preview cleared.');
    }

    public function downloadStudentImportTemplate()
    {
        $headers = [
            'LRN',
            'First Name',
            'Middle Name',
            'Last Name',
            'Gender',
            'Date of Birth',
            'Address',
            'Grade Level',
            'Section',
            'Teacher',
            'Employee ID',
            'School Year',
            'Room',
        ];

        $filename = 'student_bulk_import_template.csv';

        return response()->streamDownload(function () use ($headers) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ',', '"', '');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function schedules(Request $request): View
    {
        $classes = SchoolClass::with('teacher')->orderBy('grade_level')->orderBy('section')->get();
        $teachers = Teacher::orderBy('last_name')->orderBy('first_name')->get();

        $selectedClassId = $request->query('class_id', $classes->first()->id ?? null);
        $selectedClass = $classes->firstWhere('id', $selectedClassId) ?? $classes->first();
        $selectedClassId = $selectedClass?->id;

        $schedules = $selectedClassId
            ? Schedule::with('teacher')
                ->where('class_id', $selectedClassId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        return view('admin.schedules.index', compact(
            'classes',
            'teachers',
            'selectedClass',
            'selectedClassId',
            'schedules'
        ));
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id' => ['required', 'exists:classes,id'],
            'teacher_id' => ['nullable', 'exists:teachers,id'],
            'day_of_week' => ['required', 'string', 'max:50'],
            'time_slot' => ['required', 'string', 'max:80'],
            'subject' => ['required', 'string', 'max:120'],
            'room' => ['nullable', 'string', 'max:50'],
            'is_break' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $schoolClass = SchoolClass::findOrFail($validated['class_id']);
        $isBreak = (bool) ($validated['is_break'] ?? false);

        Schedule::create([
            'class_id' => $schoolClass->id,
            'teacher_id' => $isBreak ? null : ($validated['teacher_id'] ?? $schoolClass->teacher_id),
            'day_of_week' => trim($validated['day_of_week']),
            'time_slot' => trim($validated['time_slot']),
            'subject' => trim($validated['subject']),
            'room' => filled($validated['room'] ?? null) ? trim($validated['room']) : $schoolClass->room,
            'is_break' => $isBreak,
            'sort_order' => $validated['sort_order'] ?? (Schedule::where('class_id', $schoolClass->id)->count() + 1),
        ]);

        return redirect()->route('admin.schedules.index', ['class_id' => $schoolClass->id])
            ->with('success', 'Schedule slot assigned and synced to the teacher & students!');
    }

    public function destroySchedule(int $scheduleId): RedirectResponse
    {
        $schedule = Schedule::findOrFail($scheduleId);
        $classId = $schedule->class_id;
        $schedule->delete();

        return redirect()->route('admin.schedules.index', ['class_id' => $classId])
            ->with('success', 'Schedule slot removed.');
    }

    public function reports(Request $request): View
    {
        $availableSchoolYears = collect()
            ->merge(
                Schema::hasColumn('classes', 'school_year')
                    ? SchoolClass::whereNotNull('school_year')->distinct()->pluck('school_year')
                    : []
            )
            ->merge(
                Schema::hasColumn('grades', 'school_year')
                    ? Grade::whereNotNull('school_year')->distinct()->pluck('school_year')
                    : []
            )
            ->merge(
                Schema::hasTable('grade1_term_reports') && Schema::hasColumn('grade1_term_reports', 'school_year')
                    ? DB::table('grade1_term_reports')->whereNotNull('school_year')->distinct()->pluck('school_year')
                    : []
            )
            ->push('2026-2027')
            ->map(fn ($sy) => trim((string) $sy))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $selectedSchoolYear = trim((string) $request->query('school_year', $availableSchoolYears->first() ?? '2026-2027'));

        $classes = SchoolClass::with('teacher')
            ->withCount('students')
            ->when(
                Schema::hasColumn('classes', 'school_year') && $selectedSchoolYear !== 'all',
                fn ($q) => $q->where('school_year', $selectedSchoolYear)
            )
            ->orderBy('grade_level')
            ->orderBy('section')
            ->get();

        $selectedClassId = $request->query('class_id');
        $selectedQuarter = in_array($request->query('quarter'), ['1st', '2nd', '3rd']) ? $request->query('quarter') : '1st';

        $selectedClass = $classes->firstWhere('id', $selectedClassId) ?? $classes->first();
        $selectedClassId = $selectedClass?->id;

        $students = $selectedClass
            ? $selectedClass->students()->orderBy('last_name')->orderBy('first_name')->get()
            : collect();

        $isGrade1 = $selectedClass && preg_match('/\b1\b|one/i', (string) $selectedClass->grade_level);

        if ($selectedClassId && $isGrade1) {
            $termNumber = match ($selectedQuarter) {
                '1st' => 1,
                '2nd' => 2,
                '3rd' => 3,
                default => 1,
            };

            $query = $selectedClass->grade1TermReports();
            $table = $query->getModel()->getTable();
            $hasQuarter = Schema::hasColumn($table, 'quarter');
            $hasTerm = Schema::hasColumn($table, 'term');
            $hasSchoolYear = Schema::hasColumn($table, 'school_year');

            $gradesByStudent = $query
                ->when($hasSchoolYear && $selectedSchoolYear !== 'all', fn ($q) => $q->where('school_year', $selectedSchoolYear))
                ->where(function ($q) use ($selectedQuarter, $termNumber, $hasQuarter, $hasTerm) {
                    if ($hasQuarter) {
                        $q->whereIn('quarter', [$selectedQuarter, (string) $termNumber, "Term {$termNumber}"]);
                    }
                    if ($hasTerm) {
                        $method = $hasQuarter ? 'orWhereIn' : 'whereIn';
                        $q->{$method}('term', [$termNumber, (string) $termNumber, $selectedQuarter, "Term {$termNumber}"]);
                    }
                })
                ->get()
                ->groupBy('student_id');
        } else {
            $gradesByStudent = $selectedClassId
                ? Grade::where('class_id', $selectedClassId)
                    ->where('quarter', $selectedQuarter)
                    ->when(
                        Schema::hasColumn('grades', 'school_year') && $selectedSchoolYear !== 'all',
                        fn ($q) => $q->where('school_year', $selectedSchoolYear)
                    )
                    ->get()
                    ->groupBy('student_id')
                : collect();
        }

        return view('admin.reports.index', compact(
            'availableSchoolYears',
            'selectedSchoolYear',
            'classes',
            'selectedClass',
            'selectedClassId',
            'selectedQuarter',
            'students',
            'gradesByStudent',
            'isGrade1'
        ));
    }
}