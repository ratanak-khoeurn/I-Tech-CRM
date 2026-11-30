@extends('layouts.app')

@section('title', 'Materials')

@section('content')
<div class="mb-3">
    <h1 class="page-title"><i class="bi bi-journal-text text-primary me-1"></i>Course Materials</h1>
    <div class="page-subtitle">{{ $student ? 'Handouts shared with the classes you are enrolled in.' : 'Handouts shared by the centre for any course.' }}</div>
</div>

@if($courses->isNotEmpty())
    <form method="GET" class="mb-3">
        <select name="course_id" class="form-select form-select-sm" style="max-width: 320px;" onchange="this.form.submit()">
            <option value="">{{ $student ? 'All my courses' : 'All courses' }}</option>
            @foreach($courses as $course)
                <option value="{{ $course->id }}" {{ (int) request('course_id') === (int) $course->id ? 'selected' : '' }}>
                    {{ $course->name }}
                </option>
            @endforeach
        </select>
    </form>
@endif

@if($materials->isEmpty())
    <div class="card"><div class="empty-state mb-0"><i class="bi bi-journal-x"></i>No materials shared yet.</div></div>
@else
    <div class="card">
        <div class="list-group list-group-flush">
            @foreach($materials as $material)
                <div class="list-group-item d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <div class="fw-semibold">{{ $material->title }}</div>
                        <div class="small text-muted">
                            {{ $material->course?->name ?? 'Course' }}
                            @if($material->studyGroup) · {{ $material->studyGroup->name }}@endif
                            · {{ $material->created_at->format('M d, Y') }} · {{ $material->sizeLabel() }}
                        </div>
                        @if($material->note)
                            <div class="small text-muted mt-1" style="white-space: pre-line;">{{ $material->note }}</div>
                        @endif
                    </div>
                    <a href="{{ route('portal.materials.download', $material) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                        <i class="bi bi-download me-1"></i>Download
                    </a>
                </div>
            @endforeach
        </div>
        <div class="card-footer bg-white">{{ $materials->links() }}</div>
    </div>
@endif
@endsection
