@extends('layouts.app')

@section('title', 'My Courses')

@section('content')
<div class="mb-3">
    <h1 class="page-title"><i class="bi bi-mortarboard text-primary me-1"></i>My Courses</h1>
    <div class="page-subtitle">Every course the centre has you enrolled in.</div>
</div>

@if($enrollments->isEmpty())
    <div class="card"><div class="empty-state mb-0"><i class="bi bi-journal-x"></i>No courses on your record yet. Ask the front desk if you have just registered.</div></div>
@else
    <div class="row g-3">
        @foreach($enrollments as $enrollment)
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold">{{ $enrollment->course?->name ?? 'Course' }}</div>
                                @if($enrollment->course?->code)<div class="text-muted small">{{ $enrollment->course->code }}</div>@endif
                            </div>
                            <span class="badge text-bg-{{ \App\Models\StudentCourse::STATUS_BADGE_COLORS[$enrollment->enrollment_status] ?? 'primary' }}">
                                {{ \App\Models\StudentCourse::STATUS_LABELS[$enrollment->enrollment_status] ?? 'Current' }}
                            </span>
                        </div>

                        <table class="table table-sm small mb-0 mt-2">
                            <tbody>
                                @if($enrollment->instructor_name)
                                    <tr><th class="text-muted fw-normal" style="width:40%">Instructor</th><td>{{ $enrollment->instructor_name }}</td></tr>
                                @endif
                                @if($enrollment->studyGroup)
                                    <tr><th class="text-muted fw-normal">Class</th><td>{{ $enrollment->studyGroup->name }}</td></tr>
                                @endif
                                @if($enrollment->batch)
                                    <tr><th class="text-muted fw-normal">Batch</th><td>{{ $enrollment->batch->name }}</td></tr>
                                @endif
                                @if($enrollment->semester)
                                    <tr><th class="text-muted fw-normal">Semester</th><td>{{ $enrollment->semester->name }}</td></tr>
                                @endif
                                @if($enrollment->campus)
                                    <tr><th class="text-muted fw-normal">Campus</th><td>{{ $enrollment->campus->name }}</td></tr>
                                @endif
                                <tr><th class="text-muted fw-normal">Started</th><td>{{ $enrollment->course_start_date?->format('M d, Y') ?? $enrollment->enrollment_date?->format('M d, Y') ?? '—' }}</td></tr>
                                @if($enrollment->course_completion_date)
                                    <tr><th class="text-muted fw-normal">Completes</th><td>{{ $enrollment->course_completion_date->format('M d, Y') }}</td></tr>
                                @endif
                                @if($enrollment->attendance_percentage !== null)
                                    <tr><th class="text-muted fw-normal">Attendance</th><td>{{ rtrim(rtrim(number_format($enrollment->attendance_percentage, 1), '0'), '.') }}%</td></tr>
                                @endif
                                @if($enrollment->grade)
                                    <tr><th class="text-muted fw-normal">Grade</th><td>{{ $enrollment->grade }}</td></tr>
                                @endif
                            </tbody>
                        </table>

                        <a href="{{ route('portal.materials', ['course_id' => $enrollment->course_id]) }}" class="btn btn-sm btn-outline-primary mt-2">
                            <i class="bi bi-journal-text me-1"></i>Materials
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
