{{-- resources/views/crm/components/show/student-detail.blade.php --}}
@php
    $__apps = $student->applications ?? collect();
    $__canUpdateAppStatus = auth()->user()->is_admin || auth()->user()->is_admin_staff;
    $daysInStage = $daysInStage ?? null;
@endphp

<div class="crm-sidebar sd-sidebar">

    {{-- ================= PERSONAL INFORMATION ================= --}}
    <div class="sd-section">
        <div class="sd-head"><i class="fa-solid fa-id-card"></i> Personal Information</div>
        <div class="sd-body">
            <div class="sd-grid">
                <div class="sd-field">
                    <label>Date of Birth</label>
                    <div class="val {{ $student->dob ? '' : 'muted' }}">
                        {{ $student->dob?->format('d M Y') ?? 'Not set' }}
                        @if ($student->dob)
                            <span class="text-muted fw-normal">({{ $student->age ?? '?' }} yrs)</span>
                        @endif
                    </div>
                </div>
                <div class="sd-field">
                    <label>Gender</label>
                    <div class="val {{ $student->gender ? '' : 'muted' }}">{{ $student->gender ?? 'Not set' }}</div>
                </div>
                <div class="sd-field">
                    <label>Marital Status</label>
                    <div class="val {{ $student->marital_status ? '' : 'muted' }}">{{ $student->marital_status ?? '—' }}</div>
                </div>
                <div class="sd-field">
                    <label>Nationality</label>
                    <div class="val {{ $student->nationality ? '' : 'muted' }}">{{ $student->nationality ?? '—' }}</div>
                </div>
                <div class="sd-field">
                    <label>Passport No.</label>
                    <div class="val {{ $student->passport_number ? '' : 'muted' }}">{{ $student->passport_number ?? '—' }}</div>
                </div>
                <div class="sd-field">
                    <label>Passport Expiry</label>
                    <div class="val {{ $student->passport_expiry ? '' : 'muted' }}">
                        @if ($student->passport_expiry)
                            {{ $student->passport_expiry->format('d M Y') }}
                            @php $__daysToExpiry = (int) now()->startOfDay()->diffInDays($student->passport_expiry->startOfDay(), false); @endphp
                            @if ($__daysToExpiry < 0)
                                <span class="sd-chip sd-chip-danger">Expired</span>
                            @elseif ($__daysToExpiry <= 180)
                                <span class="sd-chip sd-chip-warn">{{ $__daysToExpiry }}d left</span>
                            @endif
                        @else
                            —
                        @endif
                    </div>
                </div>
            </div>

            <div class="sd-field full" style="margin-top:10px;">
                <label>Permanent Address</label>
                <div class="sd-long">{{ $student->permanent_address ?? '—' }}</div>
            </div>

            @if ($student->temporary_address && $student->temporary_address !== $student->permanent_address)
                <div class="sd-field full" style="margin-top:8px;">
                    <label>Temporary Address</label>
                    <div class="sd-long">{{ $student->temporary_address }}</div>
                </div>
            @endif

            @if ($student->remarks)
                <div class="sd-field full" style="margin-top:8px;">
                    <label>Remarks</label>
                    <div class="sd-long">{{ $student->remarks }}</div>
                </div>
            @endif
        </div>
    </div>

    {{-- ================= ACADEMIC INFORMATION ================= --}}
    <div class="sd-section">
        <div class="sd-head"><i class="fa-solid fa-book-open"></i> Academic Information</div>
        <div class="sd-body">
            <div class="sd-grid">
                <div class="sd-field">
                    <label>Qualification</label>
                    <div class="val {{ $student->qualification ? '' : 'muted' }}">{{ $student->qualification ?? '—' }}</div>
                </div>
                <div class="sd-field">
                    <label>Passed Year</label>
                    <div class="val {{ $student->passed_year ? '' : 'muted' }}">{{ $student->passed_year ?? '—' }}</div>
                </div>
                <div class="sd-field">
                    <label>Last Grades</label>
                    <div class="val {{ $student->last_grades ? '' : 'muted' }}">{{ $student->last_grades ?? '—' }}</div>
                </div>
                <div class="sd-field">
                    <label>Education Board</label>
                    <div class="val {{ $student->education_board ? '' : 'muted' }}">{{ $student->education_board ?? '—' }}</div>
                </div>
                <div class="sd-field">
                    <label>Study Gap</label>
                    <div class="val {{ $student->gap !== null ? '' : 'muted' }}">
                        {{ $student->gap !== null ? $student->gap . ' yr' : '—' }}
                    </div>
                </div>
                <div class="sd-field">
                    <label>Applying For</label>
                    <div class="val {{ $student->applying_for ? '' : 'muted' }}">{{ $student->applying_for ?? '—' }}</div>
                </div>
            </div>

            <div class="sd-subhead">Preferences</div>
            <div class="sd-prefs">
                <div class="sd-pref"><i class="fa-solid fa-globe"></i><span>{{ $student->preferred_country ?? '—' }}</span></div>
                <div class="sd-pref"><i class="fa-solid fa-city"></i><span>{{ $student->preferred_city ?? '—' }}</span></div>
                <div class="sd-pref"><i class="fa-solid fa-book"></i><span>{{ $student->preferred_course ?? '—' }}</span></div>
                <div class="sd-pref"><i class="fa-solid fa-building-columns"></i><span>{{ $student->preferred_university ?? '—' }}</span></div>
            </div>
        </div>
    </div>

    {{-- ================= APPLICATION OVERVIEW ================= --}}
    <div class="sd-section">
        <div class="sd-head"><i class="fa-solid fa-file-signature"></i> Application Overview</div>
        <div class="sd-body">
            <div class="sd-stage-row">
                <div>
                    <label class="sd-mini-label">Current Stage</label>
                    @if ($currentStage)
                        <span class="sd-pill" style="background:{{ $currentStage->color }}20;color:{{ $currentStage->color }};">
                            <i class="fa-solid fa-circle" style="font-size:.4rem;"></i> {{ $currentStage->name }}
                        </span>
                        <span class="sd-muted" style="font-size:.66rem;">
                            {{ $daysInStage ?? 0 }} days in this stage
                        </span>
                    @else
                        <span class="val muted">Not assigned</span>
                    @endif
                </div>
                <div class="sd-app-count">
                    <span class="sd-app-count-num">{{ $__apps->count() }}</span>
                    <span class="sd-app-count-lbl">{{ $__apps->count() === 1 ? 'application' : 'applications' }}</span>
                </div>
            </div>

            @if ($__apps->count())
                <div class="sd-subhead" style="margin-top:12px;">Applications</div>
                @foreach ($__apps as $__app)
                    <div class="sd-app">
                        <div class="uni">{{ $__app->university?->name ?? 'University' }}</div>
                        <div class="meta">
                            <i class="fa-solid fa-book"></i> {{ $__app->course?->title ?? '—' }}
                        </div>
                        <div class="meta">
                            @if ($__app->intake || $__app->course?->intakes)
                                <i class="fa-solid fa-calendar-days"></i> Intake: {{ $__app->intake ?: $__app->course->intakes }}
                            @endif
                            @if ($__app->application_number)
                                <span class="sd-dot">·</span> #{{ $__app->application_number }}
                            @endif
                            @if ($__app->created_at)
                                <span class="sd-dot">·</span> {{ $__app->created_at->format('d M Y') }}
                            @endif
                        </div>
                        <div class="row2">
                            <span class="sd-pill" style="background:{{ $__app->status?->bg_color ?? '#6b7280' }};color:{{ $__app->status?->text_color ?? '#fff' }};">
                                {{ $__app->status?->name ?? 'N/A' }}
                            </span>
                            @if ($__canUpdateAppStatus)
                                <button type="button" class="sd-mini-btn"
                                    onclick="openAppStatusModal({{ $__app->id }}, {{ (int) ($__app->application_status_id ?? 0) }})">
                                    <i class="fa-solid fa-arrows-rotate"></i> Update
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            @else
                <div class="sd-empty"><i class="fa-regular fa-folder-open"></i> No applications yet</div>
            @endif
        </div>
    </div>

    {{-- ================= FINANCIAL OVERVIEW ================= --}}
    <div class="sd-section">
        <div class="sd-head"><i class="fa-solid fa-wallet"></i> Financial Overview</div>
        <div class="sd-body sd-fin-body">
            @include('crm.components.show.revenue')
            @include('crm.components.show.university-payments')
        </div>
    </div>

</div>
