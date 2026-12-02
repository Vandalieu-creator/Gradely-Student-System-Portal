<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        // LOGIN RATE LIMITING
        $throttleKey = strtolower($request->input('lrn')
            ?? $request->input('employee_id')
            ?? $request->input('email')
            ?? 'unknown') . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        // 1. STUDENT LOGIN - LRN and password
        if ($request->input('login_type') === 'student' || $request->filled('lrn')) {
            $request->validate([
                'lrn' => ['required', 'digits:12'],
                'password' => ['required', 'string'],
            ], [
                'lrn.required' => 'Please enter your 12-digit LRN.',
                'lrn.digits' => 'Your LRN must contain exactly 12 digits.',
                'password.required' => 'Please enter your password.',
            ]);

            $user = User::where('lrn', $request->lrn)
                ->where('role', 'student')
                ->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                RateLimiter::hit($throttleKey, 60);

                return back()->withErrors([
                    'lrn' => 'Invalid LRN or password.',
                ])->onlyInput('lrn');
            }

            // Block portal login if student is Dropped, Transferred Out, or Graduated
            if (Schema::hasColumn('students', 'enrollment_status')) {
                $student = Student::where('lrn', $user->lrn)
                    ->orWhere('user_id', $user->id)
                    ->first();

                if ($student && ($student->enrollment_status ?? 'enrolled') !== 'enrolled') {
                    $statusLabel = match ($student->enrollment_status) {
                        'transferred_out' => 'Transferred Out',
                        'dropped' => 'Dropped',
                        'graduated' => 'Graduated',
                        default => 'Inactive',
                    };

                    return back()->withErrors([
                        'lrn' => "Your student portal access is disabled because your enrollment status is marked as {$statusLabel}. Please contact the school administrator.",
                    ])->onlyInput('lrn');
                }
            }

            Auth::guard('web')->login($user, false);
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->route('student.dashboard');
        }

        // 2. TEACHER LOGIN - Employee ID and password
        if ($request->input('login_type') === 'teacher' || $request->filled('employee_id')) {
            $request->validate([
                'employee_id' => ['required', 'string'],
                'password' => ['required', 'string'],
            ]);

            $teacher = Teacher::where('employee_id', $request->employee_id)->first();

            if ($teacher && Hash::check($request->password, $teacher->password)) {
                Auth::guard('web')->logout();
                Auth::guard('teacher')->login($teacher, false);
                RateLimiter::clear($throttleKey);

                $request->session()->regenerate();

                return redirect()->route('teacher.dashboard');
            }
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'employee_id' => 'Invalid Employee ID or password.',
            ])->onlyInput('employee_id');
        }

        // 3. EMAIL / USERNAME LOGIN
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = $request->input('email');

        $field = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'username';

        if (Auth::guard('web')->attempt([
            $field => $login,
            'password' => $request->password,
        ], $request->boolean('remember'))) {
            $user = Auth::guard('web')->user();

            // Also block inactive students if they attempt login via email/username
            if ($user && $user->role === 'student' && Schema::hasColumn('students', 'enrollment_status')) {
                $student = Student::where('lrn', $user->lrn)
                    ->orWhere('user_id', $user->id)
                    ->first();

                if ($student && ($student->enrollment_status ?? 'enrolled') !== 'enrolled') {
                    $statusLabel = match ($student->enrollment_status) {
                        'transferred_out' => 'Transferred Out',
                        'dropped' => 'Dropped',
                        'graduated' => 'Graduated',
                        default => 'Inactive',
                    };

                    Auth::guard('web')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return back()->withErrors([
                        'email' => "Your student portal access is disabled because your enrollment status is marked as {$statusLabel}. Please contact the school administrator.",
                    ])->onlyInput('email');
                }
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard', absolute: false));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Invalid email/username or password.',
        ])->onlyInput('email');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        Auth::guard('teacher')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}