@extends('layouts.app')

@section('title', 'Course Materials')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="page-title"><i class="bi bi-journal-text text-primary me-1"></i>Course Materials</h1>
        <div class="page-subtitle">Handouts students download from the portal. A material is visible to the students enrolled in its course.</div>
    </div>
    <a href="{{ route('materials.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-upload me-1"></i>Upload Material</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="course_id" class="form-select form-select-sm">
            <option value="">All courses</option>
            @foreach($courses as $course)
                <option value="{{ $course->id }}" {{ (int) request('course_id') === (int) $course->id ? 'selected' : '' }}>
                    {{ $course->name }}@if($course->code) ({{ $course->code }})@endif
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search title or note">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Course</th>
                    <th>Study Group</th>
                    <th>File</th>
                    <th>Uploaded</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($materials as $material)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $material->title }}</div>
                            @if($material->note)<div class="small text-muted">{{ \Illuminate\Support\Str::limit($material->note, 70) }}</div>@endif
                        </td>
                        <td class="small">{{ $material->course?->name ?? '—' }}</td>
                        <td class="small">{{ $material->studyGroup?->name ?? 'All classes' }}</td>
                        <td class="small">
                            <a href="{{ route('materials.download', $material) }}"><i class="bi bi-download me-1"></i>{{ $material->file_name }}</a>
                            <div class="text-muted" style="font-size:.72rem">{{ $material->sizeLabel() }}</div>
                        </td>
                        <td class="small text-muted">
                            {{ $material->uploader?->name ?? '—' }}
                            <div style="font-size:.72rem">{{ $material->created_at->format('M d, Y') }}</div>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('materials.edit', $material) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('materials.destroy', $material) }}" class="d-inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Delete"
                                        data-confirm="Delete material &quot;{{ $material->title }}&quot; and its file? This cannot be undone.">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6"><div class="empty-state mb-0"><i class="bi bi-journal-x"></i>No materials yet. Upload a handout and the students in that course will see it on the portal.</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $materials->links() }}</div>
</div>
@endsection
