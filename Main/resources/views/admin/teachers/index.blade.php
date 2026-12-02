<x-admin-layout active="teachers" title="Faculty & School Head Directory">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Faculty &amp; School Head Management</h1>
                <p class="text-xs font-semibold text-slate-500">Register teachers or the School Principal, manage credentials, and assign advisory sections</p>
            </div>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-xs font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-3 text-xs text-red-700 space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Register New Teacher / School Principal -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Register Faculty / School Principal</h2>
            <form method="POST" action="{{ route('admin.teachers.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 items-end">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Employee ID *</label>
                    <input type="text" name="employee_id" required placeholder="TCH-2026-001"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">First Name *</label>
                    <input type="text" name="first_name" required placeholder="Maria"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Middle Name</label>
                    <input type="text" name="middle_name" placeholder="Santos"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Last Name *</label>
                    <input type="text" name="last_name" required placeholder="Reyes"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Position / Designation *</label>
                    <select name="position" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-white">
                        <option value="Teacher I">Teacher I</option>
                        <option value="Teacher II">Teacher II</option>
                        <option value="Teacher III">Teacher III</option>
                        <option value="Master Teacher I">Master Teacher I</option>
                        <option value="Master Teacher II">Master Teacher II</option>
                        <option value="Head Teacher">Head Teacher</option>
                        <option value="School Principal">School Principal (Signatory on SF9)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Contact Number</label>
                    <input type="text" name="contact_number" placeholder="09171234567"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Initial Password *</label>
                    <input type="text" name="password" required minlength="6" placeholder="Min 6 characters"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                        + Register Staff
                    </button>
                </div>
            </form>
        </div>

        <!-- Faculty Directory Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-base text-slate-900">Registered Faculty &amp; Principal ({{ $teachers->count() }})</h2>
                    <p class="text-[11px] text-slate-500">Staff marked as School Principal automatically appear as signatory on DepEd SF9 Report Cards</p>
                </div>
                <form method="GET" class="flex items-center gap-2">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search name, ID, or position..."
                           class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs w-56">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold cursor-pointer">
                        Search
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4 whitespace-nowrap">Employee ID</th>
                            <th class="py-3 px-4">Full Name &amp; Designation</th>
                            <th class="py-3 px-4 whitespace-nowrap">Contact</th>
                            <th class="py-3 px-4">Assigned Sections</th>
                            <th class="py-3 px-4 text-right whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($teachers as $t)
                            @php
                                $pos = $t->position ?? 'Teacher I';
                                $isPrincipal = strcasecmp($pos, 'School Principal') === 0;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition {{ $isPrincipal ? 'bg-amber-50/40' : '' }}">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-800 whitespace-nowrap">
                                    {{ $t->employee_id }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-slate-900 whitespace-nowrap">
                                            {{ $t->last_name }}, {{ $t->first_name }}{{ $t->middle_name ? ' ' . $t->middle_name : '' }}
                                        </span>
                                        <span class="inline-block px-2.5 py-0.5 rounded-full border text-[10px] font-bold whitespace-nowrap {{ $isPrincipal ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                            {{ $pos }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    {{ $t->contact_number ?: '—' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @forelse($t->classes as $cls)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold whitespace-nowrap">
                                                {{ $cls->class_name }}
                                                <form method="POST" action="{{ route('admin.teachers.unassign-section', [$t->id, $cls->id]) }}" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Unassign section" class="text-sky-500 hover:text-rose-600 ml-0.5 cursor-pointer">×</button>
                                                </form>
                                            </span>
                                        @empty
                                            <span class="text-slate-400 italic text-[11px]">{{ $isPrincipal ? 'Administrative / School Head' : 'No assigned section' }}</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-3">
                                    <button type="button"
                                            data-id="{{ $t->id }}"
                                            data-name="{{ $t->first_name }} {{ $t->last_name }}"
                                            onclick="openAssignSectionModal(this)"
                                            class="text-xs font-bold text-teal-600 hover:underline cursor-pointer">
                                        + Section
                                    </button>
                                    <button type="button"
                                            data-id="{{ $t->id }}"
                                            data-employee-id="{{ $t->employee_id }}"
                                            data-first-name="{{ $t->first_name }}"
                                            data-middle-name="{{ $t->middle_name ?? '' }}"
                                            data-last-name="{{ $t->last_name }}"
                                            data-position="{{ $pos }}"
                                            data-contact="{{ $t->contact_number ?? '' }}"
                                            onclick="openEditTeacherModal(this)"
                                            class="text-xs font-bold text-indigo-600 hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.teachers.destroy', $t->id) }}" onsubmit="return confirm('Delete this staff account? Assigned sections will be preserved without an adviser.')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400">No faculty records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- Edit Teacher / Principal Modal -->
    <div id="editTeacherModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl border border-slate-200 w-full max-w-lg p-6 shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Edit Faculty / Principal Profile</h3>
                    <p class="text-xs text-slate-500">Update credentials, position designation, or login password</p>
                </div>
                <button type="button" onclick="closeEditTeacherModal()" class="text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">✕</button>
            </div>

            <form id="editTeacherForm" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Employee ID *</label>
                        <input type="text" id="edit_teacher_employee_id" name="employee_id" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Position / Designation *</label>
                        <select id="edit_teacher_position" name="position" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-white">
                            <option value="Teacher I">Teacher I</option>
                            <option value="Teacher II">Teacher II</option>
                            <option value="Teacher III">Teacher III</option>
                            <option value="Master Teacher I">Master Teacher I</option>
                            <option value="Master Teacher II">Master Teacher II</option>
                            <option value="Head Teacher">Head Teacher</option>
                            <option value="School Principal">School Principal</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">First Name *</label>
                        <input type="text" id="edit_teacher_first_name" name="first_name" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Middle Name</label>
                        <input type="text" id="edit_teacher_middle_name" name="middle_name"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Last Name *</label>
                        <input type="text" id="edit_teacher_last_name" name="last_name" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Contact Number</label>
                        <input type="text" id="edit_teacher_contact" name="contact_number"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">New Password (Optional)</label>
                        <input type="text" name="password" placeholder="Leave blank to keep current"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditTeacherModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Assign Section Modal -->
    <div id="assignSectionModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl border border-slate-200 w-full max-w-md p-6 shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Assign Advisory Section</h3>
                    <p id="assignSectionSubtitle" class="text-xs text-slate-500"></p>
                </div>
                <button type="button" onclick="closeAssignSectionModal()" class="text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">✕</button>
            </div>

            <form id="assignSectionForm" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="existing">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Select Section *</label>
                    <select name="class_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-white">
                        @foreach($allClasses as $cls)
                            <option value="{{ $cls->id }}">
                                {{ $cls->class_name }} {{ $cls->teacher ? '(Current: ' . $cls->teacher->last_name . ')' : '(Unassigned)' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeAssignSectionModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold cursor-pointer">
                        Assign Section
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditTeacherModal(btn) {
            const form = document.getElementById('editTeacherForm');
            form.action = `/admin/teachers/${btn.dataset.id}`;
            document.getElementById('edit_teacher_employee_id').value = btn.dataset.employeeId || '';
            document.getElementById('edit_teacher_first_name').value = btn.dataset.firstName || '';
            document.getElementById('edit_teacher_middle_name').value = btn.dataset.middleName || '';
            document.getElementById('edit_teacher_last_name').value = btn.dataset.lastName || '';
            document.getElementById('edit_teacher_position').value = btn.dataset.position || 'Teacher I';
            document.getElementById('edit_teacher_contact').value = btn.dataset.contact || '';

            const modal = document.getElementById('editTeacherModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditTeacherModal() {
            const modal = document.getElementById('editTeacherModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openAssignSectionModal(btn) {
            const form = document.getElementById('assignSectionForm');
            form.action = `/admin/teachers/${btn.dataset.id}/assign-section`;
            document.getElementById('assignSectionSubtitle').textContent = `Assign a class to ${btn.dataset.name}`;

            const modal = document.getElementById('assignSectionModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeAssignSectionModal() {
            const modal = document.getElementById('assignSectionModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</x-admin-layout>