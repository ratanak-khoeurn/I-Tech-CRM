@extends('layouts.app')

@section('title', 'Announcements')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="page-title"><i class="bi bi-megaphone text-primary me-1"></i>Announcements</h1>
        <div class="page-subtitle">Notices published to the student and alumni portal. Draft notices stay invisible to portal accounts.</div>
    </div>
    <a href="{{ route('announcements.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Announcement</a>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-auto">
        <select name="status" class="form-select form-select-sm">
            <option value="">All statuses</option>
            @foreach(['draft', 'published'] as $statusOption)
                <option value="{{ $statusOption }}" {{ request('status') === $statusOption ? 'selected' : '' }}>{{ ucfirst($statusOption) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto">
        <select name="audience" class="form-select form-select-sm">
            <option value="">All audiences</option>
            @foreach(\App\Models\Announcement::AUDIENCES as $value => $label)
                <option value="{{ $value }}" {{ request('audience') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
    </div>
</form>

<div class="card">
    <div class="card-body p-0">
        <div class="list-group list-group-flush">
            @forelse($announcements as $announcement)
                <div class="list-group-item d-flex justify-content-between align-items-start gap-3">
                    <div class="flex-grow-1">
                        <div class="fw-semibold">
                            {{ $announcement->title }}
                            @if($announcement->isPublished())
                                <span class="badge text-bg-success ms-1">Published</span>
                            @else
                                <span class="badge text-bg-secondary ms-1">Draft</span>
                            @endif
                            <span class="badge text-bg-light border ms-1">{{ \App\Models\Announcement::AUDIENCES[$announcement->audience] ?? $announcement->audience }}</span>
                            @if($announcement->campus)
                                <span class="badge text-bg-light border ms-1"><i class="bi bi-building me-1"></i>{{ $announcement->campus->name }}</span>
                            @endif
                        </div>
                        <div class="small text-muted mt-1" style="white-space: pre-line;">{{ \Illuminate\Support\Str::limit($announcement->body, 180) }}</div>
                        <div class="text-muted mt-1" style="font-size:.72rem;">
                            {{ $announcement->author?->name ?? 'System' }}
                            @if($announcement->published_at)
                                · published {{ $announcement->published_at->format('M d, Y H:i') }}
                            @endif
                        </div>
                    </div>
                    <div class="d-flex gap-1 text-nowrap">
                        <a href="{{ route('announcements.edit', $announcement) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('announcements.toggle', $announcement) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-{{ $announcement->isPublished() ? 'secondary' : 'success' }}"
                                    title="{{ $announcement->isPublished() ? 'Move to draft' : 'Publish' }}">
                                <i class="bi bi-{{ $announcement->isPublished() ? 'eye-slash' : 'send' }}"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('announcements.destroy', $announcement) }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Delete"
                                    data-confirm="Delete announcement &quot;{{ $announcement->title }}&quot;? This cannot be undone.">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="empty-state"><i class="bi bi-megaphone"></i>No announcements yet. Create one and publish it to reach students and alumni on the portal.</div>
            @endforelse
        </div>
    </div>
    <div class="card-footer bg-white">{{ $announcements->links() }}</div>
</div>
@endsection
