@extends('layouts.app')

@section('title', 'My Portal')

@section('content')
@if($student)
    @php($stageLabel = \App\Models\Student::STAGE_LABELS[$student->student_stage] ?? 'Student')
    <div class="card mb-3">
        <div class="card-body d-flex align-items-center gap-3 flex-wrap">
            @if($student->photo)
                <img src="{{ asset('storage/' . $student->photo) }}" alt="{{ $student->name_english }}" class="rounded-circle border" width="64" height="64" style="object-fit: cover;">
            @else
                <span class="avatar-circle d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;">{{ strtoupper(substr($student->name_english ?: $student->name_khmer ?: 'S', 0, 1)) }}</span>
            @endif
            <div class="flex-grow-1">
                <h1 class="page-title mb-1">Welcome, {{ $student->name_english ?: $student->name_khmer }}</h1>
                <div class="text-muted small">
                    {{ $student->student_code }}
                    <span class="badge text-bg-{{ $student->student_stage === 'alumni' ? 'info' : 'primary' }} ms-1">{{ $stageLabel }}</span>
                </div>
            </div>
            <a href="{{ route('portal.profile') }}" class="btn btn-light btn-sm"><i class="bi bi-person me-1"></i>My Profile</a>
        </div>
    </div>
@else
    <div class="card mb-3">
        <div class="card-body d-flex align-items-center gap-3 flex-wrap">
            <span class="avatar-circle d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;"><i class="bi bi-people"></i></span>
            <div class="flex-grow-1">
                <h1 class="page-title mb-1">Student Portal</h1>
                <div class="text-muted small">Shared login for every class — announcements, events and course handouts.</div>
            </div>
        </div>
    </div>
@endif

<div class="row g-3 mb-3">
@php($tiles = [])
@if($student)
    @php($tiles[] = ['portal.courses', 'bi-mortarboard', 'My Courses', $enrollments->count() . ($enrollments->count() === 1 ? ' course' : ' courses')])
@endif
@php($tiles[] = ['portal.announcements', 'bi-megaphone', 'Announcements', $announcements->count() . ' latest'])
@php($tiles[] = ['portal.events', 'bi-calendar-event', 'Events', $events->count() . ' upcoming'])
@php($tiles[] = ['portal.materials', 'bi-journal-text', 'Materials', $materials->count() . ' latest'])
@foreach($tiles as [$routeName, $icon, $label, $meta])
        <div class="col-6 col-lg-3">
            <a href="{{ route($routeName) }}" class="card h-100 text-decoration-none">
                <div class="card-body">
                    <i class="bi {{ $icon }} fs-4 text-primary"></i>
                    <div class="fw-semibold mt-1">{{ $label }}</div>
                    <div class="text-muted small">{{ $meta }}</div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-megaphone text-primary me-1"></i>Announcements</span>
                <a href="{{ route('portal.announcements') }}" class="small">View all</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($announcements as $announcement)
                    <a href="{{ route('portal.announcement', $announcement) }}" class="list-group-item list-group-item-action">
                        <div class="fw-semibold small">{{ $announcement->title }}</div>
                        <div class="text-muted small">{{ \Illuminate\Support\Str::limit($announcement->body, 110) }}</div>
                        <div class="text-muted" style="font-size:.72rem">{{ $announcement->published_at?->format('M d, Y') }}</div>
                    </a>
                @empty
                    <div class="empty-state mb-0"><i class="bi bi-megaphone"></i>No announcements posted yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-calendar-event text-primary me-1"></i>Events</span>
                <a href="{{ route('portal.events') }}" class="small">View all</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($events as $event)
                    <div class="list-group-item">
                        <div class="fw-semibold small">{{ $event->title }}</div>
                        <div class="text-muted" style="font-size:.75rem;">
                            <i class="bi bi-clock me-1"></i>{{ $event->start_datetime->format('M d, Y H:i') }}
                        </div>
                        @if($event->location)<div class="text-muted" style="font-size:.75rem;"><i class="bi bi-geo-alt me-1"></i>{{ $event->location }}</div>@endif
                    </div>
                @empty
                    <div class="empty-state mb-0"><i class="bi bi-calendar-x"></i>No events scheduled.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
