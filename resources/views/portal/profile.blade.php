@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="mb-3">
    <h1 class="page-title"><i class="bi bi-person-badge text-primary me-1"></i>My Profile</h1>
    <div class="page-subtitle">What the centre has on record for you. Ask the front desk to correct anything that is wrong.</div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-person text-primary me-1"></i>Personal</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        @foreach([
                            'Student ID' => $student->student_code,
                            'Name (English)' => $student->name_english,
                            'Name (Khmer)' => $student->name_khmer,
                            'Gender' => $student->gender,
                            'Date of birth' => $student->date_of_birth?->format('M d, Y'),
                            'Phone' => $student->phone,
                            'Email' => $student->email,
                            'Telegram' => $student->telegram,
                            'Address' => $student->address,
                        ] as $label => $value)
                            <tr>
                                <th class="text-muted fw-normal small" style="width:40%">{{ $label }}</th>
                                <td class="small">{{ $value ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-briefcase text-primary me-1"></i>Study &amp; Work</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        @foreach([
                            'Stage' => \App\Models\Student::STAGE_LABELS[$student->student_stage] ?? null,
                            'Status' => \App\Models\Student::STATUS_LABELS[$student->status] ?? null,
                            'Graduation' => \App\Models\Student::GRADUATION_STATUS_LABELS[$student->graduation_status] ?? null,
                            'Education status' => \App\Models\Student::EDUCATION_STATUS_LABELS[$student->education_status] ?? null,
                            'Employment status' => \App\Models\Student::EMPLOYMENT_STATUS_LABELS[$student->employment_status] ?? null,
                            'Alumni membership no.' => $student->alumni_membership_number,
                            'Alumni group' => $student->alumni_group,
                            'Career goals' => $student->career_goals,
                            'Technical skills' => $student->technical_skills,
                        ] as $label => $value)
                            <tr>
                                <th class="text-muted fw-normal small" style="width:40%">{{ $label }}</th>
                                <td class="small">{{ $value ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-mortarboard text-primary me-1"></i>Education History</div>
            <div class="list-group list-group-flush">
                @forelse($student->educationHistories->sortByDesc('is_current') as $history)
                    <div class="list-group-item">
                        <div class="fw-semibold small">{{ $history->institution ?: 'Institution' }}</div>
                        <div class="text-muted" style="font-size:.75rem;">
                            {{ $history->degree_program ?: $history->major ?: '' }}
                            @if($history->year_level) · {{ $history->year_level }}@endif
                            @if($history->start_date) · from {{ $history->start_date->format('M Y') }}@endif
                            @if($history->is_current) · <span class="text-success">current</span>@endif
                        </div>
                    </div>
                @empty
                    <div class="empty-state mb-0"><i class="bi bi-journal"></i>No education history recorded.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-building text-primary me-1"></i>Work History</div>
            <div class="list-group list-group-flush">
                @forelse($student->employmentHistories->sortByDesc('is_current') as $history)
                    <div class="list-group-item">
                        <div class="fw-semibold small">{{ $history->company ?: 'Company' }}</div>
                        <div class="text-muted" style="font-size:.75rem;">
                            {{ $history->job_title ?: '' }}
                            @if($history->employment_type) · {{ $history->employment_type }}@endif
                            @if($history->start_date) · from {{ $history->start_date->format('M Y') }}@endif
                            @if($history->is_current) · <span class="text-success">current</span>@endif
                        </div>
                    </div>
                @empty
                    <div class="empty-state mb-0"><i class="bi bi-briefcase"></i>No work history recorded.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
