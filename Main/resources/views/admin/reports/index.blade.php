<x-admin-layout active="reports" title="Grades & Reports Monitor">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-xl font-extrabold text-slate-900">School-Wide Academic Reports</h1>
                <p class="text-xs font-semibold text-slate-500">
                    Monitor teacher-uploaded quarterly grades and historical school year records (1st–3rd Quarter)
                </p>
            </div>

            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                <!-- School Year Selector -->
                <select name="school_year"
                        onchange="const cls = this.form.querySelector('select[name=class_id]'); if (cls) cls.value = ''; this.form.submit();"
                        class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold bg-white text-slate-800 whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    @foreach($availableSchoolYears ?? ['2026-2027'] as $sy)
                        <option value="{{ $sy }}" {{ ($selectedSchoolYear ?? '2026-2027') === $sy ? 'selected' : '' }}>
                            SY {{ $sy }}
                        </option>
                    @endforeach
                    <option value="all" {{ ($selectedSchoolYear ?? '') === 'all' ? 'selected' : '' }}>
                        All School Years
                    </option>
                </select>

                <!-- Section Selector -->
                <select name="class_id"
                        onchange="this.form.submit()"
                        class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold bg-white text-slate-800 whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    @forelse($classes as $cls)
                        <option value="{{ $cls->id }}" {{ $selectedClassId == $cls->id ? 'selected' : '' }}>
                            {{ $cls->class_name }}{{ ($selectedSchoolYear ?? '') === 'all' && $cls->school_year ? ' (SY ' . $cls->school_year . ')' : '' }}
                        </option>
                    @empty
                        <option value="">No sections in SY {{ $selectedSchoolYear }}</option>
                    @endforelse
                </select>

                <!-- Quarter Selector -->
                <select name="quarter"
                        onchange="this.form.submit()"
                        class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold bg-white text-slate-800 whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="1st" {{ $selectedQuarter === '1st' ? 'selected' : '' }}>1st Quarter</option>
                    <option value="2nd" {{ $selectedQuarter === '2nd' ? 'selected' : '' }}>2nd Quarter</option>
                    <option value="3rd" {{ $selectedQuarter === '3rd' ? 'selected' : '' }}>3rd Quarter</option>
                </select>
            </form>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-base text-slate-900">
                        {{ $selectedClass?->class_name ?? 'No Section Selected' }} — {{ $selectedQuarter }} Quarter Averages
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Adviser:
                        <span class="font-bold text-slate-700">
                            {{ $selectedClass?->teacher ? $selectedClass->teacher->first_name . ' ' . $selectedClass->teacher->last_name : 'Unassigned' }}
                        </span>
                        &bull; School Year:
                        <span class="font-bold text-indigo-700">
                            {{ ($selectedSchoolYear ?? '') === 'all' ? ($selectedClass?->school_year ?? 'All Years') : $selectedSchoolYear }}
                        </span>
                    </p>
                </div>

                <span class="self-start sm:self-auto px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold whitespace-nowrap">
                    {{ $students->count() }} {{ \Illuminate\Support\Str::plural('Learner', $students->count()) }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3.5 px-6 w-36 whitespace-nowrap">LRN</th>
                            <th class="py-3.5 px-4">Student Name</th>
                            <th class="py-3.5 px-4 text-center w-36 whitespace-nowrap">
                                {{ $isGrade1 ? 'Competencies' : 'Subjects Graded' }}
                            </th>
                            <th class="py-3.5 px-4 text-center w-36 whitespace-nowrap">
                                {{ $isGrade1 ? 'Term Report' : 'Quarterly Average' }}
                            </th>
                            <th class="py-3.5 px-4 text-center w-32 whitespace-nowrap">Standing</th>
                            <th class="py-3.5 px-6 text-right w-32 whitespace-nowrap">SF9 Report</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $stu)
                            @php
                                $stuGrades = $gradesByStudent->get($stu->id) ?? collect();
                                $status = $stu->enrollment_status ?? 'enrolled';
                            @endphp

                            @if($isGrade1)
                                @php
                                    $rep = $stuGrades->first();
                                    $compFields = ['reading_literacy', 'language', 'mathematics', 'gmrc', 'makabansa'];
                                    $gradedCount = $rep
                                        ? collect($compFields)->filter(fn ($f) => filled($rep->$f ?? null))->count()
                                        : 0;
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3.5 px-6 font-mono font-semibold text-slate-600 whitespace-nowrap">
                                        {{ $stu->lrn }}
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-slate-900">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span>{{ $stu->last_name }}, {{ $stu->first_name }}</span>
                                            @if($status !== 'enrolled')
                                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase whitespace-nowrap">
                                                    {{ str_replace('_', ' ', $status) }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-semibold text-slate-700 whitespace-nowrap">
                                        {{ $gradedCount }} / 5
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-extrabold text-indigo-700 whitespace-nowrap">
                                        {{ $gradedCount > 0 ? 'Descriptive Recorded' : '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        @if($gradedCount === 0)
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[11px] font-bold">
                                                Pending
                                            </span>
                                        @else
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[11px] font-bold">
                                                Evaluated
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.students.sf9', $stu->id) }}" target="_blank"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition">
                                            View SF9
                                        </a>
                                    </td>
                                </tr>
                            @else
                                @php
                                    $avg = $stuGrades->avg('quarterly_grade');
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="py-3.5 px-6 font-mono font-semibold text-slate-600 whitespace-nowrap">
                                        {{ $stu->lrn }}
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-slate-900">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span>{{ $stu->last_name }}, {{ $stu->first_name }}</span>
                                            @if($status !== 'enrolled')
                                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase whitespace-nowrap">
                                                    {{ str_replace('_', ' ', $status) }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-semibold text-slate-700 whitespace-nowrap">
                                        {{ $stuGrades->count() }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-extrabold text-teal-700 whitespace-nowrap">
                                        {{ $avg ? round($avg, 1) . '%' : '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        @if(!$avg)
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[11px] font-bold">
                                                Pending
                                            </span>
                                        @elseif($avg >= 75)
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[11px] font-bold">
                                                Passed
                                            </span>
                                        @else
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[11px] font-bold">
                                                Needs Support
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.students.sf9', $stu->id) }}" target="_blank"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold transition">
                                            View SF9
                                        </a>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    No students found in this section for SY {{ $selectedSchoolYear }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</x-admin-layout>