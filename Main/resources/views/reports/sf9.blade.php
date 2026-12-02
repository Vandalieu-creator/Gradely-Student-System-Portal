<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DepEd SF9 — {{ $student->last_name }}, {{ $student->first_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .sheet { box-shadow: none !important; border: 1px solid #cbd5e1 !important; margin: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased py-6 px-4">

    <!-- Top Action Bar -->
    <div class="no-print max-w-4xl mx-auto mb-4 flex items-center justify-between gap-3">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 shadow-2xs">
            ← Back
        </a>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm cursor-pointer">
            🖨 Print SF9 Report Card
        </button>
    </div>

    <!-- SF9 Printable Sheet -->
    <div class="sheet max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
        <!-- Header -->
        <div class="text-center border-b border-slate-200 pb-4">
            <p class="text-[11px] font-bold uppercase tracking-widest text-slate-500">Republic of the Philippines • Department of Education</p>
            <h1 class="text-lg font-extrabold text-slate-900 mt-0.5">LEARNER'S PROGRESS REPORT CARD (SF9)</h1>
            <p class="text-xs text-slate-500 font-semibold">School Year {{ $schoolClass?->school_year ?? '2026-2027' }}</p>
        </div>

        <!-- Learner Details -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-slate-50 rounded-xl p-4 border border-slate-200/80">
            <div><span class="font-bold text-slate-500">Learner Name:</span> <span class="font-extrabold text-slate-900">{{ $student->last_name }}, {{ $student->first_name }} {{ $student->middle_name }}</span></div>
            <div><span class="font-bold text-slate-500">LRN:</span> <span class="font-mono font-bold text-slate-900">{{ $student->lrn }}</span></div>
            <div><span class="font-bold text-slate-500">Grade &amp; Section:</span> <span class="font-bold text-slate-800">{{ $schoolClass?->class_name ?? '—' }}</span></div>
            <div><span class="font-bold text-slate-500">Class Adviser:</span> <span class="font-bold text-slate-800">{{ $schoolClass?->teacher ? $schoolClass->teacher->first_name . ' ' . $schoolClass->teacher->last_name : 'No assigned teacher' }}</span></div>
            <div><span class="font-bold text-slate-500">Sex:</span> <span class="font-semibold">{{ $student->gender ?? '—' }}</span></div>
            <div>
                <span class="font-bold text-slate-500">Enrollment Status:</span>
                <span class="font-bold uppercase text-slate-800">{{ str_replace('_', ' ', $student->enrollment_status ?? 'enrolled') }}</span>
            </div>
        </div>

        <!-- Academic Grades Table -->
        <div>
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">Report on Learning Progress and Achievement</h2>
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-4">Learning Areas</th>
                            <th class="py-2.5 px-3 text-center">1st Qtr</th>
                            <th class="py-2.5 px-3 text-center">2nd Qtr</th>
                            <th class="py-2.5 px-3 text-center">3rd Qtr</th>
                            <th class="py-2.5 px-3 text-center">4th Qtr</th>
                            <th class="py-2.5 px-3 text-center">Final Grade</th>
                            <th class="py-2.5 px-4 text-center">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($gradesBySubject as $row)
                            <tr>
                                <td class="py-2.5 px-4 font-bold text-slate-800">{{ $row['subject'] }}</td>
                                <td class="py-2.5 px-3 text-center">{{ $row['1st'] ?? '—' }}</td>
                                <td class="py-2.5 px-3 text-center">{{ $row['2nd'] ?? '—' }}</td>
                                <td class="py-2.5 px-3 text-center">{{ $row['3rd'] ?? '—' }}</td>
                                <td class="py-2.5 px-3 text-center">{{ $row['4th'] ?? '—' }}</td>
                                <td class="py-2.5 px-3 text-center font-extrabold text-slate-900">{{ $row['final'] ?? '—' }}</td>
                                <td class="py-2.5 px-4 text-center font-bold {{ ($row['final'] ?? 0) >= 75 ? 'text-emerald-700' : 'text-slate-500' }}">
                                    {{ $row['remarks'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-slate-400">No recorded grades yet for this learner.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($generalAverage !== null)
                        <tfoot class="bg-slate-50 border-t border-slate-200 font-extrabold">
                            <tr>
                                <td colspan="5" class="py-2.5 px-4 text-right uppercase text-[11px] text-slate-600">General Average</td>
                                <td class="py-2.5 px-3 text-center text-slate-900">{{ number_format($generalAverage, 2) }}</td>
                                <td class="py-2.5 px-4 text-center {{ $generalAverage >= 75 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $generalAverage >= 75 ? 'Passed' : 'Failed' }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- Attendance Summary -->
        <div>
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">Report on Attendance</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center text-xs">
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50">
                    <div class="text-[10px] font-bold uppercase text-slate-500">Total School Days</div>
                    <div class="text-base font-extrabold text-slate-900 mt-0.5">{{ $attendanceSummary['school_days'] }}</div>
                </div>
                <div class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/60">
                    <div class="text-[10px] font-bold uppercase text-emerald-700">Days Present</div>
                    <div class="text-base font-extrabold text-emerald-800 mt-0.5">{{ $attendanceSummary['present'] }}</div>
                </div>
                <div class="p-3 rounded-xl border border-rose-200 bg-rose-50/60">
                    <div class="text-[10px] font-bold uppercase text-rose-700">Days Absent</div>
                    <div class="text-base font-extrabold text-rose-800 mt-0.5">{{ $attendanceSummary['absent'] }}</div>
                </div>
                <div class="p-3 rounded-xl border border-amber-200 bg-amber-50/60">
                    <div class="text-[10px] font-bold uppercase text-amber-700">Times Tardy</div>
                    <div class="text-base font-extrabold text-amber-800 mt-0.5">{{ $attendanceSummary['tardy'] }}</div>
                </div>
            </div>
        </div>

        <!-- Signatories -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 pt-6 text-center text-xs">
            <div>
                <div class="border-b border-slate-400 pb-1 font-extrabold text-slate-900">
                    {{ $schoolClass?->teacher ? strtoupper($schoolClass->teacher->first_name . ' ' . $schoolClass->teacher->last_name) : 'CLASS ADVISER' }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">Class Adviser</div>
            </div>
            <div>
                <div class="border-b border-slate-400 pb-1 font-extrabold text-slate-900">
                    SCHOOL PRINCIPAL
                </div>
                <div class="text-[11px] text-slate-500 mt-1">School Head / Principal</div>
            </div>
        </div>
    </div>

</body>
</html>