@extends('layouts.app')

@section('title', $material->exists ? 'Edit Material' : 'Upload Material')

@section('content')
<div class="mb-3">
    <h1 class="page-title"><i class="bi bi-journal-text text-primary me-1"></i>{{ $material->exists ? 'Edit Material' : 'Upload Material' }}</h1>
    <div class="page-subtitle">{{ $material->exists ? 'Change the details or replace the file' : 'Attach a handout to a course so enrolled students can download it' }}</div>
</div>

<div class="card mx-auto" style="max-width: 640px;">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data"
              action="{{ $material->exists ? route('materials.update', $material) : route('materials.store') }}" data-loading>
            @csrf
            @if($material->exists) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label">Course <span class="text-danger">*</span></label>
                <select name="course_id" class="form-select @error('course_id') is-invalid @enderror" required>
                    <option value="">Choose a course…</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" {{ (int) old('course_id', $material->course_id) === (int) $course->id ? 'selected' : '' }}>
                            {{ $course->name }}@if($course->code) ({{ $course->code }})@endif
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Only students enrolled in this course can open the file.</div>
                @error('course_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Study Group</label>
                <select name="study_group_id" class="form-select @error('study_group_id') is-invalid @enderror">
                    <option value="">Every class on this course</option>
                    @foreach($studyGroups as $group)
                        <option value="{{ $group->id }}" {{ (int) old('study_group_id', $material->study_group_id) === (int) $group->id ? 'selected' : '' }}>
                            {{ $group->name }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Pick a group to hand the file out to its members only.</div>
                @error('study_group_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $material->title) }}" required maxlength="255">
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Note</label>
                <textarea name="note" rows="3" class="form-control @error('note') is-invalid @enderror"
                          placeholder="What students should do with it">{{ old('note', $material->note) }}</textarea>
                @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">File @if(!$material->exists)<span class="text-danger">*</span>@endif</label>
                @if($material->exists)
                    <div class="small text-muted mb-1">
                        Current file: <a href="{{ route('materials.download', $material) }}">{{ $material->file_name }}</a> ({{ $material->sizeLabel() }}).
                        Leave empty to keep it.
                    </div>
                @endif
                <input type="file" name="file" class="form-control @error('file') is-invalid @enderror"
                       {{ $material->exists ? '' : 'required' }}>
                <div class="form-text">PDF, Word, PowerPoint, Excel, CSV, TXT, ZIP or image — max 20 MB.</div>
                @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ $material->exists ? 'Save Changes' : 'Upload' }}</button>
                <a href="{{ route('materials.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
