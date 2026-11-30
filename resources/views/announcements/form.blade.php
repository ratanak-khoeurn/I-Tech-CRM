@extends('layouts.app')

@section('title', $announcement->exists ? 'Edit Announcement' : 'New Announcement')

@section('content')
<div class="mb-3">
    <h1 class="page-title"><i class="bi bi-megaphone text-primary me-1"></i>{{ $announcement->exists ? 'Edit Announcement' : 'New Announcement' }}</h1>
    <div class="page-subtitle">Who sees it, and whether it is live on the portal yet.</div>
</div>

<div class="card mx-auto" style="max-width: 720px;">
    <div class="card-body">
        <form method="POST" action="{{ $announcement->exists ? route('announcements.update', $announcement) : route('announcements.store') }}" data-loading>
            @csrf
            @if($announcement->exists) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $announcement->title) }}" required maxlength="255">
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Message <span class="text-danger">*</span></label>
                <textarea name="body" rows="8" class="form-control @error('body') is-invalid @enderror" required
                          placeholder="Line breaks are kept as the portal shows them.">{{ old('body', $announcement->body) }}</textarea>
                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Audience <span class="text-danger">*</span></label>
                    <select name="audience" class="form-select @error('audience') is-invalid @enderror" required>
                        @foreach(\App\Models\Announcement::AUDIENCES as $value => $label)
                            <option value="{{ $value }}" {{ (string) old('audience', $announcement->audience ?? 'all') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Students means the current-student stage; alumni means the alumni stage.</div>
                    @error('audience')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Campus</label>
                    <select name="campus_id" class="form-select @error('campus_id') is-invalid @enderror">
                        <option value="">Every campus</option>
                        @foreach($campuses as $campus)
                            <option value="{{ $campus->id }}" {{ (int) old('campus_id', $announcement->campus_id) === (int) $campus->id ? 'selected' : '' }}>
                                {{ $campus->name }}@if($campus->code) ({{ $campus->code }})@endif
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Leave on "Every campus" for a centre-wide notice.</div>
                    @error('campus_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <input type="hidden" name="status" value="draft">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="published"
                       {{ old('status', $announcement->status ?? 'draft') === 'published' ? 'checked' : '' }}>
                <label class="form-check-label" for="status">Publish to the portal now</label>
                @if($announcement->published_at)
                    <div class="form-text">First published {{ $announcement->published_at->format('M d, Y H:i') }}.</div>
                @endif
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ $announcement->exists ? 'Save Changes' : 'Create Announcement' }}</button>
                <a href="{{ route('announcements.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
