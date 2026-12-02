@extends('layouts.app')

@section('title', 'Class Register')

@section('content')
@php($statuses = \App\Models\ClassAttendance::STATUSES)
@php($statusClasses = \App\Models\ClassAttendance::STATUS_CLASSES)
@php($unmarked = max(0, $students->count() - $counts->sum()))
@php($markedTotal = min($counts->sum(), $students->count()))
@php($dayLabel = \Illuminate\Support\Carbon::parse($date)->format('l, d M Y'))

<div class="mb-3">
    <h1 class="page-title"><i class="bi bi-person-check text-primary me-1"></i>Class Attendance Register</h1>
    <div class="page-subtitle">Pick a class and a date, then mark each student present, absent, late or excused. This register is separate from the face and finger check-in log.</div>
</div>

<div class="card reg-card mb-3">
    <div class="card-body p-0">
        <form method="GET" action="{{ route('attendance.class') }}" class="reg-toolbar" id="classFilterForm">
            <div>
                <label for="study_group_id" class="form-label"><i class="bi bi-collection-play"></i>Class</label>
                <select id="study_group_id" name="study_group_id" class="form-select form-select-sm">
                    <option value="">Select a class…</option>
                    @foreach($studyGroups as $group)
                        <option value="{{ $group->id }}" @selected($studyGroup && $studyGroup->id === $group->id)>
                            {{ $group->name }}{{ $group->code ? ' — ' . $group->code : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="date" class="form-label"><i class="bi bi-calendar3"></i>Date</label>
                <input type="date" id="date" name="date" class="form-control form-control-sm" value="{{ $date }}" max="{{ now()->toDateString() }}">
            </div>
            <div class="d-flex align-items-center gap-1">
                <button class="btn btn-sm btn-primary" id="showRosterBtn" @disabled(!$studyGroup)>
                    <i class="bi bi-people me-1"></i>Show roster
                </button>
                @if($studyGroup && $date !== now()->toDateString())
                    <a href="{{ route('attendance.class', ['study_group_id' => $studyGroup->id]) }}" class="btn btn-sm btn-link text-decoration-none">Today</a>
                @endif
            </div>
            <div class="reg-hint"><i class="bi bi-info-circle me-1"></i>Choosing a class only arms the button — press <strong>Show roster</strong> to load it.</div>
        </form>
    </div>
</div>

@if($studyGroups->isEmpty())
    <div class="card reg-card">
        <div class="reg-empty">
            <i class="bi bi-journal-x"></i>
            <div class="mb-2">There is no class to register yet.</div>
            <a href="{{ route('study-groups.index') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Create a study group
            </a>
        </div>
    </div>
@elseif(!$studyGroup)
    <div class="card reg-card">
        <div class="reg-empty">
            <i class="bi bi-people"></i>
            <div>Pick a class and a date above, then press <strong>Show roster</strong> to load its students.</div>
        </div>
    </div>
@else
    <div class="reg-stats mb-3">
        <div class="reg-stat is-total">
            <div class="reg-stat-value">{{ $students->count() }}</div>
            <div class="reg-stat-label">On the list</div>
        </div>
        @foreach($statuses as $key => $label)
            <div class="reg-stat is-{{ $key }}">
                <div class="reg-stat-value" data-count="{{ $key }}">{{ $counts[$key] }}</div>
                <div class="reg-stat-label">{{ $label }}</div>
            </div>
        @endforeach
        <div class="reg-stat is-none">
            <div class="reg-stat-value" data-count="unmarked">{{ $unmarked }}</div>
            <div class="reg-stat-label">Not marked</div>
        </div>
    </div>

    <div class="card reg-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="avatar-circle" style="width:2.1rem;height:2.1rem"><i class="bi bi-mortarboard"></i></span>
                <div>
                    <h2 class="h6 mb-0 fw-bold">{{ $studyGroup->name }}</h2>
                    <div class="reg-sub">
                        <i class="bi bi-calendar-event me-1"></i>{{ $dayLabel }}
                        @if($studyGroup->study_time)<span class="mx-1">·</span><i class="bi bi-clock me-1"></i>{{ $studyGroup->study_time }}@endif
                        @if($studyGroup->code)<span class="mx-1">·</span>{{ $studyGroup->code }}@endif
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <form method="GET" action="{{ route('attendance.class.export') }}" class="reg-month" title="Download this class register as an Excel month sheet">
                    <input type="hidden" name="study_group_id" value="{{ $studyGroup->id }}">
                    <label for="exportMonth">Backup</label>
                    <input type="month" id="exportMonth" name="month" value="{{ $exportMonth }}" max="{{ now()->format('Y-m') }}">
                    <button class="btn btn-sm btn-success"><i class="bi bi-file-earmark-excel me-1"></i>Excel</button>
                </form>
                @if($students->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-outline-success" id="markAllPresent">
                        <i class="bi bi-check2-all me-1"></i>Mark all present
                    </button>
                @endif
            </div>
        </div>

        @if($students->isEmpty())
            <div class="reg-empty">
                <i class="bi bi-person-plus"></i>
                <div class="mb-2">This class has no students on its roster yet.</div>
                <a href="{{ route('study-groups.show', $studyGroup) }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-person-plus me-1"></i>Add students to {{ $studyGroup->name }}
                </a>
            </div>
        @else
            <form method="POST" action="{{ route('attendance.class.store') }}" data-loading id="registerForm">
                @csrf
                <input type="hidden" name="study_group_id" value="{{ $studyGroup->id }}">
                <input type="hidden" name="attendance_date" value="{{ $date }}">
                <div class="table-responsive">
                    <table class="table reg-roster mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:3rem"></th>
                                <th>Student</th>
                                <th class="text-center" style="width:7rem">Scanned in</th>
                                <th style="width:19rem">Status</th>
                                <th style="min-width:12rem">Note</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $index => $student)
                                @php($mark = $marks->get($student->id))
                                @php($scan = $scans->get($student->id))
                                @php($parts = preg_split('/\s+/', trim((string) $student->name_english), -1, PREG_SPLIT_NO_EMPTY))
                                @php($initials = strtoupper(substr($parts[0] ?? 'S', 0, 1) . substr($parts[1] ?? '', 0, 1)))
                                <tr data-student="{{ $student->id }}" @if($mark) class="is-marked mark-{{ $mark->status }}" @endif>
                                    <td><span class="reg-avatar">{{ $initials ?: '—' }}</span></td>
                                    <td>
                                        <a href="{{ route('students.show', $student) }}" class="reg-name text-decoration-none">{{ $student->name_english }}</a>
                                        <div class="reg-sub">
                                            {{ $student->student_code ?: '—' }}
                                            @if($student->name_khmer)<span class="mx-1">·</span>{{ $student->name_khmer }}@endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @if($scan && $scan->check_in_at)
                                            <span class="reg-scan"><i class="bi bi-fingerprint me-1"></i>{{ $scan->check_in_at->format('H:i') }}</span>
                                        @else
                                            <span class="reg-scan none">no scan</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group reg-status flex-wrap" role="group" aria-label="Status for {{ $student->name_english }}">
                                            @foreach($statuses as $key => $label)
                                                <input type="radio" class="btn-check status-radio" name="marks[{{ $student->id }}][status]"
                                                       id="status-{{ $student->id }}-{{ $key }}" value="{{ $key }}" autocomplete="off"
                                                       @checked($mark && $mark->status === $key)>
                                                <label class="btn btn-outline-{{ $statusClasses[$key] }}" for="status-{{ $student->id }}-{{ $key }}">{{ $label }}</label>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm mark-note reg-note" name="marks[{{ $student->id }}][note]"
                                               maxlength="255" placeholder="Arrived late, sick…"
                                               value="{{ $mark->note ?? '' }}" disabled>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="reg-footer">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save attendance</button>
                    <div class="flex-grow-1" style="min-width:9rem">
                        <div class="d-flex justify-content-between reg-sub mb-1">
                            <span data-summary>{{ $markedTotal }} of {{ $students->count() }} marked</span>
                            <span id="dirtyHint" class="text-warning" hidden><i class="bi bi-circle-fill me-1" style="font-size:.5rem"></i>Unsaved changes</span>
                        </div>
                        <div class="reg-progress"><span style="width:{{ $students->isEmpty() ? 0 : round($markedTotal / $students->count() * 100) }}%"></span></div>
                    </div>
                    <small class="text-muted">Only the students you tick here are saved — marking a student again replaces the earlier mark for this date.</small>
                </div>
            </form>
        @endif
    </div>
@endif

@once
    @push('scripts')
    <script>
    (function () {
        var filter = document.getElementById('classFilterForm');
        var picker = document.getElementById('study_group_id');
        var show = document.getElementById('showRosterBtn');
        // Choosing a class only arms the button — loading the roster stays a deliberate click,
        // otherwise "Show roster" would repeat what the page already did on its own.
        if (filter && picker && show) {
            picker.addEventListener('change', function () { show.disabled = picker.value === ''; });
        }
        var day = document.getElementById('date');
        if (filter && day) {
            day.addEventListener('change', function () { filter.submit(); });
        }

        var form = document.getElementById('registerForm');
        if (!form) { return; }

        var total = form.querySelectorAll('tr[data-student]').length;
        var summary = form.querySelector('[data-summary]');
        var bar = form.querySelector('.reg-progress span');
        var dirty = document.getElementById('dirtyHint');

        // One snapshot per field name — the four radios of a row share a name, so they must be
        // compared as a group, never radio by radio.
        function snapshot() {
            var state = {};
            form.querySelectorAll('.status-radio:checked').forEach(function (radio) { state[radio.name] = radio.value; });
            form.querySelectorAll('.mark-note').forEach(function (note) { state[note.name] = note.value; });
            return state;
        }
        var clean = snapshot();

        function isDirty() {
            var now = snapshot();
            var keys = Object.keys(clean);
            if (keys.length !== Object.keys(now).length) { return true; }
            return keys.some(function (key) { return clean[key] !== now[key]; });
        }

        // The tiles and the progress bar follow the ticks live, so a teacher sees the roll-call
        // before pressing Save — the server-rendered counts are only the starting point.
        function refresh() {
            var tally = { present: 0, absent: 0, late: 0, excused: 0 };
            var marked = 0;
            form.querySelectorAll('.status-radio:checked').forEach(function (radio) {
                tally[radio.value] = (tally[radio.value] || 0) + 1;
                marked++;
            });
            Object.keys(tally).forEach(function (key) {
                var tile = document.querySelector('[data-count="' + key + '"]');
                if (tile) { tile.textContent = tally[key]; }
            });
            var none = document.querySelector('[data-count="unmarked"]');
            if (none) { none.textContent = Math.max(0, total - marked); }
            if (summary) { summary.textContent = marked + ' of ' + total + ' marked'; }
            if (bar) { bar.style.width = (total ? Math.round(marked / total * 100) : 0) + '%'; }
            if (dirty) { dirty.hidden = !isDirty(); }
        }

        form.addEventListener('change', function (event) {
            var radio = event.target;
            if (!radio.classList.contains('status-radio')) { return; }
            var row = radio.closest('tr');
            if (row) {
                row.classList.add('is-marked');
                row.className = row.className.replace(/\bmark-\w+\b/g, '').trim() + ' mark-' + radio.value;
            }
            refresh();
        });

        // A note without a status would post a half-empty row, so it stays disabled until ticked.
        form.querySelectorAll('.reg-status').forEach(function (group) {
            var row = group.closest('tr');
            var note = row ? row.querySelector('.mark-note') : null;
            if (!note) { return; }
            group.addEventListener('change', function () {
                note.disabled = !group.querySelector('.status-radio:checked');
                if (note.disabled) { note.value = ''; }
            });
            note.disabled = !group.querySelector('.status-radio:checked');
        });

        // Typing a note is an unsaved change too, but it only fires input, not change.
        form.addEventListener('input', function (event) {
            if (event.target.classList.contains('mark-note')) { refresh(); }
        });

        var allPresent = document.getElementById('markAllPresent');
        if (allPresent) {
            allPresent.addEventListener('click', function () {
                form.querySelectorAll('.reg-status .status-radio[value="present"]').forEach(function (radio) {
                    radio.checked = true;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        }

        refresh();
    })();
    </script>
    @endpush
@endonce
@endsection
