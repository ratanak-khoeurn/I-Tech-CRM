@extends('layouts.app')

@section('title', $announcement->title)

@section('content')
<div class="mb-3">
    <a href="{{ route('portal.announcements') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i>All Announcements</a>
</div>

<div class="card mx-auto" style="max-width: 760px;">
    <div class="card-body">
        <h1 class="h4 mb-1">{{ $announcement->title }}</h1>
        <div class="text-muted small mb-3">
            {{ $announcement->author?->name ?? \App\Models\Setting::get('center_name', config('app.name')) }}
            @if($announcement->published_at) · {{ $announcement->published_at->format('M d, Y H:i') }}@endif
            @if($announcement->campus) · {{ $announcement->campus->name }}@endif
        </div>
        <div style="white-space: pre-line;">{{ $announcement->body }}</div>
    </div>
</div>
@endsection
