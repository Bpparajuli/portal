{{-- resources/views/crm/components/show/student-header.blade.php --}}
@php
    $__up = $student->universityPayments ?? collect();
    $__upCount = $__up->count();
    $__upTotals = $__up->groupBy('currency')->map(fn ($g) => $g->sum('amount'));
    $__upInvoices = $__up->filter(fn ($p) => $p->invoice);
    $__upInvoicedTotals = $__upInvoices->groupBy('currency')->map(fn ($g) => $g->sum(fn ($p) => (float) $p->invoice->invoice_amount));
    $__upInvoiceCount = $__upInvoices->count();

    $fmtTotals = function ($totals) {
        if ($totals->isEmpty()) {
            return '—';
        }
        return $totals->map(fn ($v, $cur) => $cur . ' ' . number_format((float) $v, 2))->implode(' · ');
    };
@endphp

<div class="crm-student-header-modern shc-wrap">
    <div class="shc-card">
        <div class="shc-grid">

            {{-- Column 1: Student --}}
            <section class="shc-col shc-col-student">
                <div class="shc-col-head"><i class="fa-solid fa-user-graduate"></i> Student</div>
                <div class="shc-student">
                    <div class="shc-avatar">
                        @if ($student->students_photo && Storage::disk('public')->exists($student->students_photo))
                            <img src="{{ Storage::url($student->students_photo) }}" alt="Photo">
                        @else
                            <div class="ph"><i class="fa-solid fa-graduation-cap"></i></div>
                        @endif
                    </div>
                    <div class="shc-identity">
                        <h1 class="shc-name">{{ $student->full_name ?? $student->first_name . ' ' . $student->last_name }}</h1>
                        <div class="shc-badges">
                            <span class="shc-badge"><i class="fa-regular fa-file-lines"></i> {{ $student->applying_for ?? 'Not specified' }}</span>
                            <span class="shc-badge"><i class="fa-solid fa-globe"></i> {{ $student->preferred_country ?? 'Not specified' }}</span>
                        </div>
                        <div class="shc-contact">
                            <span><i class="fa-solid fa-phone"></i> {{ $student->phone_number ?? '—' }}</span>
                            <span><i class="fa-regular fa-envelope"></i> {{ $student->email ?? '—' }}</span>
                        </div>
                        <div class="shc-agent">
                            @if ($student->agent && $student->agent->business_logo && Storage::disk('public')->exists($student->agent->business_logo))
                                <img src="{{ Storage::url($student->agent->business_logo) }}" alt="Logo">
                            @else
                                <i class="fa-regular fa-building"></i>
                            @endif
                            <span>Student of:
                                <strong>{{ $student->agent?->business_name ?? (\Illuminate\Support\Str::words($student->agent?->name ?? '—', 2, '')) }}</strong></span>
                        </div>
                        <div class="shc-rating-row">
                            @php $rating = (int) ($student->rating ?? 0); @endphp
                            <div class="star-rating" id="studentStarRating">
                                <input type="radio" name="sr" value="3" id="sr3"{{ $rating == 3 ? ' checked' : '' }}>
                                <label for="sr3" onclick="updateStudentRating(3)">&#9733;</label>
                                <input type="radio" name="sr" value="2" id="sr2"{{ $rating == 2 ? ' checked' : '' }}>
                                <label for="sr2" onclick="updateStudentRating(2)">&#9733;</label>
                                <input type="radio" name="sr" value="1" id="sr1"{{ $rating == 1 ? ' checked' : '' }}>
                                <label for="sr1" onclick="updateStudentRating(1)">&#9733;</label>
                            </div>
                            @if ($canEdit)
                                <button class="shc-quick-edit" onclick="openMiniEditModal()">
                                    <i class="fa-regular fa-pen-to-square"></i> Quick Edit
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            {{-- Column 2: Student Tags --}}
            <section class="shc-col shc-col-tags">
                <div class="shc-col-head"><i class="fa-solid fa-tags"></i> Student Tags</div>
                <div class="shc-tags" id="studentTagsList">
                    @if ($student->tags && is_array($student->tags) && count($student->tags))
                        @foreach ($student->tags as $tag)
                            <span class="shc-tag">
                                <i class="fa-solid fa-tag" style="color:#820b5c;"></i> {{ $tag }}
                                <button type="button" class="remove-tag-btn" data-tag="{{ $tag }}">×</button>
                            </span>
                        @endforeach
                    @else
                        <div class="shc-no-tags">No tags added yet</div>
                    @endif
                </div>
                <button type="button" class="shc-add" onclick="openTagModal({{ $student->id }})">
                    <i class="fa-solid fa-plus"></i> Add Tags
                </button>
            </section>

            {{-- Column 3: Revenue Overview --}}
            <section class="shc-col shc-col-revenue">
                <div class="shc-col-head"><i class="fa-solid fa-chart-line"></i> Revenue Overview</div>
                <div class="shc-stat"><span class="l">Expected</span><span class="v">${{ number_format($expectedRevenue, 2) }}</span></div>
                <div class="shc-stat"><span class="l">Received</span><span class="v green">${{ number_format($collectedRevenue, 2) }}</span></div>
                <div class="shc-stat"><span class="l">Pending</span><span class="v amber">${{ number_format($remainingDue, 2) }}</span></div>
                <button class="shc-add" onclick="openRevenueModal({{ $student->id }})">
                    <i class="fa-solid fa-plus-circle"></i> Add Revenue
                </button>
            </section>

            {{-- Column 4: University Payment Overview --}}
            <section class="shc-col shc-col-up">
                <div class="shc-col-head"><i class="fa-solid fa-building-columns"></i> University Payment</div>
                <div class="shc-stat"><span class="l">Total Paid</span><span class="v primary">{{ $fmtTotals($__upTotals) }}</span></div>
                <div class="shc-stat"><span class="l">Payments</span><span class="v">{{ $__upCount }}</span></div>
                @if (auth()->user()->is_admin)
                    <div class="shc-stat">
                        <span class="l">Invoiced</span>
                        <span class="v">{{ $__upInvoiceCount ? $fmtTotals($__upInvoicedTotals) . ' (' . $__upInvoiceCount . ')' : 'None' }}</span>
                    </div>
                @endif
                <button class="shc-add" onclick="openUniversityPaymentModal()">
                    <i class="fa-solid fa-plus-circle"></i> Add University Payment
                </button>
            </section>

        </div>
    </div>
</div>
