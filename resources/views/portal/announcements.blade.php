@extends('layouts.app')

@section('title', 'Announcements')

@section('content')
<div class="mb-3">
    <h1 class="page-title"><i class="bi bi-megaphone text-primary me-1"></i>Announcements</h1>
    <div class="page-subtitle">{{ $student ? 'Notices from the centre for ' . (\App\Models\Student::STAGE_LABELS[$student->student_stage] ?? 'students') . '.' : 'Centre-wide notices for every class.' }}</div>
</div>

@if($announcements->isEmpty())
    <div class="card"><div class="empty-state mb-0"><i class="bi bi-megaphone"></i>No announcements yet.</div></div>
@else
    <div class="card">
        <div class="list-group list-group-flush">
            @foreach($announcements as $announcement)
                <a href="{{ route('portal.announcement', $announcement) }}" class="list-group-item list-group-item-action">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="fw-semibold">{{ $announcement->title }}</div>
                        <span class="text-muted text-nowrap" style="font-size:.75rem;">{{ $announcement->published_at?->format('M d, Y') }}</span>
                    </div>
                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($announcement->body, 140) }}</div>
                    @if($announcement->campus)
                        <div class="text-muted mt-1" style="font-size:.72rem;"><i class="bi bi-building me-1"></i>{{ $announcement->campus->name }}</div>
                    @endif
                </a>
            @endforeach
        </div>
        <div class="card-footer bg-white">{{ $announcements->links() }}</div>
    </div>
@endif
@endsection
