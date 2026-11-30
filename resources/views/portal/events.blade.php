@extends('layouts.app')

@section('title', 'Events')

@section('content')
@php($statusLabels = ['registered' => 'Registered', 'attended' => 'You attended', 'no_show' => 'Missed', 'cancelled' => 'Cancelled'])

<div class="mb-3">
    <h1 class="page-title"><i class="bi bi-calendar-event text-primary me-1"></i>Events</h1>
    <div class="page-subtitle">Reunions, workshops and career talks open to students and alumni.</div>
</div>

@if($events->isEmpty())
    <div class="card"><div class="empty-state mb-0"><i class="bi bi-calendar-x"></i>Nothing on the calendar right now.</div></div>
@else
    <div class="row g-3">
        @foreach($events as $event)
            @php($myRegistration = $event->registrations->first())
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="fw-semibold">{{ $event->title }}</div>
                            @if($myRegistration)
                                <span class="badge text-bg-success">{{ $statusLabels[$myRegistration->status] ?? ucfirst($myRegistration->status) }}</span>
                            @elseif($event->status === 'completed')
                                <span class="badge text-bg-secondary">Finished</span>
                            @endif
                        </div>
                        <div class="small text-muted mt-1">
                            @if($event->event_type)
                                <span class="badge text-bg-light border">{{ \App\Models\AlumniEvent::TYPES[$event->event_type] ?? $event->event_type }}</span>
                            @endif
                        </div>
                        <div class="small mt-2">
                            <div><i class="bi bi-clock me-1 text-primary"></i>{{ $event->start_datetime->format('D, M d, Y H:i') }}@if($event->end_datetime) – {{ $event->end_datetime->format('H:i') }}@endif</div>
                            @if($event->location)<div><i class="bi bi-geo-alt me-1 text-primary"></i>{{ $event->location }}</div>@endif
                            @if($event->organizer)<div><i class="bi bi-person me-1 text-primary"></i>{{ $event->organizer }}</div>@endif
                        </div>
                        @if($event->description)
                            <p class="small text-muted mt-2 mb-0" style="white-space: pre-line;">{{ $event->description }}</p>
                        @endif
                        @if(!$myRegistration && $event->registration_deadline)
                            <div class="text-muted mt-2" style="font-size:.75rem;">
                                <i class="bi bi-info-circle me-1"></i>Ask the front desk to add you before {{ $event->registration_deadline->format('M d, Y') }}.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
